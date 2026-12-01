<?php
declare(strict_types=1);

require_once __DIR__ . '/stats_views.php';
require_once __DIR__ . '/../lib/gsc.php';

const GSC_COUNTRIES = [
    'deu' => 'Deutschland', 'aut' => 'Österreich', 'che' => 'Schweiz', 'usa' => 'USA', 'gbr' => 'Großbritannien', 'ita' => 'Italien', 'fra' => 'Frankreich',
    'nld' => 'Niederlande', 'pol' => 'Polen', 'bel' => 'Belgien', 'esp' => 'Spanien', 'rus' => 'Russland', 'chn' => 'China', 'jpn' => 'Japan', 'can' => 'Kanada',
    'swe' => 'Schweden', 'dnk' => 'Dänemark', 'cze' => 'Tschechien', 'hun' => 'Ungarn', 'lux' => 'Luxemburg', 'ind' => 'Indien', 'bra' => 'Brasilien',
    'aus' => 'Australien', 'tur' => 'Türkei', 'irl' => 'Irland', 'nor' => 'Norwegen', 'fin' => 'Finnland', 'prt' => 'Portugal', 'grc' => 'Griechenland',
];

/** Seiten-Adresse → verständlicher Name (Startseite, Vita, …), sonst der Pfad. */
function gsc_page_label(string $url): string
{
    $path = (string)(parse_url($url, PHP_URL_PATH) ?: '/');
    foreach (site_pages() + legal_pages() as $key => $paths) {
        if ($path === $paths[0]) {
            return stat_label('page', $key);
        }
        if ($path === $paths[1]) {
            return stat_label('page', $key . '-en');
        }
    }
    return mb_strimwidth($path, 0, 60, '…');
}

function gsc_num(int|float $n, int $dec = 0): string
{
    return number_format((float)$n, $dec, ',', '.');
}

/** Tabelle der wichtigsten Einträge: Name, Klicks, Impressionen, Klickrate, Position. */
function gsc_table(array $rows, callable $label, int $limit, string $head): string
{
    if (!$rows) {
        return '<p class="hint">Noch keine Daten.</p>';
    }
    $o = '<div class="tbl-scroll" style="max-height:none"><table class="mini"><thead><tr><th>' . e($head) . '</th><th>Klicks</th><th>Impr.</th><th>Rate</th><th>Pos.</th></tr></thead><tbody>';
    foreach (array_slice($rows, 0, $limit, true) as $k => $r) {
        $o .= '<tr><td>' . e($label((string)$k)) . '</td><td>' . gsc_num($r['clicks']) . '</td><td>' . gsc_num($r['impr']) . '</td><td>' . gsc_num($r['ctr'], 1) . ' %</td><td>' . gsc_num($r['pos'], 1) . '</td></tr>';
    }
    return $o . '</tbody></table></div>';
}

function view_gsc(array $user): void
{
    $range = (int)($_GET['r'] ?? 30);
    if (!in_array($range, [0, 7, 30, 90, 365], true)) {
        $range = 30;
    }
    $newest = gsc_last_day();
    $first = gsc_first_day();
    layout_start($user, 'Google-Suche', 'gsc', true);
    $st = sync_state('gsc');
    echo '<p class="lead">Wie die Seite bei Google gefunden wird: Impressionen (Anzeigen in den Suchergebnissen), Klicks, Klickrate und durchschnittliche Position. Die Daten kommen aus der Google Search Console und bleiben hier dauerhaft gespeichert, auch wenn Google sie nach 16 Monaten löscht.</p>';
    if (!gsc_configured()) {
        echo '<div class="flash warn" role="status">Die Verbindung ist noch nicht eingerichtet: Die Schlüsseldatei <code>data/gsc-key.json</code> fehlt auf dem Server.</div>';
    }
    echo '<section class="card wide" style="display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap"><div><strong><span class="pill ' . (!empty($st['ok']) ? 'ok' : 'warn') . '">' . (!empty($st['ok']) ? 'verbunden' : 'prüfen') . '</span> Google Search Console</strong><p class="hint" style="margin:6px 0 0">';
    if (!empty($st['at'])) {
        echo !empty($st['ok'])
            ? 'Letzter Abruf ' . e(date('d.m.Y H:i', (int)$st['at'])) . ' Uhr · Daten bis ' . ($newest !== '' ? e(date('d.m.Y', strtotime($newest))) : '–') . ' (Google liefert mit 2 bis 3 Tagen Verzug)'
            : 'Letzter Abruf fehlgeschlagen: ' . e((string)($st['error'] ?? '')) . ' · ' . e(date('d.m.Y H:i', (int)$st['at'])) . ' Uhr';
    } else {
        echo 'Noch kein Abruf. Der erste Abruf holt bis zu 16 Monate rückwirkend (dauert etwas länger).';
    }
    echo '</p></div><div style="display:flex;gap:8px;flex-wrap:wrap"><form method="post" action="' . a() . '" class="inline">' . csrf_field($user) . '<input type="hidden" name="action" value="gsc_sync_now"><button class="btn small">Jetzt abrufen</button></form><a class="btn small ghost" href="' . e(gsc_search_console_url()) . '" target="_blank" rel="noopener noreferrer">Search Console öffnen ' . aicon('external', 14) . '</a></div></section>';
    echo '<p class="hint" style="margin:-6px 0 16px">Automatisch: Der Cronjob holt täglich neue Daten.</p>';
    if ($newest === '') {
        layout_end();
        return;
    }

    $to = $newest;
    if ($range === 0) {
        $from = $first;
        $range = max(1, (int)((strtotime($to) - strtotime($from)) / 86400) + 1);
        $pfrom = $from;
    } else {
        $from = date('Y-m-d', strtotime($to . ' -' . ($range - 1) . ' days'));
        $pfrom = date('Y-m-d', strtotime($from . ' -' . $range . ' days'));
    }
    $allTime = (int)($_GET['r'] ?? 30) === 0;
    echo '<div class="rangebar" role="group" aria-label="Zeitraum">';
    foreach ([7 => '7 Tage', 30 => '30 Tage', 90 => '90 Tage', 365 => '12 Monate', 0 => 'Gesamt'] as $r => $l) {
        $on = $allTime ? $r === 0 : $r === $range;
        echo '<a class="btn small ' . ($on ? '' : 'ghost') . '" href="' . a('p=gsc&r=' . $r) . '"' . ($on ? ' aria-current="true"' : '') . '>' . $l . '</a>';
    }
    echo '</div>';

    $all = gsc_collect($pfrom, $to);
    $days = array_filter($all, fn($k) => $k >= $from, ARRAY_FILTER_USE_KEY);
    $pdays = $allTime ? [] : array_filter($all, fn($k) => $k < $from, ARRAY_FILTER_USE_KEY);
    $t = gsc_totals($days);
    $pt = gsc_totals($pdays);
    $delta = fn(float $a, float $b): string => $b > 0 ? ($a >= $b ? '↑ ' : '↓ ') . abs((int)round(($a - $b) / $b * 100)) . ' % zur Vorperiode' : 'Vorperiode: keine Daten';
    echo '<div class="kpis" style="--n:4">';
    echo kpi('Klicks', gsc_num($t['clicks']), $delta($t['clicks'], $pt['clicks']), $pt['clicks'] > 0 ? ($t['clicks'] >= $pt['clicks'] ? 'ok' : 'warn') : '');
    echo kpi('Impressionen', gsc_num($t['impr']), $delta($t['impr'], $pt['impr']));
    echo kpi('Klickrate', gsc_num($t['ctr'], 1) . ' %', 'Klicks je Impression');
    echo kpi('Ø Position', gsc_num($t['pos'], 1), $pt['impr'] > 0 ? 'Vorperiode: ' . gsc_num($pt['pos'], 1) . ' (kleiner = besser)' : 'kleiner = besser');
    echo '</div>';

    // Diagramme: Klicks und Impressionen
    $fill = function (array $src, int $idx) use ($from, $to): array {
        $o = [];
        for ($d = new DateTimeImmutable($from); $d->format('Y-m-d') <= $to; $d = $d->modify('+1 day')) {
            $k = $d->format('Y-m-d');
            $o[$k] = (int)($src[$k]['t'][$idx] ?? 0);
        }
        return $o;
    };
    $prevOf = function (int $idx) use ($pdays, $pfrom, $from): array {
        $o = [];
        for ($d = new DateTimeImmutable($pfrom); $d->format('Y-m-d') < $from; $d = $d->modify('+1 day')) {
            $o[] = (int)($pdays[$d->format('Y-m-d')]['t'][$idx] ?? 0);
        }
        return $o;
    };
    foreach ([[0, 'Klicks'], [1, 'Impressionen']] as [$idx, $name]) {
        echo '<section class="card wide"><h2>' . $name . ' im Verlauf <span class="score">' . date('d.m.Y', strtotime($from)) . ' – ' . date('d.m.Y', strtotime($to)) . '</span></h2>';
        echo stats_chart_svg($fill($days, $idx), $allTime ? [] : $prevOf($idx), [], $name);
        echo '<p class="legend"><span class="lg lg-bar"></span>' . $name . ' <span class="lg lg-avg"></span>Ø 7 Tage' . ($allTime ? '' : ' <span class="lg lg-prev"></span>Vorperiode') . '</p></section>';
    }

    $queries = gsc_aggregate($days, 'q');
    $pages = gsc_aggregate($days, 'p');
    $countries = gsc_aggregate($days, 'k');
    $devices = gsc_aggregate($days, 'd');
    echo '<div class="dash-cols"><div class="dash-col">';
    echo '<section class="card"><h2>Suchbegriffe <span class="score">Top 25</span></h2>' . gsc_table($queries, fn($k) => $k, 25, 'Suchbegriff');
    echo '<p class="hint">Aus Datenschutzgründen nennt Google nicht jeden Suchbegriff: Seltene Anfragen fehlen in dieser Liste, zählen aber in den Summen oben.</p></section>';

    // Chancen: oft angezeigt, selten angeklickt
    $chance = array_filter($pages, fn($r) => $r['impr'] >= 30 && $r['ctr'] < 3.0);
    uasort($chance, fn($x, $y) => $y['impr'] <=> $x['impr']);
    $qchance = array_filter($queries, fn($r) => $r['impr'] >= 20 && $r['ctr'] < 3.0);
    uasort($qchance, fn($x, $y) => $y['impr'] <=> $x['impr']);
    echo '<section class="card"><h2>Hier verschenkt ihr Klicks</h2><p class="hint">Oft in Google angezeigt, aber selten angeklickt (unter 3 %). Hier lohnt es sich, Titel und Beschreibung der Seite im <a href="' . a('p=group&g=seo') . '">SEO-Bereich</a> zu verbessern.</p>';
    if ($chance || $qchance) {
        if ($chance) {
            echo '<h3>Seiten</h3>' . gsc_table($chance, 'gsc_page_label', 8, 'Seite');
        }
        if ($qchance) {
            echo '<h3>Suchbegriffe</h3>' . gsc_table($qchance, fn($k) => $k, 8, 'Suchbegriff');
        }
    } else {
        echo '<p class="hint">Im gewählten Zeitraum fällt nichts auf.</p>';
    }
    echo '</section>';
    echo '</div><div class="dash-col">';
    echo '<section class="card"><h2>Seiten</h2>' . gsc_table($pages, 'gsc_page_label', 12, 'Seite') . '</section>';
    $cr = [];
    foreach ($countries as $k => $r) {
        $cr[GSC_COUNTRIES[$k] ?? strtoupper($k)] = $r['clicks'];
    }
    echo '<section class="card"><h2>Länder <span class="score">Klicks</span></h2>' . stat_bar_list(array_slice($cr, 0, 10, true), array_sum($cr)) . '</section>';
    $dv = [];
    foreach ($devices as $k => $r) {
        $dv[['MOBILE' => 'Handy', 'DESKTOP' => 'Rechner', 'TABLET' => 'Tablet'][$k] ?? $k] = $r['clicks'];
    }
    echo '<section class="card"><h2>Geräte <span class="score">Klicks</span></h2>' . stat_bar_list($dv, array_sum($dv)) . '</section>';
    echo '</div></div>';
    layout_end();
}
