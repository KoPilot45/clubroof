<?php
declare(strict_types=1);

require_once __DIR__ . '/i18n.php';

/** Deutsch => Englisch für Standardtexte und Startinhalte (wird beim Einspielen in die englischen Felder übernommen). */
function en_dictionary(): array
{
    return ui_en_defaults() + [
        'Von 2021 bis 2024 war Matthias Koziorowski an der Oper Graz engagiert. Heute arbeitet er freischaffend und sang zuletzt unter anderem am Teatro La Fenice in Venedig, an der Deutschen Oper am Rhein und am Teatro Petruzzelli in Bari.' => 'From 2021 to 2024, Matthias Koziorowski was engaged at the Graz Opera. Today he works freelance and has most recently sung at venues including the Teatro La Fenice in Venice, the Deutsche Oper am Rhein and the Teatro Petruzzelli in Bari.',
        'Prof. Thomas Heyer' => 'Prof. Thomas Heyer', 'Spotify' => 'Spotify',
        "Oper\nOperette\nOratorium\nKonzert\nLied" => "Opera\nOperetta\nOratorio\nConcert\nLieder",
        'Management Deutschland' => 'Management Germany', 'Local Management Italien' => 'Local management Italy', 'Opernagentur' => 'Opera agency',
        'Auf der Bühne und im Konzert' => 'On stage and in concert',
        'Eine Auswahl an Rezensionen.' => 'A selection of reviews.',
        'Hörproben und Fotos.' => 'Listening samples and photos.',
        'Für Engagements und Konzertanfragen wenden Sie sich bitte an das Management.' => 'For engagements and concert enquiries, please contact the management.',
        'Direkt an Matthias' => 'Directly to Matthias', 'Management' => 'Management', 'Nachricht schreiben' => 'Write a message',
        'Danke, die Nachricht ist angekommen.' => 'Thank you, your message has arrived.', 'Fotografie' => 'Photography',
        'Videos' => 'Videos', 'Galerie' => 'Gallery', 'Tenor' => 'Tenor', 'Opernsänger (Tenor)' => 'Opera singer (tenor)',
        'Auftritte' => 'Performances', 'Repertoire' => 'Repertoire', 'Media & Galerie' => 'Media & gallery', 'Kontakt' => 'Contact',
        'Überschrift' => 'Heading',
        'Vita von Matthias Koziorowski: Ausbildung, Engagements, Gastspiele und Konzerte des deutschen Tenors aus Essen.' => 'Biography of Matthias Koziorowski: education, engagements, guest appearances and concerts of the German tenor from Essen.',
        'Pressestimmen zu Matthias Koziorowski: Rezensionen aus Frankfurter Allgemeine, Opernwelt, Der Standard und weiteren.' => 'Reviews of Matthias Koziorowski: press quotes from Frankfurter Allgemeine, Opernwelt, Der Standard and others.',
        'Repertoire des Tenors Matthias Koziorowski: Oper, Operette, Partien in Vorbereitung sowie Konzert und Oratorium.' => 'Repertoire of tenor Matthias Koziorowski: opera, operetta, roles in preparation, concert and oratorio.',
        'Kommende Auftritte von Matthias Koziorowski: Termine, Orte und Programme im Kalender.' => 'Upcoming performances of Matthias Koziorowski: dates, venues and programmes.',
        'Videos, Hörproben und Fotos von Matthias Koziorowski.' => 'Videos, listening samples and photos of Matthias Koziorowski.',
        'Kontakt zu Matthias Koziorowski: Management, Agenturen und Kontaktformular.' => 'Contact Matthias Koziorowski: management, agencies and contact form.',
    ];
}

/** Englische Voreinstellungen für SEO-Felder. */
function en_seo_defaults(): array
{
    return [
        'title_en' => 'Matthias Koziorowski – German Tenor',
        'description_en' => 'Matthias Koziorowski, German tenor from Essen: biography, repertoire, performances, reviews and contact.',
        'job_title_en' => 'Opera singer (tenor)',
    ];
}
