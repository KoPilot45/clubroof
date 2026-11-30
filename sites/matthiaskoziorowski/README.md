# matthiaskoziorowski.de – Seite mit Verwaltung

PHP 8.1+, keine Abhängigkeiten, kein Build. Der Ordner wird **unverändert** per FTP/SFTP hochgeladen. Basis ist das
CMS von `sites/antoniarueller/`; Plan und Designstand: `docs/matthiaskoziorowski-plan.md`.

## Aufbau

| Pfad | Zweck |
|---|---|
| `index.php`, `lib/page.php`, `templates/`, `assets/` | öffentliche Seite: Adresse → Seite (Deutsch und Englisch), Vorlage `templates/layout.php` plus `templates/pages/<seite>.php` |
| `admin/` | Verwaltung unter `/admin/` |
| `lib/` | Datenmodell (`schema.php`), Datenbank, Anmeldung, Mailversand, Termine (`events.php`) |
| `data/` | Datenbank-Datei (SQLite), gesperrt per `.htaccess` |
| `uploads/` | hochgeladene Bilder, Ausführung von Programmen gesperrt |
| `seed-assets/` | Startfotos, nur für die erste Befüllung |
| `tools/` | Selbsttest und lokaler Entwicklungsserver (nicht nötig auf dem Server) |

Neue Felder oder Bereiche: `lib/schema.php` ergänzen, die Eingabemasken entstehen daraus. Seiten stehen in `site_pages()`.

## Seiten und Adressen

Deutsch: `/`, `/vita/`, `/presse/`, `/repertoire/`, `/auftritte/`, `/media-galerie/`, `/kontakt/`, `/impressum/`, `/datenschutzerklaerung/`.
Englisch (wie auf der alten WordPress-Seite): `/home-en/`, `/vita-en/`, `/press-en/`, `/repertoire-en/`, `/performances-en/`,
`/media-gallery-en/`, `/contact-en/`, `/imprint-en/`, `/data-privacy-statement-en/`. Frühere Adressen leitet `legacy_redirects()` per 301 um.

## Lokal ausprobieren

```bash
cd sites/matthiaskoziorowski
php -S 127.0.0.1:8099 -t . tools/router.php
php tools/selftest.php http://127.0.0.1:8099      # in einem zweiten Fenster
```

Beim ersten Aufruf entstehen `config.php`, die Datenbank und die Startinhalte. Für die lokale Anmeldung in `config.php`
`'owner_email'` setzen und `mail.driver` auf `'log'` stellen: Der Code steht dann in `data/mail.log`.

## Hochladen bei Ionos

1. Alles aus diesem Ordner in das Hauptverzeichnis der Domain hochladen (außer `tools/`, `config.php`, `data/*`, `uploads/*` falls vorhanden).
2. `https://www.matthiaskoziorowski.de/` aufrufen. Beim ersten Aufruf werden `config.php`, die Datenbank und die Startinhalte angelegt.
3. In `config.php` die Inhaber-Adresse eintragen und den Google-Schlüssel (`google_api_key`) setzen. **Schlüssel nie ins Repository.**
4. `https://www.matthiaskoziorowski.de/admin/` aufrufen, E-Mail-Adresse eingeben, Code aus dem Postfach eingeben.
5. Im Admin unter **Systemcheck** prüfen: PHP, GD, Schreibrechte, Ordnerschutz, Testmail.
6. Unter **Impressum & Datenschutz** die Pflichttexte prüfen und Angaben in [eckigen Klammern] ersetzen.

## Stand

Umgesetzt: Seitenrahmen (Header, Footer, Menü mobil), Startseite, Vita, Presse mit Favoriten, Repertoire (Tabs), Auftritte (Liste),
Kontakt (Agenturen), Galerie, Rechtstexte, Englisch, SEO-Dateien, Verwaltung mit Hilfe.
Offen (siehe Plan): Google-Kalender-Abruf und Monatskalender, YouTube-Playlist, Spotify, Einwilligung, Kontaktformular, Lightbox.

## Schriften und Bilder

Cormorant Garamond und Jost liegen selbst gehostet in `assets/fonts/` (SIL Open Font License). Fotos: Klaudia Taday.
