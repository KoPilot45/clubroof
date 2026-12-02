<?php
declare(strict_types=1);

require_once __DIR__ . '/legal_defaults.php';
require_once __DIR__ . '/seo_defaults.php';

/**
 * Datenmodell: jede Eingabemaske im Admin entsteht aus diesen Definitionen.
 *  - collections = Listen (hinzufügen, sortieren, Papierkorb)
 *  - groups      = einzelne Bereiche (Singletons)
 *
 * Feldtypen: text, textarea, markup (Text mit *kursiv* / **GROSS** / ==Akzent==), date, month,
 *            select, switch, bool, number, range, color, url, image, pdf, gallery
 */

const MARKUP_HINT = 'Hervorhebungen: *kursiv*, **GROSSSCHRIFT**, ==Akzentfarbe==';

/** Repertoire-Kategorien: Schlüssel => Bezeichnung. */
function repertoire_categories(): array
{
    return ['oper' => 'Oper & Operette', 'vorbereitung' => 'Partien in Vorbereitung', 'konzert' => 'Konzert & Oratorium'];
}

/** Seiten der Website: Schlüssel => [Adresse Deutsch, Adresse Englisch, Menütext Deutsch]. Die Startseite ist ''. */
function site_pages(): array
{
    return [
        'home' => ['/', '/en/', 'Home'],
        'vita' => ['/vita/', '/en/vita/', 'Vita'],
        'presse' => ['/presse/', '/en/press/', 'Presse'],
        'repertoire' => ['/repertoire/', '/en/repertoire/', 'Repertoire'],
        'auftritte' => ['/auftritte/', '/en/performances/', 'Auftritte'],
        'media' => ['/media-galerie/', '/en/media-gallery/', 'Media'],
        'kontakt' => ['/kontakt/', '/en/contact/', 'Kontakt'],
    ];
}

/** Seiten im Menü in der im Backend gewählten Reihenfolge: Schlüssel => [Adresse DE, Adresse EN, Menütext in der aktuellen Sprache]. */
function nav_pages(): array
{
    $all = site_pages();
    $out = [];
    try {
        foreach (items_shown('navigation') as $it) {
            $k = (string)($it['page'] ?? '');
            if (isset($all[$k]) && !isset($out[$k]) && trim((string)$it['label']) !== '') {
                $out[$k] = [$all[$k][0], $all[$k][1], tr((string)$it['label'])];
            }
        }
    } catch (Throwable $e) {
        $out = [];
    }
    if (!$out) {
        foreach ($all as $k => $p) {
            $out[$k] = [$p[0], $p[1], tr($p[2])];
        }
    }
    return $out;
}

/** Rechtliche Seiten: Schlüssel => [Adresse Deutsch, Adresse Englisch]. */
function legal_pages(): array
{
    return ['impressum' => ['/impressum/', '/en/imprint/'], 'datenschutz' => ['/datenschutzerklaerung/', '/en/data-privacy-statement/']];
}

/** Frühere Adressen der WordPress-Seite, die dauerhaft weitergeleitet werden: Pfad => Ziel. */
function legacy_redirects(): array
{
    return [
        '/cookie-richtlinie-eu/' => '/datenschutzerklaerung/',
        // Englische Seiten sind nach /en/ umgezogen
        '/home-en/' => '/en/', '/vita-en/' => '/en/vita/', '/press-en/' => '/en/press/', '/repertoire-en/' => '/en/repertoire/',
        '/performances-en/' => '/en/performances/', '/apperances-en/' => '/en/performances/', '/media-gallery-en/' => '/en/media-gallery/',
        '/contact-en/' => '/en/contact/', '/imprint-en/' => '/en/imprint/', '/data-privacy-statement-en/' => '/en/data-privacy-statement/',
    ];
}

function f(string $type, string $key, string $label, array $o = []): array
{
    return ['type' => $type, 'key' => $key, 'label' => $label] + $o;
}

function schema(): array
{
    static $s = null;
    if ($s !== null) {
        return $s;
    }
    $s = ['collections' => [], 'groups' => []];

    // ---------- Listen ----------
    $s['collections']['quotes'] = [
        'label' => 'Pressestimmen', 'singular' => 'Pressestimme', 'title' => 'medium', 'filter' => ['field' => 'favorite', 'type' => 'bool', 'label' => 'Favoriten'], 'sub' => ['production', 'issue'], 'star' => 'favorite', 'star_multi' => true,
        'star_label' => 'Favorit: erscheint im Zitat-Slider der Startseite',
        'help' => 'Alle Rezensionen. Mit dem Stern markierst du Favoriten: Sie wechseln im Zitat-Slider auf der Startseite. Die Reihenfolge hier ist die Reihenfolge auf der Presse-Seite (neueste zuerst).',
        'fields' => [
            f('text', 'medium', 'Medium', ['required' => true, 'max' => 120, 'tr' => true, 'tr_opt' => true, 'hint' => 'z. B. „Frankfurter Allgemeine Zeitung“ oder „ORF Radio Ö1“.']),
            f('text', 'issue', 'Datum oder Ausgabe', ['max' => 60, 'tr' => true, 'tr_opt' => true, 'hint' => 'z. B. „04.04.2026“ oder „Ausgabe 12/24“.']),
            f('text', 'production', 'Produktion', ['max' => 160, 'tr' => true, 'tr_opt' => true, 'hint' => 'z. B. „Der Kreidekreis“, Deutsche Oper am Rhein Düsseldorf.']),
            f('textarea', 'text', 'Zitat', ['required' => true, 'max' => 1500, 'rows' => 6, 'hint' => 'Wörtlich übernehmen. Auslassungen mit […] kennzeichnen.']),
            f('url', 'url', 'Link zur Quelle (optional)', ['hint' => 'Adresse der Originalkritik. Auf der Seite erscheint am Ende des Zitats ein Link „(Quelle)“.']),
            f('bool', 'favorite', 'Favorit (Startseite)', ['hidden' => true]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['repertoire'] = [
        'label' => 'Repertoire', 'singular' => 'Eintrag', 'title' => 'work', 'sub' => ['composer', 'role'], 'filter' => ['field' => 'category', 'type' => 'select'], 'quick_add' => true,
        'help' => 'Drei Listen in einer: Oper & Operette, Partien in Vorbereitung und Konzert & Oratorium. Bei Konzert bleibt die Partie leer. Die Reihenfolge ist die Reihenfolge auf der Seite.',
        'fields' => [
            f('select', 'category', 'Liste', ['options' => repertoire_categories(), 'default' => 'oper', 'required' => true]),
            f('text', 'composer', 'Komponist', ['required' => true, 'max' => 80, 'tr' => false, 'hint' => 'Schreibweise wie „L. Janáček“.']),
            f('text', 'work', 'Werk', ['required' => true, 'max' => 160, 'tr' => true, 'tr_opt' => true]),
            f('text', 'role', 'Partie', ['max' => 120, 'tr' => false]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['agencies'] = [
        'label' => 'Agenturen', 'singular' => 'Agentur', 'title' => 'name', 'sub' => ['role'],
        'help' => 'Management und Agenturen auf der Kontaktseite. Beliebig viele, die Karten stehen nebeneinander und brechen bei mehr als drei um.',
        'fields' => [
            f('text', 'name', 'Name', ['required' => true, 'max' => 120, 'tr' => false]),
            f('text', 'role', 'Zusatzzeile (unter dem Namen)', ['max' => 80, 'hint' => 'Erscheint klein unter Name und Ansprechpartner, z. B. „Local Management Italien“. Leer lassen, wenn nichts erscheinen soll.']),
            f('text', 'person', 'Ansprechperson / Zusatz', ['max' => 120, 'tr' => true, 'tr_opt' => true]),
            f('textarea', 'address', 'Adresse', ['rows' => 3, 'max' => 300, 'tr' => true, 'tr_opt' => true]),
            f('text', 'phone', 'Telefon', ['max' => 60, 'tr' => false]),
            f('text', 'mobile', 'Mobil', ['max' => 60, 'tr' => false]),
            f('text', 'email', 'E-Mail', ['max' => 120, 'tr' => false, 'hint' => 'Steht nicht im Seitenquelltext lesbar (Spam-Schutz).']),
            f('url', 'url', 'Webseite'),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['gallery'] = [
        'label' => 'Galerie (Fotos)', 'singular' => 'Foto', 'title' => 'alt', 'sub' => ['credit'], 'no_dup' => true, 'edit_icon' => true,
        'help' => 'Die Fotos der Galerie. Neue Fotos ersetzen später den Bestand. Die Reihenfolge ist die Reihenfolge in der Lightbox.',
        'fields' => [
            f('image', 'image', 'Foto', ['required' => true]),
            f('text', 'alt', 'Bildbeschreibung (Alt-Text)', ['required' => true, 'max' => 160]),
            f('text', 'credit', 'Fotograf/in', ['max' => 80, 'tr' => false, 'default' => 'Klaudia Taday']),
            f('url', 'credit_url', 'Link zur Fotograf/in', ['default' => 'https://www.klaudiataday.com/']),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['videos'] = [
        'label' => 'Videos (YouTube)', 'singular' => 'Video', 'title' => 'title', 'sub' => ['yt_date'], 'no_add' => true, 'no_edit' => true, 'no_dup' => true,
        'help' => 'Kommt automatisch aus dem YouTube-Kanal. Hier kannst du Videos ausblenden und die Reihenfolge ändern. Neue Videos erscheinen von selbst.',
        'fields' => [
            f('text', 'title', 'Titel bei YouTube', ['required' => true, 'max' => 200, 'tr' => false, 'readonly' => true, 'hint' => 'Kommt von YouTube und wird beim Abruf aktualisiert.']),
            f('text', 'title_site', 'Titel für die Seite (optional)', ['max' => 200, 'tr' => false, 'hint' => 'Leer = Titel von YouTube.']),
            f('text', 'yt_id', 'YouTube-ID', ['required' => true, 'max' => 20, 'tr' => false, 'readonly' => true]),
            f('text', 'yt_date', 'Veröffentlicht am', ['max' => 20, 'tr' => false, 'readonly' => true]),
            f('text', 'duration', 'Länge (ISO 8601)', ['max' => 20, 'tr' => false, 'readonly' => true]),
            f('image', 'thumb', 'Vorschaubild (lokale Kopie)'),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['events'] = [
        'label' => 'Auftritte (Google Kalender)', 'singular' => 'Termin', 'title' => 'title', 'sub' => ['when', 'location'], 'no_add' => true, 'no_edit' => true, 'no_dup' => true, 'no_move' => true,
        'help' => 'Die Termine kommen aus dem Google Kalender. Änderungen machst du dort. Hier kannst du einen Termin nur ausblenden.',
        'fields' => [
            f('text', 'title', 'Titel', ['required' => true, 'max' => 240, 'tr' => false, 'readonly' => true]),
            f('text', 'when', 'Zeit', ['max' => 80, 'tr' => false, 'readonly' => true]),
            f('text', 'start', 'Beginn', ['max' => 30, 'tr' => false, 'readonly' => true]),
            f('text', 'end', 'Ende', ['max' => 30, 'tr' => false, 'readonly' => true]),
            f('text', 'location', 'Ort / Adresse', ['max' => 300, 'tr' => false, 'readonly' => true]),
            f('text', 'gcal_id', 'Kalender-ID des Termins', ['max' => 120, 'tr' => false, 'readonly' => true]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['social'] = [
        'label' => 'Social-Media-Profile', 'singular' => 'Profil', 'title' => 'label', 'sub' => ['url'],
        'help' => 'Erscheinen im Footer und als Profile für Suchmaschinen (Schema.org).',
        'fields' => [
            f('text', 'label', 'Beschriftung', ['required' => true, 'max' => 30, 'tr' => false, 'hint' => 'z. B. Instagram, Facebook, YouTube.']),
            f('url', 'url', 'Link zum Profil', ['required' => true]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];

    $s['collections']['navigation'] = [
        'label' => 'Navigation', 'singular' => 'Menüpunkt', 'title' => 'label', 'sub' => ['page'],
        'no_add' => true, 'no_dup' => true, 'no_trash' => true,
        'help' => 'Menüpunkte in Kopfzeile, Mobilmenü und Footer. Reihenfolge ändern (Pfeile oder Ziehen), umbenennen (Bearbeiten) oder ausblenden. Die Adresse der Seite bleibt gleich.',
        'fields' => [
            f('text', 'label', 'Menütext', ['required' => true, 'max' => 24, 'hint' => 'So heißt der Menüpunkt in der Navigation.']),
            f('text', 'page', 'Seite', ['max' => 40, 'tr' => false, 'readonly' => true]),
            f('bool', 'published', 'Im Menü anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];

    // ---------- Einzelbereiche ----------
    $s['groups']['nav_brand'] = [
        'label' => 'Name oder Logo in der Navigation',
        'help' => 'Links in der Kopfzeile und im Mobilmenü. Ein Logo hat Vorrang vor dem Text. Ist beides leer, erscheint dort nichts.',
        'fields' => [
            f('text', 'brand_text', 'Name als Text', ['max' => 40, 'default' => 'M. Koziorowski', 'tr' => false, 'hint' => 'Ein Kürzel mit Punkt am Anfang (z. B. „M.“) erscheint kursiv.']),
            f('image', 'brand_logo', 'Logo (Bild)', ['hint' => 'Am besten PNG oder SVG mit transparentem Hintergrund, etwa 3:1 breit.']),
            f('text', 'brand_logo_alt', 'Bildbeschreibung des Logos (Alt-Text)', ['max' => 80, 'default' => 'Matthias Koziorowski', 'tr' => false]),
        ],
    ];
    $s['groups']['hero'] = [
        'label' => 'Startseite: Hero',
        'help' => 'Das Erste, was Besucher sehen: Name, Zitat und Bühnenfoto. Der nächste Termin kommt automatisch aus dem Kalender.',
        'fields' => [
            f('markup', 'quote', 'Zitat', ['max' => 300, 'hint' => 'Ein kurzes Zitat aus der Presse. ' . MARKUP_HINT]),
            f('text', 'quote_source', 'Quelle des Zitats', ['max' => 120, 'tr' => true, 'tr_opt' => true]),
            f('image', 'photo', 'Bühnenfoto (breit, rechts im Hero)'),
            f('text', 'photo_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160, 'required' => true]),
            f('text', 'next_label', 'Beschriftung „Nächster Termin“', ['max' => 30, 'default' => 'Nächster Termin', 'dict' => true]),
            f('text', 'listen_label', 'Link zu den Hörproben (Media)', ['max' => 30, 'default' => 'Hörproben', 'dict' => true, 'hint' => 'Kleiner Link mit Play-Symbol unter dem Zitat. Leer lassen blendet ihn aus.']),
        ],
    ];
    $s['groups']['home'] = [
        'label' => 'Startseite: Über Matthias',
        'fields' => [
            f('text', 'about_label', 'Kleine Überschrift', ['max' => 40, 'default' => 'Über Matthias', 'dict' => true]),
            f('text', 'about_title', 'Überschrift', ['max' => 120, 'default' => 'Ein deutscher Tenor aus Essen']),
            f('textarea', 'about_text', 'Text', ['max' => 700, 'rows' => 5]),
            f('image', 'about_photo', 'Foto neben dem Text (hochkant)'),
            f('text', 'about_photo_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160]),
            f('text', 'about_link', 'Linktext zur Vita', ['max' => 30, 'default' => 'Zur Vita', 'dict' => true]),
            f('text', 'press_label', 'Überschrift Zitat-Slider', ['max' => 40, 'default' => 'Pressestimmen', 'dict' => true]),
            f('text', 'press_more', 'Link „weitere Pressestimmen“', ['max' => 40, 'default' => 'Weitere Pressestimmen', 'dict' => true]),
            f('text', 'events_title', 'Überschrift Termine', ['max' => 60, 'default' => 'Kommende Auftritte', 'dict' => true]),
            f('text', 'events_more', 'Link „alle Auftritte“', ['max' => 40, 'default' => 'Alle Auftritte', 'dict' => true]),
        ],
    ];
    $s['groups']['vita'] = [
        'label' => 'Vita',
        'help' => 'Absätze mit einer Leerzeile trennen. Der Text steht in drei Blöcken: Engagements, Gastspiele und Konzert.',
        'fields' => [
            f('image', 'portrait', 'Porträtfoto'),
            f('image', 'band_photo', 'Breites Foto zwischen den Textblöcken (leer = Texte in zwei Spalten)'),
            f('text', 'band_photo_alt', 'Bildbeschreibung des breiten Fotos (Alt-Text)', ['max' => 160]),
            f('text', 'portrait_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160, 'required' => true]),
            f('section', '', 'Angaben nur für Suchmaschinen (auf der Seite nicht sichtbar)'),
            f('text', 'born', 'Geboren', ['max' => 80, 'default' => '27.06.1986 in Essen']),
            f('text', 'voice', 'Stimmfach', ['max' => 40, 'default' => 'Tenor']),
            f('text', 'education', 'Ausbildung', ['max' => 200, 'default' => 'Folkwang Universität der Künste bei Prof. KS Wolfgang Millgramm']),
            f('text', 'mentor', 'Betreut von', ['max' => 120, 'default' => 'Prof. Thomas Heyer']),
            f('section', '', 'Texte'),
            f('textarea', 'lead', 'Einleitung (groß)', ['max' => 600, 'rows' => 4]),
            f('textarea', 'engagements', 'Engagements', ['max' => 3000, 'rows' => 8]),
            f('textarea', 'guest', 'Gastspiele', ['max' => 1500, 'rows' => 5]),
            f('textarea', 'concerts', 'Konzert', ['max' => 1500, 'rows' => 5]),
            f('textarea', 'repertoire_note', 'Repertoire (Fließtext)', ['max' => 2000, 'rows' => 6]),
            f('text', 'repertoire_link', 'Linktext zum Repertoire', ['max' => 40, 'default' => 'Zum Repertoire', 'dict' => true]),
        ],
    ];
    $s['groups']['pg_presse'] = [
        'label' => 'Presse: Überschriften und Bilder',
        'help' => 'Titel und Einleitung der Seite „Presse“ sowie das Foto neben dem Zitat des Monats.',
        'fields' => [
            f('text', 'press_title', 'Titel', ['max' => 60, 'default' => 'Pressestimmen']),
            f('text', 'press_intro', 'Einleitung', ['max' => 200, 'default' => 'Eine Auswahl an Rezensionen.']),
            f('image', 'press_photo', 'Foto neben dem Zitat des Monats (hochkant)'),
            f('text', 'press_photo_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160]),
        ],
    ];
    $s['groups']['pg_repertoire'] = [
        'label' => 'Repertoire: Überschriften und Bilder',
        'help' => 'Titel der Seite „Repertoire“ und das breite Bild oben.',
        'fields' => [
            f('text', 'rep_title', 'Titel', ['max' => 60, 'default' => 'Repertoire']),
            f('text', 'rep_intro', 'Zeile über dem Titel', ['max' => 80, 'default' => 'Auf der Bühne und im Konzert']),
            f('image', 'rep_photo', 'Bildband oben (breit)'),
            f('text', 'rep_photo_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160]),
        ],
    ];
    $s['groups']['pg_auftritte'] = [
        'label' => 'Auftritte: Überschriften und Bilder',
        'help' => 'Titel der Seite „Auftritte“ und das Foto in der Karte „Nächster Termin“.',
        'fields' => [
            f('text', 'ev_title', 'Titel', ['max' => 60, 'default' => 'Auftritte']),
            f('text', 'ev_past', 'Link zu vergangenen Terminen', ['max' => 60, 'default' => 'Vergangene Auftritte ansehen', 'dict' => true]),
            f('bool', 'tls_desktop', 'Zeitstrahl am Computer anzeigen', ['default' => true, 'hint' => 'Der Zeitstrahl mit den Monaten über der Terminliste. Die Liste „Alle Auftritte“ bleibt immer sichtbar.']),
            f('bool', 'tls_mobile', 'Zeitstrahl auf dem Handy anzeigen', ['default' => true, 'hint' => 'Gilt für Bildschirme bis 860 Pixel Breite (Handy und kleines Tablet).']),
            f('image', 'ev_photo', 'Foto in der Karte „Nächster Termin“'),
            f('text', 'ev_photo_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160]),
        ],
    ];
    $s['groups']['pg_media'] = [
        'label' => 'Media: Überschriften',
        'help' => 'Titel und Einleitung der Seite „Media & Galerie“.',
        'fields' => [
            f('text', 'media_title', 'Titel', ['max' => 60, 'default' => 'Media & Galerie']),
            f('text', 'media_intro', 'Einleitung', ['max' => 200, 'default' => 'Hörproben und Fotos.']),
        ],
    ];
    $s['groups']['pg_kontakt'] = [
        'label' => 'Kontakt: Überschriften und Bilder',
        'help' => 'Titel und Einleitung der Seite „Kontakt“ und das breite Bild oben.',
        'fields' => [
            f('text', 'contact_title', 'Titel', ['max' => 60, 'default' => 'Kontakt']),
            f('text', 'contact_intro', 'Einleitung', ['max' => 200, 'default' => 'Für Engagements und Konzertanfragen wenden Sie sich bitte an das Management.']),
            f('image', 'contact_photo', 'Bildband oben (breit)'),
            f('text', 'contact_photo_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160]),
        ],
    ];
    $s['groups']['contact'] = [
        'label' => 'Kontakt',
        'fields' => [
            f('textarea', 'address', 'Adresse', ['rows' => 2, 'max' => 200, 'default' => "Brunostr. 22\n45130 Essen", 'tr' => false]),
            f('text', 'phone', 'Telefon / Mobil', ['max' => 40, 'default' => '+49 (0)163 8665511', 'tr' => false]),
            f('text', 'form_to', 'Empfänger des Kontaktformulars (optional)', ['max' => 120, 'tr' => false, 'hint' => 'Leer = Nachrichten gehen an die E-Mail-Adresse unten. Hier lässt sich eine andere Adresse eintragen, zum Beispiel zum Testen; die öffentlich angezeigte Adresse bleibt unverändert.']),
            f('text', 'email', 'E-Mail-Adresse', ['max' => 120, 'default' => 'mail@matthiaskoziorowski.de', 'hint' => 'Steht nicht im Seitenquelltext lesbar (Spam-Schutz). An diese Adresse gehen auch die Nachrichten aus dem Formular.']),
            f('text', 'direct_title', 'Überschrift „Direkt“', ['max' => 60, 'default' => 'Direkt an Matthias']),
            f('text', 'agencies_title', 'Überschrift Agenturen', ['max' => 60, 'default' => 'Management']),
            f('text', 'form_title', 'Formular: Überschrift', ['max' => 60, 'default' => 'Nachricht schreiben']),
            f('text', 'form_sent', 'Formular: Bestätigung', ['max' => 160, 'default' => 'Danke, die Nachricht ist angekommen.']),
            f('text', 'photo_label', 'Beschriftung Fotografie', ['max' => 40, 'default' => 'Fotografie']),
            f('text', 'photo_name', 'Fotografin', ['max' => 80, 'default' => 'Klaudia Taday', 'tr' => false]),
            f('url', 'photo_url', 'Fotografin: Link', ['default' => 'https://www.klaudiataday.com/']),
        ],
    ];
    $s['groups']['media'] = [
        'label' => 'Media & Spotify',
        'fields' => [
            f('text', 'videos_title', 'Überschrift Videos', ['max' => 60, 'default' => 'Videos']),
            f('text', 'spotify_title', 'Überschrift Spotify', ['max' => 60, 'default' => 'Spotify']),
            f('text', 'spotify_artist', 'Spotify-Artist-ID', ['max' => 40, 'default' => '2VtzoBNJjYK5vVHqWwjLaO', 'tr' => false, 'hint' => 'Der Code aus dem Link des Künstlerprofils.']),
            f('text', 'gallery_title', 'Überschrift Galerie', ['max' => 60, 'default' => 'Galerie']),
            f('text', 'channel_link', 'Linktext zum YouTube-Kanal', ['max' => 60, 'default' => 'Zum YouTube-Kanal', 'dict' => true]),
        ],
    ];
    $s['groups']['consent'] = [
        'label' => 'Externe Medien: Einwilligung',
        'help' => 'Texte der Abfrage über Videos und Spotify. Ohne Zustimmung gibt es keine Verbindung zu YouTube oder Spotify.',
        'fields' => [
            f('text', 'yt_title', 'YouTube: Frage', ['max' => 80, 'default' => 'Videos von YouTube laden?', 'dict' => true]),
            f('textarea', 'yt_text', 'YouTube: Text', ['max' => 400, 'rows' => 3, 'default' => 'Beim Laden werden Daten an YouTube (Google) übertragen, zum Beispiel deine IP-Adresse. Player und Playlist erscheinen erst nach deiner Zustimmung.', 'dict' => true]),
            f('text', 'sp_title', 'Spotify: Frage', ['max' => 80, 'default' => 'Spotify-Player laden?', 'dict' => true]),
            f('textarea', 'sp_text', 'Spotify: Text', ['max' => 400, 'rows' => 3, 'default' => 'Beim Laden werden Daten an Spotify übertragen, zum Beispiel deine IP-Adresse. Ohne deine Zustimmung passiert nichts.', 'dict' => true]),
            f('text', 'always', 'Häkchen „immer laden“', ['max' => 60, 'default' => 'künftig immer laden', 'dict' => true]),
            f('text', 'no', 'Knopf „Nein“', ['max' => 20, 'default' => 'Nein', 'dict' => true]),
            f('text', 'yes_yt', 'Knopf „Videos laden“', ['max' => 30, 'default' => 'Videos laden', 'dict' => true]),
            f('text', 'yes_sp', 'Knopf „Player laden“', ['max' => 30, 'default' => 'Player laden', 'dict' => true]),
        ],
    ];
    $s['groups']['integrations'] = [
        'label' => 'Verbindungen (Kalender, YouTube)',
        'help' => 'Technische Angaben. Der API-Schlüssel steht nicht hier, sondern in der Datei config.php auf dem Server.',
        'fields' => [
            f('text', 'calendar_id', 'Google-Kalender-ID', ['max' => 200, 'tr' => false, 'hint' => 'Zu finden in den Kalendereinstellungen unter „Kalender integrieren“.']),
            f('text', 'channel_id', 'YouTube-Kanal-ID', ['max' => 60, 'default' => 'UCRM26rcrwvbJB6HJXG3MdLQ', 'tr' => false]),
            f('url', 'channel_url', 'YouTube-Kanal (Link)', ['default' => 'https://www.youtube.com/channel/UCRM26rcrwvbJB6HJXG3MdLQ']),
            f('number', 'cache_minutes', 'Termine und Videos neu laden nach (Minuten)', ['default' => 60, 'min' => 10, 'max' => 1440]),
        ],
    ];
    $s['groups']['footer'] = [
        'label' => 'Footer',
        'help' => 'Name und Untertitel erscheinen im Footer, auf der Startseite und in den Seitentiteln. Titel und Beschreibung für Suchmaschinen stehen unter „SEO & Suche“.',
        'fields' => [
            f('text', 'first', 'Vorname', ['max' => 40, 'default' => 'Matthias', 'tr' => false]),
            f('text', 'last', 'Nachname', ['max' => 40, 'default' => 'Koziorowski', 'tr' => false]),
            f('text', 'tagline', 'Untertitel', ['max' => 40, 'default' => 'Tenor']),
            f('text', 'copyright', 'Copyright-Zeile', ['max' => 120, 'default' => '© Matthias Koziorowski', 'tr' => false]),
            f('text', 'follow', 'Überschrift „Folgen“', ['max' => 30, 'default' => 'Folgen', 'dict' => true]),
            f('text', 'pages_label', 'Überschrift „Seiten“', ['max' => 30, 'default' => 'Seiten', 'dict' => true]),
            f('text', 'media_settings', 'Link „Externe Medien“', ['max' => 40, 'default' => 'Externe Medien', 'dict' => true]),
            f('text', 'foot_imprint', 'Link zum Impressum', ['max' => 30, 'default' => 'Impressum', 'dict' => true]),
            f('text', 'foot_privacy', 'Link zum Datenschutz', ['max' => 30, 'default' => 'Datenschutz', 'dict' => true]),
            f('text', 'agencies_label', 'Überschrift „Management“ (Spalte mit den Agenturen)', ['max' => 30, 'default' => 'Management', 'dict' => true, 'hint' => 'Die Agenturen erscheinen automatisch aus der Liste „Agenturen“ (Kontakt). Ausgeblendete fehlen, ohne Agentur entfällt die Spalte.']),
            f('text', 'agencies_more', 'Link unter den Agenturen', ['max' => 30, 'default' => 'Alle Kontakte', 'dict' => true]),
        ],
    ];
    $s['groups']['seo'] = [
        'label' => 'SEO & Suche',
        'help' => 'Wie die Seite bei Google & Co. und beim Teilen erscheint. Vorschau der Dateien: robots.txt, sitemap.xml, llms.txt.',
        'fields' => [
            f('section', '', 'Sichtbarkeit'),
            f('bool', 'noindex', 'Seite für Suchmaschinen sperren (noindex)', ['hint' => 'Sinnvoll, solange die Seite noch nicht öffentlich sein soll.']),
            ...seo_page_fields(),
            f('section', '', 'Vorschaubild'),
            f('image', 'og_image', 'Vorschaubild beim Teilen (1200 × 630 px)', ['hint' => 'Leer = Bühnenfoto aus dem Hero.']),
            f('section', '', 'Person: strukturierte Daten für Google (Schema.org)', ['adv' => true]),
            f('bool', 'jsonld', 'Strukturierte Daten ausgeben', ['default' => true]),
            f('text', 'job_title', 'Berufsbezeichnung', ['max' => 80, 'default' => 'Opernsänger (Tenor)']),
            f('text', 'location', 'Ort', ['max' => 60, 'default' => 'Essen', 'tr' => false]),
            f('text', 'country', 'Land (Kürzel)', ['max' => 2, 'default' => 'DE']),
            f('textarea', 'same_as', 'Weitere Profile (ein Link pro Zeile)', ['rows' => 4, 'max' => 800]),
            f('textarea', 'knows_about', 'Themenschwerpunkte (einer pro Zeile)', ['rows' => 5, 'max' => 800, 'default' => "Oper\nOperette\nOratorium\nKonzert\nLied"]),
            f('section', '', 'Bestätigung der Webmaster-Konten (optional)', ['adv' => true]),
            f('text', 'google_verify', 'Google Search Console: Inhalt des Meta-Tags', ['max' => 120, 'default' => '1PEFlqm0gZm4HTOYUiiIaGm4YmvB_W5fGvZQVdOaFO4']),
            f('text', 'bing_verify', 'Bing Webmaster Tools: Inhalt des Meta-Tags', ['max' => 120]),
            f('section', '', 'robots.txt', ['adv' => true]),
            f('select', 'ai_bots', 'KI-Crawler', ['options' => ['allow' => 'Erlauben', 'block' => 'Training sperren (GPTBot, ClaudeBot, Google-Extended, CCBot u. a.)'], 'default' => 'allow']),
            f('textarea', 'robots_extra', 'Zusätzliche Zeilen für robots.txt', ['rows' => 4, 'max' => 1000]),
            f('section', '', 'llms.txt (Überblick für KI-Assistenten)', ['adv' => true]),
            f('bool', 'llms_enabled', 'llms.txt bereitstellen', ['default' => true]),
            f('textarea', 'llms_summary', 'Kurzbeschreibung für KI-Assistenten', ['rows' => 4, 'max' => 600]),
            f('textarea', 'llms_extra', 'Zusätzlicher Text (Markdown)', ['rows' => 5, 'max' => 3000]),
        ],
    ];
    $s['groups']['legal'] = [
        'label' => 'Impressum & Datenschutz',
        'help' => 'Vorlagen: Angaben in [eckigen Klammern] ersetzen oder löschen. Die Seiten erscheinen unter /impressum/ und /datenschutzerklaerung/. Keine Rechtsberatung – bitte prüfen lassen.',
        'fields' => [
            f('textarea', 'impressum', 'Impressum', ['rich' => true, 'rows' => 22, 'max' => 20000, 'default' => legal_defaults()['impressum']]),
            f('textarea', 'datenschutz', 'Datenschutzerklärung', ['rich' => true, 'rows' => 30, 'max' => 40000, 'default' => legal_defaults()['datenschutz']]),
        ],
    ];

    return $s;
}

/**
 * Seitenleiste nach Seiten der Website.
 * Gruppe: id => [Titel, Symbol, Beschreibung, Einträge]; Eintrag: [Art (c|g|p), Schlüssel, Menütext, Erklärung, nur Inhaber?]
 */
function admin_nav(): array
{
    return [
        'start' => ['Startseite', 'home', 'Hero, Zitat-Slider und Termin-Teaser.', [
            ['g', 'hero', 'Hero', 'Zitat, Bühnenfoto und Beschriftung ganz oben.'],
            ['g', 'home', 'Texte der Startseite', '„Über Matthias“, Überschriften von Zitaten und Terminen.'],
        ]],
        'vita' => ['Vita', 'user', 'Porträt, Fakten und Text.', [
            ['g', 'vita', 'Vita', 'Foto, Fakten, Engagements, Gastspiele und Konzert.'],
        ]],
        'presse' => ['Presse', 'doc', 'Pressestimmen und Favoriten.', [
            ['g', 'pg_presse', 'Überschriften und Bilder', 'Titel, Einleitung und Foto der Seite.'],
            ['c', 'quotes', 'Pressestimmen', 'Alle Rezensionen. Der Stern markiert Favoriten für die Startseite.'],
        ]],
        'repertoire' => ['Repertoire', 'mic', 'Oper & Operette, in Vorbereitung, Konzert.', [
            ['g', 'pg_repertoire', 'Überschriften und Bilder', 'Titel und Bildband der Seite.'],
            ['c', 'repertoire', 'Repertoire', 'Alle Werke und Partien in drei Listen.'],
        ]],
        'auftritte' => ['Auftritte', 'map', 'Termine aus dem Google Kalender.', [
            ['g', 'pg_auftritte', 'Überschriften und Bilder', 'Titel und Foto der Seite.'],
            ['c', 'events', 'Termine', 'Aus dem Google Kalender, hier nur ausblenden.'],
            ['g', 'integrations', 'Kalender & YouTube', 'Kalender-ID, Kanal-ID und Aktualisierung.'],
        ]],
        'media' => ['Media & Galerie', 'film', 'Videos, Spotify und Fotos.', [
            ['g', 'pg_media', 'Überschriften', 'Titel und Einleitung der Seite.'],
            ['c', 'videos', 'Videos (YouTube)', 'Aus dem Kanal, hier ausblenden und sortieren.'],
            ['g', 'media', 'Media & Spotify', 'Überschriften und Spotify-Profil.'],
            ['c', 'gallery', 'Galerie', 'Die Fotos mit Bildnachweis.'],
            ['g', 'consent', 'Einwilligung', 'Texte der Abfrage für YouTube und Spotify.'],
        ]],
        'kontakt' => ['Kontakt', 'mail', 'Adresse, Agenturen und Formular.', [
            ['g', 'pg_kontakt', 'Überschriften und Bilder', 'Titel, Einleitung und Bildband der Seite.'],
            ['g', 'contact', 'Kontakt', 'Adresse, Telefon, E-Mail und Formular.'],
            ['c', 'agencies', 'Agenturen', 'Management und Agenturen.'],
            ['c', 'social', 'Social-Media-Profile', 'Instagram, Facebook, YouTube.'],
        ]],
        'seite' => ['Seite', 'palette', 'Navigation, Logo und Footer.', [
            ['c', 'navigation', 'Navigation', 'Menüpunkte umbenennen, Reihenfolge ändern, ausblenden.'],
            ['g', 'nav_brand', 'Name oder Logo', 'Was links in der Navigation steht: Text oder Logo.'],
            ['g', 'footer', 'Footer', 'Name, Untertitel, Copyright und Beschriftungen.'],
        ]],
        'englisch' => ['Englisch', 'globe', 'Die englische Fassung der Seite.', [
            ['p', 'translate', 'Übersetzungstabelle', 'Deutsch und Englisch nebeneinander.'],
        ]],
        'mediathek' => ['Mediathek', 'image', 'Bilder und PDFs.', [
            ['p', 'media', 'Mediathek', 'Alle hochgeladenen Bilder: umbenennen, ersetzen, aufräumen.'],
        ]],
        'recht' => ['Suche & Recht', 'search', 'Google, Social-Media-Vorschau, Impressum.', [
            ['g', 'seo', 'SEO & Suche', 'Titel, Beschreibung und Vorschaubild für Suchmaschinen.'],
            ['g', 'legal', 'Impressum & Datenschutz', 'Die rechtlichen Texte (Deutsch und Englisch).'],
        ]],
        'auswertung' => ['Auswertung', 'chart', 'Besuche und Klicks – ohne Cookies.', [
            ['p', 'stats', 'Statistik', 'Besuche, Herkunft und Klicks.'],
            ['p', 'gsc', 'Google-Suche', 'Klicks, Impressionen und Suchbegriffe aus der Search Console.'],
        ]],
        'hilfe' => ['Hilfe', 'help', 'Anleitungen.', [
            ['p', 'help', 'Hilfe', 'Anleitungen für alle Bereiche.'],
        ]],
        'system' => ['System', 'gear', 'Zugänge, Sicherung, Technik.', [
            ['p', 'trash', 'Papierkorb', 'Entfernte Einträge wiederherstellen oder löschen.'],
            ['p', 'users', 'Zugänge', 'Wer sich anmelden darf.', true],
            ['p', 'backup', 'Sicherung', 'Backups ansehen, laden und zurückspielen.', true],
            ['p', 'account', 'Mein Konto', 'Name und Passwort.'],
            ['p', 'sessions', 'Geräte', 'Wo du angemeldet bist.'],
            ['p', 'log', 'Protokoll', 'Wer hat wann was geändert.', true],
            ['p', 'check', 'Systemcheck', 'Technische Prüfung der Installation.', true],
        ]],
    ];
}
