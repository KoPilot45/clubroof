<?php
// Zeitgesteuerte Sicherung (Ionos-Cronjob): legt eine Sicherung in data/backups/ ab. Aufruf: php cron.php  oder  /cron.php?key=… (Schlüssel im Admin unter „Sicherung“).
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    exit(1);
}
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/backup.php';
require __DIR__ . '/lib/stats.php';
stats_cleanup();
stats_archive_if_due();
$cli = PHP_SAPI === 'cli';
if (!$cli && !hash_equals(cron_key(), (string)($_GET['key'] ?? ''))) {
    http_response_code(403);
    exit('Nicht erlaubt');
}
header('Content-Type: text/plain; charset=utf-8');
// Aufgaben: alle (Standard) | basis (Termine, Videos, Sicherung) | suche (nur Google Search Console). So lassen sich getrennte Zeitpläne einrichten.
$task = (string)($cli ? ($argv[1] ?? 'alle') : ($_GET['task'] ?? 'alle'));
$task = in_array($task, ['alle', 'basis', 'suche'], true) ? $task : 'alle';
$doBasis = $task !== 'suche';
$doSuche = $task !== 'basis';
echo "Aufgabe: $task\n";
// Termine und Videos aktualisieren
require __DIR__ . '/lib/calendar.php';
if ($doBasis && trim((string)(setting('integrations')['calendar_id'] ?? '')) !== '' && google_key('calendar') !== '') {
    $cal = calendar_sync(true);
    echo 'Kalender: ' . ($cal['ok'] ? $cal['count'] . " Termine\n" : $cal['error'] . "\n");
}
require __DIR__ . '/lib/youtube.php';
if ($doBasis && trim((string)(setting('integrations')['channel_id'] ?? '')) !== '' && google_key('youtube') !== '') {
    $yt = youtube_sync(true);
    echo 'YouTube: ' . ($yt['ok'] ? $yt['count'] . " Videos\n" : $yt['error'] . "\n");
}
// Google Search Console (Suchdaten), nur wenn die Schlüsseldatei vorhanden ist
require __DIR__ . '/lib/gsc.php';
if ($doSuche && gsc_configured()) {
    $gs = gsc_sync();
    echo 'Search Console: ' . ($gs['ok'] ? $gs['count'] . " Tage\n" : $gs['error'] . "\n");
}
// Sicherung höchstens einmal pro Woche (der Aufruf selbst darf stündlich laufen)
$lastBackup = backup_last();
if (!$doBasis) {
    echo "Sicherung: übersprungen\n";
} elseif (!$lastBackup || time() - $lastBackup > 6 * 86400 + 12 * 3600) {
    echo backup_create('auto') ? "Sicherung: OK\n" : "Sicherung: FEHLER\n";
} else {
    echo "Sicherung: nicht fällig\n";
}
echo "OK\n";
