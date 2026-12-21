<?php
declare(strict_types=1);
defined('AR_ROOT') || exit;

// Hilfe: Kapitel 4–7 (Arbeiten, Podcast/Lebenslauf/Über mich/Off the record/Kontakt, Englisch, Mediathek)
return [
    [
        'id' => 'arbeiten', 'title' => 'Arbeiten (Referenzen)', 'icon' => 'film',
        'intro' => 'Referenzen, Kategorien, Featured, Schnittplatz und eigene Beiträge mit Bildern oder PDF.',
        'articles' => [
            [
                'id' => 'referenz-anlegen', 'title' => 'Eine Referenz anlegen und bearbeiten', 'shot' => 'referenz-bearbeiten', 'alt' => 'Formular einer Referenz',
                'lead' => 'Eine Referenz ist eine Arbeitsprobe: ein Beitrag mit Titel, Redaktion, Kategorie und Link.',
                'legend' => ['**Titel** (Pflicht)', '**Kategorie** (Pflicht): bestimmt Spur, Farbe und Symbol im Schnittplatz', '**Datum**: ergibt die Anzeige „MM/JJJJ“ und das Jahres-Fähnchen im Schnittplatz', '**Beschreibung** (ein bis zwei Sätze, erscheint auf der Kachel)', '**Redaktion / Sender** (Auswahl aus „Redaktionen“, ergibt das Logo auf der Kachel)'],
                'steps' => [
                    'Öffne **Arbeiten → Referenzen** und klicke **Referenz hinzufügen**.',
                    'Trage **Titel**, **Kurzname** (kurz, für den Schnittplatz) ein, wähle die **Redaktion / Sender** (aus der Liste „Redaktionen“) und die **Kategorie**.',
                    'Setze das **Datum**. Bei Zeiträumen („2024–2025“) hilft das Feld **Datumsanzeige überschreiben**.',
                    'Ergänze die **Beschreibung**. Bilder sind nicht nötig: Die Kachel zeigt eine Farbfläche mit dem Zeichen der Kategorie und dem Logo der Redaktion.',
                    'Lege unter **Link zum Beitrag** fest, wohin der Knopf führt (eigener Artikel in dieser Hilfe).',
                    '**Als Entwurf speichern** und prüfen, dann **Veröffentlichen**.',
                ],
                'tips' => ['Der Entwurf zeigt sich nur dir. Veröffentlichst du ihn nicht, bleibt er unsichtbar (die Liste markiert ihn als „Neu · nicht veröffentlicht“).'],
                'open' => ['Referenzen öffnen', 'p=list&c=clips'],
            ],
            [
                'id' => 'video-audio-slider', 'title' => 'Video, Audio, PDF, Slider und Liste',
                'lead' => 'Beiträge können eine eigene Datei mitbringen. Oben auf der Seite steht der Slider „Ausgewählte Arbeiten“, darunter die Liste „Zuletzt veröffentlicht“.',
                'steps' => [
                    'Wähle im Beitrag **Wo liegt der Beitrag? → Datei selbst hosten** und dann **Video**, **Audio**, **PDF** oder **Bilder**.',
                    'Video (mp4, webm) und Audio (mp3, m4a, ogg, wav) erscheinen mit einer Vorschau in Petrol und einem Play-Knopf; ein Klick startet den Player. Ein PDF erscheint als Vorschau-Link, Bilder als Galerie.',
                    'Setze den Haken **Oben bei „Ausgewählte Arbeiten“ zeigen**, damit der Beitrag im Slider steht (höchstens fünf, der Featured-Beitrag zuerst).',
                    'Alle übrigen Beiträge stehen darunter in der Liste, neueste zuerst: fünf sind sichtbar, mit **Mehr laden** blendest du jeweils fünf weitere ein.',
                ],
                'tip' => 'Die größte erlaubte Datei steht beim Hochladen. Sie hängt auch von den Einstellungen des Servers ab (upload_max_filesize, post_max_size).',
            ],
            [
                'id' => 'symbole', 'title' => 'Symbole auswählen', 'shot' => 'symbole', 'alt' => 'Symbol-Auswahl bei einer Kategorie',
                'lead' => 'Kategorien und die Kacheln unter „Crossmedial“ bekommen ein Symbol, das du aus einer Auswahl anklickst.',
                'legend' => ['Die Auswahl mit allen Symbolen: ein Klick wählt, das gewählte ist umrandet', 'Ein einzelnes Symbol mit Bezeichnung'],
                'steps' => [
                    'Öffne **Arbeiten → Kategorien** oder **Über mich → Crossmedial** und lege einen Eintrag an oder bearbeite einen.',
                    'Klicke beim Feld **Symbol** auf das passende Bild. Es stehen rund 20 Symbole zur Auswahl, z. B. Video, Fernsehen, Radio, Podcast, Zeitung, Foto, Recherche, Interview, Social Media und Newsletter.',
                    'Mit der Tastatur wählst du mit den Pfeiltasten und bestätigst mit der Leertaste.',
                    'Das Symbol erscheint in der Spurliste des Schnittplatzes und in den Kacheln von „Über mich“. Gespeichert wird es mit dem Eintrag.',
                ],
                'open' => ['Kategorien öffnen', 'p=list&c=tracks'],
            ],
            [
                'id' => 'kategorien', 'title' => 'Kategorien und Schnittplatz', 'shot' => 'kategorien', 'alt' => 'Liste der Kategorien',
                'lead' => 'Jede Kategorie ist eine Spur im „Schnittplatz“, der Zeitleiste über der Beitragsliste.',
                'legend' => ['Kategorie mit Spurkürzel (V1, T1 …)', 'Per Ziehen die Reihenfolge der Spuren ändern'],
                'steps' => [
                    'Öffne **Arbeiten → Kategorien**. Hier legst du Spuren wie „Video / TV“, „Online“ oder „Radio“ an.',
                    'Jede Kategorie hat **Spurkürzel**, **Bezeichnung**, **Symbol** (aus einer Auswahl, siehe „Symbole auswählen“) sowie **Balkenfarbe** und **Schriftfarbe**.',
                    'In der Referenz wählst du nur die Kategorie, die Spur ergibt sich daraus.',
                    'Im Schnittplatz hängen die Clips einer Spur in der Reihenfolge der Referenzen aneinander. Ihre Breite variiert automatisch, die längste Spur füllt mindestens 80 % der Breite.',
                    'Ein Klick auf einen Clip springt zur Kachel des Beitrags darunter.',
                ],
                'after' => 'Jahreszahlen erscheinen als kleines Fähnchen dort, wo ein neues Jahr beginnt.',
                'open' => ['Kategorien öffnen', 'p=list&c=tracks'],
            ],
            [
                'id' => 'featured', 'title' => 'Featured: eine Referenz hervorheben', 'shot' => 'featured', 'alt' => 'Stern neben dem Schieberegler in der Referenzliste',
                'lead' => 'Eine Referenz kann ganz oben als farbige „Titelseite“ erscheinen.',
                'legend' => ['Der **Stern**: einmal klicken = hervorgehoben, noch einmal = aufgehoben', 'Der Hinweis „Featured“ zeigt, welche Referenz gerade oben steht'],
                'steps' => [
                    'Klicke in der Referenzen-Liste auf den **Stern** der gewünschten Referenz. Es ist immer **nur eine** hervorgehoben: Ein Klick bei einer anderen nimmt den Stern der bisherigen weg.',
                    'Ein zweiter Klick auf den aktiven Stern hebt das Featured auf, dann entfällt der Bereich auf der Seite.',
                    'Das Featured zeigt Titel, Beschreibung, das Logo der Redaktion und das große Zeichen der Kategorie. Mit Knopf zum Beitrag.',
                ],
                'tips' => ['Ist die hervorgehobene Referenz ausgeblendet, steht in der Liste „Featured – aktuell ausgeblendet“ und der Bereich fehlt auf der Seite.', 'Der Stern wirkt sofort, ohne Veröffentlichen.'],
            ],
            [
                'id' => 'beitrag-selbst', 'title' => 'Link zum Beitrag: extern oder selbst hosten', 'shot' => 'referenz-link', 'alt' => 'Abschnitt „Link zum Beitrag“ mit zwei Umschaltern',
                'lead' => 'Ein Beitrag kann auf eine andere Webseite verweisen oder direkt hier liegen (Bilder oder PDF).',
                'legend' => ['**Externer Link** oder **Beitrag selbst hosten**', '**Bilder** oder **PDF**', 'Linktext des Knopfes', 'Galerie: Bilder hochladen, sortieren, Bildunterschrift'],
                'steps' => [
                    'Wähle oben **Externer Link**, wenn der Beitrag woanders liegt. Trage den **Link** und den **Linktext** ein (z. B. „Zum Beitrag“). Der Haken öffnet ihn in einem neuen Tab.',
                    'Wähle **Beitrag selbst hosten**, wenn du Bilder oder ein PDF zeigen willst. Dann wählst du **Bilder** oder **PDF**.',
                    '**Bilder:** Mit **Bilder hinzufügen** (auch mehrere gleichzeitig) oder **Aus Mediathek wählen** füllst du die Galerie. Die Reihenfolge änderst du per Ziehen oder mit den Pfeilen, die **Bildunterschrift** ist optional.',
                    '**PDF:** Lade ein PDF hoch oder wähle es aus der Mediathek. Es öffnet sich beim Klick in einem neuen Tab.',
                    'Der **Linktext** gilt für beide Fälle, Standard ist „Beitrag ansehen“.',
                ],
                'after' => 'Der Knopf steht in der Kachel und im Featured. Bei Bildern öffnet er eine Galerie (Lightbox) mit Pfeilen, Wischen und Tastatur, bei einem PDF öffnet sich ein neuer Tab.',
                'tips' => ['Die Eingaben des jeweils anderen Modus bleiben gespeichert, du kannst jederzeit zurückwechseln.'],
            ],
            [
                'id' => 'vorschaubild', 'title' => 'Kacheln: Muster, Zeichen und Logo', 'lead' => 'Jede Referenz erscheint als petrolfarbene Kachel; die Art zeigt sich im feinen Muster.',
                'steps' => [
                    'Das **Muster** und das blasse **Zeichen** kommen vom Symbol der **Kategorie** (Video: Linien und Kamera, Radio: Kreisbögen und Mikrofon, Online: Punktraster, Magazin: Schraffur).',
                    'Das **Logo** der Redaktion steht unten auf einer hellen Plakette. Es wird einmal unter **Redaktionen** hochgeladen.',
                    'Ohne gewählte Redaktion zeigt die Kachel nur Rubrik und Titel.',
                                                        ],
            ],
        ],
    ],
    [
        'id' => 'mehr', 'title' => 'Podcast, Lebenslauf, Über mich & Kontakt', 'icon' => 'user',
        'intro' => 'Folgen, Stationen, Off the record und die Kontaktangaben.',
        'articles' => [
            [
                'id' => 'podcast', 'title' => 'Podcast-Folgen', 'shot' => 'podcast-folge', 'alt' => 'Formular einer Podcast-Folge',
                'lead' => 'Folgen werden nicht abgespielt, sondern verlinken zu Spotify, Apple, ARD Audiothek und mehr.',
                'legend' => ['Podcast-Name (Pflicht) und Titel der Folge', 'Kurzbeschreibung (höchstens 200 Zeichen)', 'Links zu den Plattformen: leere Links werden nicht gezeigt'],
                'steps' => [
                    'Öffne **Podcast → Folgen** und klicke **Folge hinzufügen**.',
                    'Trage **Podcast-Name**, **Titel**, Nummer, **Dauer**, Sender und Datum ein.',
                    'Schreibe eine **Kurzbeschreibung** (ein bis zwei Sätze).',
                    'Füge die **Links** ein. Nur ausgefüllte Plattformen erscheinen als Knopf.',
                    'Wähle die **Wellenform** (oder „Automatisch“) und **Veröffentlichen**.',
                ],
                'open' => ['Folgen öffnen', 'p=list&c=episodes'],
            ],
            [
                'id' => 'lebenslauf', 'title' => 'Lebenslauf und Stationen', 'shot' => 'lebenslauf', 'alt' => 'Liste der Lebenslauf-Stationen',
                'lead' => 'Die Stationen bilden den Zeitstrahl. Sie gruppieren sich automatisch nach Jahr (neueste zuerst).',
                'legend' => ['**Redaktion**, aus der Liste „Redaktionen“ gewählt', '**Rolle**, z. B. „Autorin“', '**Beginn** (nur das Jahr ist Pflicht, der Monat optional), darunter **Ende**', 'Der Haken **Läuft noch** hebt die Karte hervor und färbt das Jahr ein'],
                'steps' => [
                    '**Lebenslauf → Stationen:** eine Liste für den **Zeitstrahl**. Pro Eintrag: **Redaktion** (Auswahl, bringt Name und Logo mit), optional ein **Anzeigename**, **Rolle**, **Beginn** und **Ende** (nur das **Jahr** ist Pflicht, der Monat optional), **Redaktion** (Freitext, z. B. „TV“ oder „Radio“) und ein optionaler **Link**.',
                    'Der Haken **Läuft noch** hebt die Karte hervor und färbt das Jahr im Zeitstrahl ein. Mit **Zeitangabe überschreiben** setzt du einen eigenen Text, z. B. „rund 7 Jahre · Lokalzeit“.',
                    '**Redaktionen** legst du einmal zentral an (Hauptmenü **Redaktionen**): Name und Logo, am besten freigestellt (transparenter Hintergrund). Beim Hochladen wird das Logo auf höchstens 360 × 96 Pixel verkleinert, von leeren Rändern befreit und in WebP umgewandelt. Dieselbe Redaktion nutzen Stationen, Referenzen und die Logoleiste unter dem Startbild; die Liste zeigt, wo eine Redaktion verwendet wird.',
                    '**Davor:** frühere Erfahrungen und Ausbildung als kurze Zeilen am Ende des Zeitstrahls. Die Liste steht auf derselben Seite unter den Stationen (**Über mich → Stationen**).',
                    'Das **CV als PDF** (Download-Knopf) lädst du unter **Kontakt & Fußzeile** hoch.',
                ],
                'open' => ['Stationen öffnen', 'p=list&c=cv'],
            ],
            [
                'id' => 'stationen-liste', 'title' => 'Stationen sortieren und „Davor“', 'shot' => 'stationen', 'alt' => 'Liste der Stationen mit „Davor“ darunter',
                'lead' => 'Die Liste der Stationen steht unter Über mich; „Davor“ gehört auf dieselbe Seite.',
                'legend' => ['Station hinzufügen', 'Eine Station mit Redaktion; per Ziehen änderst du die Reihenfolge innerhalb des Jahres', 'Darunter: „Davor“ mit eigenem Knopf zum Hinzufügen'],
                'steps' => [
                    'Öffne **Über mich → Stationen**. Oben stehen die Stationen, darunter die Liste **Davor** (Studium, frühere Erfahrungen).',
                    'Das Jahr bestimmt, wo eine Station im Zeitstrahl steht. Innerhalb eines Jahres bestimmt die Reihenfolge der Liste, wie die Karten folgen.',
                    'Bei **Davor** schiebst du Einträge über das Menü hinter den drei Punkten nach oben oder unten.',
                ],
                'open' => ['Stationen öffnen', 'p=list&c=cv'],
            ],
            [
                'id' => 'ueber-mich', 'title' => 'Über mich: Text, Medien, Sprachen', 'lead' => 'Überschrift und Text im Abschnitt „Über mich“.',
                'steps' => [
                    '**Text:** die **große Aussage** und der Text; Zeilenumbrüche bleiben erhalten. Die **Sprachen** stehen rechts neben dem Text.',
                    '**Crossmedial:** Kacheln mit Medium (Symbol), Name und den Sendern, für die du arbeitest.',
                    '**Sprachen:** Sprache und Niveau, z. B. „Deutsch – Muttersprache“.',
                    'Die Überschriften „Crossmedial unterwegs“ und „Sprachen“ stehen unter **Abschnittstexte**.',
                ],
                'open' => ['Über mich öffnen', 'p=group&g=about'],
            ],
            [
                'id' => 'off-the-record', 'title' => 'Off the record', 'lead' => 'Persönliche Fragen mit Antworten, die zunächst geschwärzt sind.',
                'steps' => [
                    'Öffne **Off the record → Fragen & Antworten** und lege Einträge mit **Frage** und **Antwort** an.',
                    'Auf der Seite sind die Antworten geschwärzt und erscheinen beim Darüberfahren (am Handy: Antippen).',
                    'Den Hinweis unter der Überschrift änderst du unter **Über mich → Abschnittstexte**.',
                ],
                'open' => ['Fragen öffnen', 'p=list&c=offrecord'],
            ],
            [
                'id' => 'kontakt', 'title' => 'Kontakt, Fußzeile und Social-Media', 'lead' => 'E-Mail-Knopf, Texte am Seitenende und Profile.',
                'steps' => [
                    '**Kontakt & Fußzeile:** E-Mail-Adresse, Überschrift, Einleitung, Beschriftung der Knöpfe, **Lebenslauf als PDF**, Copyright, **Fotonachweis** (optional mit Link) und Schlusszeile.',
                    'Die E-Mail-Adresse steht **nicht** im Quelltext der Seite: Sie wird erst beim Klick geladen (Schutz vor Spam).',
                    '**Social-Media-Profile:** pro Profil Name und Link. Sie erscheinen als Knöpfe unter „Schreib mir“, im Handy-Menü und als Profile für Suchmaschinen.',
                ],
                'tips' => ['Der Knopf „Schreib mir“ in der Kopfzeile verschwindet, solange keine E-Mail-Adresse eingetragen ist.'],
                'open' => ['Kontakt öffnen', 'p=group&g=contact'],
            ],
        ],
    ],
    [
        'id' => 'englisch', 'title' => 'Englisch', 'icon' => 'globe',
        'intro' => 'Die englische Fassung der Seite, alle Texte an einem Ort.',
        'articles' => [
            [
                'id' => 'uebersetzungstabelle', 'title' => 'Die Übersetzungstabelle', 'shot' => 'uebersetzung', 'alt' => 'Übersetzungstabelle mit deutschem und englischem Text nebeneinander',
                'lead' => 'Links der deutsche Text, rechts die englische Fassung. Es gibt keine getrennten Englisch-Felder mehr.',
                'legend' => ['Filter: **Noch offen**, **Veraltet** (deutscher Text wurde nach der Übersetzung geändert) oder **Alle**', 'Bereich wählen und Suche', 'Das englische Feld: wird beim Verlassen automatisch gespeichert', '**Deutsch übernehmen** kopiert den deutschen Text'],
                'steps' => [
                    'Öffne **Englisch → Übersetzungstabelle**. Oben zeigt ein Balken, wie viel Prozent schon übersetzt sind.',
                    'Wähle den Filter **Noch offen**, dann siehst du nur, was noch fehlt, optional pro **Bereich**. Der Filter **Veraltet** zeigt Texte, deren deutsche Fassung sich nach der Übersetzung geändert hat. Passe die englische Fassung an oder bestätige sie mit **Englisch ist aktuell**, dann gilt die Zeile wieder als aktuell.',
                    'Schreibe die englische Fassung ins rechte Feld. Gespeichert wird automatisch, sobald du das Feld verlässt („✓ gespeichert“).',
                    'Hervorhebungen (**Sternchen** und Gleichheitszeichen) wie im Deutschen übernehmen.',
                    'Prüfe das Ergebnis mit **Englische Vorschau**.',
                ],
                'after' => 'Ist ein englisches Feld leer, zeigt die englische Seite dort den deutschen Text. Die Seite lässt sich über **EN** oben aufrufen.',
                'tips' => ['Texte, die schon im Wörterbuch stehen (z. B. „Anhören bei“), brauchst du nicht zu übersetzen. Sie erscheinen nur in der Tabelle, wenn du sie geändert hast.', 'Namen, Kürzel, Redaktionen und Links werden nie übersetzt.'],
                'open' => ['Tabelle öffnen', 'p=translate'],
            ],
        ],
    ],
    [
        'id' => 'mediathek', 'title' => 'Mediathek', 'icon' => 'image',
        'intro' => 'Alle Bilder und PDFs: hochladen, umbenennen, ersetzen, aufräumen.',
        'articles' => [
            [
                'id' => 'mediathek-ueberblick', 'title' => 'Die Mediathek im Überblick', 'shot' => 'mediathek', 'alt' => 'Mediathek mit Filter, Suche und Dateikarten',
                'lead' => 'Die Mediathek zeigt alles, was hochgeladen wurde, und wo es verwendet wird.',
                'legend' => ['Hochladen: Bilder und PDFs, auch mehrere', 'Filter **Alle / Bilder / PDFs / Ungenutzt**, Suche und Sortierung', 'Der **Dateiname** lässt sich in der Karte ändern', '**Ersetzen** tauscht die Datei unter demselben Namen aus', 'Kästchen für das **Mehrfach-Löschen**'],
                'steps' => [
                    'Öffne **Mediathek** (nach „Englisch“) und wähle unter **Dateien hochladen** eine oder mehrere Dateien. Der Dateiname bleibt erhalten (klein geschrieben, ohne Sonderzeichen).',
                    'Mit den Filtern siehst du nur Bilder, nur PDFs oder nur **Ungenutzte**. Die Suche findet Namen.',
                    'Jede Karte zeigt Größe und **„Verwendet in“** mit Link zum Eintrag.',
                ],
                'open' => ['Mediathek öffnen', 'p=media'],
            ],
            [
                'id' => 'umbenennen', 'title' => 'Umbenennen, ersetzen und löschen', 'lead' => 'Dateien lassen sich ändern, ohne dass auf der Seite etwas kaputtgeht.',
                'steps' => [
                    '**Umbenennen:** Namen in der Karte ändern und **Umbenennen** klicken. Alle Verweise (Einträge, Entwürfe, frühere Fassungen, Englisch) werden **automatisch** angepasst. Ist der Name vergeben, lehnt die Mediathek ihn ab.',
                    '**Ersetzen:** Neue Datei wählen. Sie übernimmt den Namen der alten (Bild nur durch Bild, PDF nur durch PDF).',
                    '**Löschen:** nur bei ungenutzten Dateien. Für mehrere Dateien Kästchen ankreuzen oder **Alle ungenutzten wählen**, dann **Ausgewählte löschen**.',
                    'Die Auswahl in Bild- und PDF-Feldern (**Aus Mediathek wählen**) zeigt nur das jeweils passende.',
                ],
                'warn' => ['Nach dem Umbenennen funktioniert die **alte Adresse** der Datei nicht mehr (z. B. in bereits geteilten Links).', 'Gelöschte Dateien sind endgültig weg.'],
            ],
        ],
    ],
];
