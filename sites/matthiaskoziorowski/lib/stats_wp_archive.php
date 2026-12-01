<?php
declare(strict_types=1);

/**
 * Archiv der Besucherstatistik aus WordPress (Plugin WP Statistics), 01.01.2026 bis 30.11.2026, also vor dem Relaunch.
 * Von Hand aus den Auswertungen des Plugins übernommen (nur Summen, keine personenbezogenen Daten). Keine Tageswerte vorhanden.
 * Die neue Zählung der Website beginnt am 30.11.2026 und misst anders (cookiefrei, ein Gerät höchstens einmal pro Stunde).
 */
function stats_wp_archive(): array
{
    return [
        'from' => '2026-01-01', 'to' => '2026-11-30', 'tool' => 'WP Statistics 14.16',
        'visitors' => 1651, 'views' => 3635, 'prev_visitors' => 1688, 'prev_views' => 3289,
        // Seiten: Besucher, Aufrufe (Bezeichnung wie im alten WordPress)
        'pages' => [
            ['Startseite', 1065, 1318], ['Auftritte', 437, 578], ['Vita', 283, 321], ['Media & Galerie', 260, 315], ['Kontakt', 145, 172],
            ['Repertoire', 143, 212], ['Presse', 111, 120], ['Startseite (Englisch)', 106, 122], ['Cookie-Richtlinie', 98, 120],
            ['Kontakt (Englisch)', 82, 97], ['Impressum', 78, 80], ['Datenschutzerklärung', 47, 47], ['Vita (Englisch)', 33, 34],
            ['Repertoire (Englisch)', 28, 28], ['Presse (Englisch)', 26, 26], ['Impressum (Englisch)', 19, 19],
            ['Datenschutz (Englisch)', 17, 17], ['Media & Galerie (Englisch)', 16, 20], ['Auftritte (Englisch)', 15, 17],
        ],
        // Herkunft über Suchmaschinen: Besucher (Summe laut Plugin 527; einzelne Domains zusammengefasst)
        'search_total' => 527,
        'search' => ['Google' => 471, 'Bing' => 21, 'Ecosia' => 12, 'DuckDuckGo' => 9, 'Yahoo' => 7, 'Brave' => 3, 'ChatGPT' => 1, 'Yandex' => 1],
        'devices' => ['Desktop' => 888, 'Smartphone' => 656, 'Tablet' => 55, 'Phablet' => 48, 'Unbekannt' => 4],
        'os' => ['Windows' => 517, 'iOS' => 391, 'Android' => 352, 'macOS' => 246, 'Linux' => 124, 'iPadOS' => 15, 'Unbekannt' => 3, 'FreeBSD' => 1, 'Ubuntu' => 1, 'Fire OS' => 1],
    ];
}
