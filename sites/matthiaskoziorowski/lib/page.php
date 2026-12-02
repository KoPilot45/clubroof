<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require __DIR__ . '/render.php';
require __DIR__ . '/events.php';
require __DIR__ . '/calendar.php';
require __DIR__ . '/youtube.php';
require __DIR__ . '/contact.php';

// ---------- Adresse → Seite und Sprache ----------

$route = 'home';
$lang = 'de';
$status = 200;
if (defined('AR_PREVIEW')) {
    $route = preg_match('~^[a-z]+$~', (string)($_GET['seite'] ?? '')) ? (string)$_GET['seite'] : 'home';
    $lang = defined('AR_LANG') ? (string)AR_LANG : 'de';
} else {
    // Die .htaccess übergibt den angeforderten Pfad als mk_path (manche Hoster liefern nach der Umleitung sonst nur /index.php).
    $mkPath = isset($_GET['mk_path']) && is_string($_GET['mk_path']) ? $_GET['mk_path'] : null;
    $uri = $mkPath !== null
        ? '/' . ltrim($mkPath, '/')
        : (string)rawurldecode((string)parse_url((string)($_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
    $qs = $_GET;
    unset($qs['mk_path']);
    $qs = http_build_query($qs);
    $rel = (AR_BASE !== '' && str_starts_with($uri, AR_BASE . '/')) ? substr($uri, strlen(AR_BASE)) : $uri;
    $rel = '/' . ltrim((string)preg_replace('~/index\.php$~', '/', $rel), '/');
    $canon = rtrim($rel, '/') . '/';
    $map = [];
    foreach (site_pages() + legal_pages() as $k => $paths) {
        $map[$paths[0]] = [$k, 'de'];
        $map[$paths[1]] = [$k, 'en'];
    }
    $legacy = legacy_redirects();
    if (isset($legacy[$canon])) {
        header('Location: ' . AR_BASE . $legacy[$canon], true, 301);
        exit;
    }
    if (defined('MK_NOT_FOUND') || !isset($map[$canon])) {
        $status = 404;
        $route = 'notfound';
        $lang = str_starts_with($canon, '/en/') ? 'en' : 'de';
    } else {
        [$route, $lang] = $map[$canon];
        if ($rel !== $canon && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            header('Location: ' . AR_BASE . $canon . ($qs !== '' ? '?' . $qs : ''), true, 301);
            exit;
        }
    }
}
if (!defined('AR_LANG')) {
    define('AR_LANG', $lang);
}

security_headers();

if (defined('AR_PREVIEW')) {
    require_once __DIR__ . '/auth.php';
    if (!current_user()) {
        header('Location: ' . AR_BASE . '/admin/');
        exit;
    }
    preview_mode(true);
    security_headers(false, true);
    header('Cache-Control: no-store');
}

function emit_html(string $html, bool $noindex, int $status = 200): never
{
    if (defined('AR_PREVIEW')) {
        $banner = isset($_GET['embed']) ? '' : '<div style="background:#c8a46a;color:#0e0d0c;padding:10px 16px;font:600 14px system-ui,sans-serif;text-align:center">Vorschau mit allen Entwürfen – Besucher sehen das noch nicht. <a href="' . e(AR_BASE) . '/admin/" style="color:#0e0d0c">Zurück zur Verwaltung</a></div>';
        $html = preg_replace('~<body([^>]*)>~', '<body$1>' . $banner, $html, 1);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        echo $html;
        exit;
    }
    global $cacheKey;
    if ($status === 200) {
        require_once __DIR__ . '/stats.php';
        stats_hit((string)($GLOBALS['statKey'] ?? 'home'));
    }
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    if ($status !== 200) {
        header('X-Robots-Tag: noindex');
        echo $html;
        exit;
    }
    $etag = '"' . md5($html) . '"';
    header('Cache-Control: no-cache');
    header('ETag: ' . $etag);
    if ($noindex) {
        header('X-Robots-Tag: noindex, nofollow');
    }
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        exit;
    }
    echo $html;
    exit;
}

// Kontaktformular: Nachricht verarbeiten (danach Weiterleitung, damit ein Neuladen nichts doppelt sendet)
$formResult = null;
if ($route === 'kontakt' && !defined('AR_PREVIEW') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $formResult = contact_handle($_POST);
    if ($formResult['sent']) {
        header('Location: ' . AR_BASE . page_path($lang, 'kontakt') . '?gesendet=1#formular', true, 303);
        exit;
    }
}
$formSent = $route === 'kontakt' && ($_GET['gesendet'] ?? '') === '1';

// Termine und Videos holt der Cronjob (cron.php). Nur als Notfall (Cronjob seit über 36 Stunden ohne Abruf) holt ein Seitenaufruf sie nach der Antwort an den Besucher
if ($status === 200 && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !defined('AR_PREVIEW') && (sync_stale('calendar') || sync_stale('youtube'))) {
    register_shutdown_function(function () {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            @flush();
        }
        ignore_user_abort(true);
        @set_time_limit(60);
        try {
            calendar_maybe_sync();
            youtube_maybe_sync();
        } catch (Throwable $e) {
            error_log('Hintergrundabruf: ' . $e->getMessage());
        }
    });
}

// Zwischenspeicher: Besucher belasten die Datenbank nicht (wird bei jeder Änderung im Admin geleert)
$cacheKey = $route . '-' . current_lang();
$statKey = $route . (current_lang() === 'en' ? '-en' : '');
$cacheable = $status === 200 && !defined('AR_PREVIEW') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !in_array($route, ['auftritte', 'kontakt'], true);
if ($cacheable) {
    $hit = read_page_cache($cacheKey);
    if ($hit) {
        emit_html($hit[1], $hit[0]);
    }
}

// ---------- Daten ----------

/** Beschriftungen, die nie leer sein dürfen: leer = Standardtext. */
$fill = function (array $vals, string $grp): array {
    foreach (schema()['groups'][$grp]['fields'] as $fd) {
        if (!empty($fd['dict']) && in_array(trim((string)($vals[$fd['key']] ?? '')), ['', (string)($fd['default'] ?? '')], true)) {
            $vals[$fd['key']] = tr_default((string)($fd['default'] ?? ''));
        }
    }
    return $vals;
};
$S = [];
foreach (array_keys(schema()['groups']) as $g) {
    $S[$g] = $fill(setting($g), $g);
}
$S['site'] = $S['footer'];
['site' => $site, 'seo' => $seo, 'hero' => $hero, 'home' => $home, 'vita' => $vita, 'contact' => $contact, 'media' => $media, 'consent' => $consent, 'integrations' => $integ, 'footer' => $footer] = $S;
// Überschriften und Bilder der Unterseiten (je Seite eine Gruppe im Backend), für die Vorlagen zusammengeführt
$navBrand = $S['nav_brand'];
$pages = array_merge($S['pg_presse'], $S['pg_repertoire'], $S['pg_auftritte'], $S['pg_media'], $S['pg_kontakt']);
$social = array_values(array_filter(array_map(function ($x) {
    $x['url'] = safe_url((string)$x['url']);
    return $x;
}, items_shown('social')), fn($x) => $x['url'] !== ''));
$upcoming = events_upcoming();
$nextEvent = $upcoming[0] ?? null;

if (!isset($S) || $route === 'notfound') {
    $isNotFound = true;
}
$isLegal = isset(legal_pages()[$route]);
$noindex = (bool)$seo['noindex'];

// Titel je Seite
$navLabels = ['home' => 'Home', 'vita' => 'Vita', 'presse' => 'Presse', 'repertoire' => 'Repertoire', 'auftritte' => 'Auftritte', 'media' => 'Media', 'kontakt' => 'Kontakt'];
$pageName = $route === 'home' ? '' : ($isLegal ? tr($route === 'impressum' ? 'Impressum' : 'Datenschutzerklärung') : ($route === 'notfound' ? tr('Seite nicht gefunden') : tr($navLabels[$route] ?? '')));
[$seoTitleKey, $seoDescKey] = seo_keys($route);
$pageTitle = trim((string)($seo[$seoTitleKey] ?? '')) !== '' ? trim((string)$seo[$seoTitleKey]) : ($pageName !== '' ? $pageName . ' – ' . trim($site['first'] . ' ' . $site['last']) : (string)$seo['title']);

if ($isLegal) {
    $legalBody = legal_html((string)setting('legal')[$route]);
}

$metaDesc = trim((string)($seo[$seoDescKey] ?? '')) !== '' ? trim((string)$seo[$seoDescKey]) : (string)$seo['description'];
if ($route === 'notfound') {
    $metaDesc = tr('Seite nicht gefunden') . ' – ' . trim($site['first'] . ' ' . $site['last']);
}
$jsonld = $seo['jsonld'] ? build_jsonld_page($route, $seo, $site, array_column($social, 'url'), $upcoming, $pageTitle, $metaDesc) : '';

$tpl = $isLegal ? 'legal' : $route;
ob_start();
require dirname(__DIR__) . '/templates/layout.php';
$html = (string)ob_get_clean();
if ($cacheable) {
    write_page_cache($cacheKey, $html, $noindex);
}
emit_html($html, $noindex, $status);
