# matthiaskoziorowski.de – Designstand und Umsetzungsplan

Stand: 30.11.2026. Ersetzt die bisherige WordPress-Seite unter derselben Domain. Hosting bleibt Ionos (FTP).
Basis: das PHP-CMS aus `sites/antoniarueller/` (Lehren siehe `docs/cms-agentur-plan.md`).
Designentwurf (Mockups, 10 Schritte): <https://claude.ai/artifact/XhTDbd2bhrcMxN9t9LK4KB> (privat, Eigentümer Lukas).

## 1. Ziel und Vorgehen

Eine Künstlerseite für einen Opernsänger (Tenor) mit **7 Seiten, Rechtstexten und englischer Fassung**, verwaltbar
über ein einfaches Backend. Matthias pflegt Termine (Google Kalender) und Videos (YouTube-Kanal) weiter dort, wo er es
heute tut; alles andere pflegt er im Backend.

**Entscheidung: kopieren und anpassen.** Der Ordner `sites/antoniarueller/` wird nach `sites/matthiaskoziorowski/`
kopiert, Inhalt und Vorlagen werden ersetzt, der Kern (Anmeldung, Entwürfe, Mediathek, Übersetzungstabelle,
Statistik, Sicherungen, Selbsttest) bleibt. Der große Baukasten aus `cms-agentur-plan.md` wird **nicht** jetzt gebaut.
Das Mehrseiten-Routing wird aber so geschrieben, dass es später in den Baukasten übernommen werden kann.

Antonias Seite ist ein Onepager. Neu sind hier: Mehrseiten-Routing, Terminlogik, Kalender- und YouTube-Anbindung,
Einwilligung für externe Medien, Repertoire-Tabs, Agenturen als Liste.

## 2. Designstand (gesetzt)

Richtung **A „Bühne“**: dunkler Hero, darunter helle Sektionen. Dunkle Akzentbänder (Termin-Teaser, Videobereich,
Footer) geben Rhythmus.

| Element | Entscheidung |
|---|---|
| Farben | dunkel `#0E0D0C`, Text hell `#EDE7DC`, Champagner `#C8A46A`; hell `#F3F1ED`, Text `#1A1815`, Akzent auf Hell `#7D5F2C`, gedämpft `#5B564D`, Linien `#CFCAC0` |
| Schrift | Cormorant Garamond (Überschriften, Zitate) und Jost (Text, Beschriftungen), **selbst gehostet** (OFL), kein Google-Fonts-Aufruf |
| Header | Variante 1 „Klassisch“: Logo links, Menü mittig, DE/EN rechts; gescrollt schmal und dunkel. Mobil: dunkles Vollbild-Menü |
| Hero | Variante 1 „Bühne“: Foto rechts, Name links, nächster Termin unten rechts, **keine Buttons**, Goldlinie zur hellen Sektion „Über Matthias“ |
| Presse | Startseite: großes zentriertes Zitat mit Pfeilen (aus Favoriten). Presse-Seite: Liste (Medium, Datum, Produktion links; Zitat rechts) |
| Termine | Startseite: nächster Termin groß auf dunkler Karte, drei weitere klein. Auftritte-Seite: Monatskalender plus Liste |
| Repertoire | Tabs (aktiv dunkel gefüllt, andere umrandet) mit Zählern, Tabelle Komponist · Werk · Partie, **ohne Suche, ohne Sprache** |
| Vita | Porträt mit Fakten-Spalte, Text in Blöcken (Engagements, Gastspiele, Konzert), Bildnachweis |
| Media | Großer YouTube-Player mit scrollbarer Playlist (alle Kanalvideos), **eigener Spotify-Bereich**, Galerie. Verwischtes Overlay mit Einwilligung über Videobereich und Spotify getrennt |
| Kontakt | Agenturen zuerst (drei Karten, Liste erweiterbar), dann „Direkt an Matthias“ mit Formular; Fotografin verlinkt |
| Footer | Variante 1: dunkel, drei Spalten (Name und nächster Termin, Seiten, Folgen), Rechtslinks, „Externe Medien“ |

## 3. Seiten und Adressen

Deutsch: `/` · `/vita/` · `/presse/` · `/repertoire/` · `/auftritte/` · `/media-galerie/` · `/kontakt/` · `/impressum/` ·
`/datenschutzerklaerung/`. Englisch **wie auf der alten WordPress-Seite**: `/home-en/` · `/vita-en/` · `/press-en/` ·
`/repertoire-en/` · `/performances-en/` · `/media-gallery-en/` · `/contact-en/` · `/imprint-en/` ·
`/data-privacy-statement-en/`. Damit bleiben Verlinkungen und Google-Platzierungen erhalten. Weiterleitungen (301) gibt es
nur für `/apperances-en/` (Tippfehler der alten Seite → `/performances-en/`) und `/cookie-richtlinie-eu/` (→ Datenschutz).
Die Hauptadresse bleibt `www.matthiaskoziorowski.de`, die Adresse ohne „www“ leitet dorthin um.

## 4. Datenmodell

Alles entsteht aus `lib/schema.php` (wie bei Antonia): Formulare, Listen, Sortierung, Papierkorb, Entwürfe, Versionen.

**Sammlungen:** `quotes` (Medium, Datum/Ausgabe, Produktion, Text, **Favorit**), `repertoire` (Kategorie: Oper & Operette,
In Vorbereitung, Konzert & Oratorium; Komponist, Werk, Partie; bei Konzert ohne Partie), `agencies` (Name, Zusatz,
Ansprechperson, Adresse, Telefon, Mobil, E-Mail, Webseite), `gallery` (Bild, Bildunterschrift, Fotograf/in mit Link),
`videos` (Cache aus YouTube: ID, Titel, Datum, lokales Vorschaubild, ausgeblendet, Position, hervorgehoben),
`events` (Cache aus Google Kalender: Titel, Beginn, Ende, Ort, Adresse, Typ, Quelle-ID).

**Gruppen (Einstellungen):** Allgemein (Name, Beschreibung, Social-Links), Hero (Zitat, Foto), Vita (Fakten, Text,
Gastspiele, Konzert, Foto, Nachweis), Kontakt (Adresse, Telefon, E-Mail, Zieladresse Formular), Rechtstexte, SEO,
Integrationen (Kalender-ID, Kanal-ID `UCRM26rcrwvbJB6HJXG3MdLQ`, Spotify-Artist-ID, Cache-Dauer), Datenschutz.

## 5. Integrationen

- **Google Kalender:** Server holt die Termine über die Google Calendar API, speichert sie in `events` und aktualisiert
  per Aufruf bei Besuch (mit Mindestabstand) und optional per `cron.php`. Vergangene Termine verschwinden aus den Listen,
  Link „Vergangene Auftritte“. Typ (Oper/Konzert) wird aus dem Titel abgeleitet oder per Präfix gesetzt (offene Frage).
  Der API-Key kommt **nicht** ins Repo und nicht in den Chat: nur in die `config.php` auf dem Server.
- **YouTube:** Server holt per YouTube Data API alle Uploads des Kanals, lädt Vorschaubilder einmalig auf die eigene
  Domain. Backend: ausblenden, Reihenfolge, Hervorhebung, „Jetzt aktualisieren“. Fallback: RSS-Feed des Kanals (letzte 15).
  Abspielen über `youtube-nocookie.com` erst nach Einwilligung.
- **Spotify:** Artist-Einbettung, erst nach Einwilligung, eigener Bereich in voller Breite.
- **Einwilligung (eigenes Modul):** verwischtes Overlay über Videobereich und Spotify, getrennte Zustimmung je Dienst,
  „immer laden“ optional, Speicherung nur im Browser, Widerruf über „Externe Medien“ im Footer. Ohne Zustimmung gibt es
  keine Verbindung zu YouTube oder Spotify. Statistik bleibt cookiefrei.
- **Kontaktformular:** Versand über `mail.php` an `mail@matthiaskoziorowski.de`, Spamschutz mit unsichtbarem Feld und
  Zeitprüfung statt Rechenaufgabe, Datenschutz-Häkchen.

## 6. Inhalte (aus `Homepage_Matthias_Neuerungen_2026.docx`, gesetzt)

Alle Texte aus dem Dokument sind verbindlich und werden in `lib/seed.php` übernommen: neue Vita, Repertoire
(40 Oper/Operette, 2 in Vorbereitung, 44 Konzert/Oratorium), Kontakt mit drei Agenturen (Kulturkontor, Aria's,
Opernagentur Winfried Hofinger), Fotografin Klaudia Taday (verlinkt, Anschrift im Impressum als Bildnachweis),
Pressestimmen (18 Einträge). Der Hinweis zu den Hörbeispielen entfällt, weil Videos per YouTube-API kommen; Spotify bleibt.

Offensichtliche Schreibfehler werden beim Einspielen korrigiert: „Gerontinus“ → „Gerontius“, „Medelssohn“ → „Mendelssohn“,
„Dvorak“ → „Dvořák“, „La Republica“ → „La Repubblica“, „Geharnischster“ → „Geharnischter“. Zitate bleiben ansonsten wörtlich.
Offen (nicht geändert, Rückfrage an Matthias): Laca oder Parsifal als künftiges Rollendebüt; Laca steht im Repertoire
bereits bei Jenufa.

Bilder: die jetzigen 18 Galeriefotos der alten Seite sind der Startbestand. Weitere Fotos folgen später und ersetzen
den Bestand. Bildnachweis je Bild.

## 7. Mehrsprachigkeit, SEO, GEO

- Deutsch und Englisch über die vorhandene Übersetzungstabelle mit KI-Export und -Import. Sprachumschalter im Header.
- `hreflang`, Sitemap, `robots.txt`, `llms.txt` aus den Einstellungen. Strukturierte Daten: Person (Musiker),
  `Event` aus den Terminen, Seiten mit Breadcrumbs.
- Titel/Beschreibung je Seite im Backend, Google-Vorschau wie bei Antonia.

## 8. Phasen

| Phase | Inhalt | Abnahme |
|---|---|---|
| 0 | Branch `claude/matthiaskoziorowski-site`, Ordner kopieren, Antonia-Inhalte und -Stile entfernen, Selbsttest läuft leer durch | Seite startet lokal, Backend-Login geht |
| 1 | Designsystem (Farben, Schrift lokal, Abstände), Header, Footer, Mehrseiten-Routing, Menü mobil | Alle 9 Adressen antworten, Navigation funktioniert in Hell und Dunkel |
| 2 | Startseite (Hero, Über Matthias, Zitat-Slider mit Favoriten, Termin-Teaser als Platzhalter), Vita, Presse | Texte aus dem Dokument, Favoriten steuerbar |
| 3 | Repertoire (Tabs, Tabelle), Kontakt (Agenturen, Formular, Spamschutz) | Formular sendet, Zähler stimmen |
| 4 | Google-Kalender-Anbindung, Auftritte-Seite (Monatskalender, Liste, Teaser), Archiv | Termine aus dem Kalender, vergangene verschwinden |
| 5 | YouTube-Anbindung, Playlist, Spotify-Bereich, Einwilligung, Galerie mit Lightbox | Browsertest: ohne Zustimmung keine Anfragen an Google/Spotify |
| 6 | Englisch, SEO/GEO, Rechtstexte, 301-Weiterleitungen, Sitemap | Selbsttest grün, Weiterleitungsliste geprüft |
| 7 | Backend-Politur: Hilfe-Seiten, Systemcheck, Sicherungen, Mobil-Feinschliff, Barrierefreiheit | Prüfliste abgenommen |
| 8 | Go-live bei Ionos: WordPress sichern, hochladen, Domain-Test, Beobachtung | Seite live, Search-Console-Prüfung |

Reihenfolge der Größe (Schätzung, grob): Phasen 4 und 5 sind die größten, 1 und 6 mittel, die übrigen klein bis mittel.

## 9. Offene Punkte und Risiken

- **Zugänge:** Google-API-Key (Kalender, ggf. YouTube) und Kalender-ID. Der im Chat gezeigte Key sollte rotiert
  und in der Google Cloud Console auf die benötigten APIs beschränkt werden. Er wird nicht verwendet.
- **PHP-Version und Erweiterungen bei Ionos** (GD/WebP, cURL) im Systemcheck prüfen.
- **Rechtliches:** Impressum, Datenschutzerklärung (YouTube, Spotify, Google Kalender serverseitig), Bildrechte. Die
  Texte sollte Matthias oder eine Kanzlei freigeben.
- **Alte URLs:** Weiterleitungsliste vor Go-live aus der alten Sitemap erzeugen.
- **Typ Oper/Konzert** aus dem Kalender: Präfix im Titel oder Erkennung nach Stichwörtern (Entscheidung offen).
- **Dritte Agentur und weitere:** über das Backend ergänzbar, Raster bricht automatisch um.
- **Sprachen/Schrift:** Cormorant Garamond und Jost lokal einbinden und prüfen (Umlaute, Ligaturen).

## 10. Arbeitsweise

- Branch `claude/matthiaskoziorowski-site`, Ordner `sites/matthiaskoziorowski/`. Die App-Regeln aus `CLAUDE.md` (Clubroof) gelten für `apps/`
  und `packages/`, nicht für `sites/`.
- Pro Phase ein kurzer Commit-Block, Selbsttest (`tools/selftest.php`) erweitern, `README.md` der Seite aktualisieren.
- Die Mockups auf der Leinwand bleiben die Referenz. Abweichungen werden im Commit benannt.

## 11. Stand der Umsetzung (30.11.2026)

Phase 0 bis 2 sind umgesetzt und in `sites/matthiaskoziorowski/` im Branch `claude/matthiaskoziorowski-site`:

- Kopie des Antonia-CMS bereinigt: neues Schema, Seed aus dem Dokument, Verwaltung mit eigener Hilfe, neuer Selbsttest
  (`php tools/selftest.php`, 97 Prüfungen).
- Seitenrahmen mit Header (transparent auf dem Hero, gescrollt dunkel), Handy-Menü, Footer; Routing für alle 18 Adressen.
- Startseite (Hero, Über Matthias, Zitat-Slider mit Favoriten, Termin-Teaser), Vita, Presse, Repertoire (Tabs), Auftritte (Liste),
  Kontakt (Agenturen), Galerie, Rechtstexte, 404.
- Schriften selbst gehostet; Fotos als WebP im Seed.

Phase 4 (Google Kalender: Abruf, Monatskalender, Archiv) und Phase 5 (YouTube-Abruf mit lokalen Vorschaubildern, Playlist,
Spotify-Bereich, Einwilligung als Overlay mit Widerruf im Footer, Lightbox) sind umgesetzt. Schlüssel liegen nur in `config.php`
(`google_calendar_key`, `google_youtube_key`).

Phase 3 (Kontaktformular mit unsichtbarem Spamschutz, Zeitprüfung, Begrenzung, Versand mit Antwortadresse) ist umgesetzt.

Phase 6 (Feinschliff) ist umgesetzt: englische Startfassung für Hero, Startseite, Vita und alle 15 Pressestimmen (Entwurf zur
Prüfung durch Matthias, bearbeitbar in der Übersetzungstabelle), eigene Beschreibung je Seite (Deutsch und Englisch),
Prüfung aller 19 Adressen der alten WordPress-Sitemap im Selbsttest (Treffer oder 301). Bilder der alten Seite unter
`/wp-content/…` und alte Verwaltungs-Adressen (`/wp-login.php`, `/feed/`) liefern künftig 404; sie sind für Google ohne Bedeutung.

Noch offen: 7 (Backend im Design von Matthias,
Mobil-Feinschliff), 8 (Go-live).

## Vorgemerkt (Stand 30.11.2026)

- Repertoire: Die Umschalter (Oper & Operette / In Vorbereitung / Konzert & Oratorium) sollen beim Scrollen oben **sticky** bleiben (unter der Kopfzeile). Noch nicht umgesetzt.
- Schema-Markups (Event auf Auftritte, VideoObject auf Media, BreadcrumbList und Seitentypen, ImageObject mit Urheber): Vorschlag liegt vor, Freigabe steht aus.
- Go-live: In „SEO & Suche“ den Haken „Seite für Suchmaschinen sperren“ entfernen, danach sitemap.xml in der Search Console einreichen.
