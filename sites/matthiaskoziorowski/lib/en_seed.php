<?php
declare(strict_types=1);

require_once __DIR__ . '/i18n.php';

/** Deutsch => Englisch für Standardtexte und Startinhalte (wird beim Einspielen in die englischen Felder übernommen). */
function en_dictionary(): array
{
    return ui_en_defaults() + [
        'Auf der Bühne und im Konzert' => 'On stage and in concert',
        'Eine Auswahl an Rezensionen.' => 'A selection of reviews.',
        'Hörproben und Fotos.' => 'Listening samples and photos.',
        'Für Engagements und Konzertanfragen wenden Sie sich bitte an das Management.' => 'For engagements and concert enquiries, please contact the management.',
        'Direkt an Matthias' => 'Directly to Matthias', 'Management' => 'Management', 'Nachricht schreiben' => 'Write a message',
        'Danke, die Nachricht ist angekommen.' => 'Thank you, your message has arrived.', 'Fotografie' => 'Photography',
        'Videos' => 'Videos', 'Galerie' => 'Gallery', 'Tenor' => 'Tenor', 'Opernsänger (Tenor)' => 'Opera singer (tenor)',
        'Auftritte' => 'Performances', 'Repertoire' => 'Repertoire', 'Media & Galerie' => 'Media & gallery', 'Kontakt' => 'Contact',
        'Überschrift' => 'Heading',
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
