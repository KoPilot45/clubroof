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
    return trim((string)$e['title']);
}
