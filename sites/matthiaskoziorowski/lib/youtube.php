<?php
declare(strict_types=1);

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/render.php';

/**
 * Videos aus dem YouTube-Kanal: Abruf aller Uploads über die YouTube Data API (nur Lesen), Zwischenspeicher in der
 * Sammlung „videos“. Die Vorschaubilder werden einmal auf den eigenen Server geladen und als WebP gespeichert,
 * damit Besucher vor der Einwilligung keine Verbindung zu YouTube aufbauen.
 */

/** Abruf der Videos. Liefert ['ok' => bool, 'count' => int, 'error' => string, 'new' => int]. */
function youtube_sync(bool $force = false): array
{
    $channel = trim((string)(setting('integrations')['channel_id'] ?? ''));
    $key = google_key('youtube');
    if ($channel === '' || $key === '') {
        $r = ['ok' => false, 'count' => 0, 'error' => $channel === '' ? 'Kanal-ID fehlt' : 'API-Schlüssel fehlt (config.php)', 'at' => time()];
        sync_state_set('youtube', $r);
        return $r;
    }
    if (!$force && !sync_due('youtube')) {
        return sync_state('youtube') + ['ok' => true, 'count' => 0, 'error' => ''];
    }
    $lock = @fopen(AR_ROOT . '/data/youtube.lock', 'c');
    if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
        return ['ok' => true, 'count' => 0, 'error' => ''];
    }
    $fail = function (string $err) use ($lock): array {
        error_log('YouTube: ' . $err);
        $r = ['ok' => false, 'count' => (int)(sync_state('youtube')['count'] ?? 0), 'error' => $err, 'at' => time()];
        sync_state_set('youtube', $r);
        if ($lock) {
            flock($lock, LOCK_UN);
        }
        return $r;
    };
    // Die Liste „Uploads“ des Kanals
    [$j, $e] = http_get_json('https://www.googleapis.com/youtube/v3/channels?part=contentDetails&id=' . rawurlencode($channel) . '&fields=items(contentDetails(relatedPlaylists(uploads)))&key=' . rawurlencode($key));
    if ($j === null) {
        return $fail($e);
    }
    $uploads = (string)($j['items'][0]['contentDetails']['relatedPlaylists']['uploads'] ?? '');
    if ($uploads === '') {
        return $fail('Kanal nicht gefunden (Kanal-ID prüfen)');
    }
    $videos = [];
    $token = '';
    for ($page = 0; $page < 10; $page++) {
        $url = 'https://www.googleapis.com/youtube/v3/playlistItems?part=snippet,status&maxResults=50&playlistId=' . rawurlencode($uploads)
            . '&fields=' . rawurlencode('nextPageToken,items(snippet(title,publishedAt,resourceId(videoId),thumbnails(medium(url),high(url),maxres(url))),status(privacyStatus))')
            . ($token !== '' ? '&pageToken=' . rawurlencode($token) : '') . '&key=' . rawurlencode($key);
        [$j, $e] = http_get_json($url);
        if ($j === null) {
            return $fail($e);
        }
        foreach ($j['items'] ?? [] as $it) {
            $id = (string)($it['snippet']['resourceId']['videoId'] ?? '');
            $title = trim((string)($it['snippet']['title'] ?? ''));
            if (!preg_match('~^[A-Za-z0-9_-]{6,20}$~', $id) || ($it['status']['privacyStatus'] ?? 'public') !== 'public' || in_array($title, ['Private video', 'Deleted video'], true)) {
                continue;
            }
            $th = $it['snippet']['thumbnails'] ?? [];
            $videos[$id] = ['title' => $title, 'yt_id' => $id, 'yt_date' => substr((string)($it['snippet']['publishedAt'] ?? ''), 0, 10), 'thumb_url' => (string)($th['maxres']['url'] ?? $th['high']['url'] ?? $th['medium']['url'] ?? '')];
        }
        $token = (string)($j['nextPageToken'] ?? '');
        if ($token === '') {
            break;
        }
    }
    // Länge der Videos (für die Suchmaschinen-Auszeichnung), 50 pro Abfrage; schlägt das fehl, bleiben vorhandene Werte erhalten
    foreach (array_chunk(array_keys($videos), 50) as $chunk) {
        [$jd] = http_get_json('https://www.googleapis.com/youtube/v3/videos?part=contentDetails&id=' . rawurlencode(implode(',', $chunk)) . '&fields=' . rawurlencode('items(id,contentDetails(duration))') . '&key=' . rawurlencode($key));
        foreach (($jd['items'] ?? []) as $vi) {
            $d = (string)($vi['contentDetails']['duration'] ?? '');
            if (isset($videos[$vi['id'] ?? '']) && preg_match('~^PT(\d+H)?(\d+M)?(\d+S)?$~', $d)) {
                $videos[$vi['id']]['duration'] = $d;
            }
        }
    }
    $new = youtube_store($videos);
    $r = ['ok' => true, 'count' => count($videos), 'error' => '', 'at' => time(), 'new' => $new];
    sync_state_set('youtube', $r);
    if ($new > 0) {
        reset_content_cache();
        clear_page_cache();
    }
    if ($lock) {
        flock($lock, LOCK_UN);
    }
    return $r;
}

/** Dateiname der lokalen Vorschau eines Videos. */
function youtube_thumb_name(string $ytId): string
{
    return 'yt-' . substr(md5($ytId), 0, 12) . '.webp';
}

/** Lädt die Vorschau (16:9) einmal herunter und speichert sie verkleinert als WebP. Liefert den Dateinamen oder ''. */
function youtube_thumb(string $ytId, string $url): string
{
    $name = youtube_thumb_name($ytId);
    $path = AR_ROOT . '/uploads/' . $name;
    if (is_file($path)) {
        // Vorschau aus der früheren kleinen Fassung (640 px) in der großen Fassung ersetzen, sobald YouTube sie liefert
        $gi = str_contains($url, 'maxres') ? @getimagesize($path) : false;
        if (!$gi || $gi[0] >= 1000) {
            return $name;
        }
    }
    if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
        return '';
    }
    // 16:9 ohne schwarze Balken: erst die große, dann die mittlere Fassung
    foreach (array_filter([$url, 'https://i.ytimg.com/vi/' . $ytId . '/mqdefault.jpg']) as $u) {
        if (!preg_match('~^https://i\.ytimg\.com/~', $u)) {
            continue;
        }
        $raw = http_get_file($u);
        $im = $raw !== null ? @imagecreatefromstring($raw) : false;
        if (!$im) {
            continue;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        // hqdefault (4:3 mit Balken) auf 16:9 zuschneiden
        if ($h > 0 && $w / $h < 1.7) {
            $nh = (int)round($w * 9 / 16);
            $im = imagecrop($im, ['x' => 0, 'y' => (int)(($h - $nh) / 2), 'width' => $w, 'height' => $nh]) ?: $im;
            $h = imagesy($im);
        }
        if ($w > 1280) {
            $im = img_downscale($im, 1280, (int)round($h * 1280 / $w)) ?: $im;
        }
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0755, true);
        }
        $tmp = $path . '.tmp';
        if (@imagewebp($im, $tmp, 80) && @rename($tmp, $path)) {
            @chmod($path, 0644);
            return $name;
        }
        @unlink($tmp);
    }
    return '';
}

/** Schreibt die Videos in die Sammlung. Neue stehen oben; Ausgeblendetes und der eigene Seitentitel bleiben erhalten. */
function youtube_store(array $videos): int
{
    $def = schema()['collections']['videos'];
    $changed = 0;
    $existing = [];
    $minSort = 0;
    foreach (q("SELECT id, data, sort FROM ar_items WHERE coll = 'videos'")->fetchAll() as $r) {
        $d = json_arr($r['data']) ?? [];
        $existing[(string)($d['yt_id'] ?? '')] = ['id' => (int)$r['id'], 'data' => $d];
        $minSort = min($minSort, (int)$r['sort']);
    }
    $now = time();
    $order = array_keys($videos); // YouTube liefert die neuesten zuerst
    $newCount = 0;
    foreach ($videos as $id => $v) {
        $thumb = youtube_thumb($id, (string)$v['thumb_url']);
        $row = ['title' => $v['title'], 'yt_id' => $id, 'yt_date' => $v['yt_date'], 'thumb' => $thumb];
        if (!empty($v['duration'])) {
            $row['duration'] = $v['duration'];
        }
        if (isset($existing[$id])) {
            $d = $existing[$id]['data'];
            if ($row['thumb'] === '') {
                $row['thumb'] = (string)($d['thumb'] ?? '');
            }
            $new = array_merge($d, $row);
            if ($new !== $d) {
                q('UPDATE ar_items SET data = ?, updated_at = ?, updated_by = ?, deleted_at = NULL WHERE id = ?', [enc($new), $now, 'youtube', $existing[$id]['id']]);
                $changed++;
            }
            unset($existing[$id]);
        } else {
            $newCount++;
            $pos = array_search($id, $order, true);
            $data = array_merge(field_defaults($def['fields']), $row, ['published' => true]);
            q('INSERT INTO ar_items (coll, data, sort, created_at, updated_at, updated_by) VALUES (?,?,?,?,?,?)', ['videos', enc($data), $minSort - count($order) + (int)$pos, $now, $now, 'youtube']);
            $changed++;
        }
    }
    foreach ($existing as $gone) {
        q('DELETE FROM ar_items WHERE id = ?', [$gone['id']]);
        $changed++;
    }
    return $changed;
}

/** Vor dem Ausliefern der Media-Seite: Videos bei Bedarf aktualisieren. */
function youtube_maybe_sync(): void
{
    if (defined('AR_PREVIEW') || !sync_stale('youtube')) {
        return;
    }
    if (trim((string)(setting('integrations')['channel_id'] ?? '')) === '' || google_key('youtube') === '') {
        return;
    }
    youtube_sync();
}

/** Videos für die Seite: sichtbare, mit Titel für die Seite. */
function videos_shown(): array
{
    $out = [];
    foreach (items_shown('videos') as $v) {
        if (!preg_match('~^[A-Za-z0-9_-]{6,20}$~', (string)$v['yt_id'])) {
            continue;
        }
        $v['_title'] = trim((string)($v['title_site'] ?? '')) !== '' ? trim((string)$v['title_site']) : trim((string)$v['title']);
        $out[] = $v;
    }
    return $out;
}

/** Kleine Vorschau (240 px breit) für die Videoliste: spart pro Video rund 20 KB. Liefert die Adresse oder die der großen Vorschau. */
function youtube_thumb_small(string $thumbName): string
{
    $big = upload_url($thumbName);
    if ($thumbName === '' || !preg_match('~^([a-z0-9_-]+)\.webp$~', $thumbName, $m)) {
        return $big;
    }
    require_once __DIR__ . '/imgvar.php';
    $vname = $m[1] . '.s240.webp';
    $vpath = imgvar_dir() . '/' . $vname;
    if (!is_file($vpath)) {
        $src = AR_ROOT . '/uploads/' . $thumbName;
        if (!is_file($src) || !function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
            return $big;
        }
        if (!is_dir(imgvar_dir())) {
            @mkdir(imgvar_dir(), 0755, true);
        }
        $im = @imagecreatefromwebp($src);
        if (!$im) {
            return $big;
        }
        $small = imagescale($im, 240, -1, IMG_BICUBIC);
        if (!$small || !@imagewebp($small, $vpath, 72)) {
            return $big;
        }
    }
    return AR_BASE . '/uploads/v/' . $vname . '?v=' . (int)@filemtime($vpath);
}
