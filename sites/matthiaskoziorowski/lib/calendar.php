<?php
declare(strict_types=1);

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/render.php';

/**
 * Termine aus dem öffentlichen Google Kalender: Abruf über die Calendar API (nur Lesen), Zwischenspeicher in der
 * Sammlung „events“. Es zählt, was der Kalender liefert (Titel, Beginn, Ende, Ort). Besucherdaten gehen nie an Google.
 * Fenster: ein Jahr zurück bis zwei Jahre voraus. Ausgeblendete Termine bleiben ausgeblendet.
 */

/** Abruf der Termine. Liefert ['ok' => bool, 'count' => int, 'error' => string]. */
function calendar_sync(bool $force = false): array
{
    $id = trim((string)(setting('integrations')['calendar_id'] ?? ''));
    $key = google_key('calendar');
    if ($id === '' || $key === '') {
        $r = ['ok' => false, 'count' => 0, 'error' => $id === '' ? 'Kalender-ID fehlt' : 'API-Schlüssel fehlt (config.php)', 'at' => time()];
        sync_state_set('calendar', $r);
        return $r;
    }
    if (!$force && !sync_due('calendar')) {
        return sync_state('calendar') + ['ok' => true, 'count' => 0, 'error' => ''];
    }
    // Nur ein Abruf gleichzeitig
    $lock = @fopen(AR_ROOT . '/data/calendar.lock', 'c');
    if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
        return ['ok' => true, 'count' => 0, 'error' => ''];
    }
    $events = [];
    $err = '';
    $token = '';
    $from = gmdate('Y-m-d\TH:i:s\Z', strtotime('-1 year'));
    $to = gmdate('Y-m-d\TH:i:s\Z', strtotime('+2 years'));
    for ($page = 0; $page < 6; $page++) {
        $url = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($id) . '/events?singleEvents=true&orderBy=startTime&maxResults=250'
            . '&timeMin=' . rawurlencode($from) . '&timeMax=' . rawurlencode($to) . '&fields=' . rawurlencode('nextPageToken,items(id,status,summary,location,start,end)')
            . ($token !== '' ? '&pageToken=' . rawurlencode($token) : '') . '&key=' . rawurlencode($key);
        [$j, $e] = http_get_json($url);
        if ($j === null) {
            $err = $e;
            break;
        }
        foreach ($j['items'] ?? [] as $it) {
            if (($it['status'] ?? '') === 'cancelled' || empty($it['id']) || empty($it['summary'])) {
                continue;
            }
            $s = (string)($it['start']['dateTime'] ?? $it['start']['date'] ?? '');
            $en = (string)($it['end']['dateTime'] ?? '');
            if (isset($it['end']['date']) && !isset($it['end']['dateTime'])) {
                // ganztägig: Ende ist exklusiv, also einen Tag zurück
                $en = date('Y-m-d', strtotime((string)$it['end']['date'] . ' -1 day'));
                if ($en === $s) {
                    $en = '';
                }
            }
            if ($s === '') {
                continue;
            }
            $events[(string)$it['id']] = ['title' => trim((string)$it['summary']), 'start' => $s, 'end' => $en, 'location' => (string)preg_replace('~,?\s*\R\s*~u', ', ', trim((string)($it['location'] ?? '')))];
        }
        $token = (string)($j['nextPageToken'] ?? '');
        if ($token === '') {
            break;
        }
    }
    if ($err !== '') {
        error_log('Kalender: ' . $err);
        $r = ['ok' => false, 'count' => (int)(sync_state('calendar')['count'] ?? 0), 'error' => $err, 'at' => time()];
        sync_state_set('calendar', $r);
        if ($lock) {
            flock($lock, LOCK_UN);
        }
        return $r;
    }
    $changed = calendar_store($events);
    $r = ['ok' => true, 'count' => count($events), 'error' => '', 'at' => time(), 'new' => $changed];
    sync_state_set('calendar', $r);
    if ($changed > 0) {
        reset_content_cache();
        clear_page_cache();
    }
    if ($lock) {
        flock($lock, LOCK_UN);
    }
    return $r;
}

/** Schreibt die Termine in die Sammlung. Liefert die Zahl neuer oder geänderter Einträge. */
function calendar_store(array $events): int
{
    $def = schema()['collections']['events'];
    $changed = 0;
    $existing = [];
    foreach (q("SELECT id, data FROM ar_items WHERE coll = 'events'")->fetchAll() as $r) {
        $d = json_arr($r['data']) ?? [];
        $existing[(string)($d['gcal_id'] ?? '')] = ['id' => (int)$r['id'], 'data' => $d];
    }
    $now = time();
    // Reihenfolge in der Verwaltung: kommende Termine zuerst (nach Datum), danach vergangene (neueste zuerst)
    $today = strtotime('today');
    $up = [];
    $past = [];
    foreach ($events as $gid => $ev) {
        if (strtotime($ev['end'] !== '' ? $ev['end'] : $ev['start']) >= $today) {
            $up[$gid] = $ev;
        } else {
            $past[$gid] = $ev;
        }
    }
    $ordered = $up + array_reverse($past, true);
    $i = 0;
    foreach ($ordered as $gid => $ev) {
        $i++;
        $st = strtotime($ev['start']);
        $en = $ev['end'] !== '' ? strtotime($ev['end']) : 0;
        $ev['when'] = date('d.m.Y', $st) . (strlen($ev['start']) > 10 ? ' · ' . date('H:i', $st) . ($en ? '–' . date('H:i', $en) : '') . ' Uhr' : '');
        if (isset($existing[$gid])) {
            $d = $existing[$gid]['data'];
            $new = array_merge($d, $ev + ['gcal_id' => $gid]);
            if ($new !== $d) {
                q('UPDATE ar_items SET data = ?, sort = ?, updated_at = ?, updated_by = ?, deleted_at = NULL WHERE id = ?', [enc($new), $i, $now, 'kalender', $existing[$gid]['id']]);
                $changed++;
            } else {
                q('UPDATE ar_items SET sort = ? WHERE id = ?', [$i, $existing[$gid]['id']]);
            }
            unset($existing[$gid]);
        } else {
            $data = array_merge(field_defaults($def['fields']), $ev, ['gcal_id' => $gid, 'published' => true]);
            q('INSERT INTO ar_items (coll, data, sort, created_at, updated_at, updated_by) VALUES (?,?,?,?,?,?)', ['events', enc($data), $i, $now, $now, 'kalender']);
            $changed++;
        }
    }
    // Termine, die der Kalender nicht mehr liefert (gelöscht, abgesagt, Startbestand), entfernen
    foreach ($existing as $gone) {
        q('DELETE FROM ar_items WHERE id = ?', [$gone['id']]);
        $changed++;
    }
    return $changed;
}

/** Vor dem Ausliefern einer Seite: Termine bei Bedarf aktualisieren (höchstens alle X Minuten, mit kurzer Wartezeit). */
function calendar_maybe_sync(): void
{
    if (defined('AR_PREVIEW') || !sync_stale('calendar')) {
        return;
    }
    $id = trim((string)(setting('integrations')['calendar_id'] ?? ''));
    if ($id === '' || google_key('calendar') === '') {
        return;
    }
    calendar_sync();
}
