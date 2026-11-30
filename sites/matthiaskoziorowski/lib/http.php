<?php
declare(strict_types=1);

/** Kleine HTTP-Hilfen für Abrufe von Google (Kalender, YouTube). Schlüssel stehen nur in config.php. */

/** Schlüssel für einen Dienst: 'calendar' oder 'youtube'. Leer = nicht eingerichtet. */
function google_key(string $service): string
{
    $k = trim((string)cfg('google_' . $service . '_key', ''));
    return $k !== '' ? $k : trim((string)cfg('google_api_key', ''));
}

/**
 * GET mit JSON-Antwort. Liefert [Daten|null, Fehlertext]. Der Schlüssel erscheint nie in Fehlermeldungen oder Protokollen.
 * @return array{0: ?array, 1: string}
 */
function http_get_json(string $url, int $timeout = 8): array
{
    if (!function_exists('curl_init')) {
        return [null, 'PHP-Erweiterung cURL fehlt'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'matthiaskoziorowski.de/1.0', CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        return [null, 'Keine Verbindung (' . preg_replace('~key=[^&\s]+~', 'key=…', $err) . ')'];
    }
    $j = json_decode((string)$body, true);
    if ($code !== 200 || !is_array($j)) {
        $msg = is_array($j) ? (string)($j['error']['message'] ?? '') : '';
        return [null, 'Google antwortet mit Status ' . $code . ($msg !== '' ? ': ' . mb_strimwidth($msg, 0, 160, '…') : '')];
    }
    return [$j, ''];
}

/** Herunterladen einer Datei (z. B. Vorschaubild). Liefert den Inhalt oder null. */
function http_get_file(string $url, int $timeout = 10, int $maxBytes = 2000000): ?string
{
    if (!function_exists('curl_init') || !preg_match('~^https://~', $url)) {
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'matthiaskoziorowski.de/1.0']);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($body !== false && $code === 200 && strlen((string)$body) <= $maxBytes) ? (string)$body : null;
}

// ---------- Stand der Abrufe (Datei, damit Besucher keine Datenbankabfrage brauchen) ----------

function sync_state_file(): string
{
    return AR_ROOT . '/data/sync-state.json';
}

/** @return array{at?: int, ok?: bool, count?: int, error?: string, new?: int} */
function sync_state(string $service): array
{
    $j = json_decode((string)@file_get_contents(sync_state_file()), true);
    return is_array($j[$service] ?? null) ? $j[$service] : [];
}

function sync_state_set(string $service, array $state): void
{
    $j = json_decode((string)@file_get_contents(sync_state_file()), true);
    $j = is_array($j) ? $j : [];
    $j[$service] = $state;
    @file_put_contents(sync_state_file(), json_encode($j), LOCK_EX);
}

/** Ist der letzte Abruf älter als die eingestellte Zeit? (Fehlversuche erst nach 10 Minuten wiederholen.) */
/**
 * Seitenaufrufe holen nur noch Daten, wenn der Cronjob sie lange nicht aktualisiert hat (Notfall, Standard 36 Stunden).
 * Den normalen Abruf übernimmt cron.php; so wartet kein Besucher darauf.
 */
function sync_stale(string $service): bool
{
    $st = sync_state($service);
    return time() - (int)($st['at'] ?? 0) >= 36 * 3600;
}

function sync_due(string $service): bool
{
    $st = sync_state($service);
    $min = max(10, (int)(setting('integrations')['cache_minutes'] ?? 60));
    $age = time() - (int)($st['at'] ?? 0);
    return $age >= (empty($st['ok']) && isset($st['at']) ? 600 : $min * 60);
}
