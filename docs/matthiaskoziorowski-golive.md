# matthiaskoziorowski.de – Go-live bei Ionos

Stand: 30.11.2026. Die neue Seite ersetzt die WordPress-Seite unter derselben Domain (`www.matthiaskoziorowski.de`).
Upload-Paket: `matthiaskoziorowski-upload.zip` (enthält nur Dateien aus dem Repository, keine Schlüssel, keine Datenbank).

## 0. Vorher klären (einmalig)

| Punkt | Wo | Soll |
|---|---|---|
| PHP-Version | Ionos-Kundencenter → Hosting → PHP-Version | **8.1 oder neuer** (empfohlen 8.3) |
| Erweiterungen | wird im Systemcheck geprüft | SQLite (PDO), GD mit WebP, cURL, mbstring |
| Schlüssel | Google Cloud Console | `google_calendar_key` (Calendar API) und `google_youtube_key` (YouTube Data API v3); je auf die API beschränkt, **nicht** auf Webseiten (Referrer) |
| Kalender | Google Kalender | öffentlich lesbar, „Alle Termindetails anzeigen“; Kalender-ID bereithalten |
| Rechtstexte | Backend → Impressum & Datenschutz | Platzhalter in [eckigen Klammern] ersetzt, rechtlich geprüft |
| Englisch | Backend → Englisch | Entwurf von Matthias gelesen |

## 1. Sicherung der alten Seite (nicht überspringen)

1. Per FTP **alle Dateien** der WordPress-Seite in einen lokalen Ordner laden (Hauptverzeichnis der Domain).
2. Datenbank von WordPress im Ionos-Kundencenter exportieren (Datenbanken → Sicherung/Export) oder über das Plugin-Backup.
3. Zusätzlich `wp-content/uploads/` getrennt sichern (Originalfotos).
4. Sicherungen an einem zweiten Ort ablegen. Sie sind der Rückweg, falls etwas schiefgeht.

## 2. Umstellung

Empfohlen: außerhalb der Stoßzeiten, in 20 bis 30 Minuten.

1. Im Hauptverzeichnis die WordPress-Ordner `wp-admin/`, `wp-content/`, `wp-includes/` und alle `wp-*.php` sowie `index.php`,
   `.htaccess`, `xmlrpc.php` **in einen neuen Ordner `wp-alt/` verschieben** (nicht löschen). Dieser Ordner bleibt als Rückweg
   liegen; die neue `.htaccess` sperrt ihn nicht automatisch, daher in `wp-alt/` eine eigene `.htaccess` mit `Require all denied`
   anlegen. Nach etwa zwei Wochen ohne Probleme löschen.
2. Inhalt von `matthiaskoziorowski-upload.zip` in das Hauptverzeichnis der Domain hochladen (entpackt, mit den Unterordnern).
3. `https://www.matthiaskoziorowski.de/` im Browser aufrufen. Beim ersten Aufruf legt die Seite automatisch an:
   `config.php`, die Datenbank (`data/`) und die Startinhalte inklusive der Fotos.
4. **Sofort** `config.php` im Hauptverzeichnis öffnen (FTP) und eintragen:
   - `owner_email` (Postfach, an das die Anmelde-Codes gehen; nicht auf der eigenen Domain),
   - `mail.from` (z. B. `noreply@matthiaskoziorowski.de`; muss bei Ionos zu einer eigenen Adresse passen, sonst SMTP einrichten),
   - `google_calendar_key` und `google_youtube_key`.
   Besser: die Datei eine Ebene **über** dem Webverzeichnis als `matthiaskoziorowski-config.php` ablegen (dann nie über das Internet erreichbar).
5. `https://www.matthiaskoziorowski.de/admin/` → E-Mail eingeben → Code aus dem Postfach.
6. Backend → **Kalender & YouTube**: Kalender-ID eintragen (Kanal-ID steht schon). Danach in „Termine“ und „Videos (YouTube)“
   je **Jetzt aktualisieren** klicken.
7. Backend → **System → Systemcheck**: alle Punkte grün? **Testmail senden**.
8. Kontaktformular einmal selbst ausfüllen und prüfen, ob die Mail bei `mail@matthiaskoziorowski.de` ankommt.

## 3. Abnahme (am selben Tag)

Lokal, mit dem Repository:

```bash
php sites/matthiaskoziorowski/tools/selftest.php https://www.matthiaskoziorowski.de
```

Er prüft alle 18 Adressen, die 301-Weiterleitungen der alten Adressen, gesperrte Ordner, Spamschutz des Formulars,
fehlende Verbindungen zu Dritten vor der Einwilligung und dass kein API-Schlüssel im HTML steht. Sind Inhalte seit dem Start
geändert (Anzahl Pressestimmen, Repertoire), können einzelne Zähl-Prüfungen abweichen; das ist dann kein Fehler.

Von Hand:

- [ ] Startseite, Vita, Presse, Repertoire, Auftritte, Media, Kontakt auf dem Handy ansehen.
- [ ] Auftritte: Monatskalender blättern, „Vergangene Auftritte“ öffnen.
- [ ] Media: Zustimmung für YouTube geben, Video abspielen; Spotify; Widerruf über „Externe Medien“ im Footer.
- [ ] Englisch: `/en/` und Sprachumschalter.
- [ ] Alte Adressen: die alten Adressen (`/home-en/`, `/vita-en/` … `/apperances-en/`, `/cookie-richtlinie-eu/`) leiten per 301 auf `/en/…` bzw. die Datenschutzseite weiter.
- [ ] `https://matthiaskoziorowski.de/` (ohne www) leitet auf `https://www.…` weiter.
- [ ] Google Search Console (Bestätigung steckt schon in der Seite): `sitemap.xml` einreichen, Adressprüfung für die Startseite.
- [ ] Impressum und Datenschutz lesen.

## 4. Betrieb

- **Cronjob (optional, empfohlen):** Ionos → Cronjobs: `php /pfad/zum/webverzeichnis/cron.php` einmal pro Stunde. Aktualisiert Termine und Videos (Besucher warten darauf nie),
  räumt die Statistik auf und legt wöchentlich eine Sicherung an. Ohne Cronjob aktualisiert sich die Seite beim Besuch (höchstens stündlich).
- **Sicherung:** Backend → Sicherung. Zusätzlich gelegentlich `uploads/` per FTP sichern.
- **Schlüssel wechseln:** nur die Zeile in `config.php` ändern.
- **Inhalte:** Matthias pflegt Termine im Google Kalender, Videos auf YouTube, alles andere im Backend.

## 5. Rückweg

Wenn nach der Umstellung etwas Grundsätzliches nicht funktioniert:

1. Neue Dateien aus dem Hauptverzeichnis in einen Ordner `neu-fehler/` verschieben.
2. Inhalt von `wp-alt/` zurück ins Hauptverzeichnis.
3. Die WordPress-Datenbank wurde nicht verändert; die Seite läuft damit wie vorher.

## 6. Bekannte Hinweise

- Die ersten Termine nach dem ersten Aufruf stammen aus dem Startbestand, bis die Kalender-ID eingetragen und aktualisiert ist.
- Fotos stammen aus dem Bestand der alten Seite (Klaudia Taday). Neue Fotos ersetzen den Bestand später in der Galerie.
- Videos und Spotify laden erst nach Zustimmung. Ohne JavaScript bleibt die Abfrage stehen.
