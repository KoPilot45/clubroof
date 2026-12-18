# antoniarueller.de – vorgemerkte Änderungen (noch nicht umgesetzt)

Stand: 18.12.2026. Diese Punkte sind abgestimmt, aber **noch nicht im Code**. Umgesetzt wird erst auf ausdrückliche Ansage.

## 1. Beitragskacheln ohne Bild (abgestimmt)
- Die **Pinnwand bleibt** (angepinnte Papierkarten mit leichter Schräglage, Pin).
- Anstelle des Beitragsbilds eine **einheitliche Petrol-Farbfläche** (Verlauf `#0B3F44` → `#1F5A60`, feine Innenkante) für alle Beiträge.
- Die Art des Beitrags zeigt sich **nur im Muster und in einem blassen Zeichen**: Video = feine Linien + Kamera, Radio = Kreisbögen + Mikrofon, Online = Punktraster + Textzeilen, Magazin = Schraffur + Heft.
- Auf der Fläche: Rubrik (klein, Mono), **Titel deutlich größer** (Serif, bis 34 px Desktop, 30 px Handy), **Logo der Redaktion** auf heller Plakette. Darunter wie bisher Beschreibung, Nummer, Datum, Link (ebenfalls etwas größer, Beschreibung 15 px).
- Logo je Redaktion im Backend hinterlegen (Wiederverwendung für alle Beiträge der Redaktion); ohne Logo erscheint der Name als Text.
- Mockup: „Beitragskacheln: Petrol mit Zeichen“ (Variante 3 „Dunkel mit Zeichen“, in Petrol).

## 2. Hervorgehobener Beitrag (abgestimmt)
- **Bisheriges Design** (Stil „Dunkle Fläche“) bleibt: Kopfzeile, Rubrik mit Strich, große Schlagzeile, Anreißer, Trennlinie, Knopf.
- Das **Bild rechts entfällt** und wird durch das **passende Icon** der Art des Beitrags ersetzt (groß, in Mint, an der Stelle des Bildes; Handy: klein oben).
- **Logo der Redaktion** links unten anstelle des Redaktionsnamens (Plakette); Icon zusätzlich klein im Knopf.
- **Feines Muster** auf der Petrol-Fläche je Art (Linien, Kreisbögen, Punkte, Schraffur) plus sanfter Lichtverlauf oben rechts. Alternative Anordnung: Icon als großes blasses Wasserzeichen.
- Die Stile „Plakat“ und „Schlicht“ des Hervorgehobenen Beitrags müssen dann dieselbe Farbfläche statt des Bildes nutzen.

## 3. Login-Härtung (erst zum Livegang)
Passwort zuerst, dann Code; Passwortpflicht (bestehende Konten beim ersten Login nach dem Update zum Setzen des Passworts auffordern); Einladungslink für neue Konten; Rechenaufgabe vorerst weglassen. Zusammen mit Statistik zurücksetzen und `noindex` ausschalten.

## 4. Über mich ohne Bild, neues Foto bei „Schreib mir“ (Layout „Aufgeräumt“ gewählt)
Das Porträt entfällt im Bereich „Über mich“; das neue Foto (Antonia, grüne Wand, Kinn auf die Hand gestützt, Hochformat) wird am Ende bei „Schreib mir“ platziert. Layout: Überschrift groß, Text und Sprachen nebeneinander, darunter die Crossmedial-Kacheln; Kontakt links „Schreib mir.“ mit Knöpfen, rechts das Foto. **Es werden nur Layout und Foto geändert, nicht die Inhalte** (Mockup mit den Texten der Live-Seite).

## 5. Hero mit vollflächigem Bild (abgestimmt: Variante „Bild pur“)
Das neue Querformat-Foto (Arme verschränkt, grüne Wand) füllt den Hero vollflächig, mit zartem Petrol-Schleier von links für die Lesbarkeit (kleine Texte wie „Aktuell“ bei der Umsetzung auf Kontrast prüfen). **Die obere Zeile (00 / 04, Intro, Segmente, Rolle) entfällt.** „Redakteurin & Reporterin · Bremen“ steht unter dem Schriftzug „Antonia Rüller“, „Rüller“ wird nicht mehr eingerückt. Darunter Anreißer und „Aktuell“. Handy: Foto oben, Text darunter auf Petrol.

## 6. Trenner zwischen den Abschnitten (abgestimmt: Haarlinie)
Die Abschnittszeilen (Kapitelzähler „01 / 04“, Titel, Segmente, durchgehende Linie, ggf. TC-Angabe) entfallen **auf der gesamten Seite**. Zwischen den Abschnitten steht nur noch eine **Haarlinie**: 1 px in der Sandfarbe der Seite (`--line`, `#CDBBA3`), über die Inhaltsbreite, mit großzügigem Abstand (Desktop ca. 88 px oben und unten, Handy ca. 56 px). Betroffen: Über mich, Arbeiten, Stationen, Kontakt (Hero und Hervorgehobener Beitrag ohne Zeile). Der Kapitelzähler-Stil (Stil „Abschnittszeile“) wird damit hinfällig bzw. muss in der Auswahl neu bewertet werden.

## 7. Logoleiste unter dem Hero (abgestimmt)
Die Logoleiste (Radio Bremen, ARD, Good News Magazin, ARD-Hauptstadtstudio, Y-Kollektiv, WELT, WDR, heute-show, Radio Bochum, WAZ) wird aus dem Bereich „Stationen“ **entfernt** und **direkt unter dem Hero** platziert: grau und dezent, eine Zeile über die Inhaltsbreite, darunter die Haarlinie als Trenner zum nächsten Abschnitt. Handy: umbrechend, zentriert. Die Logos bleiben im Backend dort gepflegt, wo sie jetzt sind (Stationen/Logos); nur die Darstellung zieht um.

## 8. Entscheidungen vom 18.12.2026 (ergänzen und ersetzen frühere Punkte)
- **Stil-Auswahl entfällt komplett** (Backend „Seite & Design → Stile“, Gruppe `stile`, Registry `lib/styles.php`, alle Alternativ-Vorlagen unter `templates/sections/stile/`, Stylesheets `assets/stile/`, Vorschaubilder, `tools/stil-vorschau.js`, Tests und Doku). **Der aktuelle Stil ist fix**, und zwar die hier abgestimmten Designs (Hero Vollbild, Hervorgehobener Beitrag „Dunkle Fläche“ mit Icon/Logo/Muster, Pinnwand-Kacheln mit Farbfläche, Über mich „Aufgeräumt“, Kontakt mit Foto). Hero-Stile Kreis/Bogen/Sucher, Beitragslisten-Stile, Über-mich- und Kontakt-Alternativen entfallen damit ebenso wie die Alternativen bei Abschnittszeile, Leitfragen, Schnittplatz, Podcast, Lebenslauf, Off the record.
- **Navigation:** Nummern („01 Über mich …“) entfallen (Desktop und Handy-Menü), stattdessen ggf. dezente Trennstriche zwischen den Menüpunkten.
- **Redaktionen zentral:** Neue Liste „Redaktionen“ im Backend (Name, Logo). Referenzen, Stationen (Lebenslauf) und die Logoleiste im Hero wählen ihre Redaktion(en) daraus aus.
