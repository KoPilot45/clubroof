<?php
declare(strict_types=1);

require_once __DIR__ . '/legal_defaults.php';

/**
 * Datenmodell: jede Eingabemaske im Admin entsteht aus diesen Definitionen.
 *  - collections = Listen (hinzufügen, sortieren, Papierkorb)
 *  - groups      = einzelne Bereiche (Singletons)
 *
 * Feldtypen: text, textarea, markup (Text mit *kursiv* / **GROSS** / ==Akzent==), date, month,
 *            select, switch, bool, number, range, color, url, image, pdf, gallery
 */

const MARKUP_HINT = 'Hervorhebungen: *kursiv*, **GROSSSCHRIFT**, ==Akzentfarbe==';

/** Symbole für Kategorien und „Crossmedial“: Schlüssel => Bezeichnung (die Zeichnungen stehen in icon(), lib/render.php). */
/** Gruppen der Abschnittstexte (früher eine Gruppe „sections“): Gruppe => Menüpunkt der Verwaltung. */
function texts_groups(): array
{
    return ['texts_start' => 'start', 'texts_arbeiten' => 'arbeiten', 'texts_ueber' => 'ueber', 'texts_kontakt' => 'kontakt'];
}

/** Abschnittstexte einer Gruppe: alle Gruppen zusammen ergeben die Texte und Schalter für die Seite. */
function section_settings(bool $admin = false): array
{
    $out = [];
    foreach (array_keys(texts_groups()) as $g) {
        $out = array_merge($out, setting($g, $admin));
    }
    return $out;
}

/** Alte Gruppe „sections“ (eine Gruppe für alle Abschnitte) auf die vier Gruppen verteilen: [Gruppe => Werte]. */
function split_legacy_sections(array $vals): array
{
    $out = [];
    foreach (array_keys(texts_groups()) as $g) {
        $keys = [];
        foreach (schema()['groups'][$g]['fields'] as $f) {
            if ($f['type'] !== 'section') {
                $keys[] = $f['key'];
                $keys[] = $f['key'] . '_en';
            }
        }
        $part = array_intersect_key($vals, array_flip($keys));
        if ($part) {
            $out[$g] = $part;
        }
    }
    return $out;
}

function media_options(): array
{
    return [
        'video' => 'Video / TV', 'tv' => 'Fernsehen', 'film' => 'Film / Doku', 'camera' => 'Foto',
        'text' => 'Text / Online', 'newspaper' => 'Print / Zeitung', 'book' => 'Buch / Magazin', 'pen' => 'Kommentar / Kolumne',
        'radio' => 'Radio', 'live' => 'Live / Sendung', 'podcast' => 'Podcast', 'chat' => 'Interview / Gespräch',
        'social' => 'YouTube / Social', 'play' => 'Video-Plattform', 'share' => 'Social Media', 'mail' => 'Newsletter',
        'search' => 'Recherche', 'data' => 'Daten / Grafik', 'pin' => 'Vor Ort / Reportage', 'globe' => 'International', 'bulb' => 'Innovation',
    ];
}

function wave_options(): array
{
    return ['auto' => 'Automatisch (wechselt)', '1' => 'Gespräch (Sprechblöcke mit Pausen)', '2' => 'Reportage (Atmo mit Stimmen-Spitzen)', '3' => 'Atmo (ruhiger Klangteppich)', '4' => 'Zwei Stimmen (Wechselrede)'];
}

function anchor_options(): array
{
    return ['arbeiten' => 'Arbeiten', 'podcast' => 'Podcast', 'lebenslauf' => 'Lebenslauf', 'ueber' => 'Über mich', 'offtherecord' => 'Off the record', 'kontakt' => 'Kontakt'];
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
    $s['collections']['clips'] = [
        'label' => 'Referenzen (Showreel)', 'singular' => 'Referenz', 'title' => 'title', 'sub' => ['outlet', 'date_label'], 'star' => 'featured',
        'help' => 'Alle Arbeitsproben. Die Reihenfolge hier bestimmt die Nummerierung („01, 02 …“). Mit dem Schalter blendest du eine Referenz ein oder aus, mit dem Stern hebst du sie als „Featured“ ganz oben hervor (immer nur eine). Entfernte Referenzen landen zuerst im Papierkorb.',
        'fields' => [
            f('section', '', 'Inhalt'),
            f('text', 'title', 'Titel', ['required' => true, 'max' => 200]),
            f('text', 'short', 'Kurzname (für den Schnittplatz)', ['max' => 40, 'hint' => 'Erscheint im Clip des Schnittplatzes, z. B. „Istanbul“.']),
            f('text', 'outlet', 'Redaktion / Sender', ['max' => 120, 'tr' => 'opt', 'hint' => 'Markennamen bleiben unverändert. Eine englische Fassung ist nur bei allgemeinen Angaben nötig (z. B. „Online-Magazin“).']),
            f('select', 'tl_track', 'Kategorie', ['options_from' => 'tracks', 'required' => true, 'hint' => 'Die Kategorie bestimmt die Spur im Schnittplatz, die Farbe und das Symbol. Kategorien legst du unter „Arbeiten → Kategorien“ an.']),
            f('date', 'date', 'Datum (Veröffentlichung)', ['hint' => 'Bestimmt die Anzeige „MM/JJJJ“ und das Jahres-Fähnchen im Schnittplatz.']),
            f('text', 'date_label', 'Datumsanzeige überschreiben (optional)', ['max' => 40, 'tr' => 'opt', 'hint' => 'Nur nötig für Zeiträume wie „2024–2025“ oder wenn kein genaues Datum bekannt ist. Englisch nur bei Wörtern wie „Herbst 2026“ nötig.']),
            f('textarea', 'desc', 'Beschreibung', ['max' => 600]),
            f('image', 'still', 'Vorschaubild (optional)', ['hint' => 'Erscheint als quadratische Kachel in der Liste „Alle Beiträge“ und im Featured-Block. Mit dem Fokuspunkt legst du fest, welcher Ausschnitt sichtbar bleibt.']),
            f('text', 'still_credit', 'Bildnachweis (optional)', ['max' => 80, 'hint' => 'z. B. „Bild: buten un binnen“. Erscheint klein im Bild.']),
            f('select', 'still_style', 'Bildstil', ['options' => ['foto' => 'Foto (bildfüllend)', 'screenshot' => 'Bildschirmfoto (eingerahmt, nicht beschnitten)'], 'default' => 'foto', 'hint' => 'Nur für den Stil „Magazin-Cover“: Fotos füllen die Kachel, Bildschirmfotos von Webseiten bleiben vollständig sichtbar und stehen eingerahmt auf einer Farbfläche.', 'tr' => false]),
            f('section', '', 'Link zum Beitrag'),
            f('switch', 'link_mode', 'Wo liegt der Beitrag?', ['options' => ['external' => 'Externer Link', 'hosted' => 'Beitrag selbst hosten'], 'default' => 'external']),
            f('url', 'url', 'Link zum Beitrag', ['show_if' => ['link_mode', 'external']]),
            f('text', 'link_text', 'Linktext', ['max' => 60, 'default' => 'Zum Beitrag', 'dict' => true, 'show_if' => ['link_mode', 'external']]),
            f('bool', 'new_tab', 'Link in neuem Tab öffnen', ['default' => true, 'show_if' => ['link_mode', 'external']]),
            f('switch', 'hosted_kind', 'Was soll sich öffnen?', ['options' => ['images' => 'Bilder', 'pdf' => 'PDF'], 'default' => 'images', 'show_if' => ['link_mode', 'hosted']]),
            f('text', 'gallery_text', 'Linktext', ['max' => 60, 'default' => 'Beitrag ansehen', 'dict' => true, 'show_if' => ['link_mode', 'hosted'], 'hint' => 'Beschriftung des Knopfes in der Kachel und im Featured.']),
            f('gallery', 'gallery', 'Bilder', ['show_if' => ['link_mode', 'hosted'], 'show_if2' => ['hosted_kind', 'images'], 'max_items' => 30, 'hint' => 'Auf der Seite öffnen sich die Bilder in dieser Reihenfolge in einer Galerie (Lightbox). Die Bildunterschrift ist optional.']),
            f('pdf', 'pdf_file', 'PDF', ['show_if' => ['link_mode', 'hosted'], 'show_if2' => ['hosted_kind', 'pdf'], 'hint' => 'Das PDF öffnet sich beim Klick in einem neuen Tab.']),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
            f('bool', 'featured', 'Featured', ['hidden' => true]),
        ],
    ];
    $s['collections']['tracks'] = [
        'label' => 'Kategorien', 'singular' => 'Kategorie', 'title' => 'label', 'sub' => ['code'],
        'help' => 'Jede Kategorie (Video, Online, Radio …) ist eine Spur im Schnittplatz und ordnet die Referenzen. Reihenfolge, Farben und Symbol sind frei wählbar.',
        'fields' => [
            f('text', 'code', 'Spurkürzel', ['required' => true, 'max' => 6, 'hint' => 'z. B. V1, T1, A1 (wird in der Spurliste des Schnittplatzes gezeigt).']),
            f('text', 'label', 'Bezeichnung', ['required' => true, 'max' => 40, 'hint' => 'Erscheint an der Referenz und in der Spur, z. B. „Online“.']),
            f('icon', 'icon', 'Symbol', ['options' => media_options(), 'default' => 'text']),
            f('select', 'tone', 'Farbe der Spur', ['options' => track_tones(), 'default' => 'teal', 'hint' => 'Die Farben folgen der gewählten Farbpalette; die Schrift im Balken wird automatisch hell oder dunkel. „Eigene Farbe“ ist unabhängig von der Palette.']),
            f('color', 'bg', 'Balkenfarbe (eigene Farbe)', ['default' => '#0B3F44', 'show_if' => ['tone', 'custom']]),
            f('color', 'fg', 'Schriftfarbe im Balken (eigene Farbe)', ['default' => '#F3ECDF', 'show_if' => ['tone', 'custom']]),
        ],
    ];
    $s['collections']['episodes'] = [
        'label' => 'Podcast-Folgen', 'singular' => 'Folge', 'title' => 'title', 'sub' => ['show', 'number'],
        'help' => 'Folgen werden nicht abgespielt, sondern verlinken auf Spotify, Apple, ARD Audiothek usw.',
        'fields' => [
            f('text', 'show', 'Podcast-Name', ['required' => true, 'max' => 120]),
            f('text', 'number', 'Folge', ['max' => 20, 'hint' => 'z. B. „12“ – leer lassen, wenn es keine Nummer gibt.']),
            f('text', 'title', 'Titel der Folge', ['required' => true, 'max' => 200]),
            f('textarea', 'desc', 'Kurzbeschreibung (optional)', ['max' => 200, 'rows' => 3, 'ideal' => [80, 180], 'hint' => 'Erscheint unter dem Titel, ein bis zwei Sätze. Höchstens 200 Zeichen.']),
            f('text', 'duration', 'Dauer', ['max' => 20, 'hint' => 'z. B. 32 Min.']),
            f('text', 'outlet', 'Sender / Plattform', ['max' => 120, 'tr' => 'opt']),
            f('date', 'date', 'Veröffentlicht am'),
            f('url', 'spotify', 'Link Spotify'),
            f('url', 'apple', 'Link Apple Podcasts'),
            f('url', 'audiothek', 'Link ARD Audiothek'),
            f('text', 'other_label', 'Weitere Plattform (Name)', ['max' => 30]),
            f('url', 'other_url', 'Weitere Plattform (Link)'),
            f('select', 'wave', 'Tonspur-Darstellung', ['options' => wave_options(), 'default' => 'auto', 'hint' => 'Nur Optik. „Automatisch“ lässt die Tonspuren der Folgen der Reihe nach wechseln.']),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['cv'] = [
        'label' => 'Stationen', 'singular' => 'Station', 'title' => 'org', 'sub' => ['role', 'when_label'], 'with' => 'before',
        'help' => 'Eine Liste für den Zeitstrahl und die Logoleiste im Abschnitt „Lebenslauf“. Die Einträge werden automatisch nach Jahr des Beginns gruppiert (neueste zuerst). Das Jahr ist farbig, wenn in diesem Jahr mindestens eine Station mit „Läuft noch“ beginnt. Die Logoleiste zeigt jedes Logo nur einmal.',
        'fields' => [
            f('text', 'org', 'Organisation', ['required' => true, 'max' => 120, 'hint' => 'z. B. „WDR“. Dient auch als Alternativtext des Logos.']),
            f('image', 'logo', 'Logo (optional)', ['logo' => true]),
            f('text', 'role', 'Rolle', ['max' => 80, 'hint' => 'z. B. „Autorin“.']),
            f('ym', 'from', 'Beginn', ['required' => true, 'hint' => 'Nur das Jahr ist Pflicht, der Monat ist optional.']),
            f('ym', 'to', 'Ende', ['hint' => 'Leer lassen, wenn die Station noch läuft. Nur das Jahr reicht.']),
            f('bool', 'ongoing', 'Läuft noch („seit …“)', ['hint' => 'Hebt die Karte hervor und färbt die Jahreszahl des Beginns ein.']),
            f('text', 'when_label', 'Zeitangabe überschreiben (optional)', ['max' => 120, 'hint' => 'Leer = automatisch aus Beginn/Ende, z. B. „06/2016 — 06/2018“.']),
            f('text', 'desk', 'Redaktion (optional)', ['max' => 40, 'hint' => 'Freitext, z. B. „TV“, „Radio“ oder „Investigativ-Team“. Erscheint auf der Karte.']),
            f('url', 'url', 'Link (optional)', ['hint' => 'Wenn gesetzt, ist das Logo in der Logoleiste anklickbar.']),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['before'] = [
        'label' => 'Davor', 'help' => 'Frühere Erfahrungen und Ausbildung, stehen am Ende des Zeitstrahls.', 'singular' => 'Eintrag', 'title' => 'text', 'sub' => ['side'],
        'fields' => [
            f('markup', 'text', 'Text', ['required' => true, 'max' => 160, 'hint' => MARKUP_HINT]),
            f('text', 'side', 'Zusatz rechts', ['max' => 160]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['crossmedia'] = [
        'label' => 'Über mich: Crossmedial', 'singular' => 'Kachel', 'title' => 'label', 'sub' => ['outlets'],
        'fields' => [
            f('icon', 'icon', 'Symbol', ['options' => media_options(), 'default' => 'text']),
            f('text', 'label', 'Bezeichnung', ['required' => true, 'max' => 30]),
            f('text', 'outlets', 'Redaktionen', ['max' => 200, 'tr' => 'opt', 'hint' => 'z. B. „buten un binnen · WELT · Good News“']),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['languages'] = [
        'label' => 'Über mich: Sprachen', 'singular' => 'Sprache', 'title' => 'name', 'sub' => ['note'],
        'fields' => [
            f('text', 'name', 'Sprache', ['required' => true, 'max' => 40, 'tr' => true]),
            f('text', 'note', 'Zusatz (z. B. „im Aufbau“)', ['max' => 40]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['offrecord'] = [
        'label' => 'Off the record', 'singular' => 'Frage', 'title' => 'question', 'sub' => [],
        'help' => 'Die Antwort ist auf der Seite zunächst geschwärzt und wird beim Darüberfahren sichtbar.',
        'fields' => [
            f('text', 'question', 'Frage', ['required' => true, 'max' => 120]),
            f('textarea', 'answer', 'Antwort', ['max' => 400]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['questions'] = [
        'label' => 'Leitfragen („Was mich antreibt“)', 'singular' => 'Frage', 'title' => 'text', 'sub' => ['number'],
        'fields' => [
            f('text', 'number', 'Nummer', ['max' => 4, 'default' => '01']),
            f('markup', 'text', 'Frage', ['required' => true, 'max' => 240, 'hint' => MARKUP_HINT]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['social'] = [
        'label' => 'Social-Media-Profile', 'singular' => 'Profil', 'title' => 'label', 'sub' => ['url'],
        'help' => 'Erscheinen als Buttons unter „Schreib mir“, im Handy-Menü und als Profile für Suchmaschinen (Schema.org). Alles optional – leere Liste = keine Buttons.',
        'fields' => [
            f('text', 'label', 'Beschriftung', ['required' => true, 'max' => 30, 'tr' => false, 'hint' => 'z. B. LinkedIn, Instagram, Bluesky, Mastodon, YouTube, Xing.']),
            f('url', 'url', 'Link zum Profil', ['required' => true]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];
    $s['collections']['nav'] = [
        'label' => 'Navigation', 'singular' => 'Menüpunkt', 'title' => 'label', 'sub' => ['anchor'],
        'help' => 'Menüpunkte oben (Desktop) und im Handy-Menü. Ihre Reihenfolge folgt automatisch der Reihenfolge der Abschnitte (Seite & Design → Aufbau der Seite); hier legst du Beschriftung, Ziel und Anzeige fest.',
        'fields' => [
            f('text', 'label', 'Beschriftung', ['required' => true, 'max' => 30]),
            f('select', 'anchor', 'Springt zu', ['options' => anchor_options(), 'default' => 'arbeiten']),
            f('bool', 'desktop', 'Im Menü zeigen (Kopfzeile und Handy-Menü)', ['default' => true]),
            f('bool', 'published', 'Auf der Seite anzeigen', ['default' => true, 'hidden' => true]),
        ],
    ];

    // ---------- Einzelbereiche ----------
    $s['groups']['site'] = [
        'label' => 'Kopfzeile', 'help' => 'Texte in der Kopfzeile und im Handy-Menü. Farben und Schriften stehen unter „Farben“ und „Schrift“; Titel und Beschreibung für Suchmaschinen unter „SEO & Suche“.',
        'fields' => [
            f('text', 'header_label', 'Text links oben', ['max' => 60, 'default' => 'AR / Reel 2025–26']),
            f('text', 'menu_label', 'Titel im Handy-Menü', ['max' => 30, 'default' => 'AR / Menü', 'dict' => true]),
        ],
    ];
    $s['groups']['colors'] = [
        'label' => 'Farben',
        'help' => 'Wähle eine fertige Farbpalette oder stelle eigene Farben zusammen. Aus fünf Grundfarben berechnet die Seite alle übrigen Töne und achtet auf gute Lesbarkeit.',
        'fields' => [
            f('palettepick', 'palette', 'Farbpalette', ['options' => palette_options(), 'default' => 'standard']),
            f('color', 'c_paper', 'Hintergrund', ['default' => '#F3ECDF', 'show_if' => ['palette', 'custom']]),
            f('color', 'c_ink', 'Text', ['default' => '#172526', 'show_if' => ['palette', 'custom']]),
            f('color', 'c_accent', 'Akzentfarbe (Knöpfe, Zahlen, Hervorhebungen)', ['default' => '#0E5C62', 'show_if' => ['palette', 'custom']]),
            f('color', 'c_teal', 'Dunkle Flächen (Podcast, Featured, Menü)', ['default' => '#0B3F44', 'show_if' => ['palette', 'custom']]),
            f('color', 'c_rec', 'REC-Rot (blinkender Punkt)', ['default' => '#C42F24', 'show_if' => ['palette', 'custom']]),
        ],
    ];
    $s['groups']['layout'] = [
        'label' => 'Aufbau der Seite',
        'help' => 'Hier legst du fest, in welcher Reihenfolge die Abschnitte erscheinen und welche sichtbar sind, auch innerhalb eines Abschnitts. Die Menüpunkte oben folgen automatisch dieser Reihenfolge. Der Startbereich bleibt oben, Kontakt und Fußzeile unten.',
        'fields' => [
            f('orderlist', 'order', 'Reihenfolge der Abschnitte', ['options' => array_map(fn($x) => $x[0], layout_sections()), 'default' => implode(',', array_keys(layout_sections()))]),
            f('orderlist', 'sub_arbeiten', 'Reihenfolge in „Showreel“', ['options' => layout_subs()['arbeiten'], 'default' => implode(',', array_keys(layout_subs()['arbeiten']))]),
            f('orderlist', 'sub_about', 'Reihenfolge in „Über mich“', ['options' => layout_subs()['about'], 'default' => implode(',', array_keys(layout_subs()['about']))]),
            f('orderlist', 'sub_cv', 'Reihenfolge im „Lebenslauf“', ['options' => layout_subs()['cv'], 'default' => implode(',', array_keys(layout_subs()['cv']))]),
            f('bool', 'on_questions', 'Sichtbar', ['default' => true]),
            f('bool', 'on_show', 'Sichtbar', ['default' => true]),
            f('bool', 'on_about', 'Sichtbar', ['default' => true]),
            f('bool', 'on_cv', 'Sichtbar', ['default' => true]),
            f('bool', 'on_off', 'Sichtbar', ['default' => true]),
            f('bool', 'on_contact', 'Sichtbar', ['default' => true]),
            f('bool', 's_featured', 'Sichtbar', ['default' => true]),
            f('bool', 's_editor', 'Sichtbar', ['default' => true]),
            f('bool', 's_list', 'Sichtbar', ['default' => true]),
            f('bool', 's_podcast', 'Sichtbar', ['default' => true]),
            f('bool', 's_cross', 'Sichtbar', ['default' => true]),
            f('bool', 's_lang', 'Sichtbar', ['default' => true]),
            f('bool', 's_logos', 'Sichtbar', ['default' => true]),
            f('bool', 's_thread', 'Sichtbar', ['default' => true]),
        ],
    ];
    $s['groups']['typo'] = [
        'label' => 'Schrift',
        'help' => 'Wähle je Verwendung eine Schrift (die jetzige oder eine von drei Alternativen) und eine Größe. Auf der Seite werden nur die gewählten Schriften geladen.',
        'fields' => [
            f('section', '', 'Schriften'),
            f('fontpick', 'font_display', 'Große Überschriften (Großbuchstaben)', ['options' => font_options('display'), 'default' => font_default('display'), 'role' => 'display']),
            f('fontpick', 'font_serif', 'Titel und Hervorhebungen (Serifenschrift)', ['options' => font_options('serif'), 'default' => font_default('serif'), 'role' => 'serif']),
            f('fontpick', 'font_sans', 'Fließtext und Knöpfe', ['options' => font_options('sans'), 'default' => font_default('sans'), 'role' => 'sans']),
            f('fontpick', 'font_mono', 'Beschriftungen (REC-Zeilen, Zeiträume)', ['options' => font_options('mono'), 'default' => font_default('mono'), 'role' => 'mono']),
            f('section', '', 'Schriftgröße'),
            f('switch', 'size_preset', 'Größe der Texte', ['options' => array_map(fn($p) => $p[0], size_presets()), 'default' => 'standard', 'hint' => 'Kompakt, Standard oder Groß: Das ändert Großschrift, Titel und Fließtext zugleich. Beschriftungen bleiben bei mindestens 12 Pixel.']),
        ],
    ];
    $s['groups']['seo'] = [
        'label' => 'SEO & Suche',
        'help' => 'Wie die Seite bei Google & Co. und beim Teilen erscheint. Vorschau der Dateien: robots.txt, sitemap.xml, llms.txt (Links unten).',
        'fields' => [
            f('section', '', 'Sichtbarkeit'),
            f('bool', 'noindex', 'Seite für Suchmaschinen sperren (noindex)', ['hint' => 'Setzt noindex/nofollow, sperrt alles in robots.txt und schaltet Sitemap und llms.txt ab. Sinnvoll, solange die Seite noch nicht öffentlich sein soll.']),
            f('section', '', 'Titel & Beschreibung'),
            f('text', 'title', 'Seitentitel', ['max' => 70, 'ideal' => [40, 60], 'default' => 'Antonia Rüller – Journalistin', 'hint' => 'Ideal 40–60 Zeichen. Name und Beruf nach vorn, z. B. „Antonia Rüller – Journalistin & Reporterin, Bremen“.']),
            f('textarea', 'description', 'Beschreibung (Meta-Description)', ['max' => 170, 'ideal' => [120, 160], 'rows' => 3, 'hint' => 'Ideal 120–160 Zeichen: Wer, wofür, wo.']),
            f('image', 'og_image', 'Vorschaubild beim Teilen (1200 × 630 px)', ['hint' => 'Leer = Foto aus dem Startbereich.']),
            f('section', '', 'Person: strukturierte Daten für Google (Schema.org)', ['adv' => true]),
            f('bool', 'jsonld', 'Strukturierte Daten ausgeben', ['default' => true, 'hint' => 'Helfen Suchmaschinen, dich als Person, Journalistin und Autorin deiner Beiträge zu erkennen.']),
            f('text', 'job_title', 'Berufsbezeichnung', ['max' => 80, 'default' => 'Journalistin und Reporterin']),
            f('text', 'works_for', 'Arbeitgeber / Redaktion', ['max' => 80, 'default' => 'Radio Bremen']),
            f('url', 'works_for_url', 'Webseite des Arbeitgebers', ['default' => 'https://www.radiobremen.de']),
            f('text', 'location', 'Ort', ['max' => 60, 'default' => 'Bremen']),
            f('text', 'country', 'Land (Kürzel)', ['max' => 2, 'default' => 'DE']),
            f('textarea', 'same_as', 'Weitere Profile (ein Link pro Zeile)', ['rows' => 4, 'max' => 800, 'hint' => 'LinkedIn aus dem Kontaktbereich wird automatisch ergänzt. Sinnvoll: Autorenseiten bei Sendern, Wikipedia, Mastodon/Bluesky, DJV-Profil, ORCID.']),
            f('textarea', 'knows_about', 'Themenschwerpunkte (einer pro Zeile)', ['rows' => 6, 'max' => 800, 'default' => "Investigativjournalismus\nRecherche\nPolitik\nGesundheitspolitik\nKlimapolitik\nTürkei\nRadio\nPodcast\nVideo", 'hint' => 'Wofür soll man dich finden?']),
            f('textarea', 'alumni', 'Ausbildung / Hochschulen (eine pro Zeile)', ['rows' => 3, 'max' => 400, 'tr' => 'opt', 'default' => 'TU Dortmund']),
            f('bool', 'works_list', 'Referenzen als Werkliste ausgeben', ['default' => true, 'hint' => 'Jede Referenz mit echtem Link wird als Beitrag mit dir als Autorin ausgezeichnet.']),
            f('section', '', 'Bestätigung der Webmaster-Konten (optional)', ['adv' => true]),
            f('text', 'google_verify', 'Google Search Console: Inhalt des Meta-Tags', ['max' => 120, 'hint' => 'Nur der Wert aus content="…".']),
            f('text', 'bing_verify', 'Bing Webmaster Tools: Inhalt des Meta-Tags', ['max' => 120]),
            f('section', '', 'robots.txt', ['adv' => true]),
            f('select', 'ai_bots', 'KI-Crawler', ['options' => ['allow' => 'Erlauben', 'block' => 'Training sperren (GPTBot, ClaudeBot, Google-Extended, CCBot u. a.)'], 'default' => 'allow', 'hint' => 'robots.txt ist eine Bitte, keine Sperre – seriöse Anbieter halten sich daran.']),
            f('textarea', 'robots_extra', 'Zusätzliche Zeilen für robots.txt', ['rows' => 4, 'max' => 1000, 'hint' => 'Nur für Fortgeschrittene. Beispiel: Disallow: /uploads/privat/']),
            f('section', '', 'llms.txt (Überblick für KI-Assistenten)', ['adv' => true]),
            f('bool', 'llms_enabled', 'llms.txt bereitstellen', ['default' => true]),
            f('textarea', 'llms_summary', 'Kurzbeschreibung für KI-Assistenten', ['rows' => 4, 'max' => 600, 'hint' => 'Leer = die Meta-Description. Sachlich formulieren: wer du bist, wofür du stehst, wo man Arbeiten findet.']),
            f('textarea', 'llms_extra', 'Zusätzlicher Text (Markdown)', ['rows' => 5, 'max' => 3000, 'hint' => 'z. B. Hinweise zur Nutzung deiner Beiträge, Zitierregeln, Pressekontakt.']),
        ],
    ];
    $s['groups']['hero'] = [
        'label' => 'Hero-Bereich',
        'fields' => [
            f('text', 'first', 'Vorname', ['max' => 40, 'default' => 'Antonia']),
            f('text', 'last', 'Nachname', ['max' => 40, 'default' => 'Rüller']),
            f('textarea', 'lead', 'Einleitung', ['max' => 300]),
            f('text', 'meta', 'Zeile oben (Beruf · Ort)', ['max' => 80]),
            f('text', 'now_label', 'Überschrift „Aktuell“', ['max' => 30, 'default' => 'Aktuell']),
            f('textarea', 'now_lines', 'Aktuell (eine Zeile pro Eintrag)', ['max' => 200]),
            f('image', 'photo', 'Foto (am besten freigestellt, WebP/PNG)'),
            f('text', 'photo_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160, 'required' => true]),
        ],
    ];
    $s['groups']['stile'] = [
        'label' => 'Stile',
        'help' => 'Für jeden Bereich der Seite kannst du eine Gestaltungsvariante wählen. „(aktuell)“ ist das bisherige Design und bleibt der Standard. Texte und Inhalte ändern sich dadurch nicht, nur die Darstellung. Mit „Vorschau“ siehst du das Ergebnis vor dem Veröffentlichen.',
        'fields' => array_map(fn($a, $d) => f('stylepick', 'st_' . $a, $d[0], ['options' => $d[1], 'default' => 'aktuell', 'area' => $a]), array_keys(style_registry()), array_values(style_registry())),
    ];
    $s['groups']['texts_start'] = [
        'label' => 'Abschnittstexte: Hero-Bereich',
        'help' => 'Namen und Texte der Abschnitte im Hero-Bereich („Intro“ und „Leitfragen“). Ein- und Ausblenden und die Reihenfolge der Abschnitte stehen unter „Seite & Design → Aufbau der Seite“.',
        'fields' => [
            f('section', '', 'Start (Intro)', ['card' => true, 'fixed' => true, 'note' => 'Der Startbereich ist immer sichtbar.', 'link' => ['g', 'hero']]),
            f('text', 'intro_label', 'Abschnittsname in der REC-Zeile', ['max' => 30, 'default' => 'Intro', 'dict' => true]),
            f('text', 'hero_tc', 'Timecode rechts oben', ['max' => 30, 'default' => 'TC 00:00:00:01', 'dict' => true]),

            f('section', '', 'Leitfragen', ['card' => true, 'link' => ['c', 'questions']]),
            f('text', 'q_label', 'Abschnittsname in der REC-Zeile', ['max' => 40, 'default' => 'Was mich antreibt', 'dict' => true]),
            f('text', 'q_right', 'Rechts neben „REC“', ['max' => 40, 'default' => 'Zwei Fragen']),
        ],
    ];
    $s['groups']['texts_arbeiten'] = [
        'label' => 'Abschnittstexte: Arbeiten',
        'help' => 'Namen, Überschriften und Beschriftungen der Abschnitte „Showreel“ und „Podcast“. Ein- und Ausblenden und die Reihenfolge stehen unter „Seite & Design → Aufbau der Seite“.',
        'fields' => [
            f('section', '', 'Showreel', ['card' => true, 'note' => 'Das Featured ganz oben wird mit dem Stern in der Referenzen-Liste gewählt. Ein- und Ausblenden und die Reihenfolge stehen unter „Aufbau der Seite“.', 'link' => ['c', 'clips']]),
            f('text', 'show_label', 'Abschnittsname in der REC-Zeile', ['max' => 40, 'default' => 'Showreel', 'dict' => true]),
            f('text', 'show_h1', 'Überschrift', ['max' => 40, 'default' => 'Showreel', 'hint' => 'Leer = keine sichtbare Überschrift.']),
            f('text', 'show_right', 'Zeile rechts', ['max' => 80, 'hint' => 'Leer = automatisch (Anzahl, Kategorien und Zeitraum).']),
            f('section', '', 'Hervorgehobener Beitrag', ['sub' => true]),
            f('text', 'feat_label', 'Beschriftung im Featured-Block', ['max' => 30, 'default' => 'Featured', 'dict' => true]),
            f('section', '', 'Schnittplatz', ['sub' => true]),
            f('text', 'editor_title', 'Titel des Schnittplatzes', ['max' => 40, 'default' => 'Schnittplatz · Reel №1']),
            f('text', 'editor_hint', 'Hinweis in der Leiste des Schnittplatzes', ['max' => 60, 'default' => 'Clip anklicken: springt zum Beitrag', 'dict' => true]),
            f('text', 'editor_track', 'Spaltenkopf der Spuren', ['max' => 20, 'default' => 'Spur', 'dict' => true]),
            f('section', '', 'Beitragsliste', ['sub' => true]),
            f('text', 'show_all', 'Titel der Liste', ['max' => 40, 'default' => 'Alle Beiträge']),
            f('text', 'show_unit', 'Wort für die Anzahl in der automatischen Zeile rechts', ['max' => 20, 'default' => 'Clips', 'dict' => true, 'hint' => 'z. B. „Clips“ oder „Beiträge“.']),

            f('section', '', 'Podcast', ['card' => true, 'link' => ['c', 'episodes']]),
            f('text', 'pod_label', 'Abschnittsname in der REC-Zeile', ['max' => 40, 'default' => 'Podcast', 'dict' => true]),
            f('text', 'pod_h1', 'Überschrift', ['max' => 40, 'default' => 'Hör mal rein.', 'hint' => 'Leer = keine sichtbare Überschrift.']),
            f('text', 'pod_right', 'Zeile rechts', ['max' => 40, 'default' => 'Audio · On Air', 'hint' => 'Leer = keine Zeile.']),
            f('text', 'pod_listen', 'Beschriftung vor den Plattform-Knöpfen', ['max' => 30, 'default' => 'Anhören bei', 'dict' => true]),
            f('text', 'pod_episode', 'Wort für „Folge“', ['max' => 20, 'default' => 'Folge', 'dict' => true]),
        ],
    ];
    $s['groups']['texts_ueber'] = [
        'label' => 'Abschnittstexte: Über mich',
        'help' => 'Namen und Texte der Abschnitte „Über mich“, „Lebenslauf“ und „Off the record“. Ein- und Ausblenden und die Reihenfolge stehen unter „Seite & Design → Aufbau der Seite“.',
        'fields' => [
            f('section', '', 'Über mich', ['card' => true, 'link' => ['g', 'about']]),
            f('text', 'about_label', 'Abschnittsname in der REC-Zeile', ['max' => 40, 'default' => 'Über mich', 'dict' => true]),
            f('section', '', 'Überschriften im Abschnitt', ['sub' => true]),
            f('text', 'cross_label', 'Überschrift „Crossmedial“', ['max' => 40, 'default' => 'Crossmedial unterwegs']),
            f('text', 'lang_label', 'Überschrift „Sprachen“', ['max' => 40, 'default' => 'Sprachen']),

            f('section', '', 'Lebenslauf', ['card' => true, 'link' => ['c', 'cv']]),
            f('text', 'cv_label', 'Abschnittsname in der REC-Zeile', ['max' => 40, 'default' => 'Lebenslauf', 'dict' => true]),
            f('text', 'cv_h1', 'Überschrift', ['max' => 40, 'default' => 'Lebenslauf', 'hint' => 'Leer = keine sichtbare Überschrift.']),
            f('text', 'cv_right', 'Zeile rechts', ['max' => 60, 'default' => 'rückwärts abgespielt']),
            f('text', 'cv_today', 'Wort für „heute“ (Zeitraum in der Zeile rechts)', ['max' => 20, 'default' => 'heute', 'dict' => true]),
            f('text', 'cv_since', 'Wort für „seit“ (laufende Stationen)', ['max' => 20, 'default' => 'seit', 'dict' => true]),
            f('text', 'cv_before', 'Beschriftung „Davor“', ['max' => 20, 'default' => 'Davor']),
            f('text', 'cv_pdf_label', 'Knopf für den CV-Download', ['max' => 30, 'default' => 'CV als PDF']),

            f('section', '', 'Off the record', ['card' => true, 'note' => 'Die große Überschrift „Off the record“ mit dem durchgestrichenen „the“ ist fest gestaltet.', 'link' => ['c', 'offrecord']]),
            f('text', 'off_label', 'Abschnittsname in der REC-Zeile', ['max' => 40, 'default' => 'Off the record', 'dict' => true]),
            f('text', 'off_right', 'Zeile rechts', ['max' => 40, 'default' => 'Nicht zitierfähig']),
            f('text', 'off_hint', 'Hinweis unter der Überschrift', ['max' => 120, 'default' => 'Zum Aufdecken über die Balken fahren oder tippen.']),
        ],
    ];
    $s['groups']['texts_kontakt'] = [
        'label' => 'Abschnittstexte: Kontakt',
        'help' => 'Name und Texte des Kontaktbereichs und der Fußzeile.',
        'fields' => [
            f('section', '', 'Kontakt & Fußzeile', ['card' => true, 'note' => 'Bei ausgeschaltetem Kontakt bleibt die Fußzeile mit Impressum und Datenschutz immer sichtbar.', 'link' => ['g', 'contact']]),
            f('text', 'contact_label', 'Abschnittsname in der REC-Zeile', ['max' => 40, 'default' => 'Kontakt', 'dict' => true]),
            f('text', 'mail_fail', 'Hinweis, wenn sich das Mailprogramm nicht öffnet', ['max' => 80, 'default' => 'Mailprogramm öffnet sich nicht? Adresse:', 'dict' => true]),
            f('text', 'copy_label', 'Knopf „Kopieren“', ['max' => 20, 'default' => 'Kopieren', 'dict' => true]),
            f('text', 'copied_label', 'Bestätigung „Kopiert“', ['max' => 20, 'default' => 'Kopiert', 'dict' => true]),
            f('text', 'foot_imprint', 'Fußzeile: Link zum Impressum', ['max' => 30, 'default' => 'Impressum', 'dict' => true]),
            f('text', 'foot_privacy', 'Fußzeile: Link zum Datenschutz', ['max' => 30, 'default' => 'Datenschutz', 'dict' => true]),
        ],
    ];
    $s['groups']['timeline'] = [
        'label' => 'Schnittplatz: Hinweis',
        'fields' => [
            f('text', 'hint_mobile', 'Hinweis unter dem Schnittplatz auf dem Handy', ['max' => 80, 'default' => 'Clip antippen: springt zum Beitrag']),
        ],
    ];
    $s['groups']['about'] = [
        'label' => 'Über mich',
        'fields' => [
            f('text', 'right', 'Zeile rechts neben „REC“', ['max' => 40, 'default' => 'TC 00:03:58:12']),
            f('image', 'portrait', 'Porträtfoto'),
            f('text', 'portrait_alt', 'Bildbeschreibung (Alt-Text)', ['max' => 160, 'required' => true]),
            f('text', 'onair', 'Stempel am Foto', ['max' => 12, 'default' => 'On Air', 'hint' => 'Leer = kein Stempel.']),
            f('markup', 'headline', 'Große Aussage', ['max' => 240, 'hint' => MARKUP_HINT]),
            f('textarea', 'text1', 'Text, linke Spalte', ['max' => 1500]),
            f('textarea', 'text2', 'Text, rechte Spalte', ['max' => 1500]),
        ],
    ];
    $s['groups']['contact'] = [
        'label' => 'Kontakt & Fußzeile',
        'fields' => [
            f('text', 'right', 'Zeile rechts neben „REC“', ['max' => 40, 'default' => 'TC 00:04:12:00']),
            f('text', 'h1', 'Überschrift', ['max' => 40, 'default' => 'Schreib mir.']),
            f('text', 'intro', 'Einleitung', ['max' => 160, 'default' => 'Für Themen, Recherchen und Zusammenarbeit.']),
            f('text', 'cta_label', 'Button in der Kopfzeile', ['max' => 24, 'default' => 'Schreib mir', 'hint' => 'Öffnet eine E-Mail an die Adresse unten. Leer = kein Button. Ohne E-Mail-Adresse wird der Button nicht gezeigt.']),
            f('text', 'mail_label', 'Beschriftung des E-Mail-Buttons', ['max' => 30, 'default' => 'E-Mail schreiben']),
            f('text', 'email', 'E-Mail-Adresse', ['max' => 120, 'hint' => 'Steht nicht im Seitenquelltext: Die Adresse wird erst beim Klick auf den Button geladen (Spam-Schutz). Adressen, die du im Impressum oder in der Datenschutzerklärung einträgst, werden automatisch geschützt ausgegeben (nicht im Quelltext lesbar, im Browser klickbar).']),
            f('pdf', 'cv_pdf', 'Lebenslauf als PDF'),
            f('text', 'copyright', 'Copyright-Zeile', ['max' => 120, 'default' => '© 2026 Antonia Rüller']),
            f('text', 'photo_credit', 'Fotonachweis', ['max' => 120, 'hint' => 'z. B. „Fotos: Name“ – leer = nichts anzeigen.']),
            f('url', 'photo_credit_url', 'Fotonachweis: Link (optional)', ['hint' => 'Der Fotonachweis in der Fußzeile wird dann zum Link, z. B. auf die Seite der Fotografin. Öffnet in einem neuen Tab.']),
            f('text', 'end_note', 'Schlusszeile', ['max' => 60, 'default' => 'Stop — Ende Reel №1']),
        ],
    ];
    $s['groups']['legal'] = [
        'label' => 'Impressum & Datenschutz',
        'help' => 'Vorlagen: Angaben in [eckigen Klammern] ersetzen oder löschen. Mit der Werkzeugleiste formatierst du Überschriften, fette Wörter, Aufzählungen und Links (auch zur Datenschutzerklärung bzw. zum Impressum). Die Seiten erscheinen unter /impressum und /datenschutz. Keine Rechtsberatung – bitte prüfen lassen.',
        'fields' => [
            f('textarea', 'impressum', 'Impressum', ['rich' => true, 'rows' => 22, 'max' => 20000, 'default' => legal_defaults()['impressum']]),
            f('textarea', 'datenschutz', 'Datenschutzerklärung', ['rich' => true, 'rows' => 30, 'max' => 40000, 'default' => legal_defaults()['datenschutz']]),
        ],
    ];

    return $s;
}

/**
 * Seitenleiste nach Website-Abschnitten.
 * Gruppe: id => [Titel, Symbol, Beschreibung, Einträge]; Eintrag: [Art (c|g|p), Schlüssel, Menütext, Erklärung, nur Inhaber?]
 */
function admin_nav(): array
{
    return [
        'start' => ['Hero-Bereich', 'home', 'Das Erste, was Besucher sehen.', [
            ['g', 'texts_start', 'Abschnittstexte', 'Namen und Texte von „Intro“ und „Leitfragen“; Abschnitte ein- oder ausblenden.'],
            ['g', 'hero', 'Startbild & Einleitung', 'Foto, Überschrift und Einstiegstext ganz oben.'],
            ['c', 'questions', 'Leitfragen', '„Was mich antreibt“ – die kurzen Fragen mit Nummer.'],
        ]],
        'arbeiten' => ['Arbeiten', 'film', 'Referenzen, Featured, Schnittplatz und Podcast.', [
            ['g', 'texts_arbeiten', 'Abschnittstexte', 'Namen, Überschriften und Beschriftungen von „Showreel“ und „Podcast“; Abschnitte ein- oder ausblenden.'],
            ['c', 'clips', 'Referenzen', 'Alle Arbeitsproben, auch das Featured ganz oben.'],
            ['c', 'tracks', 'Kategorien', 'Video, Online, Radio …: jede Kategorie ist eine Spur im Schnittplatz.'],
            ['c', 'episodes', 'Podcast-Folgen', 'Jede Folge mit Titel, Wellenform und Plattform-Links.'],
        ]],
        'ueber' => ['Über mich', 'user', 'Porträt, Text, Stationen und Off the record.', [
            ['g', 'texts_ueber', 'Abschnittstexte', 'Namen und Texte von „Über mich“, „Lebenslauf“ und „Off the record“; Abschnitte ein- oder ausblenden.'],
            ['g', 'about', 'Text & Porträt', 'Foto und Text im Abschnitt „Über mich“.'],
            ['c', 'crossmedia', 'Crossmedial', 'Die Kacheln mit Medien, in denen Antonia arbeitet.'],
            ['c', 'languages', 'Sprachen', 'Sprachen mit Niveau.'],
            ['c', 'cv', 'Stationen', 'Zeitstrahl und Logoleiste (Organisation, Logo, Rolle, Zeitraum, Redaktion), darunter „Davor“.'],
            ['c', 'offrecord', 'Off the record', 'Die persönlichen Fragen und Antworten im Abschnitt „Off the record“.'],
        ]],
        'kontakt' => ['Kontakt', 'mail', 'Kontaktangaben und Profile.', [
            ['g', 'texts_kontakt', 'Abschnittstexte', 'Name und Texte des Kontaktbereichs und der Fußzeile; Bereich ein- oder ausblenden.'],
            ['g', 'contact', 'Kontakt & Fußzeile', 'E-Mail, Texte beim Kontakt und die Fußzeile.'],
            ['c', 'social', 'Social-Media-Profile', 'Links zu LinkedIn, Instagram usw.'],
        ]],
        'design' => ['Seite & Design', 'palette', 'Farben, Kopfzeile und Menü.', [
            ['g', 'layout', 'Aufbau der Seite', 'Reihenfolge und Sichtbarkeit der Abschnitte und ihrer Unterabschnitte.'],
            ['g', 'stile', 'Stile', 'Gestaltungsvarianten je Bereich: das aktuelle Design oder neue Stile.'],
            ['g', 'colors', 'Farben', 'Fertige Farbpaletten oder eigene Farben mit Lesbarkeits-Prüfung.'],
            ['g', 'site', 'Kopfzeile', 'Text links oben und Titel im Handy-Menü.'],
            ['g', 'typo', 'Schrift', 'Schriften und Textgrößen: je Verwendung drei Alternativen.'],
            ['c', 'nav', 'Menü der Webseite', 'Die Menüpunkte oben auf der Seite.'],
        ]],
        'englisch' => ['Englisch', 'globe', 'Die englische Fassung der Seite.', [
            ['p', 'translate', 'Übersetzungstabelle', 'Deutsch und Englisch nebeneinander – alle Texte an einem Ort.'],
        ]],
        'mediathek' => ['Mediathek', 'image', 'Bilder und PDFs.', [
            ['p', 'media', 'Mediathek', 'Alle hochgeladenen Bilder und PDFs: umbenennen, ersetzen, aufräumen.'],
        ]],
        'recht' => ['Suche & Recht', 'search', 'Google, Social-Media-Vorschau, Impressum.', [
            ['g', 'seo', 'SEO & Suche', 'Titel, Beschreibung und Vorschaubild für Suchmaschinen.'],
            ['g', 'legal', 'Impressum & Datenschutz', 'Die rechtlichen Texte (Deutsch und Englisch).'],
        ]],
        'auswertung' => ['Auswertung', 'chart', 'Besuche und Klicks – ohne Cookies.', [
            ['p', 'stats', 'Statistik', 'Besuche, Herkunft und Klicks.'],
        ]],
        'hilfe' => ['Hilfe', 'help', 'Anleitungen mit Bildern.', [
            ['p', 'help', 'Hilfe', 'Ausführliche Anleitungen für alle Bereiche, nach Kapiteln.'],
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
