<?php
declare(strict_types=1);

/** Feste Oberflächentexte der Seite: deutscher Text => englischer Text. */
function ui_en(): array
{
    return [
        'Alle Auftritte' => 'All performances', 'Kalender' => 'Calendar', 'Termine' => 'Dates', 'Im Kalender speichern' => 'Save to calendar',
        'Hauptnavigation' => 'Main navigation', 'Menü' => 'Menu', 'Menü öffnen' => 'Open menu', 'Menü schließen' => 'Close menu',
        'Mobile Navigation' => 'Mobile navigation', 'Sprache' => 'Language', 'Deutsch' => 'Deutsch', 'Englisch' => 'English',
        'Seite nicht gefunden' => 'Page not found', 'Diese Seite gibt es *nicht* (mehr).' => 'This page does *not* exist (any more).',
        'Der Link ist vielleicht veraltet oder falsch geschrieben. Hier geht es weiter:' => 'The link may be outdated or mistyped. Continue here:',
        'Zur Startseite' => 'Back to home', 'Zurück' => 'Previous', 'Weiter' => 'Next', 'Schließen' => 'Close', 'von' => 'of',
        'Vorheriges Zitat' => 'Previous quote', 'Nächstes Zitat' => 'Next quote', 'Zitat' => 'Quote', 'Zitat anzeigen' => 'Show quote',
        'Pressestimme' => 'Review', 'Foto' => 'Photo', 'Fotos' => 'Photos', 'Fotos:' => 'Photos:', 'Foto:' => 'Photo:',
        'Geboren' => 'Born', 'Stimmfach' => 'Voice type', 'Ausbildung' => 'Education', 'Betreut von' => 'Coached by',
        'Engagements' => 'Engagements', 'Gastspiele' => 'Guest appearances', 'Konzert' => 'Concert',
        'Komponist' => 'Composer', 'Werk' => 'Work', 'Partie' => 'Role', 'Liste wählen' => 'Choose list',
        'Einträge' => 'entries', 'Heute' => 'Today', 'Nächster Termin' => 'Next performance', 'in einem Tag' => 'tomorrow',
        'Keine kommenden Termine.' => 'No upcoming performances.', 'Oper & Operette' => 'Opera & operetta', 'Partien in Vorbereitung' => 'Roles in preparation', 'Konzert & Oratorium' => 'Concert & oratorio', 'YouTube' => 'YouTube', 'Spotify' => 'Spotify', 'erlaubt' => 'allowed', 'nicht erlaubt' => 'not allowed', 'Erlauben' => 'Allow', 'Widerrufen' => 'Withdraw', 'Auf YouTube ansehen' => 'Watch on YouTube', 'Auf Spotify anhören' => 'Listen on Spotify', 'Keine Videos gefunden.' => 'No videos found.', 'Vorheriges Foto' => 'Previous photo', 'Nächstes Foto' => 'Next photo', 'Foto schließen' => 'Close photo', 'Ihre Auswahl wird nur in Ihrem Browser gespeichert.' => 'Your choice is stored only in your browser.', 'Video' => 'Video', 'Zustimmung ändern' => 'Change consent', 'Keine Termine in diesem Monat.' => 'No performances this month.', 'Keine vergangenen Termine.' => 'No past performances.', 'Name' => 'Name', 'E-Mail' => 'Email', 'Betreff' => 'Subject',
        'Nachricht' => 'Message', 'Absenden' => 'Send', 'Pflichtfelder' => 'Required fields',
        'Ich habe die {link} gelesen und bin mit der Verarbeitung meiner Angaben zur Beantwortung einverstanden.' => 'I have read the {link} and agree that my details are processed to answer my message.',
        'Bitte alle Pflichtfelder ausfüllen.' => 'Please fill in all required fields.', 'Bitte eine gültige E-Mail-Adresse angeben.' => 'Please enter a valid email address.',
        'Bitte die Datenschutzerklärung bestätigen.' => 'Please confirm the privacy policy.',
        'Das Senden hat nicht geklappt. Bitte schreiben Sie direkt an die E-Mail-Adresse.' => 'Sending failed. Please write directly to the email address.',
        'Zu viele Nachrichten. Bitte später erneut versuchen.' => 'Too many messages. Please try again later.',
        'Datenschutzerklärung' => 'Privacy policy', 'Impressum' => 'Imprint', 'Datenschutz' => 'Privacy', 'Externe Medien' => 'External media',
        'Home' => 'Home', 'Vita' => 'Biography', 'Presse' => 'Press', 'Repertoire' => 'Repertoire', 'Auftritte' => 'Performances', 'Media' => 'Media', 'Kontakt' => 'Contact',
        'Zum Inhalt springen' => 'Skip to content', 'Nach oben' => 'Back to top', 'Zum Kalender hinzufügen' => 'Add to calendar', 'Uhr' => '',
        'Direkt' => 'Direct', 'Telefon' => 'Phone', 'Mobil' => 'Mobile', 'Webseite' => 'Website', 'Adresse' => 'Address',
        'Alle Videos' => 'All videos', 'Alle Kontakte' => 'All contacts', 'Quelle' => 'Source', 'Management' => 'Management', 'Video abspielen' => 'Play video', 'Bild vergrößern' => 'Enlarge image', 'Bild' => 'Image',
        'Nach oben' => 'Back to top', 'E-Mail-Adresse wird geladen …' => 'Loading email address …',
        'Bitte JavaScript aktivieren, um die E-Mail-Adresse zu sehen – oder im Impressum nachsehen.' => 'Please enable JavaScript to see the email address – or check the imprint.',
    ];
}

/** Englisch zu deutschen Standardtexten der Einstellungen (Beschriftungen mit „dict“). */
function ui_en_defaults(): array
{
    return [
        'Zum Inhalt springen' => 'Skip to content', 'Hörproben' => 'Audio samples', 'Nächster Termin' => 'Next performance', 'Über Matthias' => 'About Matthias',
        'Ein deutscher Tenor aus Essen' => 'A German tenor from Essen', 'Zur Vita' => 'To the biography', 'Pressestimmen' => 'Reviews',
        'Weitere Pressestimmen' => 'More reviews', 'Kommende Auftritte' => 'Upcoming performances', 'Alle Auftritte' => 'All performances',
        'Zum Repertoire' => 'To the repertoire', 'Vergangene Auftritte ansehen' => 'View past performances', 'Zum YouTube-Kanal' => 'To the YouTube channel',
        'Videos von YouTube laden?' => 'Load videos from YouTube?',
        'Beim Laden werden Daten an YouTube (Google) übertragen, zum Beispiel deine IP-Adresse. Player und Playlist erscheinen erst nach deiner Zustimmung.' => 'Loading transfers data to YouTube (Google), for example your IP address. The player and playlist appear only after you agree.',
        'Spotify-Player laden?' => 'Load Spotify player?',
        'Beim Laden werden Daten an Spotify übertragen, zum Beispiel deine IP-Adresse. Ohne deine Zustimmung passiert nichts.' => 'Loading transfers data to Spotify, for example your IP address. Nothing happens without your consent.',
        'künftig immer laden' => 'always load in future', 'Nein' => 'No', 'Videos laden' => 'Load videos', 'Player laden' => 'Load player',
        'Folgen' => 'Follow', 'Seiten' => 'Pages', 'Externe Medien' => 'External media', 'Impressum' => 'Imprint', 'Datenschutz' => 'Privacy',
    ];
}

/** Englische Fassung eines deutschen Standardtextes (Voreinstellungen der Beschriftungen). */
function tr_default(string $de): string
{
    return current_lang() === 'en' ? (ui_en_defaults()[$de] ?? $de) : $de;
}

/** Übersetzt einen festen Text, wenn die englische Seite angezeigt wird. */
function tr(string $de): string
{
    static $m = null;
    if (current_lang() !== 'en') {
        return $de;
    }
    $m ??= ui_en();
    return $m[$de] ?? $de;
}

/** Adresse einer Seite in der Sprache: Schlüssel aus site_pages() oder 'impressum' / 'datenschutz'. */
function page_path(string $lang, string $page = 'home'): string
{
    $p = site_pages();
    $paths = $p[$page] ?? legal_pages()[$page] ?? $p['home'];
    return $lang === 'en' ? $paths[1] : $paths[0];
}

function lang_url(string $lang, string $page = ''): string
{
    $page = $page === '' ? 'home' : $page;
    if (defined('AR_PREVIEW')) {
        return AR_BASE . '/admin/vorschau.php?lang=' . $lang . ($page !== 'home' ? '&seite=' . $page : '');
    }
    return AR_BASE . page_path($lang, $page);
}

function legal_url(string $page): string
{
    return lang_url(current_lang(), $page);
}
