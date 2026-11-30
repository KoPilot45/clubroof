<?php
declare(strict_types=1);

/**
 * Titel und Beschreibungen für Suchmaschinen und beim Teilen, je Seite in Deutsch und Englisch.
 * Richtwerte: Titel bis 60 Zeichen, Beschreibung 120 bis 160 Zeichen.
 * Schlüssel in den Einstellungen: Startseite = title / description, sonst title_<seite> / meta_<seite>.
 */
function seo_pages(): array
{
    return [
        'home' => ['Startseite',
            'Matthias Koziorowski – Deutscher Tenor | Oper & Konzert',
            'Matthias Koziorowski, deutscher Tenor aus Essen: Oper, Operette und Konzert. Vita, Repertoire, aktuelle Auftritte, Pressestimmen und Kontakt zum Management.',
            'Matthias Koziorowski – German Tenor | Opera & Concert',
            'Matthias Koziorowski, German tenor from Essen: opera, operetta and concert. Biography, repertoire, upcoming performances, reviews and contact to his management.'],
        'vita' => ['Vita',
            'Vita – Matthias Koziorowski | Tenor aus Essen',
            'Vita des Tenors Matthias Koziorowski: Studium an der Folkwang Universität, Engagements in Gelsenkirchen, Schwerin, Halle und Graz, Gastspiele und Konzerte.',
            'Biography – Matthias Koziorowski | Tenor from Essen',
            'Biography of tenor Matthias Koziorowski: studies at the Folkwang University, engagements in Gelsenkirchen, Schwerin, Halle and Graz, guest appearances and concerts.'],
        'presse' => ['Presse',
            'Pressestimmen – Matthias Koziorowski | Rezensionen',
            'Pressestimmen zu Matthias Koziorowski: Rezensionen aus Frankfurter Allgemeine, Opernwelt, Der Standard, Neuer Merker und WAZ zu Hoffmann, Prinz Pao und Erik.',
            'Reviews – Matthias Koziorowski | Press quotes',
            'Reviews of Matthias Koziorowski: press quotes from Frankfurter Allgemeine, Opernwelt, Der Standard, Neuer Merker and WAZ on Hoffmann, Prince Pao and Erik.'],
        'repertoire' => ['Repertoire',
            'Repertoire – Matthias Koziorowski | Oper & Konzert',
            'Repertoire des Tenors Matthias Koziorowski: Opern- und Operettenpartien von Mozart bis Zemlinsky, Rollen in Vorbereitung, Konzert und Oratorium von Bach bis Verdi.',
            'Repertoire – Matthias Koziorowski | Opera & Concert',
            'Repertoire of tenor Matthias Koziorowski: opera and operetta roles from Mozart to Zemlinsky, roles in preparation, concert and oratorio works from Bach to Verdi.'],
        'auftritte' => ['Auftritte',
            'Auftritte & Termine – Matthias Koziorowski',
            'Kommende Auftritte von Matthias Koziorowski: Termine, Spielorte und Programme als Kalender und Liste, mit Kalenderdatei zum Speichern jedes Termins.',
            'Performances & Dates – Matthias Koziorowski',
            'Upcoming performances of Matthias Koziorowski: dates, venues and programmes as a calendar and list, with a calendar file to save each date.'],
        'media' => ['Media & Galerie',
            'Media & Galerie – Matthias Koziorowski | Videos, Fotos',
            'Videos, Hörproben und Fotos von Matthias Koziorowski: Videos von seinem YouTube-Kanal, sein Spotify-Profil und die Fotogalerie des Tenors.',
            'Media & Gallery – Matthias Koziorowski | Videos, Photos',
            'Videos, listening samples and photos of Matthias Koziorowski: videos from his YouTube channel, his Spotify profile and the photo gallery of the tenor.'],
        'kontakt' => ['Kontakt',
            'Kontakt & Management – Matthias Koziorowski',
            'Kontakt zu Matthias Koziorowski: Management in Deutschland und Italien, Opernagentur und Kontaktformular für Engagements und Konzertanfragen.',
            'Contact & Management – Matthias Koziorowski',
            'Contact Matthias Koziorowski: management in Germany and Italy, opera agency and a contact form for engagements and concert enquiries.'],
        'impressum' => ['Impressum',
            'Impressum – Matthias Koziorowski',
            'Impressum der Website von Matthias Koziorowski, Tenor aus Essen: Anbieterangaben, Kontakt, Bildnachweis und Webumsetzung.',
            'Imprint – Matthias Koziorowski',
            'Imprint of the website of Matthias Koziorowski, tenor from Essen: provider details, contact, photo credits and web implementation.'],
        'datenschutz' => ['Datenschutz',
            'Datenschutzerklärung – Matthias Koziorowski',
            'Datenschutzerklärung der Website von Matthias Koziorowski: Hosting, Reichweitenmessung ohne Cookies, Kontaktformular, YouTube und Spotify nach Einwilligung.',
            'Privacy policy – Matthias Koziorowski',
            'Privacy policy of Matthias Koziorowski’s website: hosting, audience measurement without cookies, contact form, YouTube and Spotify after consent.'],
    ];
}

/** Schlüssel der Einstellungen für Titel und Beschreibung einer Seite. */
function seo_keys(string $route): array
{
    return $route === 'home' ? ['title', 'description'] : ['title_' . $route, 'meta_' . $route];
}

/** Felder für „SEO & Suche“: je Seite Titel und Beschreibung. */
function seo_page_fields(): array
{
    $out = [];
    foreach (seo_pages() as $route => [$label, $tde, $dde]) {
        [$kt, $kd] = seo_keys($route);
        $out[] = f('section', '', $label);
        $out[] = f('text', $kt, $label . ': Titel', ['max' => 70, 'ideal' => [30, 60], 'default' => $tde, 'hint' => 'Erscheint als blaue Überschrift bei Google und im Browser-Tab.']);
        $out[] = f('textarea', $kd, $label . ': Beschreibung', ['max' => 170, 'ideal' => [120, 160], 'rows' => 3, 'default' => $dde, 'hint' => 'Der graue Text unter dem Titel bei Google und beim Teilen.']);
    }
    return $out;
}

/** Englische Texte und weitere Vorgaben für „SEO & Suche“ (werden nur in leere Felder geschrieben). */
function seo_fill_values(): array
{
    $v = [];
    foreach (seo_pages() as $route => [$label, $tde, $dde, $ten, $den]) {
        [$kt, $kd] = seo_keys($route);
        $v[$kt] = $tde;
        $v[$kd] = $dde;
        $v[$kt . '_en'] = $ten;
        $v[$kd . '_en'] = $den;
    }
    $v['same_as'] = "https://operabase.com/matthias-koziorowski-a23191/en\nhttps://kulturkontor.de/en/artists/matthias-koziorowski";
    $v['llms_summary'] = 'Offizielle Website des deutschen Tenors Matthias Koziorowski (Essen): Oper, Operette, Konzert und Oratorium. Mit Vita, Repertoire, aktuellen Terminen, Pressestimmen, Videos und Kontakt zum Management.';
    $v['llms_extra'] = "Termine stammen aus dem Google Kalender von Matthias Koziorowski und sind auf der Seite „Auftritte“ aktuell. Anfragen für Engagements gehen über das Management (Kulturkontor, Hamburg; Aria’s, Südtirol; Opernagentur Winfried Hofinger, Düsseldorf) oder das Kontaktformular. Die Seite ist zweisprachig: Deutsch (/) und Englisch (/en/).";
    return $v;
}

/** Frühere Standardtexte der Startseite (dürfen ersetzt werden, solange sie unverändert sind). */
function seo_old_home(): array
{
    return [
        'title' => ['Matthias Koziorowski – Deutscher Tenor'],
        'description' => ['Matthias Koziorowski, deutscher Tenor aus Essen: Vita, Repertoire, Auftritte, Pressestimmen und Kontakt.'],
        'title_en' => ['Matthias Koziorowski – German Tenor'],
        'description_en' => ['Matthias Koziorowski, German tenor from Essen: biography, repertoire, performances, reviews and contact.'],
    ];
}
