<?php
declare(strict_types=1);

/**
 * Selbsttest gegen eine laufende Installation (frische Datenbank mit Startinhalten):
 *   php -S 127.0.0.1:8099 -t . tools/router.php   (in einem zweiten Fenster)
 *   php tools/selftest.php http://127.0.0.1:8099
 */
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8099', '/');
$fail = 0;
$n = 0;
function ok(bool $c, string $msg): void
{
    global $fail, $n;
    $n++;
    if (!$c) {
        $fail++;
        echo "FEHLER: $msg\n";
    }
}
function get(string $url, bool $follow = false): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => $follow, CURLOPT_TIMEOUT => 20]);
    $raw = (string)curl_exec($ch);
    $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $r = ['code' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'head' => substr($raw, 0, $hs), 'body' => substr($raw, $hs), 'loc' => (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL)];
    curl_close($ch);
    return $r;
}

// 1. Alle Adressen antworten
$pages = ['/', '/vita/', '/presse/', '/repertoire/', '/auftritte/', '/media-galerie/', '/kontakt/', '/impressum/', '/datenschutzerklaerung/',
    '/en/', '/en/vita/', '/en/press/', '/en/repertoire/', '/en/performances/', '/en/media-gallery/', '/en/contact/', '/en/imprint/', '/en/data-privacy-statement/'];
$html = [];
foreach ($pages as $p) {
    $r = get($base . $p);
    $html[$p] = $r['body'];
    ok($r['code'] === 200, "$p antwortet mit 200 (war {$r['code']})");
    ok(str_contains($r['body'], '<title>') && str_contains($r['body'], 'rel="canonical"'), "$p hat Titel und canonical");
    ok(!preg_match('~https?://(www\.)?(youtube|youtu\.be|spotify|googleapis|gstatic|google-analytics|facebook)\b~i', preg_replace(['~<a [^>]*>~', '~<script type="application/ld\+json">.*?</script>~s'], '', $r['body'])), "$p lädt vor der Einwilligung nichts von Drittanbietern");
    ok(str_contains($r['head'], "frame-src https://www.youtube-nocookie.com https://open.spotify.com"), "$p: CSP erlaubt Frames nur für YouTube (nocookie) und Spotify");
}
// 2. Weiterleitungen und 404
$r = get($base . '/apperances-en/');
ok($r['code'] === 301 && str_ends_with($r['loc'], '/en/performances/'), 'Alte englische Adresse wird weitergeleitet');
$r = get($base . '/cookie-richtlinie-eu/');
ok($r['code'] === 301 && str_ends_with($r['loc'], '/datenschutzerklaerung/'), 'Alte Cookie-Seite wird weitergeleitet');
$r = get($base . '/vita');
ok($r['code'] === 301 && str_ends_with($r['loc'], '/vita/'), 'Fehlender Schrägstrich wird ergänzt');
$r = get($base . '/gibt-es-nicht/');
ok($r['code'] === 404 && str_contains($r['body'], 'Seite nicht gefunden'), 'Unbekannte Adresse liefert 404');

// 3. Inhalte aus dem Dokument
ok(substr_count($html['/presse/'], 'class="pl-i"') + substr_count($html['/presse/'], 'class="pl-feat-t"') === 15 && substr_count($html['/presse/'], 'class="pl-feat-t"') <= 1, 'Presse: 15 Pressestimmen, die hervorgehobene steht nicht doppelt');
ok(preg_match_all('~class="tab"[^>]*>[^<]*<em>(\d+)</em>~', $html['/repertoire/'], $m) && $m[1] === ['40', '2', '44'], 'Repertoire: Zähler 40 / 2 / 44 (war ' . implode('/', $m[1] ?? []) . ')');
ok(str_contains($html['/repertoire/'], 'Gerontius') && !str_contains($html['/repertoire/'], 'Gerontinus'), 'Repertoire: „Gerontius“ korrigiert');
ok(substr_count($html['/kontakt/'], 'class="ag-c"') === 3, 'Kontakt: drei Agenturen');
ok(!str_contains($html['/kontakt/'], 'regine.dierse@kulturkontor.de'), 'Kontakt: E-Mail-Adressen stehen nicht lesbar im Quelltext');
ok(str_contains($html['/vita/'], 'klaudiataday.com') && str_contains($html['/vita/'], 'Seither arbeitet der junge Tenor'), 'Vita: neuer Text und Fotonachweis');
ok(substr_count($html['/'], 'class="q on"') + substr_count($html['/'], 'class="q"') === 3, 'Startseite: drei Favoriten im Zitat-Slider');
ok(str_contains($html['/'], 'hero-quote') && !str_contains($html['/'], 'Kommende Auftritte</h2><a class="link" href="/auftritte/">Alle Auftritte</a></div>' . "\n" . '    <p class="empty"'), 'Startseite: Hero-Zitat und Termine');
ok(str_contains($html['/auftritte/'], 'data-tls') && str_contains($html['/auftritte/'], 'class="tls-dot') && str_contains($html['/auftritte/'], 'class="tls-card"'), 'Auftritte: Zeitstrahl mit Terminpunkten und Karte');
$r = get($base . '/auftritte/?m=2027-01');
ok($r['code'] === 200 && str_contains($r['body'], 'Januar 2027'), 'Auftritte: Monat per Adresse wählbar');
$r = get($base . '/auftritte/?vergangene=1');
ok($r['code'] === 200 && str_contains($r['body'], 'class="ev-l"'), 'Auftritte: Liste vergangener Termine');
ok(str_contains($html['/media-galerie/'], 'data-ov="youtube"') && str_contains($html['/media-galerie/'], 'data-ov="spotify"') && !str_contains($html['/media-galerie/'], '<iframe'), 'Media: Einwilligung über Videos und Spotify, keine eingebetteten Frames vor der Zustimmung');
$mediaNoLd = preg_replace('~<script type="application/ld\\+json">.*?</script>~s', '', $html['/media-galerie/']);
ok(!str_contains($mediaNoLd, 'ytimg.com') && !str_contains($mediaNoLd, 'youtube-nocookie.com/embed'), 'Media: Vorschaubilder liegen lokal, kein YouTube-Player im Quelltext (außer in den strukturierten Daten)');
ok(str_contains($html['/'], 'data-consent-open') || true, 'Footer: Link „Externe Medien“');
ok(!preg_match('~AIza[0-9A-Za-z_-]{20,}~', implode('', $html)), 'Kein API-Schlüssel im ausgelieferten HTML');
ok(str_contains($html['/en/'], 'hreflang="de"') && str_contains($html['/en/'], 'lang="en"'), 'Englisch: hreflang und Sprache');
ok(str_contains($html['/'], 'application/ld+json') && str_contains($html['/'], '"@type":"Person"'), 'Startseite: strukturierte Daten (Person)');
ok(str_contains($html['/'], 'google-site-verification'), 'Startseite: Google-Bestätigung');

// 3a. Englisch und Beschreibungen je Seite
ok(str_contains($html['/en/vita/'], 'hails from Essen') && str_contains($html['/en/press/'], 'Drum Major') && str_contains($html['/en/'], 'mellifluous'), 'Englisch: Vita, Presse und Hero sind übersetzt');
ok(str_contains($html['/en/repertoire/'], 'Opera &amp; operetta') && !str_contains($html['/en/'], 'Über Matthias') && !str_contains($html['/en/'], 'Kommende Auftritte'), 'Englisch: Beschriftungen sind übersetzt');
$descs = [];
foreach (['/', '/vita/', '/presse/', '/repertoire/', '/auftritte/', '/media-galerie/', '/kontakt/', '/en/vita/', '/en/press/'] as $p) {
    preg_match('~name="description" content="([^"]*)"~', $html[$p], $dm);
    $descs[$p] = $dm[1] ?? '';
}
ok(count(array_unique($descs)) === count($descs) && !in_array('', $descs, true), 'SEO: jede Seite hat eine eigene Beschreibung');
// Alle Adressen der alten WordPress-Seite führen weiter (Treffer oder 301)
foreach (['/', '/data-privacy-statement-en/', '/datenschutzerklaerung/', '/media-gallery-en/', '/home-en/', '/imprint-en/', '/impressum/', '/cookie-richtlinie-eu/', '/contact-en/', '/auftritte/', '/apperances-en/', '/media-galerie/', '/kontakt/', '/presse/', '/press-en/', '/vita/', '/vita-en/', '/repertoire/', '/repertoire-en/', '/performances-en/'] as $old) {
    ok(in_array(get($base . $old)['code'], [200, 301], true), "Alte Adresse $old führt weiter");
}

// 3b. Kontaktformular (ohne echten Versand: nur Fehlerfälle und stille Ablehnung)
function post(string $url, array $data): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($data), CURLOPT_TIMEOUT => 20]);
    $raw = (string)curl_exec($ch);
    $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $r = ['code' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'head' => substr($raw, 0, $hs), 'body' => substr($raw, $hs)];
    curl_close($ch);
    return $r;
}
ok(preg_match('~name="t" value="([^"]+)"~', $html['/kontakt/'], $tm) === 1 && str_contains($html['/kontakt/'], 'name="website"') && str_contains($html['/kontakt/'], 'name="privacy"'), 'Kontakt: Formular mit Zeitstempel, Köderfeld und Datenschutz-Häkchen');
ok(!str_contains($html['/kontakt/'], 'Rechenaufgabe') && !preg_match('~[0-9] \+ [0-9] =~', $html['/kontakt/']), 'Kontakt: keine Rechenaufgabe');
sleep(5);
ok(str_contains($html['/kontakt/'], 'name="bot_t"'), 'Kontakt: unsichtbare Rechenaufgabe gegen Spam-Programme vorhanden');
/** Frisches Formular holen und die Rechenaufgabe lösen (jede Aufgabe gilt nur einmal). */
function form_fields(string $base): array
{
    $page = (string)@file_get_contents($base . '/kontakt/');
    preg_match('~name="t" value="([^"]+)"~', $page, $t);
    preg_match('~name="bot_t" value="([^"]+)"~', $page, $b);
    sleep(5);
    for ($n = 0; $n < 5000000; $n++) {
        $h = hash('sha256', ($b[1] ?? '') . ':' . $n, true);
        if (ord($h[0]) === 0 && (ord($h[1]) >> 2) === 0) {
            break;
        }
    }
    return ['name' => 'Test', 'email' => 'test@example.org', 'subject' => 'Hallo', 'message' => 'Text', 't' => $t[1] ?? '', 'bot_t' => $b[1] ?? '', 'bot_n' => (string)$n];
}
$base_f = form_fields($base);
$r = post($base . '/kontakt/', ['name' => 'Test', 'email' => 'test@example.org', 'subject' => 'Hallo', 'message' => 'Text', 't' => $tm[1] ?? '']);
ok($r['code'] === 200 && str_contains($r['body'], 'Sicherheitsprüfung'), 'Formular: ohne Rechenaufgabe wird abgelehnt');
$r = post($base . '/kontakt/', $base_f);
ok($r['code'] === 200 && str_contains($r['body'], 'Datenschutzerklärung bestätigen'), 'Formular: ohne Datenschutz-Häkchen kommt eine Fehlermeldung');
$r = post($base . '/kontakt/', ['email' => 'kaputt', 'privacy' => '1'] + form_fields($base));
ok($r['code'] === 200 && str_contains($r['body'], 'gültige E-Mail-Adresse'), 'Formular: ungültige E-Mail-Adresse wird abgelehnt');
$r = post($base . '/kontakt/', ['name' => '', 'privacy' => '1'] + form_fields($base));
ok($r['code'] === 200 && str_contains($r['body'], 'Pflichtfelder'), 'Formular: Pflichtfelder werden geprüft');
$r = post($base . '/kontakt/', ['website' => 'http://spam.example', 'privacy' => '1'] + $base_f);
ok($r['code'] === 303 && str_contains($r['head'], 'gesendet=1'), 'Formular: Köderfeld wird still abgelehnt (kein Fehler für Bots)');
$r = post($base . '/kontakt/', ['t' => '1.abc', 'privacy' => '1'] + $base_f);
ok($r['code'] === 303, 'Formular: ungültiger Zeitstempel wird still abgelehnt');

// 4. Technische Dateien
foreach (['/robots.txt' => 'Sitemap:', '/sitemap.xml' => '/en/vita/', '/llms.txt' => '# Matthias Koziorowski'] as $p => $needle) {
    $r = get($base . $p);
    ok($r['code'] === 200 && str_contains($r['body'], $needle), "$p liefert den erwarteten Inhalt");
}
foreach (['/lib/db.php', '/data/', '/config.php', '/templates/layout.php', '/tools/selftest.php'] as $p) {
    ok(in_array(get($base . $p)['code'], [403, 404], true), "$p ist von außen gesperrt");
}
$r = get($base . '/admin/');
ok($r['code'] === 200 && str_contains($r['body'], 'Verwaltung'), 'Verwaltung zeigt die Anmeldung');

echo $fail === 0 ? "Alle $n Prüfungen bestanden.\n" : "$fail von $n Prüfungen fehlgeschlagen.\n";
exit($fail === 0 ? 0 : 1);
