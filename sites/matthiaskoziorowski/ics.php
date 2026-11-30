<?php
// Termin als Kalenderdatei (.ics) zum Speichern in jedem Kalenderprogramm. Nur Termine aus dem Google Kalender; keine Cookies, keine Weitergabe.
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(404);
    exit;
}
require __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/render.php';
require_once __DIR__ . '/lib/events.php';

$id = (int)($_GET['e'] ?? 0);
$found = null;
foreach (events_all() as $ev) {
    if ((int)$ev['_id'] === $id) {
        $found = $ev;
        break;
    }
}
if (!$found) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Termin nicht gefunden.\n";
    exit;
}
$esc = fn(string $s): string => str_replace(["\\", ";", ",", "\r\n", "\n", "\r"], ["\\\\", "\;", "\\,", "\\n", "\\n", "\\n"], $s);
$fold = function (string $line): string {
    $out = '';
    while (strlen($line) > 73) {
        $cut = 73;
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
            $cut--;
        }
        $out .= substr($line, 0, $cut) . "\r\n ";
        $line = substr($line, $cut);
    }
    return $out . $line;
};
$lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//matthiaskoziorowski.de//Termine//DE', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT'];
$lines[] = 'UID:' . ($found['gcal_id'] !== '' ? $found['gcal_id'] : 'mk-' . $id) . '@matthiaskoziorowski.de';
$lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
if (event_all_day($found)) {
    $lines[] = 'DTSTART;VALUE=DATE:' . date('Ymd', $found['_start']);
    $lines[] = 'DTEND;VALUE=DATE:' . date('Ymd', ($found['_end'] ?: $found['_start']) + 86400);
} else {
    $lines[] = 'DTSTART:' . gmdate('Ymd\THis\Z', $found['_start']);
    $lines[] = 'DTEND:' . gmdate('Ymd\THis\Z', $found['_end'] ?: $found['_start'] + 5400);
}
$lines[] = 'SUMMARY:' . $esc(event_title($found));
if (trim((string)$found['location']) !== '') {
    $lines[] = 'LOCATION:' . $esc((string)$found['location']);
}
$lines[] = 'END:VEVENT';
$lines[] = 'END:VCALENDAR';
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="termin-' . date('Y-m-d', $found['_start']) . '.ics"');
header('Cache-Control: no-store');
echo implode("\r\n", array_map($fold, $lines)) . "\r\n";
