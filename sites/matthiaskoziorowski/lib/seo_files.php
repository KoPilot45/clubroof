<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/render.php';

function text_out(string $body, string $type = 'text/plain'): never
{
    header('Content-Type: ' . $type . '; charset=utf-8');
    header('Cache-Control: no-cache');
    header('X-Content-Type-Options: nosniff');
    echo $body;
    exit;
}

function robots_txt(): string
{
    $seo = setting('seo');
    if ($seo['noindex']) {
        return "User-agent: *\nDisallow: /\n";
    }
    $o = "# robots.txt – wird aus dem Admin (SEO & Suche) erzeugt\nUser-agent: *\nAllow: /\nDisallow: /admin/\n\n";
    if ($seo['ai_bots'] === 'block') {
        $o .= "# KI-Training: gesperrt. Suche und Assistenten auf Nutzeranfrage bleiben möglich.\n";
        foreach (['GPTBot', 'ClaudeBot', 'anthropic-ai', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bytespider', 'Meta-ExternalAgent', 'cohere-ai', 'Diffbot', 'Omgilibot', 'ImagesiftBot'] as $bot) {
            $o .= "User-agent: $bot\nDisallow: /\n\n";
        }
    }
    $extra = trim((string)$seo['robots_extra']);
    if ($extra !== '') {
        $o .= $extra . "\n\n";
    }
    return $o . 'Sitemap: ' . abs_url('/sitemap.xml') . "\n";
}

function sitemap_xml(): ?string
{
    if (setting('seo')['noindex']) {
        return null;
    }
    // Echtes Änderungsdatum je Seite: letzte Bearbeitung der Bereiche, die auf der Seite stehen (plus Navigation und Footer auf allen Seiten)
    $common = ['groups' => ['footer', 'nav_brand', 'seo'], 'colls' => ['navigation']];
    $src = [
        'home' => ['groups' => ['hero', 'home'], 'colls' => ['quotes', 'events', 'social']],
        'vita' => ['groups' => ['vita'], 'colls' => []],
        'presse' => ['groups' => ['pg_presse'], 'colls' => ['quotes']],
        'repertoire' => ['groups' => ['pg_repertoire'], 'colls' => ['repertoire']],
        'auftritte' => ['groups' => ['pg_auftritte', 'integrations'], 'colls' => ['events']],
        'media' => ['groups' => ['pg_media', 'media', 'consent'], 'colls' => ['videos', 'gallery']],
        'kontakt' => ['groups' => ['pg_kontakt', 'contact'], 'colls' => ['agencies', 'social']],
        'impressum' => ['groups' => ['legal'], 'colls' => []],
        'datenschutz' => ['groups' => ['legal'], 'colls' => []],
    ];
    $lastmod = function (string $key) use ($src, $common): string {
        $g = array_merge($common['groups'], $src[$key]['groups'] ?? []);
        $c = array_merge($common['colls'], $src[$key]['colls'] ?? []);
        $ph = fn(array $a) => implode(',', array_fill(0, count($a), '?'));
        $t = max(
            (int)q('SELECT MAX(updated_at) FROM ar_items WHERE coll IN (' . $ph($c) . ')', $c)->fetchColumn(),
            (int)q('SELECT MAX(updated_at) FROM ar_settings WHERE grp IN (' . $ph($g) . ')', $g)->fetchColumn()
        );
        return date('c', $t ?: time());
    };
    // Bilder je Seite (Originaldateien der sichtbaren Fotos, ohne Größenvarianten)
    $imgOf = function (string $key): array {
        $names = [];
        switch ($key) {
            case 'home':
                $names = [setting('hero')['photo'] ?? '', setting('home')['about_photo'] ?? ''];
                break;
            case 'vita':
                $names = [setting('vita')['portrait'] ?? '', setting('vita')['band_photo'] ?? ''];
                break;
            case 'presse':
                $names = [setting('pg_presse')['press_photo'] ?? ''];
                break;
            case 'repertoire':
                $names = [setting('pg_repertoire')['rep_photo'] ?? ''];
                break;
            case 'auftritte':
                $names = [setting('pg_auftritte')['ev_photo'] ?? ''];
                break;
            case 'media':
                $names = array_column(items_shown('gallery'), 'image');
                break;
            case 'kontakt':
                $names = [setting('pg_kontakt')['contact_photo'] ?? ''];
                break;
        }
        $out = [];
        foreach ($names as $n) {
            $n = trim((string)$n);
            if (preg_match('~^[a-z0-9_-]+\.(jpg|png|webp)$~', $n) && is_file(AR_ROOT . '/uploads/' . $n)) {
                $out[$n] = abs_url('/uploads/' . $n);
            }
        }
        return array_values($out);
    };
    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?xml-stylesheet type="text/xsl" href="/sitemap.xsl"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach (site_pages() + legal_pages() as $key => $paths) {
        $mod = $lastmod($key);
        $imgs = '';
        foreach ($imgOf($key) as $iu) {
            $imgs .= "    <image:image><image:loc>" . e($iu) . "</image:loc></image:image>\n";
        }
        $alt = '    <xhtml:link rel="alternate" hreflang="de" href="' . e(abs_url($paths[0])) . '"/>' . "\n"
            . '    <xhtml:link rel="alternate" hreflang="en" href="' . e(abs_url($paths[1])) . '"/>' . "\n"
            . '    <xhtml:link rel="alternate" hreflang="x-default" href="' . e(abs_url($paths[0])) . '"/>' . "\n";
        foreach ([0, 1] as $i) {
            $out .= "  <url>\n    <loc>" . e(abs_url($paths[$i])) . "</loc>\n    <lastmod>" . $mod . "</lastmod>\n" . $alt . $imgs . "  </url>\n";
        }
    }
    return $out . "</urlset>\n";
}

function llms_txt(): ?string
{
    $seo = setting('seo');
    if ($seo['noindex'] || !$seo['llms_enabled']) {
        return null;
    }
    $site = setting('site');
    $vita = setting('vita');
    $name = trim($site['first'] . ' ' . $site['last']);
    $summary = trim((string)$seo['llms_summary']) !== '' ? trim((string)$seo['llms_summary']) : trim((string)$seo['description']);
    $md = "# $name\n\n";
    if ($summary !== '') {
        $md .= '> ' . str_replace("\n", ' ', $summary) . "\n\n";
    }
    $md .= $seo['job_title'] . ($seo['location'] ? ', ' . $seo['location'] : '') . ".\n\n";
    foreach ([$vita['lead'], $vita['engagements']] as $p) {
        if (trim((string)$p) !== '') {
            $md .= trim((string)$p) . "\n\n";
        }
    }
    $topics = lines_of((string)$seo['knows_about']);
    if ($topics) {
        $md .= '**Themen:** ' . implode(', ', $topics) . "\n\n";
    }
    $quotes = array_filter(items_shown('quotes'), fn($c) => !empty($c['favorite']));
    if ($quotes) {
        $md .= "## Pressestimmen (Auswahl)\n\n";
        foreach ($quotes as $c) {
            $md .= '- „' . trim(str_replace("\n", ' ', (string)$c['text'])) . '“ – ' . $c['medium'] . ($c['issue'] !== '' ? ', ' . $c['issue'] : '') . ($c['production'] !== '' ? ' (' . $c['production'] . ')' : '') . "\n";
        }
        $md .= "\n";
    }
    $md .= "## Seiten\n\n";
    foreach (site_pages() as $key => $paths) {
        $md .= '- [' . $paths[2] . '](' . abs_url($paths[0]) . ")\n";
    }
    $md .= '- [English version](' . abs_url('/en/') . ")\n- [Impressum](" . abs_url('/impressum/') . ")\n";
    if (trim((string)$seo['llms_extra']) !== '') {
        $md .= "\n## Hinweise\n\n" . trim((string)$seo['llms_extra']) . "\n";
    }
    return $md;
}

/** Schreibt robots.txt, sitemap.xml und llms.txt als echte Dateien (funktioniert ohne Rewrite-Regeln). */
function regenerate_seo_files(): void
{
    $files = ['robots.txt' => robots_txt(), 'sitemap.xml' => sitemap_xml(), 'llms.txt' => llms_txt()];
    foreach ($files as $name => $content) {
        $path = AR_ROOT . '/' . $name;
        if ($content === null) {
            if (is_file($path)) {
                @unlink($path);
            }
        } elseif (!is_file($path) || file_get_contents($path) !== $content) {
            @file_put_contents($path, $content, LOCK_EX);
        }
    }
}

function serve_robots(): never
{
    text_out(robots_txt());
}

function serve_sitemap(): never
{
    $x = sitemap_xml();
    if ($x === null) {
        http_response_code(404);
        text_out("Nicht verfügbar.\n");
    }
    text_out($x, 'application/xml');
}

function serve_llms(): never
{
    $m = llms_txt();
    if ($m === null) {
        http_response_code(404);
        text_out("Nicht verfügbar.\n");
    }
    text_out($m, 'text/markdown');
}
