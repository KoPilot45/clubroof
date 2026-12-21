<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/render.php';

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

function emit_html(string $html, bool $noindex): never
{
    if (defined('AR_PREVIEW')) {
        $banner = isset($_GET['embed']) ? '' : '<div style="background:#f2b705;color:#172526;padding:10px 16px;font:600 14px system-ui,sans-serif;text-align:center">Vorschau mit allen Entwürfen – Besucher sehen das noch nicht. <a href="' . e(AR_BASE) . '/admin/" style="color:#172526">Zurück zur Verwaltung</a></div>';
        $html = preg_replace('~<body([^>]*)>~', '<body$1>' . $banner, $html, 1);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        echo $html;
        exit;
    }
    global $cacheKey;
    require_once __DIR__ . '/stats.php';
    stats_hit((string)($cacheKey ?? 'home'));
    $etag = '"' . md5($html) . '"';
    header('Content-Type: text/html; charset=utf-8');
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

function send_html(string $html, bool $noindex = false, ?string $cacheKey = null): never
{
    if ($cacheKey !== null && !defined('AR_PREVIEW') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        write_page_cache($cacheKey, $html, $noindex);
    }
    emit_html($html, $noindex);
}

// Zwischenspeicher: Besucher belasten die Datenbank nicht (wird bei jeder Änderung im Admin geleert)
$page = (string)($_GET['seite'] ?? '');
$cacheKey = (in_array($page, ['impressum', 'datenschutz'], true) ? $page : 'home') . (current_lang() === 'en' ? '-en' : '');
if (!defined('AR_PREVIEW') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $hit = read_page_cache($cacheKey);
    if ($hit) {
        emit_html($hit[1], $hit[0]);
    }
}

$site = setting('site');
$seo = setting('seo');
$hero = setting('hero');
$typo = setting('typo');
$colors = setting('colors');
$layout = setting('layout');
$sec = array_merge(section_settings(), layout_flags($layout));
$sub = [];
foreach (layout_sub_toggles() as $sk => $setkey) {
    $sub[$sk] = !array_key_exists($setkey, $layout) || !empty($layout[$setkey]);
}
$subOrder = [];
foreach (array_keys(layout_subs()) as $parent) {
    $subOrder[$parent] = layout_sub_order($layout, $parent);
}
// Beschriftungen, die nie leer sein dürfen (Abschnittsnamen, Links der Fußzeile …): leer = Standardtext
$dictFill = function (array $vals, string $grp): array {
    foreach (schema()['groups'][$grp]['fields'] as $fd) {
        if (!empty($fd['dict']) && trim((string)($vals[$fd['key']] ?? '')) === '') {
            $vals[$fd['key']] = $fd['default'] ?? '';
        }
    }
    return $vals;
};
foreach (array_keys(texts_groups()) as $grp) {
    $sec = array_merge($sec, array_intersect_key($dictFill($sec, $grp), array_flip(array_column(schema()['groups'][$grp]['fields'], 'key'))));
}
$site = $dictFill($site, 'site');
$about = setting('about');
$contact = setting('contact');
$tl = setting('timeline');

// Rechtliche Seiten
if ($page === 'impressum' || $page === 'datenschutz') {
    $legal = setting('legal');
    $legalTitle = tr($page === 'impressum' ? 'Impressum' : 'Datenschutz');
    $legalBody = legal_html((string)$legal[$page]);
    ob_start();
    require dirname(__DIR__) . '/templates/legal.php';
    send_html((string)ob_get_clean(), (bool)$seo['noindex'], $cacheKey);
}

$nav = items_shown('nav');
$questions = items_shown('questions');
$tracks = items('tracks');
$episodes = array_values(array_filter(items('episodes'), fn($e) => $e['published']));
$outletList = items_shown('outlets');
$outletById = [];
foreach ($outletList as $o) {
    $outletById[(string)$o['_id']] = $o;
}
$cvRows = array_map(function ($r) use ($outletById) {
    $o = $outletById[(string)$r['outlet']] ?? null;
    $r['_logo'] = $o ? (string)$o['logo'] : '';
    if (trim((string)$r['org']) === '') {
        $r['org'] = $o ? (string)$o['name'] : '';
    }
    return $r;
}, items_shown('cv'));
$before = items_shown('before');
$cross = items_shown('crossmedia');
$langs = items_shown('languages');
$off = items_shown('offrecord');
$social = array_values(array_filter(array_map(function ($x) {
    $x['url'] = safe_url($x['url']);
    return $x;
}, items('social')), fn($x) => $x['published'] && $x['url'] !== ''));

// Referenzen
$clips = array_values(array_filter(items('clips'), fn($c) => $c['published']));
$clipsById = [];
$years = [];
$trackByCode = [];
foreach ($tracks as $t) {
    $trackByCode[$t['code']] = $t;
}
foreach ($clips as $i => $c) {
    // Kategorie → Symbol/Medium und Bezeichnung
    $tk = $trackByCode[$c['tl_track']] ?? null;
    $c['medium'] = $tk['icon'] ?? 'text';
    $c['_cat'] = $tk['label'] ?? '';
    $c['_pat'] = clip_pattern((string)$c['medium']);
    // Redaktion: Name und Logo aus der Liste „Redaktionen“ (älterer Freitext bleibt als Name)
    $ov = trim((string)$c['outlet']);
    $oo = $outletById[$ov] ?? null;
    $c['_logo'] = $oo ? (string)$oo['logo'] : '';
    $c['outlet'] = $oo ? (string)$oo['name'] : (ctype_digit($ov) ? '' : $ov);
    // Beitrag selbst gehostet: Bilder (Lightbox) oder PDF (neuer Tab)
    $c['gallery'] = array_values(array_filter((array)$c['gallery'], fn($g) => !str_ends_with((string)($g['f'] ?? ''), '.pdf')));
    $hk = (string)$c['hosted_kind'];
    $c['_hosted'] = $c['link_mode'] === 'hosted' && $hk === 'images' && $c['gallery'];
    $c['_pdf'] = $c['link_mode'] === 'hosted' && $hk === 'pdf' ? upload_url((string)$c['pdf_file']) : '';
    $c['_video'] = $c['link_mode'] === 'hosted' && $hk === 'video' ? upload_url((string)$c['video_file']) : '';
    $c['_audio'] = $c['link_mode'] === 'hosted' && $hk === 'audio' ? upload_url((string)$c['audio_file']) : '';
    // Art der Vorschau: video, audio, pdf, gallery (Bilder) oder link (externer Link)
    $c['_kind'] = $c['_video'] !== '' ? 'video' : ($c['_audio'] !== '' ? 'audio' : ($c['_pdf'] !== '' ? 'pdf' : ($c['_hosted'] ? 'gallery' : 'link')));
    $c['_href'] = $c['link_mode'] === 'hosted' ? ($c['_pdf'] ?: ($c['_video'] ?: $c['_audio'])) : safe_url($c['url']);
    $c['_blank'] = $c['_pdf'] !== '' || $c['_video'] !== '' || $c['_audio'] !== '' || $c['new_tab'];
    $c['_cta'] = $c['link_mode'] === 'hosted' ? ($c['gallery_text'] ?: 'Beitrag ansehen') : ($c['link_text'] ?: 'Zum Beitrag');
    // zusätzlicher Link bei selbst gehosteten Beiträgen (kleiner Textlink)
    $c['_ext'] = $c['link_mode'] === 'hosted' ? safe_url($c['url']) : '';
    $c['_extTxt'] = $c['link_text'] ?: 'Zum Beitrag';
    $c['_no'] = sprintf('%02d', $i + 1);
    $c['_date'] = clip_date_label($c);
    if ($c['date'] !== '') {
        $years[] = (int)substr($c['date'], 0, 4);
    }
    $clips[$i] = $c;
    $clipsById[$c['_id']] = $c;
}
$timeline = build_timeline($clips, $tracks);
$yearSpan = $years ? (min($years) === max($years) ? (string)min($years) : min($years) . ' — ' . max($years)) : '';
$featured = null;
foreach ($clips as $c) {
    if ($c['featured']) {
        $featured = $c;
        break;
    }
}
// Slider „Ausgewählte Arbeiten“: das Featured zuerst, dann die markierten Beiträge, höchstens fünf.
$slider = [];
foreach ($clips as $c) {
    if ($c['featured']) {
        array_unshift($slider, $c);
    } elseif ($c['slider']) {
        $slider[] = $c;
    }
}
$slider = array_slice($slider, 0, 5);
$sliderIds = array_column($slider, '_id');
// Liste „Zuletzt veröffentlicht“: alle übrigen Beiträge, neueste zuerst (ohne Datum ans Ende)
$recent = array_values(array_filter($clips, fn($c) => !in_array($c['_id'], $sliderIds, true)));
usort($recent, fn($a, $b) => strcmp((string)$b['date'] ?: '0000', (string)$a['date'] ?: '0000'));

$cvGroups = cv_groups($cvRows);
// Logoleiste unter dem Startbild: gewählte Redaktionen mit Logo, in der Reihenfolge der Redaktionen-Liste
$logoBar = [];
if (!empty($hero['logo_bar'])) {
    $pick = array_filter(explode(',', (string)$hero['logo_outlets']), 'strlen');
    foreach ($outletList as $o) {
        if (in_array((string)$o['_id'], $pick, true) && upload_url((string)$o['logo']) !== '') {
            $logoBar[] = $o;
        }
    }
}
// Abschnitte ein-/ausblenden: Menüpunkte ausgeblendeter Abschnitte entfallen
$showCv = $cvGroups && $sec['on_cv'];
// Sichtbare Abschnitte (verschiebbare, in der gewählten Reihenfolge) und Nummern der REC-Zeilen
$visSec = [
    'questions' => (bool)($questions && $sec['on_questions']),
    'arbeiten' => (bool)(($slider && $sub['featured']) || ($clips && $sec['on_show'] && (($recent && $sub['list']) || $sub['editor'])) || ($episodes && $sub['podcast'])),
    'about' => (bool)$sec['on_about'], 'cv' => (bool)$showCv, 'off' => (bool)($off && $sec['on_off']),
];
$sectionOrder = array_values(array_filter(layout_order($layout), fn($id) => $visSec[$id]));
$vis = [
    'arbeiten' => $visSec['arbeiten'], 'podcast' => (bool)($episodes && $sub['podcast']), 'ueber' => $visSec['about'], 'lebenslauf' => $visSec['cv'], 'offtherecord' => $visSec['off'],
    'kontakt' => (bool)$sec['on_contact'],
];
$nav = array_values(array_filter($nav, fn($n) => $vis[$n['anchor']] ?? true));
// Menüpunkte folgen der Reihenfolge der Abschnitte
$navPos = array_flip(array_merge($sectionOrder, ['contact']));
$anchorSec = ['arbeiten' => 'arbeiten', 'podcast' => 'arbeiten', 'ueber' => 'about', 'lebenslauf' => 'cv', 'offtherecord' => 'off', 'kontakt' => 'contact'];
usort($nav, fn($a, $b) => (($navPos[$anchorSec[$a['anchor']] ?? ''] ?? -1) <=> ($navPos[$anchorSec[$b['anchor']] ?? ''] ?? -1)));
$cvYears = array_filter(array_map('strval', array_keys($cvGroups)), 'ctype_digit');
$cvMin = $cvYears ? min($cvYears) : '';

$jsonld = $seo['jsonld'] ? build_jsonld($seo, $hero, array_column($social, 'url'), $langs, $clips) : '';

$hasMail = str_contains((string)$contact['email'], '@');

ob_start();
require dirname(__DIR__) . '/templates/page.php';
send_html((string)ob_get_clean(), (bool)$seo['noindex'], $cacheKey);
