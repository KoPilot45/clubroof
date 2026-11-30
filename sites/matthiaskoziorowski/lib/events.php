<?php
declare(strict_types=1);

// Termine: Zwischenspeicher aus dem Google Kalender (Sammlung „events“). Der Abruf folgt in Phase 4 (lib/calendar.php).

/** Alle sichtbaren Termine mit Zeitstempeln (_start, _end, _all_day), nach Beginn sortiert. */
function events_all(): array
{
    $out = [];
    foreach (items_shown('events') as $e) {
        $st = strtotime((string)$e['start']);
        if (!$st) {
            continue;
        }
        $e['_start'] = $st;
        $e['_end'] = (string)$e['end'] !== '' ? (int)strtotime((string)$e['end']) : 0;
        $out[] = $e;
    }
    usort($out, fn($a, $b) => $a['_start'] <=> $b['_start']);
    return $out;
}

/** Kommende Termine (ab heute, 0 Uhr). */
function events_upcoming(?int $limit = null): array
{
    $from = strtotime('today');
    $out = array_values(array_filter(events_all(), fn($e) => ($e['_end'] ?: $e['_start']) >= $from));
    return $limit !== null ? array_slice($out, 0, $limit) : $out;
}

/** Vergangene Termine, neueste zuerst. */
function events_past(): array
{
    $from = strtotime('today');
    return array_reverse(array_values(array_filter(events_all(), fn($e) => ($e['_end'] ?: $e['_start']) < $from)));
}

/** Titel „Werk (Komponist) – Partie“ bleibt, wie im Kalender geschrieben. */
function event_title(array $e): string
{
    $t = trim((string)$e['title']);
    // Zusammengesetzte Zeichen (c + Hatschek) zu einem Zeichen (č) vereinen, damit die Schrift sie sauber setzt
    return class_exists('Normalizer') ? (string)(Normalizer::normalize($t, Normalizer::FORM_C) ?: $t) : $t;
}

/** Ganztägiger Termin? (Der Kalender liefert dann nur ein Datum ohne Uhrzeit.) */
function event_all_day(array $e): bool
{
    return strlen((string)$e['start']) === 10;
}

/** „17:00 – 18:30 Uhr“ bzw. „5:00 pm – 6:30 pm“; bei ganztägigen Terminen leer. */
function event_time_range(array $e): string
{
    if (event_all_day($e)) {
        return '';
    }
    $t = time_label((int)$e['_start']) . ($e['_end'] ? ' – ' . time_label((int)$e['_end']) : '');
    return current_lang() === 'de' ? $t . ' Uhr' : $t;
}

/** Ort ohne Straße: erster Teil der Adresse („Erlöserkirche Bad Homburg“). */
function event_place(array $e): string
{
    return trim(explode(',', (string)$e['location'])[0]);
}

/** Ort aus dem Kalender („Haus, Straße, PLZ Ort, Land“) als schema.org-PostalAddress; passt das Muster nicht, bleibt der Text erhalten. */
function event_postal(string $loc, string $place = ''): array|string
{
    $parts = array_values(array_filter(array_map('trim', explode(',', $loc)), fn($x) => $x !== ''));
    if ($place !== '' && ($parts[0] ?? '') === $place) {
        array_shift($parts);
    }
    $a = ['@type' => 'PostalAddress'];
    $country = '';
    if ($parts && preg_match('~^(Deutschland|Germany|Italien|Italy|Österreich|Austria|Schweiz|Switzerland)$~iu', end($parts))) {
        $country = (string)array_pop($parts);
    }
    foreach ($parts as $p) {
        if (preg_match('~^(\d{4,5})\s+(.+)$~u', $p, $m)) {
            $a['postalCode'] = $m[1];
            $a['addressLocality'] = $m[2];
        } elseif (!isset($a['streetAddress'])) {
            $a['streetAddress'] = $p;
        }
    }
    if ($country !== '') {
        $a['addressCountry'] = ['Deutschland' => 'DE', 'Germany' => 'DE', 'Italien' => 'IT', 'Italy' => 'IT', 'Österreich' => 'AT', 'Austria' => 'AT', 'Schweiz' => 'CH', 'Switzerland' => 'CH'][$country] ?? $country;
    }
    return count($a) > 1 ? $a : $loc;
}

/** Termine eines Monats, die den Monat berühren (auch mehrtägige). */
function events_in_month(int $y, int $m): array
{
    $a = mktime(0, 0, 0, $m, 1, $y);
    $b = mktime(0, 0, 0, $m + 1, 1, $y);
    return array_values(array_filter(events_all(), function ($e) use ($a, $b) {
        $end = $e['_end'] ?: $e['_start'];
        return $e['_start'] < $b && $end >= $a;
    }));
}

/** Tage (1–31) eines Monats mit Terminen. @return array<int, int> Tag => Anzahl */
function event_days(array $events, int $y, int $m): array
{
    $out = [];
    $last = (int)date('t', mktime(0, 0, 0, $m, 1, $y));
    foreach ($events as $e) {
        $end = $e['_end'] ?: $e['_start'];
        for ($d = 1; $d <= $last; $d++) {
            $t0 = mktime(0, 0, 0, $m, $d, $y);
            $t1 = mktime(0, 0, 0, $m, $d + 1, $y);
            if ($e['_start'] < $t1 && $end >= $t0 && ($e['_start'] >= $t0 || $end >= $t0)) {
                if (event_all_day($e) || $e['_start'] >= $t0 || $end > $t0) {
                    $out[$d] = ($out[$d] ?? 0) + 1;
                }
            }
        }
    }
    return $out;
}
