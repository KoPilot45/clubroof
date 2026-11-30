<?php
// Fehlerseite (ErrorDocument für fehlende Dateien) – für Seiten ohne Treffer sorgt die Umleitung auf index.php.
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(404);
    echo 'Seite nicht gefunden.';
    exit;
}
define('MK_NOT_FOUND', true);
require_once __DIR__ . '/lib/bootstrap.php';
if (($_SERVER['REDIRECT_STATUS'] ?? '') === '404') {
    require_once __DIR__ . '/lib/stats.php';
    $orig = '';
    foreach (['REDIRECT_URL', 'REDIRECT_REQUEST_URI', 'REDIRECT_SCRIPT_URL', 'REQUEST_URI'] as $k) {
        $v = (string)parse_url((string)($_SERVER[$k] ?? ''), PHP_URL_PATH);
        if ($v !== '' && !preg_match('~/404\.php$~', $v)) {
            $orig = $v;
            break;
        }
    }
    if ($orig !== '') {
        stats_log_404($orig, (string)($_SERVER['HTTP_REFERER'] ?? ''));
    }
}
require __DIR__ . '/lib/page.php';
