<?php
declare(strict_types=1);

if (defined('AR_ROOT')) {
    return;
}
define('AR_ROOT', dirname(__DIR__));
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Berlin');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Basispfad (falls die Seite in einem Unterordner liegt)
(function () {
    $dir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
    if (basename($dir) === 'admin') {
        $dir = dirname($dir);
    }
    define('AR_BASE', rtrim(str_replace('\\', '/', $dir), '/'));
})();

// Schwere Fehler (die sonst nur „500“ zeigen) in data/fatal.log festhalten; bei 'debug' => true zusätzlich anzeigen.
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR], true)) {
        $line = date('c') . ' ' . ($_SERVER['REQUEST_URI'] ?? '') . ' ' . $e['message'] . ' in ' . basename((string)$e['file']) . ':' . $e['line'] . "\n";
        @file_put_contents(AR_ROOT . '/data/fatal.log', $line, FILE_APPEND | LOCK_EX);
        try {
            if (cfg('debug')) {
                if (!headers_sent()) {
                    header('Content-Type: text/plain; charset=utf-8');
                }
                echo $line;
            }
        } catch (Throwable $t) {
        }
    }
});

function fatal(string $msg, int $code = 500): never
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    echo $msg;
    exit;
}

/**
 * Pfad der Konfiguration. Sicherer: eine Datei „matthiaskoziorowski-config.php“ eine Ebene ÜBER dem Webverzeichnis
 * (dort ist sie nie über das Internet erreichbar). Sonst config.php im Webverzeichnis (per .htaccess gesperrt).
 */
function config_file(): string
{
    $outside = dirname(AR_ROOT) . '/matthiaskoziorowski-config.php';
    return is_file($outside) ? $outside : AR_ROOT . '/config.php';
}

function cfg(?string $key = null, mixed $default = null): mixed
{
    static $c = null;
    if ($c === null) {
        $file = config_file();
        if (!is_file($file)) {
            $sample = @file_get_contents(AR_ROOT . '/config.sample.php');
            if ($sample === false) {
                fatal('config.sample.php fehlt.');
            }
            $sample = str_replace(
                ['__SECRET__', '__DBFILE__'],
                [bin2hex(random_bytes(32)), 'ar_' . bin2hex(random_bytes(8)) . '.sqlite'],
                $sample
            );
            if (@file_put_contents($file, $sample, LOCK_EX) === false) {
                fatal('config.php konnte nicht angelegt werden. Bitte config.sample.php als config.php kopieren und Schreibrechte für den Ordner prüfen.');
            }
            @chmod($file, 0640);
        }
        $c = require $file;
    }
    if ($key === null) {
        return $c;
    }
    $v = $c;
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) {
            return $default;
        }
        $v = $v[$part];
    }
    return $v;
}

function e(mixed $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function hmac(string $s): string
{
    return hash_hmac('sha256', $s, (string)cfg('secret'));
}

function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Nur http(s), mailto, Anker und relative Links zulassen. */
function safe_url(string $u): string
{
    $u = trim($u);
    if ($u === '') {
        return '';
    }
    if (preg_match('~^(https?://|mailto:|#|/)~i', $u)) {
        return preg_match('~[\x00-\x1f\s]~', $u) ? str_replace(' ', '%20', preg_replace('~[\x00-\x1f]~', '', $u)) : $u;
    }
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $u)) {
        return '';
    }
    return 'https://' . $u;
}

function upload_url(string $name): string
{
    if (!preg_match('~^[a-z0-9_-]+\.(jpg|png|webp|pdf)$~', $name)) {
        return '';
    }
    // Änderungszeit als Version: ersetzte Dateien erscheinen trotz langem Browser-Cache sofort neu
    $m = @filemtime(AR_ROOT . '/uploads/' . $name);
    return AR_BASE . '/uploads/' . $name . ($m ? '?v=' . $m : '');
}

function security_headers(bool $admin = false, bool $frameSelf = false): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: ' . ($frameSelf ? 'SAMEORIGIN' : 'DENY'));
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; frame-src https://www.youtube-nocookie.com https://open.spotify.com; form-action 'self'; base-uri 'none'; frame-ancestors " . ($frameSelf ? "'self'" : "'none'"));
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    if ($admin) {
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
    }
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/content.php';
