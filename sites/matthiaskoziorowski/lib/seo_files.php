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
    $t = max((int)q('SELECT MAX(updated_at) FROM ar_items')->fetchColumn(), (int)q("SELECT MAX(updated_at) FROM ar_settings WHERE grp <> '_migrations'")->fetchColumn());
    $mod = date('c', $t ?: time());
    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    foreach (site_pages() + legal_pages() as $key => $paths) {
        $alt = '<xhtml:link rel="alternate" hreflang="de" href="' . e(abs_url($paths[0])) . '"/><xhtml:link rel="alternate" hreflang="en" href="' . e(abs_url($paths[1])) . '"/><xhtml:link rel="alternate" hreflang="x-default" href="' . e(abs_url($paths[0])) . '"/>';
        $prio = $key === 'home' ? '1.0' : (isset(legal_pages()[$key]) ? '0.2' : '0.7');
        foreach ([0, 1] as $i) {
            $out .= '<url><loc>' . e(abs_url($paths[$i])) . '</loc><lastmod>' . $mod . '</lastmod><priority>' . $prio . '</priority>' . $alt . '</url>' . "\n";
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
    $md .= '- [English version](' . abs_url('/home-en/') . ")\n- [Impressum](" . abs_url('/impressum/') . ")\n";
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
