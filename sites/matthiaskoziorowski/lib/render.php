<?php
declare(strict_types=1);

require_once __DIR__ . '/imgvar.php';

require_once __DIR__ . '/i18n.php';

// Hilfen für die öffentliche Seite

/** Nur #RRGGBB zulassen (verhindert Einschleusen von CSS über Einstellungen oder importierte Daten). */
function css_color(mixed $v, string $fallback = '#000000'): string
{
    return preg_match('~^#[0-9a-fA-F]{6}$~', (string)$v) ? (string)$v : $fallback;
}

function cache_dir(): string
{
    return AR_ROOT . '/data/cache';
}

/** Neue Dateiversionen (Code/CSS/JS/Konfiguration) erzeugen automatisch einen neuen Zwischenspeicher. */
function page_build_id(): string
{
    $s = '';
    foreach (['templates/layout.php', 'templates/legal.php', 'templates/favicon.php', 'templates/pages/home.php', 'templates/pages/vita.php', 'templates/pages/presse.php', 'templates/pages/repertoire.php', 'templates/pages/auftritte.php', 'templates/pages/media.php', 'templates/pages/kontakt.php', 'lib/render.php', 'lib/schema.php', 'lib/page.php', 'assets/site.css', 'assets/site.js'] as $f) {
        $s .= (string)@filemtime(AR_ROOT . '/' . $f) . '|';
    }
    $s .= (string)@filemtime(config_file()) . '|' . date('Ymd') . '|';
    return substr(md5($s), 0, 10);
}

function clear_page_cache(): void
{
    foreach (glob(cache_dir() . '/*.html') ?: [] as $f) {
        @unlink($f);
    }
}

/** @return array{0: bool, 1: string}|null [noindex, html] */
function read_page_cache(string $key): ?array
{
    $f = cache_dir() . '/' . $key . '-' . page_build_id() . '.html';
    if (!is_file($f) || filemtime($f) < time() - 6 * 3600) {
        return null;
    }
    $raw = (string)@file_get_contents($f);
    $nl = strpos($raw, "\n");
    if ($nl === false) {
        return null;
    }
    $meta = json_decode(substr($raw, 0, $nl), true);
    return [!empty($meta['noindex']), substr($raw, $nl + 1)];
}

function write_page_cache(string $key, string $html, bool $noindex): void
{
    $dir = cache_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
        return;
    }
    $build = page_build_id();
    $tmp = $dir . '/.tmp-' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, json_encode(['noindex' => $noindex]) . "\n" . $html, LOCK_EX) === false) {
        return;
    }
    @rename($tmp, $dir . '/' . $key . '-' . $build . '.html');
    foreach (glob($dir . '/' . $key . '-*.html') ?: [] as $old) {
        if (!str_ends_with($old, '-' . $build . '.html')) {
            @unlink($old);
        }
    }
}

function img_attrs(string $name): string
{
    if (upload_url($name) === '') {
        return '';
    }
    $i = @getimagesize(AR_ROOT . '/uploads/' . $name);
    return $i ? ' width="' . (int)$i[0] . '" height="' . (int)$i[1] . '"' : '';
}

/** Fokuspunkt „x,y“ (Prozent) → CSS object-position. */
function focus_pos(string $f): string
{
    return preg_match('~^(\d{1,3}(?:\.\d)?),(\d{1,3}(?:\.\d)?)$~', $f, $m) ? $m[1] . '% ' . $m[2] . '%' : '50% 50%';
}

function focus_valid(string $f): bool
{
    return (bool)preg_match('~^\d{1,3}(?:\.\d)?,\d{1,3}(?:\.\d)?$~', $f);
}

/** Fokuspunkte je Bilddatei aus der Mediathek: Dateiname => „x,y“. */
function image_focus_map(bool $reset = false): array
{
    static $m = null;
    if ($m === null || $reset) {
        if ($reset) {
            settings_rows(true);
        }
        $raw = settings_rows()['_focus']['data'] ?? null;
        $m = json_arr(is_string($raw) ? $raw : null) ?? [];
    }
    return $m;
}

/** Fokuspunkt eines Bildes in der Mediathek setzen (leer = entfernen). */
function image_focus_set(string $name, string $focus, string $who): void
{
    $m = image_focus_map(true);
    if (focus_valid($focus)) {
        $m[$name] = $focus;
    } else {
        unset($m[$name]);
    }
    save_setting('_focus', $m, $who);
    image_focus_map(true);
    if (function_exists('clear_page_cache')) {
        clear_page_cache();
    }
}

/** *kursiv*, **GROSS**, ==Akzent== → HTML (alles andere wird maskiert). */
function mk(string $s): string
{
    $s = e($s);
    $s = preg_replace('~==(.+?)==~u', '<span class="mk-a">$1</span>', $s);
    $s = preg_replace('~\*\*(.+?)\*\*~u', '<span class="mk-c">$1</span>', $s);
    $s = preg_replace('~\*(.+?)\*~u', '<span class="mk-i">$1</span>', $s);
    return $s;
}

function ent(string $s): string
{
    return implode('', array_map(fn($c) => '&#' . ord($c) . ';', str_split($s)));
}

/**
 * E-Mail-Adresse für Impressum/Datenschutz: nirgends im Quelltext lesbar. Name und Domain stehen rückwärts und
 * Base64-kodiert in Datenattributen; das Seitenskript setzt daraus beim Laden den Link zusammen. Ohne JavaScript
 * (und für Screenreader beim Laden) steht die Adresse als „name (at) domain.de“ da.
 * $text = frei gewählter Linktext (leer = die Adresse selbst).
 */
function mail_span(string $addr, string $text = ''): string
{
    [$l, $d] = explode('@', $addr, 2);
    $fb = e($l . ' (at) ' . $d);
    $attr = ' data-p="' . base64_encode(strrev($l)) . '" data-q="' . base64_encode(strrev($d)) . '"';
    if ($text === '') {
        return '<span class="am"' . $attr . '><span class="am-fb">' . $fb . '</span></span>';
    }
    return '<span class="am"' . $attr . '><span class="am-t">' . $text . '</span> <span class="am-fb">(' . $fb . ')</span></span>';
}

function legal_inline(string $s): string
{
    $tokens = [];
    $keep = function (string $html) use (&$tokens): string {
        $tokens[] = $html;
        return "\x01" . (count($tokens) - 1) . "\x02";
    };
    $s = e(preg_replace('~[\x01\x02]~', '', $s));
    // [Text](Ziel): Webadresse, E-Mail, Seite der Website („legal:impressum“, „legal:datenschutz“) oder interner Pfad
    $s = preg_replace_callback('~\[([^\]\n]+)\]\(([^)\s]+)\)~u', function ($m) use ($keep) {
        $text = $m[1];
        $u = html_entity_decode($m[2], ENT_QUOTES);
        $isAddr = preg_match('~^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$~', html_entity_decode($text, ENT_QUOTES)) === 1;
        if (preg_match('~^legal:(impressum|datenschutz)$~', $u, $p)) {
            return $keep('<a href="' . e(legal_url($p[1])) . '">' . $text . '</a>');
        }
        if (stripos($u, 'mailto:') === 0) {
            $to = preg_replace('~\?.*$~', '', substr($u, 7));
            if (!preg_match('~^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$~', (string)$to)) {
                return $m[0];
            }
            return $keep(mail_span((string)$to, $isAddr ? '' : $text));
        }
        if (preg_match('~^https?://~i', $u)) {
            return $keep('<a href="' . e($u) . '" target="_blank" rel="noopener noreferrer">' . $text . '</a>');
        }
        if (preg_match('~^[/#]~', $u)) {
            return $keep('<a href="' . e($u) . '">' . $text . '</a>');
        }
        return $m[0];
    }, $s);
    $s = preg_replace('~\*\*(.+?)\*\*~us', '<strong>$1</strong>', $s);
    // E-Mail-Adressen im Text: automatisch geschützt (siehe mail_span)
    $s = preg_replace_callback('~[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}~', fn($m) => mail_span($m[0]), $s);
    // URLs und www.-Adressen verlinken
    $s = preg_replace_callback('~\b((?:https?://|www\.)[^\s<]+[^\s<.,;:)\]])~u', function ($m) {
        $u = $m[1];
        $href = str_starts_with($u, 'www.') ? 'https://' . $u : $u;
        return '<a href="' . $href . '" target="_blank" rel="noopener noreferrer">' . $u . '</a>';
    }, $s);
    return preg_replace_callback('~\x01(\d+)\x02~', fn($m) => $tokens[(int)$m[1]] ?? '', $s);
}

function legal_html(string $text): string
{
    $out = '';
    foreach (preg_split('~\n\s*\n~', trim(str_replace("\r\n", "\n", $text))) as $block) {
        $block = trim($block);
        if ($block === '') {
            continue;
        }
        if (str_starts_with($block, '## ')) {
            $out .= '<h2>' . e(trim(substr($block, 3))) . '</h2>';
        } elseif (preg_match('~^- ~', $block)) {
            $out .= '<ul>';
            foreach (explode("\n", $block) as $li) {
                $out .= '<li>' . legal_inline(preg_replace('~^- ~', '', $li)) . '</li>';
            }
            $out .= '</ul>';
        } else {
            $out .= '<p>' . nl2br(legal_inline($block)) . '</p>';
        }
    }
    return $out;
}

function abs_url(string $path): string
{
    return rtrim((string)cfg('site_url'), '/') . $path;
}

function lines_of(string $s): array
{
    return array_values(array_filter(array_map('trim', preg_split('~\R~', $s) ?: [])));
}

function prune(array $a): array
{
    foreach ($a as $k => $v) {
        if (is_array($v)) {
            $a[$k] = prune($v);
        }
        if ($a[$k] === '' || $a[$k] === null || $a[$k] === []) {
            unset($a[$k]);
        }
    }
    return $a;
}


// ---------- Bilder ----------

/** Bild mit Größenvarianten (srcset), Maßen und Alt-Text. $focus = Fokuspunkt „x,y“ (optional). */
function pic(string $name, string $alt, string $class = '', string $sizes = '100vw', bool $eager = false, string $focus = ''): string
{
    $url = upload_url($name);
    if ($url === '') {
        return '';
    }
    $set = $name !== '' && str_ends_with($name, '.pdf') ? [] : img_width_set($name, [480, 720, 1080, 1440]);
    // Fokuspunkt: zuerst der des Feldes (falls dort gesetzt), sonst der des Bildes in der Mediathek
    $fo = focus_valid($focus) ? $focus : (string)(image_focus_map()[$name] ?? '');
    $style = $fo !== '' && focus_valid($fo) ? ' style="object-position:' . e(focus_pos($fo)) . '"' : '';
    return '<img src="' . e($url) . '"' . (isset($set['srcset']) ? ' srcset="' . e($set['srcset']) . '" sizes="' . e($sizes) . '"' : '') . img_attrs($name)
        . ' alt="' . e($alt) . '"' . ($class !== '' ? ' class="' . e($class) . '"' : '') . $style . ($eager ? ' fetchpriority="high"' : ' loading="lazy" decoding="async"') . '>';
}

// ---------- Datum ----------

function month_names(): array
{
    return current_lang() === 'en'
        ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
        : ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
}

function month_short(): array
{
    return current_lang() === 'en'
        ? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
        : ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];
}

function weekday_short(): array
{
    return current_lang() === 'en' ? ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] : ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
}

/** Wochentag ausgeschrieben („Sonntag“ bzw. „Sunday“). */
function weekday_name(int $ts): string
{
    $n = (int)date('N', $ts) - 1;
    return current_lang() === 'en'
        ? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$n]
        : ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'][$n];
}

/** Wochentag abgekürzt („So“ bzw. „Sun“). */
function weekday_abbr(int $ts): string
{
    $n = (int)date('N', $ts) - 1;
    return current_lang() === 'en' ? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][$n] : ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'][$n];
}

/** „Sonntag, 20. Dezember 2026“ bzw. „Sunday, 20 December 2026“. */
function date_wd(int $ts): string
{
    return weekday_name($ts) . ', ' . date_long($ts);
}

/** „20. Dezember 2026“ bzw. „20 December 2026“ aus einem Zeitstempel. */
function date_long(int $ts): string
{
    $m = month_names()[(int)date('n', $ts) - 1];
    return current_lang() === 'en' ? date('j', $ts) . ' ' . $m . ' ' . date('Y', $ts) : date('j', $ts) . '. ' . $m . ' ' . date('Y', $ts);
}

/** „17:00“ bzw. „5:00 pm“. */
function time_label(int $ts): string
{
    return current_lang() === 'en' ? date('g:i a', $ts) : date('H:i', $ts);
}

// ---------- Inhalte der Seiten ----------

/** Pressestimmen (sichtbare, in Listenreihenfolge). */
function quotes_all(): array
{
    return items_shown('quotes');
}

/** Absätze (durch Leerzeilen getrennt) als HTML. */
function paragraphs(string $text): string
{
    $out = '';
    foreach (preg_split('~\n\s*\n~', trim(str_replace("\r\n", "\n", $text))) as $p) {
        $p = trim($p);
        if ($p !== '') {
            $out .= '<p>' . nl2br(e($p)) . '</p>';
        }
    }
    return $out;
}

/** Zeilen einer Adresse als HTML. */
function addr_html(string $a): string
{
    return implode('<br>', array_map('e', lines_of($a)));
}

/** Repertoire nach Kategorie: [Schlüssel => Zeilen]. */
function repertoire_groups(): array
{
    $out = array_fill_keys(array_keys(repertoire_categories()), []);
    foreach (items_shown('repertoire') as $r) {
        $c = isset($out[$r['category']]) ? $r['category'] : 'oper';
        $out[$c][] = $r;
    }
    return $out;
}

/** Strukturierte Daten (JSON-LD): Person, WebSite und kommende Termine. */
function build_jsonld(array $seo, array $site, array $socialUrls, array $events): string
{
    $name = trim($site['first'] . ' ' . $site['last']);
    $pid = abs_url('/#person');
    $same = array_values(array_unique(array_filter(array_merge(lines_of((string)$seo['same_as']), $socialUrls))));
    $hero = setting('hero');
    $person = [
        '@type' => 'Person', '@id' => $pid, 'name' => $name, 'url' => abs_url('/'),
        'jobTitle' => $seo['job_title'], 'description' => $seo['description'],
        'image' => upload_url((string)$hero['photo']) ? abs_url(upload_url((string)$hero['photo'])) : '',
        'homeLocation' => $seo['location'] ? ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $seo['location'], 'addressCountry' => strtoupper((string)$seo['country'])]] : '',
        'sameAs' => $same, 'knowsAbout' => lines_of((string)$seo['knows_about']),
    ];
    // Aus der Vita: Geburtsdatum und -ort („27.06.1986 in Essen“) sowie die Hochschule
    $vitaD = setting('vita');
    if (preg_match('~^(\d{1,2})\.(\d{1,2})\.(\d{4})\s+in\s+(.+)$~u', trim((string)($vitaD['born'] ?? '')), $bm)) {
        $person['birthDate'] = sprintf('%04d-%02d-%02d', $bm[3], $bm[2], $bm[1]);
        $person['birthPlace'] = ['@type' => 'Place', 'name' => trim($bm[4])];
    }
    if (stripos((string)($vitaD['education'] ?? ''), 'Folkwang') !== false) {
        $person['alumniOf'] = ['@type' => 'CollegeOrUniversity', 'name' => 'Folkwang Universität der Künste', 'url' => 'https://www.folkwang-uni.de/'];
    }
    $graph = [
        $person,
        ['@type' => 'WebSite', '@id' => abs_url('/#website'), 'url' => abs_url(current_lang() === 'en' ? '/en/' : '/'), 'name' => $seo['title'], 'inLanguage' => current_lang(), 'publisher' => ['@id' => $pid]],
    ];
    foreach (array_slice($events, 0, 10) as $ev) {
        $graph[] = [
            '@type' => 'Event', 'name' => $ev['title'], 'startDate' => event_all_day($ev) ? date('Y-m-d', (int)$ev['_start']) : date('c', (int)$ev['_start']), 'endDate' => $ev['_end'] ? (event_all_day($ev) ? date('Y-m-d', (int)$ev['_end']) : date('c', (int)$ev['_end'])) : '',
            'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => $ev['location'] ? ['@type' => 'Place', 'name' => $ev['location'], 'address' => $ev['location']] : '',
            'performer' => ['@id' => $pid],
        ];
    }
    return (string)json_encode(['@context' => 'https://schema.org', '@graph' => array_map('prune', $graph)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

/** Postanschrift aus zwei bis drei Zeilen („Straße“, „PLZ Ort“, „Land“) für Schema.org. */
function jsonld_address(string $addr): array
{
    $l = lines_of($addr);
    if (!$l) {
        return [];
    }
    $a = ['@type' => 'PostalAddress', 'streetAddress' => $l[0]];
    if (isset($l[1]) && preg_match('~^(?:[A-Z]{1,2}-)?(\d{4,5})\s+(.+?)(?:\s*\(([A-Z]{2})\))?$~u', $l[1], $m)) {
        $a['postalCode'] = $m[1];
        $loc = array_map('trim', explode(',', $m[2]));
        $a['addressLocality'] = $loc[0];
        if (isset($loc[1]) && $loc[1] !== '') {
            $a['addressCountry'] = $loc[1];
        }
    } elseif (isset($l[1])) {
        $a['addressLocality'] = $l[1];
    }
    if (isset($l[2])) {
        $a['addressCountry'] = $l[2];
    }
    return $a;
}

/**
 * Strukturierte Daten (JSON-LD) für jede Seite: Person und WebSite, Seitentyp mit Brotkrumen und je nach Seite
 * Termine (Event), Videos (VideoObject), Fotos mit Urheber (ImageObject) und Ansprechpartner (ContactPoint).
 */
function build_jsonld_page(string $route, array $seo, array $site, array $socialUrls, array $events, string $pageTitle, string $pageDesc): string
{
    if ($route === 'notfound') {
        return '';
    }
    $L = current_lang();
    $name = trim($site['first'] . ' ' . $site['last']);
    $pid = abs_url('/#person');
    $home = abs_url($L === 'en' ? '/en/' : '/');
    $url = abs_url(page_path($L, $route));
    $same = array_values(array_unique(array_filter(array_merge(lines_of((string)$seo['same_as']), $socialUrls))));
    $hero = setting('hero');
    $heroImg = upload_url((string)$hero['photo']) ? abs_url(upload_url((string)$hero['photo'])) : '';
    $vita = setting('vita');
    $full = in_array($route, ['home', 'vita', 'kontakt'], true);
    $person = ['@type' => 'Person', '@id' => $pid, 'name' => $name, 'url' => abs_url('/')];
    if ($full) {
        $person += [
            'jobTitle' => $seo['job_title'], 'description' => $seo['description'], 'image' => $heroImg,
            'homeLocation' => $seo['location'] ? ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $seo['location'], 'addressCountry' => strtoupper((string)$seo['country'])]] : '',
            'sameAs' => $same, 'knowsAbout' => lines_of((string)$seo['knows_about']),
        ];
        // Geburtsdatum und -ort („27.06.1986 in Essen“) sowie die Hochschule aus der Vita
        if (preg_match('~^(\d{1,2})\.(\d{1,2})\.(\d{4})\s+in\s+(.+)$~u', trim((string)($vita['born'] ?? '')), $bm)) {
            $person['birthDate'] = sprintf('%04d-%02d-%02d', $bm[3], $bm[2], $bm[1]);
            $person['birthPlace'] = ['@type' => 'Place', 'name' => trim($bm[4])];
        }
        if (stripos((string)($vita['education'] ?? ''), 'Folkwang') !== false) {
            $person['alumniOf'] = ['@type' => 'CollegeOrUniversity', 'name' => 'Folkwang Universität der Künste', 'url' => 'https://www.folkwang-uni.de/'];
        }
    }
    $siteNode = ['@type' => 'WebSite', '@id' => abs_url('/#website'), 'url' => $home, 'name' => $seo['title'], 'inLanguage' => $L, 'publisher' => ['@id' => $pid]];
    $types = ['vita' => 'ProfilePage', 'kontakt' => 'ContactPage', 'presse' => 'CollectionPage', 'repertoire' => 'CollectionPage', 'auftritte' => 'CollectionPage', 'media' => 'CollectionPage'];
    $page = ['@type' => $types[$route] ?? 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $pageTitle, 'description' => $pageDesc, 'inLanguage' => $L,
        'isPartOf' => ['@id' => abs_url('/#website')], 'breadcrumb' => ['@id' => $url . '#breadcrumb']];
    if (in_array($route, ['home', 'vita'], true)) {
        $page[$route === 'vita' ? 'mainEntity' : 'about'] = ['@id' => $pid];
    }
    if ($heroImg !== '') {
        $page['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $heroImg];
    }
    $labels = ['vita' => 'Vita', 'presse' => 'Presse', 'repertoire' => 'Repertoire', 'auftritte' => 'Auftritte', 'media' => 'Media', 'kontakt' => 'Kontakt', 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz'];
    $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => tr('Home'), 'item' => $home]];
    if ($route !== 'home') {
        $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => tr($labels[$route] ?? $pageTitle), 'item' => $url];
    }
    $graph = [$person, $siteNode, $page, ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $crumbs]];

    // Termine: nur auf der Seite „Auftritte“ (nicht doppelt auf der Startseite), jeder mit eigenem Anker
    if ($route === 'auftritte') {
        foreach (array_slice($events, 0, 60) as $ev) {
            $place = event_place($ev);
            $graph[] = array_filter([
                '@type' => 'Event', 'name' => $ev['title'], 'url' => $url . '#termin-' . (int)($ev['_id'] ?? 0),
                'startDate' => event_all_day($ev) ? date('Y-m-d', (int)$ev['_start']) : date('c', (int)$ev['_start']),
                'endDate' => $ev['_end'] ? (event_all_day($ev) ? date('Y-m-d', (int)$ev['_end']) : date('c', (int)$ev['_end'])) : '',
                'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => $ev['location'] ? ['@type' => 'Place', 'name' => $place, 'address' => event_postal((string)$ev['location'], $place)] : '',
                'performer' => ['@id' => $pid],
                'organizer' => $place !== '' ? ['@type' => 'Organization', 'name' => $place] : '',
            ], fn($v) => $v !== '' && $v !== null);
        }
    }
    // Videos
    if ($route === 'media') {
        // Google verlangt Datum MIT Uhrzeit und Zeitzone (ISO 8601); fehlt das Datum, gilt das letzte Aktualisieren des Eintrags
        $uploadDate = function (array $v): string {
            $d = (string)($v['yt_date'] ?? '');
            $ts = preg_match('~^\d{4}-\d{2}-\d{2}$~', $d) ? strtotime($d . ' 00:00:00') : false;
            return date('c', $ts !== false ? $ts : ((int)($v['_updated'] ?? 0) ?: time()));
        };
        foreach (array_slice(videos_shown(), 0, 25) as $v) {
            $th = trim((string)$v['thumb']) !== '' ? abs_url(upload_url((string)$v['thumb'])) : 'https://i.ytimg.com/vi/' . $v['yt_id'] . '/hqdefault.jpg';
            $graph[] = [
                '@type' => 'VideoObject', 'name' => $v['_title'], 'description' => $v['_title'] . ' – ' . $name,
                'thumbnailUrl' => $th, 'uploadDate' => $uploadDate($v),
                'embedUrl' => 'https://www.youtube-nocookie.com/embed/' . $v['yt_id'], 'contentUrl' => 'https://www.youtube.com/watch?v=' . $v['yt_id'],
                'publisher' => ['@id' => $pid],
            ] + (preg_match('~^PT(\\d+H)?(\\d+M)?(\\d+S)?$~', (string)($v['duration'] ?? '')) ? ['duration' => $v['duration']] : []);
        }
        // Fotos mit Urheber und Bildnachweis
        foreach (array_slice(items_shown('gallery'), 0, 40) as $g) {
            if (upload_url((string)$g['image']) === '') {
                continue;
            }
            $cr = trim((string)$g['credit']);
            $graph[] = [
                '@type' => 'ImageObject', 'contentUrl' => abs_url(upload_url((string)$g['image'])), 'name' => $g['alt'], 'caption' => $g['alt'],
                'creator' => $cr !== '' ? ['@type' => 'Person', 'name' => $cr, 'url' => safe_url((string)$g['credit_url'])] : '',
                'creditText' => $cr, 'copyrightNotice' => $cr !== '' ? '© ' . $cr : '', 'about' => ['@id' => $pid],
            ];
        }
    }
    // Kontakt: Management und Agenturen
    if ($route === 'kontakt') {
        $contact = setting('contact');
        $cps = [];
        foreach (items_shown('agencies') as $a) {
            $cps[] = [
                '@type' => 'ContactPoint', 'contactType' => trim((string)$a['role']) !== '' ? $a['role'] : 'management', 'name' => $a['name'],
                'telephone' => trim((string)$a['phone']), 'url' => safe_url((string)$a['url']),
            ];
            $graph[] = [
                '@type' => 'Organization', '@id' => $url . '#agency-' . (int)($a['_id'] ?? 0), 'name' => $a['name'], 'description' => $a['role'],
                'address' => jsonld_address((string)$a['address']), 'telephone' => trim((string)$a['phone']), 'url' => safe_url((string)$a['url']),
            ];
        }
        foreach ($graph as $k => $node) {
            if (($node['@id'] ?? '') === $pid) {
                if (trim((string)($contact['email'] ?? '')) !== '' || $cps) {
                    $graph[$k]['contactPoint'] = array_merge($cps, trim((string)($contact['email'] ?? '')) !== '' ? [['@type' => 'ContactPoint', 'contactType' => 'direct', 'telephone' => trim((string)($contact['phone'] ?? ''))]] : []);
                }
                if (trim((string)($contact['address'] ?? '')) !== '') {
                    $graph[$k]['address'] = jsonld_address((string)$contact['address']);
                }
            }
        }
    }
    return (string)json_encode(['@context' => 'https://schema.org', '@graph' => array_map('prune', $graph)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}


/** Name oder Logo links in der Navigation. Logo vor Text; ohne beides entfällt der Bereich und das Menü rückt nach links. */
function brand_html(array $b, string $href): string
{
    $logo = trim((string)($b['brand_logo'] ?? ''));
    $url = $logo !== '' ? upload_url($logo) : '';
    if ($url !== '') {
        return '<a class="logo logo-img" href="' . e($href) . '"><img src="' . e($url) . '" alt="' . e((string)($b['brand_logo_alt'] ?? '')) . '"' . img_attrs($logo) . '></a>';
    }
    $t = trim((string)($b['brand_text'] ?? ''));
    if ($t === '') {
        return '';
    }
    if (preg_match('~^(\S+\.)\s+(.+)$~u', $t, $m)) {
        return '<a class="logo" href="' . e($href) . '"><span class="it">' . e($m[1]) . '</span> ' . e($m[2]) . '</a>';
    }
    return '<a class="logo" href="' . e($href) . '">' . e($t) . '</a>';
}


/** Kurzer Fotohinweis („Fotografie: Name“, Name als Link, falls eine Adresse eingetragen ist). */
function photo_credit_html(array $contact): string
{
    $name = trim((string)($contact['photo_name'] ?? ''));
    if ($name === '') {
        return '';
    }
    $u = safe_url((string)($contact['photo_url'] ?? ''));
    $who = $u !== '' ? '<a href="' . e($u) . '" target="_blank" rel="noopener noreferrer">' . e($name) . '</a>' : e($name);
    return e((string)$contact['photo_label']) . ': ' . $who;
}


/** Link „(Quelle)“ am Ende eines Zitats, wenn bei der Pressestimme eine Adresse eingetragen ist. */
function quote_source_html(array $q): string
{
    $u = safe_url((string)($q['url'] ?? ''));
    if ($u === '' || !preg_match('~^https?://~i', $u)) {
        return '';
    }
    return ' <a class="q-src" href="' . e($u) . '" target="_blank" rel="noopener noreferrer">(' . e(tr('Quelle')) . ')</a>';
}
