<?php
declare(strict_types=1);

/** Hilfe-Kapitel der Verwaltung von matthiaskoziorowski.de. Formatierung: **fett**, [[Taste]]. */
return [
    ['id' => 'grundlagen', 'title' => 'Grundlagen', 'icon' => 'home', 'intro' => 'Anmelden, Entwürfe, Vorschau und Papierkorb.', 'articles' => [
        ['id' => 'anmelden', 'title' => 'Anmelden', 'lead' => 'Die Anmeldung läuft über einen Code per E-Mail. Passwörter sind nicht nötig.',
            'steps' => ['Öffne **/admin/** und gib deine E-Mail-Adresse ein.', 'Du bekommst eine Mail mit einem 8-stelligen Code. Gib ihn ein.', 'Optional: unter **Mein Konto** ein zusätzliches Passwort festlegen.'],
            'tips' => ['Der Code gilt 10 Minuten und nur einmal. Nach 60 Minuten Pause wirst du abgemeldet.'], 'open' => ['Mein Konto öffnen', 'p=account']],
        ['id' => 'entwurf', 'title' => 'Entwürfe, Vorschau und Veröffentlichen', 'lead' => 'Alles, was du speicherst, bleibt zuerst ein Entwurf. Besucher sehen es erst nach „Veröffentlichen“.',
            'steps' => ['Bearbeite einen Eintrag oder Bereich und wähle **Als Entwurf speichern** oder **Veröffentlichen**.', 'Mit **Vorschau** siehst du die Seite mit allen Entwürfen, auch auf Englisch.', 'Frühere Fassungen findest du im Versionsverlauf eines Eintrags und kannst sie als Entwurf laden.'],
            'tips' => [[ 'Tastenkürzel: [[Strg]] + [[S]] speichert den Entwurf, [[Strg]] + [[Enter]] veröffentlicht.'][0]]],
        ['id' => 'papierkorb', 'title' => 'Papierkorb', 'lead' => 'Entfernte Einträge landen zuerst im Papierkorb und lassen sich wiederherstellen.', 'open' => ['Papierkorb öffnen', 'p=trash']],
    ]],
    ['id' => 'inhalte', 'title' => 'Inhalte', 'icon' => 'doc', 'intro' => 'Startseite, Vita, Presse, Repertoire, Kontakt und Galerie.', 'articles' => [
        ['id' => 'startseite', 'title' => 'Startseite: Hero und Texte', 'lead' => 'Zitat, Bühnenfoto und der Text „Über Matthias“.',
            'steps' => ['**Hero**: Zitat und Quelle eintragen, Bühnenfoto wählen (breit, die rechte Seite bleibt sichtbar).', '**Texte der Startseite**: Überschriften und der Text „Über Matthias“.', 'Der **nächste Termin** im Hero und die Karten darunter kommen automatisch aus dem Kalender.'],
            'open' => ['Hero öffnen', 'p=group&g=hero']],
        ['id' => 'vita', 'title' => 'Vita', 'lead' => 'Foto, Fakten und drei Textblöcke: Engagements, Gastspiele und Konzert.',
            'steps' => ['Absätze mit einer Leerzeile trennen.', 'Den Fotonachweis (Name und Link) nicht vergessen.'], 'open' => ['Vita öffnen', 'p=group&g=vita']],
        ['id' => 'presse', 'title' => 'Pressestimmen und Favoriten', 'lead' => 'Jede Rezension ist ein Eintrag. Der **Stern** markiert Favoriten, sie wechseln im Zitat-Slider der Startseite.',
            'steps' => ['**Neue Pressestimme**: Medium, Datum oder Ausgabe, Produktion und Zitat eintragen.', 'Die Reihenfolge der Liste ist die Reihenfolge auf der Presse-Seite (neueste zuerst). Per Ziehen sortieren.', 'Auslassungen im Zitat mit […] kennzeichnen.'],
            'open' => ['Pressestimmen öffnen', 'p=list&c=quotes']],
        ['id' => 'repertoire', 'title' => 'Repertoire', 'lead' => 'Drei Listen in einer Sammlung: Oper & Operette, Partien in Vorbereitung, Konzert & Oratorium.',
            'steps' => ['Wähle die Liste, trage Komponist, Werk und (außer bei Konzert) die Partie ein.', 'Die Zähler über den Tabs zählen automatisch.'], 'open' => ['Repertoire öffnen', 'p=list&c=repertoire']],
        ['id' => 'kontakt', 'title' => 'Kontakt und Agenturen', 'lead' => 'Adresse, Telefon und E-Mail stehen unter „Kontakt“, die Agenturen sind eine Liste.',
            'steps' => ['Eine neue Agentur ist ein neuer Eintrag. Es gibt keine Obergrenze, die Karten brechen um.', 'E-Mail-Adressen stehen nicht lesbar im Seitenquelltext (Spam-Schutz).'], 'open' => ['Agenturen öffnen', 'p=list&c=agencies']],
        ['id' => 'galerie', 'title' => 'Galerie', 'lead' => 'Die Fotos mit Alt-Text und Bildnachweis. Neue Fotos ersetzen später den Bestand.',
            'steps' => ['Foto hochladen, Alt-Text und Fotograf/in eintragen.', 'Bilder werden automatisch verkleinert und als WebP gespeichert.'], 'open' => ['Galerie öffnen', 'p=list&c=gallery']],
    ]],
    ['id' => 'verbindungen', 'title' => 'Kalender, YouTube, Spotify', 'icon' => 'globe', 'intro' => 'Termine, Videos und die Einwilligung.', 'articles' => [
        ['id' => 'kalender', 'title' => 'Termine aus dem Google Kalender', 'lead' => 'Die Termine pflegst du weiter im Google Kalender. Die Seite holt sie von dort.',
            'steps' => ['Die Kalender-ID steht unter **Kalender & YouTube**.', 'Vergangene Termine verschwinden von selbst aus den Listen.', 'Einen Termin auf der Seite ausblenden: in der Liste „Termine“ den Schalter ausschalten.'],
            'warn' => ['Änderungen an Titel, Zeit oder Ort machst du im Google Kalender, nicht hier.'], 'open' => ['Kalender & YouTube öffnen', 'p=group&g=integrations']],
        ['id' => 'youtube', 'title' => 'Videos aus dem YouTube-Kanal', 'lead' => 'Alle Videos des Kanals erscheinen automatisch als Playlist.',
            'steps' => ['Videos ausblenden oder Titel für die Seite kürzen: in der Liste „Videos“.', 'Neue Videos erscheinen nach der nächsten Aktualisierung von selbst.'], 'open' => ['Videos öffnen', 'p=list&c=videos']],
        ['id' => 'einwilligung', 'title' => 'Einwilligung für YouTube und Spotify', 'lead' => 'Videos und der Spotify-Player laden erst nach Zustimmung der Besucher.',
            'steps' => ['Die Texte der Abfrage stehen unter **Einwilligung**.', 'Die Zustimmung wird nur im Browser der Besucher gespeichert. Widerrufen geht über „Externe Medien“ im Footer.'], 'open' => ['Einwilligung öffnen', 'p=group&g=consent']],
    ]],
    ['id' => 'seite', 'title' => 'Seite, Englisch und Recht', 'icon' => 'search', 'intro' => 'Übersetzungen, Suchmaschinen und Pflichttexte.', 'articles' => [
        ['id' => 'englisch', 'title' => 'Englische Fassung', 'lead' => 'Jedes Textfeld hat oben rechts zwei Flaggen: Mit der britischen Flagge wechselst du zur englischen Fassung, das deutsche Original steht lesbar darüber. Pulsiert die Flagge gelb, wurde der deutsche Text nach der Übersetzung geändert. Alle Texte stehen außerdem in der Übersetzungstabelle nebeneinander, mit Export und Import für eine KI-Übersetzung.',
            'steps' => ['Offene Texte filtern und englisch eintragen. Gespeichert wird beim Verlassen des Feldes.', 'Namen, Werktitel und Partien werden nicht übersetzt.'], 'open' => ['Übersetzungstabelle öffnen', 'p=translate']],
        ['id' => 'seo', 'title' => 'SEO & Suche', 'lead' => 'Titel, Beschreibung, Vorschaubild, robots.txt, Sitemap und llms.txt.',
            'tips' => ['Die Google-Bestätigung der alten Seite ist bereits eingetragen.'], 'open' => ['SEO öffnen', 'p=group&g=seo']],
        ['id' => 'impressum', 'title' => 'Impressum und Datenschutz', 'lead' => 'Vorlagen mit Angaben in [eckigen Klammern], die du prüfst und ersetzt. Keine Rechtsberatung.',
            'warn' => ['Bitte vor dem Start rechtlich prüfen lassen, besonders YouTube, Spotify und Google Kalender.'], 'open' => ['Texte öffnen', 'p=group&g=legal']],
        ['id' => 'mediathek', 'title' => 'Mediathek', 'lead' => 'Alle hochgeladenen Bilder. Umbenennen und Ersetzen passt Verweise automatisch an. Mit „Fokus“ legst du je Bild den wichtigsten Punkt (meist das Gesicht) fest, der beim Zuschneiden auf der Seite sichtbar bleibt.', 'open' => ['Mediathek öffnen', 'p=media']],
        ['id' => 'statistik', 'title' => 'Statistik', 'lead' => 'Besuche ohne Cookies und ohne Speicherung von IP-Adressen.', 'open' => ['Statistik öffnen', 'p=stats']],
    ]],
    ['id' => 'system', 'title' => 'System', 'icon' => 'gear', 'intro' => 'Zugänge, Sicherung und Technik.', 'articles' => [
        ['id' => 'zugaenge', 'title' => 'Zugänge', 'lead' => 'Wer sich anmelden darf. Nur der Inhaber verwaltet Zugänge.', 'open' => ['Zugänge öffnen', 'p=users']],
        ['id' => 'sicherung', 'title' => 'Sicherung', 'lead' => 'Sicherungen entstehen automatisch alle 7 Tage und lassen sich herunterladen und zurückspielen. Hochgeladene Bilder zusätzlich per FTP sichern.', 'open' => ['Sicherung öffnen', 'p=backup']],
        ['id' => 'systemcheck', 'title' => 'Systemcheck', 'lead' => 'Prüft PHP, Bildverarbeitung, Schreibrechte, Ordnerschutz, Testmail und die Verbindungen zu Kalender und YouTube.', 'open' => ['Systemcheck öffnen', 'p=check']],
    ]],
];
