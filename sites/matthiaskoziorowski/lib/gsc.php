<?php
declare(strict_types=1);

/**
 * Google Search Console: Abruf der Suchdaten (Klicks, Impressionen, Suchbegriffe, Seiten, Länder, Geräte) über ein Dienstkonto.
 * Der JSON-Schlüssel des Dienstkontos liegt als data/gsc-key.json auf dem Server (nie im Repository, von außen gesperrt).
 * Die Daten bleiben bei uns gespeichert (data/gsc/JJJJ-MM.json), auch wenn Google sie nach 16 Monaten löscht.
 */

require_once __DIR__ . '/http.php';

const GSC_SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';
const GSC_BACKFILL_DAYS = 480;

function gsc_dir(): string
{
    return AR_ROOT . '/data/gsc';
}

function gsc_key_file(): string
{
    $f = trim((string)cfg('gsc_key_file', ''));
    return $f !== '' ? $f : AR_ROOT . '/data/gsc-key.json';
}

/** Adresse der Property in der Search Console, z. B. https://www.matthiaskoziorowski.de/ oder sc-domain:matthiaskoziorowski.de */
function gsc_site(): string
{
    $s = trim((string)cfg('gsc_site', ''));
    return $s !== '' ? $s : rtrim((string)cfg('site_url', ''), '/') . '/';
}

function gsc_configured(): bool
{
    return is_file(gsc_key_file());
}

/** @return array{0: ?array, 1: string} Schlüsseldaten oder Fehlertext */
function gsc_key(): array
{
    $raw = @file_get_contents(gsc_key_file());
    if ($raw === false) {
        return [null, 'Schlüsseldatei data/gsc-key.json fehlt'];
    }
    $k = json_decode($raw, true);
    if (!is_array($k) || empty($k['client_email']) || empty($k['private_key'])) {
        return [null, 'Schlüsseldatei ist ungültig (client_email oder private_key fehlt)'];
    }
    return [$k, ''];
}

function gsc_b64(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

/** HTTP-Anfrage mit JSON-Antwort. @return array{0: int, 1: ?array, 2: string} Status, Daten, Fehlertext (ohne Schlüssel) */
function gsc_http(string $method, string $url, ?string $body, array $headers, int $timeout = 40): array
{
    if (!function_exists('curl_init')) {
        return [0, null, 'PHP-Erweiterung cURL fehlt'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'matthiaskoziorowski.de/1.0', CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $out = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($out === false) {
        return [0, null, 'Keine Verbindung (' . mb_strimwidth($err, 0, 120, '…') . ')'];
    }
    $j = json_decode((string)$out, true);
    return [$code, is_array($j) ? $j : null, ''];
}

/** Zugriffstoken für das Dienstkonto (JWT mit RS256), eine Stunde gültig und zwischengespeichert. @return array{0: string, 1: string} Token, Fehler */
function gsc_token(): array
{
    $cache = AR_ROOT . '/data/gsc-token.json';
    $c = json_decode((string)@file_get_contents($cache), true);
    if (is_array($c) && !empty($c['token']) && (int)($c['exp'] ?? 0) > time() + 120) {
        return [(string)$c['token'], ''];
    }
    [$k, $err] = gsc_key();
    if (!$k) {
        return ['', $err];
    }
    if (!function_exists('openssl_sign')) {
        return ['', 'PHP-Erweiterung openssl fehlt'];
    }
    $uri = (string)($k['token_uri'] ?? 'https://oauth2.googleapis.com/token');
    $now = time();
    $in = gsc_b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . gsc_b64(json_encode([
        'iss' => $k['client_email'], 'scope' => GSC_SCOPE, 'aud' => $uri, 'iat' => $now, 'exp' => $now + 3000,
    ]));
    $sig = '';
    if (!@openssl_sign($in, $sig, (string)$k['private_key'], OPENSSL_ALGO_SHA256)) {
        return ['', 'Der private Schlüssel konnte nicht gelesen werden'];
    }
    [$code, $j, $e] = gsc_http('POST', $uri, http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $in . '.' . gsc_b64($sig)]), ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json']);
    if ($e !== '') {
        return ['', $e];
    }
    if ($code !== 200 || empty($j['access_token'])) {
        return ['', 'Anmeldung bei Google abgelehnt (' . $code . (isset($j['error']) ? ': ' . mb_strimwidth((string)$j['error'], 0, 60, '…') : '') . ')'];
    }
    @file_put_contents($cache, json_encode(['token' => $j['access_token'], 'exp' => $now + (int)($j['expires_in'] ?? 3500)]), LOCK_EX);
    @chmod($cache, 0600);
    return [(string)$j['access_token'], ''];
}

/**
 * Eine Abfrage der Search-Analytics-Schnittstelle mit allen Seiten (je 25.000 Zeilen).
 * @return array{0: ?array, 1: string} Zeilen [keys[], clicks, impressions, position] oder Fehler
 */
function gsc_rows(string $from, string $to, array $dims): array
{
    [$tok, $err] = gsc_token();
    if ($tok === '') {
        return [null, $err];
    }
    $base = rtrim((string)cfg('gsc_api_base', 'https://www.googleapis.com'), '/');
    $url = $base . '/webmasters/v3/sites/' . rawurlencode(gsc_site()) . '/searchAnalytics/query';
    $rows = [];
    for ($start = 0; $start < 200000; $start += 25000) {
        [$code, $j, $e] = gsc_http('POST', $url, json_encode(['startDate' => $from, 'endDate' => $to, 'dimensions' => $dims, 'rowLimit' => 25000, 'startRow' => $start, 'dataState' => 'final']),
            ['Authorization: Bearer ' . $tok, 'Content-Type: application/json', 'Accept: application/json']);
        if ($e !== '') {
            return [null, $e];
        }
        if ($code === 403) {
            return [null, 'Kein Zugriff: Ist das Dienstkonto in der Search Console eingetragen und die Property „' . gsc_site() . '“ richtig?'];
        }
        if ($code === 401) {
            @unlink(AR_ROOT . '/data/gsc-token.json');
            return [null, 'Google lehnt das Zugriffstoken ab (401), beim nächsten Abruf wird ein neues geholt'];
        }
        if ($code !== 200 || !is_array($j)) {
            return [null, 'Google antwortet mit Status ' . $code . (isset($j['error']['message']) ? ': ' . mb_strimwidth((string)$j['error']['message'], 0, 140, '…') : '')];
        }
        $page = (array)($j['rows'] ?? []);
        foreach ($page as $r) {
            $rows[] = [(array)($r['keys'] ?? []), (int)($r['clicks'] ?? 0), (int)($r['impressions'] ?? 0), round((float)($r['position'] ?? 0), 2)];
        }
        if (count($page) < 25000) {
            break;
        }
    }
    return [$rows, ''];
}

function gsc_month_file(string $month): string
{
    return gsc_dir() . '/' . $month . '.json';
}

function gsc_month_load(string $month): array
{
    $d = json_decode((string)@file_get_contents(gsc_month_file($month)), true);
    return is_array($d) && is_array($d['days'] ?? null) ? $d : ['days' => []];
}

/** Neuester gespeicherter Tag (leer = noch nichts gespeichert). */
function gsc_last_day(): string
{
    $files = glob(gsc_dir() . '/20??-??.json') ?: [];
    rsort($files);
    foreach ($files as $f) {
        $m = basename($f, '.json');
        $days = array_keys(gsc_month_load($m)['days']);
        if ($days) {
            sort($days);
            return (string)end($days);
        }
    }
    return '';
}

function gsc_first_day(): string
{
    $files = glob(gsc_dir() . '/20??-??.json') ?: [];
    sort($files);
    foreach ($files as $f) {
        $days = array_keys(gsc_month_load(basename($f, '.json'))['days']);
        if ($days) {
            sort($days);
            return (string)$days[0];
        }
    }
    return '';
}

/**
 * Daten abholen und speichern. Erster Lauf: bis zu 16 Monate rückwirkend; danach die letzten 8 Tage (Google korrigiert Werte nachträglich).
 * @return array{ok: bool, error: string, at: int, count: int, newest: string}
 */
function gsc_sync(): array
{
    @set_time_limit(150);
    $fail = function (string $m) {
        $r = ['ok' => false, 'error' => $m, 'at' => time(), 'count' => 0, 'newest' => gsc_last_day()];
        sync_state_set('gsc', $r);
        error_log('Search Console: ' . $m);
        return $r;
    };
    if (!gsc_configured()) {
        return $fail('Schlüsseldatei data/gsc-key.json fehlt');
    }
    $last = gsc_last_day();
    $from = $last !== '' ? date('Y-m-d', strtotime($last . ' -8 days')) : date('Y-m-d', strtotime('-' . GSC_BACKFILL_DAYS . ' days'));
    $to = date('Y-m-d', strtotime('-1 day'));
    $sets = [];
    foreach (['t' => ['date'], 'q' => ['date', 'query'], 'p' => ['date', 'page'], 'k' => ['date', 'country'], 'd' => ['date', 'device']] as $key => $dims) {
        [$rows, $err] = gsc_rows($from, $to, $dims);
        if ($rows === null) {
            return $fail($err);
        }
        $sets[$key] = $rows;
    }
    // Pro Tag zusammensetzen; ein Tag wird nur ersetzt, wenn Google dafür Gesamtwerte geliefert hat
    $days = [];
    foreach ($sets['t'] as [$k, $c, $i, $p]) {
        $days[$k[0]] = ['t' => [$c, $i, $p]];
    }
    foreach (['q', 'p', 'k', 'd'] as $key) {
        foreach ($sets[$key] as [$k, $c, $i, $p]) {
            if (isset($days[$k[0]])) {
                $days[$k[0]][$key][(string)$k[1]] = [$c, $i, $p];
            }
        }
    }
    if (!is_dir(gsc_dir()) && !@mkdir(gsc_dir(), 0750, true)) {
        return $fail('Ordner data/gsc lässt sich nicht anlegen');
    }
    $byMonth = [];
    foreach ($days as $d => $row) {
        $byMonth[substr($d, 0, 7)][$d] = $row;
    }
    foreach ($byMonth as $m => $rows) {
        $cur = gsc_month_load($m);
        foreach ($rows as $d => $row) {
            $cur['days'][$d] = $row + ['q' => [], 'p' => [], 'k' => [], 'd' => []];
        }
        ksort($cur['days']);
        @file_put_contents(gsc_month_file($m), json_encode($cur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
    $r = ['ok' => true, 'error' => '', 'at' => time(), 'count' => count($days), 'newest' => gsc_last_day()];
    sync_state_set('gsc', $r);
    return $r;
}

/** Gespeicherte Tage im Zeitraum (nur Tage, zu denen Daten vorliegen). */
function gsc_collect(string $from, string $to): array
{
    $out = [];
    for ($m = new DateTimeImmutable(substr($from, 0, 7) . '-01'); $m->format('Y-m') <= substr($to, 0, 7); $m = $m->modify('+1 month')) {
        foreach (gsc_month_load($m->format('Y-m'))['days'] as $d => $row) {
            if ($d >= $from && $d <= $to) {
                $out[$d] = $row;
            }
        }
    }
    ksort($out);
    return $out;
}

/** Summen: Klicks, Impressionen, Klickrate (%), Ø Position (nach Impressionen gewichtet). */
function gsc_totals(array $days): array
{
    $c = $i = 0;
    $pw = 0.0;
    foreach ($days as $row) {
        [$dc, $di, $dp] = $row['t'];
        $c += $dc;
        $i += $di;
        $pw += $dp * $di;
    }
    return ['clicks' => $c, 'impr' => $i, 'ctr' => $i > 0 ? $c / $i * 100 : 0.0, 'pos' => $i > 0 ? $pw / $i : 0.0];
}

/**
 * Listen (Suchbegriffe, Seiten, Länder, Geräte) über mehrere Tage zusammenfassen.
 * @return array<string, array{clicks: int, impr: int, ctr: float, pos: float}>
 */
function gsc_aggregate(array $days, string $dim): array
{
    $acc = [];
    foreach ($days as $row) {
        foreach ($row[$dim] ?? [] as $k => [$c, $i, $p]) {
            $a = &$acc[(string)$k];
            $a ??= ['clicks' => 0, 'impr' => 0, 'pw' => 0.0];
            $a['clicks'] += $c;
            $a['impr'] += $i;
            $a['pw'] += $p * $i;
            unset($a);
        }
    }
    $out = [];
    foreach ($acc as $k => $a) {
        $out[$k] = ['clicks' => $a['clicks'], 'impr' => $a['impr'], 'ctr' => $a['impr'] > 0 ? $a['clicks'] / $a['impr'] * 100 : 0.0, 'pos' => $a['impr'] > 0 ? $a['pw'] / $a['impr'] : 0.0];
    }
    uasort($out, fn($x, $y) => [$y['clicks'], $y['impr']] <=> [$x['clicks'], $x['impr']]);
    return $out;
}

function gsc_search_console_url(): string
{
    return 'https://search.google.com/search-console/performance/search-analytics?resource_id=' . rawurlencode(gsc_site());
}
