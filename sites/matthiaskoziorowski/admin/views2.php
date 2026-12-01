<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/media.php';
require_once __DIR__ . '/../lib/checks.php';
require_once __DIR__ . '/../lib/stats.php';
require_once __DIR__ . '/../lib/backup.php';
require_once __DIR__ . '/../lib/dashboard.php';

function kb(int $b): string
{
    return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' KB';
}

// ---------- Übersicht ----------
function kpi(string $label, string $valueHtml, string $subHtml = '', string $level = '', string $href = ''): string
{
    $inner = '<span class="k-l">' . e($label) . '</span><strong class="k-v">' . $valueHtml . '</strong>' . ($subHtml !== '' ? '<span class="k-s">' . $subHtml . '</span>' : '');
    return $href !== '' ? '<a class="kpi ' . $level . '" href="' . e($href) . '">' . $inner . '</a>' : '<div class="kpi ' . $level . '">' . $inner . '</div>';
}

function view_home(array $user): void
{
    $isOwner = $user['role'] === 'owner';
    $h = (int)date('G');
    $first = trim(explode(' ', (string)($user['name'] ?: ''))[0]);
    layout_start($user, ($h < 11 ? 'Guten Morgen' : ($h < 18 ? 'Guten Tag' : 'Guten Abend')) . ($first !== '' ? ', ' . $first : ''), 'home', true);

    // 1. Schnellaktionen
    echo '<div class="quick"><a class="btn small" href="' . a('p=edit&c=quotes') . '">+ Neue Pressestimme</a><a class="btn small" href="' . a('p=edit&c=repertoire') . '">+ Neues Repertoire</a><a class="btn small ghost" href="' . AR_BASE . '/" target="_blank" rel="noopener">Seite ansehen ↗</a><a class="btn small ghost" href="' . e(preview_url()) . '" target="_blank" rel="noopener">Vorschau ↗</a>';
    if ($isOwner) {
        echo '<form method="post" action="' . a() . '" class="inline">' . csrf_field($user) . '<input type="hidden" name="action" value="backup_now"><button class="btn small ghost">Jetzt sichern</button></form>';
    }
    echo '</div>';

    // 2. Warnleiste (nur wenn nötig)
    echo '<div class="alerts" aria-label="Hinweise">';
    foreach (dash_alerts($user) as [$lvl, $txt, $link]) {
        echo '<a class="alert ' . e($lvl) . '" href="' . e($link) . '"><span class="al-i" aria-hidden="true">!</span>' . e($txt) . '</a>';
    }
    echo '<a class="alert bad" id="alert-self" href="' . a('p=check') . '" hidden data-paths="' . e(implode(',', array_map(fn($p) => AR_BASE . '/' . $p, ['config.php', 'lib/bootstrap.php', 'data/', 'data/backups/', 'error_log']))) . '"><span class="al-i" aria-hidden="true">!</span><span class="al-t"></span></a>';
    echo '<a class="alert warn" id="alert-ssl" href="' . a('p=check') . '" hidden><span class="al-i" aria-hidden="true">!</span><span class="al-t"></span></a></div>';

    // 3. Kennzahlen
    $st = stats_summary();
    $vals = array_values($st['days']);
    $prevWeek = array_sum(array_slice($vals, -14, 7));
    $thisWeek = $st['week'];
    $trend = $prevWeek > 0 ? (int)round(($thisWeek - $prevWeek) / $prevWeek * 100) : null;
    $trendTxt = $trend === null ? '' : ' · ' . ($trend >= 0 ? '↑ ' : '↓ ') . abs($trend) . ' % zur Vorwoche';
    $act = dash_activity(8);
    $tp = translation_progress();
    $pct = $tp['total'] ? (int)round($tp['done'] / $tp['total'] * 100) : 100;
    $drafts = open_drafts();
    $prev = dash_previous_login($user['email']);

    echo '<div class="kpis" style="--n:' . ($isOwner ? 5 : 4) . '">';
    echo kpi('Besuche heute', (string)$st['today'], '7 Tage: ' . $thisWeek . e($trendTxt), '', a('p=stats'));
    if ($act) {
        echo kpi('Letzte Änderung', e(rel_time($act[0]['at'])), e(who_name($act[0]['who'])) . ' · ' . e($act[0]['text']), '', $act[0]['link']);
    } else {
        echo kpi('Letzte Änderung', '–', 'Noch keine Änderungen');
    }
    if ($isOwner) {
        $last = backup_last();
        $age = $last ? (time() - $last) / 86400 : 999;
        echo kpi('Letztes Backup', $last ? e(rel_time($last)) : 'keins', $last ? e(date('d.m.Y H:i', $last)) . ' Uhr' : 'Jetzt sichern empfohlen', $age <= 8 ? 'ok' : ($age <= 14 ? 'warn' : 'bad'), a('p=backup'));
    }
    echo kpi('Dein letzter Login', $prev ? e(rel_time($prev['at'])) : '–', $prev ? e(date('d.m.Y H:i', $prev['at'])) . ' · ' . e($prev['device'] ?: 'Gerät unbekannt') : 'Das ist deine erste erfasste Anmeldung', '', a('p=sessions'));
    echo kpi('Offene Entwürfe', (string)count($drafts), $drafts ? 'noch nicht öffentlich' : 'alles veröffentlicht', $drafts ? 'warn' : 'ok', $drafts ? '#entwuerfe' : '');
    echo '</div>';

    site_map($user);

    echo '<div class="dash-cols"><div class="dash-col">';

    // Nächste Auftritte (aus dem Google Kalender)
    require_once dirname(__DIR__) . '/lib/events.php';
    $next = events_upcoming(3);
    echo '<section class="card" id="termine"><h2>Nächste Auftritte</h2><p class="hint">Aus dem Google Kalender.</p>';
    if ($next) {
        echo '<ul class="plain">';
        foreach ($next as $ev) {
            echo '<li><strong>' . e(date('d.m.Y', (int)$ev['_start'])) . '</strong> · ' . e(event_title($ev)) . '<br><small>' . e(event_place($ev)) . '</small></li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="hint">Keine kommenden Termine.</p>';
    }
    echo '<p><a class="btn small ghost" href="' . list_url('events') . '">Alle Termine</a></p></section>';

    // Aufgaben: Entwürfe
    if ($drafts) {
        echo '<section class="card warnbox" id="entwuerfe"><h2>Offene Entwürfe (' . count($drafts) . ')</h2><p class="hint">Diese Änderungen sind noch nicht öffentlich.</p><ul class="plain">';
        foreach ($drafts as $d) {
            $href = $d['kind'] === 'item' ? a('p=edit&c=' . $d['coll'] . '&id=' . $d['ref']) : a('p=group&g=' . $d['ref']);
            echo '<li><a href="' . e($href) . '">' . e($d['label']) . '</a> <small>' . ($d['new'] ? 'neu · ' : '') . e(who_name($d['who'])) . ', ' . e(when_fmt($d['at'])) . '</small></li>';
        }
        echo '</ul><p><a class="btn small ghost" href="' . e(preview_url()) . '" target="_blank" rel="noopener">Vorschau ansehen ↗</a> <form method="post" action="' . a() . '" class="inline" data-confirm="Alle Entwürfe jetzt veröffentlichen?">' . csrf_field($user) . '<input type="hidden" name="action" value="publish_all"><button class="btn small">Alle veröffentlichen</button></form></p></section>';
    }

    // Aufgaben: Englisch
    echo '<section class="card"><h2>Englische Fassung <span class="score">' . $pct . ' % übersetzt</span></h2><div class="meter"><span style="width:' . $pct . '%"></span></div>';
    if ($tp['missing_by_area']) {
        echo '<details class="fold"><summary>Noch offen nach Bereich</summary><ul class="plain">';
        foreach (array_slice($tp['missing_by_area'], 0, 8, true) as $area => $n) {
            echo '<li>' . e($area) . ': <strong>' . $n . '</strong> Felder</li>';
        }
        echo '</ul></details>';
    }
    echo '<p class="hint">Unübersetzte Felder zeigen auf der englischen Seite den deutschen Text. Alle Übersetzungen pflegst du in der <a href="' . a('p=translate') . '">Übersetzungstabelle</a>. <a href="' . AR_BASE . '/en/" target="_blank" rel="noopener">Englische Seite ansehen ↗</a></p></section>';

    ob_start(); // rechte Spalte zwischenspeichern, Besuche wandern in die linke

    // Verbindungen
    require_once dirname(__DIR__) . '/lib/http.php';
    $integ = setting('integrations', true);
    $cal = sync_state('calendar');
    $yt = sync_state('youtube');
    $ms = json_arr(settings_rows()['_mail']['data'] ?? null);
    $conn = [
        ['Google Kalender', !empty($cal['ok']) && google_key('calendar') !== '', !empty($cal['at']) ? ($cal['ok'] ? ($cal['count'] ?? 0) . ' Termine · Abruf ' . date('d.m. H:i', (int)$cal['at']) . ' Uhr' : 'Fehler: ' . ($cal['error'] ?? '')) : 'noch nicht abgerufen', list_url('events')],
        ['YouTube-Kanal', !empty($yt['ok']) && google_key('youtube') !== '', !empty($yt['at']) ? ($yt['ok'] ? ($yt['count'] ?? 0) . ' Videos · Abruf ' . date('d.m. H:i', (int)$yt['at']) . ' Uhr' : 'Fehler: ' . ($yt['error'] ?? '')) : 'noch nicht abgerufen', list_url('videos')],
        ['Spotify', trim((string)(setting('media', true)['spotify_artist'] ?? '')) !== '', 'Künstlerprofil ' . (trim((string)(setting('media', true)['spotify_artist'] ?? '')) !== '' ? 'eingetragen' : 'fehlt'), a('p=group&g=media')],
        ['Google-Suche (Search Console)', !empty(sync_state('gsc')['ok']), !empty(sync_state('gsc')['at']) ? (!empty(sync_state('gsc')['ok']) ? 'Daten bis ' . date('d.m.', strtotime((string)(sync_state('gsc')['newest'] ?? 'now'))) . ' · Abruf ' . date('d.m. H:i', (int)sync_state('gsc')['at']) . ' Uhr' : 'Fehler: ' . mb_strimwidth((string)(sync_state('gsc')['error'] ?? ''), 0, 80, '…')) : (is_file(AR_ROOT . '/data/gsc-key.json') ? 'noch kein Abruf' : 'Schlüsseldatei fehlt'), a('p=gsc')],
        ['Mailversand', !empty($ms['ok']), !empty($ms['at']) ? ($ms['ok'] ? 'Letzter Versand ok · ' : 'Letzter Versand fehlgeschlagen · ') . date('d.m. H:i', (int)$ms['at']) . ' Uhr' : 'noch kein Versand', a('p=check')],
    ];
    echo '<section class="card" id="verbindungen"><h2>Verbindungen</h2><ul class="plain conn">';
    foreach ($conn as [$name, $ok, $txt, $href]) {
        echo '<li><span class="dotc ' . ($ok ? 'ok' : 'warn') . '" aria-hidden="true"></span><a href="' . e($href) . '">' . e($name) . '</a><br><small>' . e($txt) . '</small></li>';
    }
    echo '</ul></section>';

    // Aktivität
    echo '<section class="card"><h2>Letzte Änderungen</h2>';
    if (!$act) {
        echo '<p class="hint">Noch keine Änderungen.</p>';
    } else {
        echo '<ul class="act">';
        foreach ($act as $x) {
            $t = e($x['text']);
            echo '<li><span class="act-w">' . e(who_name($x['who'])) . '</span> ' . ($x['link'] !== '' ? '<a href="' . e($x['link']) . '">' . $t . '</a>' : $t) . ' <small title="' . e(when_fmt($x['at'])) . '">' . e(rel_time($x['at'])) . '</small></li>';
        }
        echo '</ul>';
    }
    echo '<p class="hint"><a href="' . a('p=log') . '">Gesamtes Protokoll</a></p></section>';

    // Anmeldungen und Sicherheit
    echo '<section class="card"><h2>Anmeldungen &amp; Sicherheit</h2>';
    $logins = dash_logins();
    echo '<table class="mini"><thead><tr><th>Konto</th><th>Letzte Anmeldung</th><th>Passwort</th></tr></thead><tbody>';
    foreach ($logins as $l) {
        if (!$isOwner && $l['email'] !== $user['email']) {
            continue;
        }
        echo '<tr><td>' . e($l['name']) . ($l['role'] === 'owner' ? ' <small>(Inhaber)</small>' : '') . '</td><td>' . ($l['at'] ? e(rel_time($l['at'])) . '<br><small>' . e($l['device'] ?: 'Gerät unbekannt') . '</small>' : 'noch nie') . '</td><td>' . ($l['pw'] ? '<span class="pill ok">ja</span>' : '<span class="pill">nein</span>') . '</td></tr>';
    }
    echo '</tbody></table>';
    if ($isOwner) {
        $fails = dash_count_audit(['login_failed', 'login_failed_pw']);
        $locks = dash_count_audit(['login_locked']);
        echo '<p class="secstats"><span>Fehlversuche (7 Tage): <strong>' . $fails . '</strong></span><span>Sperren (7 Tage): <strong>' . $locks . '</strong></span><span>Aktive Geräte: <strong>' . dash_active_devices() . '</strong></span></p>';
    }
    echo '<p class="hint"><a href="' . a('p=sessions') . '">Geräte verwalten</a>' . ($isOwner ? ' · <a href="' . a('p=users') . '">Zugänge</a>' : '') . '</p></section>';

    // Besuche (links)
    ob_start();
    $max = max(1, max($st['days']));
    echo '<section class="card" id="besuche"><h2>Besuche <span class="score">letzte 30 Tage</span></h2><div class="stats"><div><strong>' . $st['today'] . '</strong><small>heute</small></div><div><strong>' . $thisWeek . '</strong><small>7 Tage</small></div><div><strong>' . $st['total'] . '</strong><small>30 Tage</small></div><div><strong>' . $st['hits'] . '</strong><small>Aufrufe (30 Tage)</small></div></div><div class="bars" role="img" aria-label="Besuche pro Tag">';
    foreach ($st['days'] as $day => $n) {
        echo '<span title="' . e(date('d.m.', strtotime($day))) . ': ' . $n . '" style="height:' . max(2, (int)round($n / $max * 100)) . '%"></span>';
    }
    echo '</div>';
    $tot = max(1, $st['dev']['m'] + $st['dev']['t'] + $st['dev']['d']);
    $enN = 0;
    $allN = 0;
    foreach ($st['pages'] as $pg => $n) {
        $allN += $n;
        if (str_ends_with($pg, '-en')) {
            $enN += $n;
        }
    }
    echo '<div class="cols"><div><h3>Geräte &amp; Sprache</h3><p>Handy ' . (int)round($st['dev']['m'] / $tot * 100) . ' % · Tablet ' . (int)round($st['dev']['t'] / $tot * 100) . ' % · Rechner ' . (int)round($st['dev']['d'] / $tot * 100) . ' %<br>Deutsch ' . ($allN ? (int)round(($allN - $enN) / $allN * 100) : 0) . ' % · Englisch ' . ($allN ? (int)round($enN / $allN * 100) : 0) . ' %</p>';
    $label = ['home' => 'Startseite', 'home-en' => 'Startseite (Englisch)', 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz', 'impressum-en' => 'Imprint', 'datenschutz-en' => 'Privacy'];
    echo '<h3>Seiten</h3><ul class="plain">';
    foreach (array_slice($st['pages'], 0, 5, true) as $pg => $n) {
        echo '<li>' . e($label[$pg] ?? $pg) . ': ' . $n . '</li>';
    }
    echo '</ul></div><div><h3>Woher kommen Besucher?</h3>';
    echo $st['refs'] ? '<ul class="plain">' : '<p class="hint">Noch keine Verweise.</p>';
    foreach ($st['refs'] as $r => $n) {
        echo '<li>' . e($r) . ': ' . $n . '</li>';
    }
    echo $st['refs'] ? '</ul>' : '';
    echo '</div></div><p class="hint">Ein Gerät zählt höchstens einmal pro Stunde als Besuch. Gespeichert werden nur Stunde, Seite, Gerätetyp und verweisende Domain – ohne Cookies und ohne IP-Adresse. Bots und „Do Not Track“ werden nicht gezählt. <a href="' . a('p=stats') . '">Alle Auswertungen →</a></p></section>';

    $besuche = ob_get_clean();
    $rechts = ob_get_clean();
    echo $besuche . '</div><div class="dash-col">' . $rechts . '</div></div>';

    // 5. Technik (eingeklappt)
    $tech = dash_tech();
    echo '<details class="card tech"><summary><strong>Technik</strong> <span class="score">PHP, Speicher, HTTPS</span></summary><dl class="kv">';
    echo '<div><dt>PHP-Version</dt><dd>' . e($tech['php']) . '</dd></div><div><dt>Datenbank</dt><dd>' . e($tech['db']) . '</dd></div>';
    echo '<div><dt>Einträge</dt><dd>' . $tech['items'] . ' (Papierkorb: ' . $tech['trash'] . ')</dd></div>';
    echo '<div><dt>Bilder (uploads/)</dt><dd>' . kb($tech['uploads']) . '</dd></div>';
    echo '<div><dt>Sicherungen</dt><dd>' . $tech['backup_n'] . ' Dateien, ' . kb($tech['backups']) . '</dd></div>';
    echo '<div><dt>HTTPS-Schutz</dt><dd id="ssl-val" data-url="' . e(a('p=ssl_json')) . '">wird geprüft …</dd></div>';
    echo '</dl><p class="hint"><a href="' . a('p=check') . '">Zum Systemcheck</a></p></details>';
    layout_end();
}

// ---------- Mediathek ----------
function view_media(array $user): void
{
    layout_start($user, 'Mediathek', 'media', true);
    $list = media_list();
    $use = media_usage();
    $fmap = image_focus_map(true);
    $nImg = count(array_filter($list, fn($m) => $m['kind'] === 'image'));
    $nPdf = count($list) - $nImg;
    $nUnused = count(array_filter($list, fn($m) => !isset($use[$m['name']])));
    $max = (int)cfg('max_upload_mb', 8);
    echo '<p class="lead">Alle hochgeladenen Bilder und PDFs. Dateien lassen sich umbenennen (die Verweise auf der ganzen Seite werden automatisch angepasst), ersetzen und – wenn sie nirgends verwendet werden – löschen. Bilder wählst du in jedem Bildfeld über „Aus Mediathek wählen“ erneut aus, PDFs in den PDF-Feldern.</p>';
    echo '<form method="post" action="' . a() . '" enctype="multipart/form-data" class="form" style="margin-bottom:22px">' . csrf_field($user) . '<input type="hidden" name="action" value="media_upload"><div class="field"><label for="mf">Dateien hochladen</label><input type="file" id="mf" name="files[]" accept="image/jpeg,image/png,image/webp,image/avif,.avif,application/pdf" multiple><small class="hint">Bilder (JPG, PNG, WebP, AVIF) und PDFs, je höchstens ' . $max . ' MB. Der Dateiname bleibt erhalten (kleingeschrieben, ohne Sonderzeichen). Bilder werden automatisch als WebP gespeichert und auf höchstens ' . IMG_MAX_EDGE . ' px verkleinert.</small></div><button class="btn">Hochladen</button></form>';
    [$vn, $vb] = variants_stats();
    echo '<p class="hint mvar">Automatische Bildgrößen: ' . ($vn ? $vn . ' Dateien · ' . kb($vb) : 'noch keine') . '. Für Kacheln und Featured legt die Seite passende Größen selbst an und lädt auf jedem Gerät nur die nötige.' . ($vn && $user['role'] === 'owner' ? ' <form method="post" action="' . a() . '" class="inline" data-confirm="Alle automatisch erzeugten Bildgrößen löschen? Sie werden beim nächsten Aufruf der Seite neu angelegt.">' . csrf_field($user) . '<input type="hidden" name="action" value="variants_clear"><button class="link">Zwischenspeicher leeren</button></form>' : '') . '</p>';
    if ($nImg && $user['role'] === 'owner') {
        echo '<div class="card wide" style="display:flex;flex-wrap:wrap;gap:12px 20px;align-items:center;justify-content:space-between"><span><strong>' . count($list) . ' Dateien · ' . kb(array_sum(array_column($list, 'size'))) . '</strong></span><form method="post" action="' . a() . '" class="inline" data-confirm="Alle vorhandenen Bilder neu komprimieren? Es werden nur Bilder ersetzt, die dadurch kleiner werden. Das kann nicht rückgängig gemacht werden.">' . csrf_field($user) . '<input type="hidden" name="action" value="media_optimize"><button class="btn small ghost">Vorhandene Bilder neu komprimieren</button></form></div>';
    }
    if (!$list) {
        echo '<p class="empty">Noch keine Dateien.</p>';
        layout_end();
        return;
    }
    echo '<div class="toolbar mbar" id="mbar"><div class="chips" role="group" aria-label="Filtern"><button type="button" class="chip on" data-f="all">Alle <span>' . count($list) . '</span></button><button type="button" class="chip" data-f="image">Bilder <span>' . $nImg . '</span></button><button type="button" class="chip" data-f="pdf">PDFs <span>' . $nPdf . '</span></button><button type="button" class="chip" data-f="unused">Ungenutzt <span>' . $nUnused . '</span></button></div>';
    echo '<input type="search" id="mq" placeholder="Dateiname suchen …" aria-label="Dateien durchsuchen"><label class="msort"><span class="sr">Sortierung</span><select id="msort" aria-label="Sortierung"><option value="new">Neueste zuerst</option><option value="old">Älteste zuerst</option><option value="az">Name A–Z</option><option value="size">Größte zuerst</option></select></label></div>';
    echo '<form method="post" action="' . a() . '" id="mbulk" class="bulk" hidden>' . csrf_field($user) . '<input type="hidden" name="action" value="media_bulk_delete"><span class="bulk-n" id="mbulkn"></span><button type="button" class="btn small ghost" id="msel-unused">Alle ungenutzten wählen</button><button class="btn small danger-o" data-confirm="Die ausgewählten Dateien endgültig löschen?">Ausgewählte löschen</button></form>';
    echo '<p class="empty" id="mnone" hidden>Keine Datei passt zum Filter.</p><div class="mlib" id="mlib">';
    foreach ($list as $m) {
        $u = $use[$m['name']] ?? [];
        $pdf = $m['kind'] === 'pdf';
        $base = (string)preg_replace('~\.[a-z]+$~', '', $m['name']);
        $ext = (string)pathinfo($m['name'], PATHINFO_EXTENSION);
        echo '<figure class="mcard" data-kind="' . $m['kind'] . '" data-name="' . e($m['name']) . '" data-size="' . $m['size'] . '" data-time="' . $m['time'] . '" data-used="' . ($u ? '1' : '0') . '">';
        echo '<input type="checkbox" class="msel" name="names[]" value="' . e($m['name']) . '" form="mbulk" aria-label="' . e($m['name']) . ' auswählen"' . ($u ? ' disabled title="Wird verwendet"' : '') . '>';
        echo '<a class="mthumb" href="' . e($m['url']) . '" target="_blank" rel="noopener" title="Datei öffnen">' . ($pdf ? '<span class="mpdf">' . aicon('doc', 34) . '<b>PDF</b></span>' : '<img src="' . e($m['url']) . '" alt="" loading="lazy"' . (isset($fmap[$m['name']]) ? ' style="object-position:' . e(focus_pos($fmap[$m['name']])) . '"' : '') . '>') . '</a>';
        echo '<figcaption><form method="post" action="' . a() . '" class="mren">' . csrf_field($user) . '<input type="hidden" name="action" value="media_rename"><input type="hidden" name="name" value="' . e($m['name']) . '"><span class="mname"><input type="text" name="newname" value="' . e($base) . '" maxlength="60" aria-label="Dateiname von ' . e($m['name']) . '"><em>.' . e($ext) . '</em></span><button class="btn small ghost" title="Name speichern; Verweise werden angepasst">Umbenennen</button></form>';
        echo '<small>' . ($pdf ? 'PDF' : $m['w'] . ' × ' . $m['h'] . ' px') . ' · ' . kb($m['size']) . ' · ' . e(date('d.m.Y', $m['time'])) . '</small>';
        if ($u) {
            $links = array_map(fn($x) => '<a href="' . e($x['url']) . '">' . e($x['label']) . '</a>', array_slice($u, 0, 3));
            echo '<small class="used">Verwendet in: ' . implode('; ', $links) . (count($u) > 3 ? ' … (+' . (count($u) - 3) . ')' : '') . '</small>';
        } else {
            echo '<small class="unused">nicht verwendet</small>';
        }
        echo '<div class="mact">' . ($pdf ? '' : '<button type="button" class="btn small ghost mfocus" data-name="' . e($m['name']) . '" data-src="' . e($m['url']) . '" data-focus="' . e($fmap[$m['name']] ?? '') . '" title="Wichtigsten Bildpunkt festlegen: bleibt beim Zuschneiden sichtbar">Fokus' . (isset($fmap[$m['name']]) ? ' ●' : '') . '</button>') . '<form method="post" action="' . a() . '" enctype="multipart/form-data" class="mrep" data-pdf="' . ($pdf ? '1' : '0') . '">' . csrf_field($user) . '<input type="hidden" name="action" value="media_replace"><input type="hidden" name="name" value="' . e($m['name']) . '"><label class="btn small ghost">Ersetzen<input type="file" name="file" accept="' . ($pdf ? 'application/pdf' : 'image/jpeg,image/png,image/webp,image/avif,.avif') . '" hidden></label></form>';
        if (!$u) {
            echo '<form method="post" action="' . a() . '" class="inline" data-confirm="Datei endgültig löschen?">' . csrf_field($user) . '<input type="hidden" name="action" value="media_delete"><input type="hidden" name="name" value="' . e($m['name']) . '"><button class="btn small danger-o">Löschen</button></form>';
        }
        echo '</div></figcaption></figure>';
    }
    echo '</div>';
    echo '<dialog id="fdlg" class="fdlg" aria-labelledby="fdlg-t"><form method="post" action="' . a() . '" id="fdlg-f">' . csrf_field($user) . '<input type="hidden" name="action" value="media_focus"><input type="hidden" name="name" id="fdlg-name"><input type="hidden" name="focus" id="fdlg-focus">'
        . '<h2 id="fdlg-t">Fokus-Punkt festlegen</h2><p class="hint">Auf den wichtigsten Punkt des Bildes klicken, meist das Gesicht. Beim Zuschneiden auf der Seite (Hero, Bildbänder, Kacheln) bleibt dieser Punkt sichtbar. Gilt überall, wo das Bild nicht in der Seite selbst anders eingestellt wurde.</p>'
        . '<div class="fd-body"><div class="fd-pick" id="fdlg-pick"><img id="fdlg-img" alt="" ><span class="fdot" id="fdlg-dot" aria-hidden="true"></span></div>'
        . '<div class="fd-prev"><div class="fd-p"><span>Breites Band</span><div class="fd-c" style="width:340px;aspect-ratio:16/5"><img alt="" data-prev></div></div><div class="fd-p"><span>Hochformat</span><div class="fd-c" style="width:110px;aspect-ratio:3/4"><img alt="" data-prev></div></div><div class="fd-p"><span>Quadrat</span><div class="fd-c" style="width:130px;aspect-ratio:1/1"><img alt="" data-prev></div></div></div></div>'
        . '<div class="actions"><button class="btn">Speichern</button> <button type="button" class="btn ghost" id="fdlg-reset">Zurücksetzen (Mitte)</button> <button type="button" class="btn ghost" id="fdlg-close">Abbrechen</button></div></form></dialog>';
    layout_end();
}

// ---------- Geräte ----------
function view_sessions(array $user): void
{
    layout_start($user, 'Geräte & Anmeldungen', 'sessions');
    $me = current_token_hash();
    $sql = 'SELECT s.*, u.email, u.name FROM ar_sessions s JOIN ar_users u ON u.id = s.user_id ' . ($user['role'] === 'owner' ? '' : 'WHERE s.user_id = ' . (int)$user['user_id'] . ' ') . 'ORDER BY s.last_seen DESC';
    $rows = q($sql)->fetchAll();
    echo '<p class="lead">Geräte, auf denen die Verwaltung angemeldet ist. Melde unbekannte oder nicht mehr genutzte Geräte ab.</p><ul class="rows">';
    foreach ($rows as $r) {
        $isMe = hash_equals((string)$r['token_hash'], $me);
        echo '<li class="row"><span class="r-main"><strong>' . e($r['ua_text'] ?: 'Unbekanntes Gerät') . ($isMe ? ' <span class="pill ok">dieses Gerät</span>' : '') . '</strong><small>' . e($r['name'] ?: $r['email']) . ' · angemeldet ' . e(when_fmt((int)$r['created_at'])) . ' · zuletzt aktiv ' . e(when_fmt((int)$r['last_seen'])) . '</small></span>';
        if (!$isMe) {
            echo '<span class="r-act"><form method="post" action="' . a() . '" class="inline">' . csrf_field($user) . '<input type="hidden" name="action" value="session_revoke"><input type="hidden" name="h" value="' . e($r['token_hash']) . '"><button class="btn small danger-o">Abmelden</button></form></span>';
        }
        echo '</li>';
    }
    echo '</ul><form method="post" action="' . a() . '" class="inline" data-confirm="Alle anderen Geräte abmelden?">' . csrf_field($user) . '<input type="hidden" name="action" value="sessions_revoke_others"><button class="btn">Alle anderen Geräte abmelden</button></form>';
    layout_end();
}

// ---------- Mein Konto ----------
function view_account(array $user, array $errors = []): void
{
    layout_start($user, 'Mein Konto', 'account');
    form_errors($errors);
    $hasPw = (bool)q('SELECT pw_hash FROM ar_users WHERE id = ?', [(int)$user['user_id']])->fetchColumn();
    if (!$hasPw && cfg('require_password', true)) {
        echo '<div class="flash err" role="alert"><strong>Bitte lege jetzt ein Passwort fest.</strong> Die Anmeldung besteht aus E-Mail-Code und Passwort. Erst danach ist die Verwaltung freigeschaltet.</div>';
    }
    echo '<form method="post" action="' . a() . '" class="form"><input type="hidden" name="action" value="account_save">' . csrf_field($user);
    echo '<div class="field"><label for="an">Name</label><input id="an" name="name" maxlength="120" value="' . e($user['name']) . '"></div><div class="field"><label>E-Mail-Adresse</label><div>' . e($user['email']) . '</div></div>';
    echo '<h2 class="fs">Passwort</h2><p class="hint">Mit Passwort braucht die Anmeldung zusätzlich zum E-Mail-Code dein Passwort. Das schützt auch dann, wenn jemand Zugriff auf dein Postfach hat. Mindestens 12 Zeichen.</p>';
    if ($hasPw) {
        echo '<div class="field"><label for="cp">Aktuelles Passwort</label><input id="cp" type="password" name="current_pw" autocomplete="current-password"></div>';
    }
    echo '<div class="field"><label for="np">' . ($hasPw ? 'Neues Passwort' : 'Passwort festlegen') . '</label><input id="np" type="password" name="new_pw" minlength="12" autocomplete="new-password" data-strength="1"></div><div class="field"><label for="np2">Passwort wiederholen</label><input id="np2" type="password" name="new_pw2" autocomplete="new-password"></div>';
    if ($hasPw && !cfg('require_password', true)) {
        echo '<div class="field check"><label><input type="checkbox" name="remove_pw" value="1"> Passwort wieder entfernen (nur E-Mail-Code)</label></div>';
    }
    echo '<div class="actions"><button class="btn">Speichern</button></div></form>';
    layout_end();
}

// ---------- Sicherung ----------
function view_backup(array $user): void
{
    if ($user['role'] !== 'owner') {
        fatal('Nur der Inhaber darf Sicherungen verwalten.', 403);
    }
    layout_start($user, 'Sicherung', 'backup');
    $last = backup_last();
    $list = backup_list();
    echo '<p class="lead">Sichert alle Texte, Listen, Einstellungen und Entwürfe (ohne Bilder und Zugangsdaten). Eine automatische Sicherung entsteht bei Anmeldungen alle 7 Tage, die neuesten 15 automatischen und 15 manuellen bleiben erhalten. Letzte Sicherung: <strong>' . ($last ? e(when_fmt($last)) : 'noch keine') . '</strong>.</p>';
    echo '<div class="actions"><form method="post" action="' . a() . '" class="inline">' . csrf_field($user) . '<input type="hidden" name="action" value="backup_now"><button class="btn">Jetzt sichern</button></form> <form method="post" action="' . a() . '" class="inline">' . csrf_field($user) . '<input type="hidden" name="action" value="export"><button class="btn ghost">Aktuellen Stand herunterladen</button></form></div>';
    echo '<h2 class="fs">Gespeicherte Sicherungen (' . count($list) . ')</h2>';
    if (!$list) {
        echo '<p class="empty">Noch keine Sicherung vorhanden.</p>';
    } else {
        echo '<ul class="rows">';
        foreach ($list as $f) {
            $hid = '<input type="hidden" name="file" value="' . e($f['file']) . '">' . csrf_field($user);
            echo '<li class="row"><span class="r-main"><strong>' . e(when_fmt($f['time'])) . '</strong><small>' . e($f['label']) . ' · ' . kb($f['size']) . '</small></span><span class="r-act">';
            echo '<form method="post" action="' . a() . '" class="inline"><input type="hidden" name="action" value="backup_download">' . $hid . '<button class="btn small ghost">Herunterladen</button></form>';
            echo '<form method="post" action="' . a() . '" class="inline" data-confirm="Alle jetzigen Inhalte durch diese Sicherung ersetzen? Der aktuelle Stand wird vorher als Sicherung gespeichert."><input type="hidden" name="action" value="backup_restore"><input type="hidden" name="confirm" value="1">' . $hid . '<button class="btn small">Wiederherstellen</button></form>';
            echo '<form method="post" action="' . a() . '" class="inline" data-confirm="Diese Sicherung endgültig löschen?"><input type="hidden" name="action" value="backup_delete">' . $hid . '<button class="btn small danger-o">Löschen</button></form>';
            echo '</span></li>';
        }
        echo '</ul>';
    }
    echo '<p class="hint">Die Sicherungen liegen auf demselben Server wie die Seite. Lade gelegentlich eine Sicherung herunter und bewahre sie an einem anderen Ort auf. Bilder (Ordner uploads/) sind nicht enthalten und werden per FTP gesichert.</p>';
    echo '<h2 class="fs">Aus Datei wiederherstellen</h2><form method="post" action="' . a() . '" enctype="multipart/form-data" class="form" data-confirm="Alle jetzigen Inhalte werden durch die Sicherung ersetzt. Fortfahren?">' . csrf_field($user) . '<input type="hidden" name="action" value="import_backup"><div class="field"><label for="bf">Sicherungsdatei (.json)</label><input type="file" id="bf" name="backup" accept="application/json,.json" required><small class="hint">Ersetzt alle Inhalte und Einstellungen. Der aktuelle Stand wird vorher als Sicherung gespeichert. Bilder werden nicht verändert.</small></div><div class="field check"><label><input type="checkbox" name="confirm" value="1" required> Ich weiß, dass dabei alle jetzigen Inhalte ersetzt werden.</label></div><button class="btn danger">Wiederherstellen</button></form>';
    $key = cron_key();
    echo '<h2 class="fs">Zeitplan per Cronjob (empfohlen)</h2><p class="hint">Holt Termine und Videos regelmäßig, auch wenn niemand die Seite besucht, und legt wöchentlich eine Sicherung an. Ionos-Kundencenter → Hosting → Cronjobs. Befehl, einmal pro Stunde:</p><p><code>php ' . e(AR_ROOT) . '/cron.php</code></p><p class="hint">Oder als Web-Adresse für einen externen Zeitplaner:</p><p><code>' . e(abs_url('/cron.php?key=' . $key)) . '</code></p><p class="hint">Getrennte Zeitpläne: Mit dem Zusatz <code>&amp;task=basis</code> laufen nur Termine, Videos und Sicherung (zum Beispiel täglich). Mit <code>&amp;task=suche</code> läuft nur der Abruf der Google-Suchdaten (zum Beispiel zweimal pro Woche, montags und donnerstags). Ohne Zusatz läuft alles.</p>';
    layout_end();
}
