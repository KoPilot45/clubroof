<?php
// Konfiguration. Diese Datei wird beim ersten Aufruf automatisch als config.php kopiert,
// wobei __SECRET__ und __DBFILE__ durch Zufallswerte ersetzt werden.
// config.php NIE öffentlich weitergeben (enthält Geheimnisse).
return [
    // Erste Admin-Adresse (Postfach bewusst NICHT auf der eigenen Domain).
    // Weitere Zugänge (z. B. Matthias) werden später im Admin unter „Zugänge“ ergänzt.
    'owner_email' => 'inhaber@example.com',
    'owner_name'  => 'Inhaber',

    // Weitere Zugänge, die beim ersten Aufruf automatisch angelegt werden (danach im Admin unter „Zugänge“ verwaltbar).
    // Beispiel: 'extra_users' => [['email' => 'name@example.com', 'name' => 'Name', 'role' => 'owner']],  // role optional: 'owner' = Inhaber
    'extra_users' => [],

    // Geheimnis für Hashes (Codes, Sitzungen). Wird automatisch erzeugt.
    'secret' => '__SECRET__',

    // Datenbank. 'sqlite' braucht keine Zugangsdaten (Datei in data/).
    // Falls SQLite beim Hoster fehlt: 'driver' => 'mysql' und Zugangsdaten aus dem Ionos-Kundencenter eintragen.
    'db' => [
        'driver' => 'sqlite',
        'file'   => '__DBFILE__',
        'host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'pass' => '',
        // Optional: verschlüsselte Datenbankverbindung. Pfad zur CA-Datei der Datenbank angeben, falls der Hoster TLS anbietet.
        // 'ssl_ca' => '/pfad/zur/ca.pem',
    ],

    // Versand der Anmelde-Codes.
    //  'mail' = PHP mail() (funktioniert bei Ionos meist ohne Einrichtung)
    //  'smtp' = eigener SMTP-Zugang (zuverlässiger, siehe README)
    //  'log'  = nur Entwicklung: Code landet in data/mail.log statt im Postfach
    'mail' => [
        'driver' => 'mail',
        'from'   => 'noreply@matthiaskoziorowski.de',
        'from_name' => 'Matthias Koziorowski – Admin',
        'smtp' => ['host' => 'smtp.ionos.de', 'port' => 587, 'secure' => 'tls', 'user' => '', 'pass' => ''],
    ],

    // Schnittstellen. Schlüssel NIE ins Repository: nur hier auf dem Server eintragen.
    //  'google_calendar_key' => Google Cloud: API-Schlüssel mit „Google Calendar API“ (Kalender muss öffentlich lesbar sein)
    //  'google_youtube_key'  => API-Schlüssel mit „YouTube Data API v3“
    //  'google_api_key'      => ein gemeinsamer Schlüssel für beide, falls er beide APIs freigibt (Rückfall)
    //  Schlüssel auf diese APIs beschränken, aber nicht auf Webseiten (Referrer): Die Abrufe kommen vom Server.
    'google_calendar_key' => '',
    'google_youtube_key'  => '',
    'google_api_key'      => '',

    // Öffentliche Adresse (für Mails/Metadaten). Leer = automatisch.
    'site_url' => 'https://www.matthiaskoziorowski.de',

    // Google Search Console (optional): Schlüsseldatei des Dienstkontos als data/gsc-key.json ablegen (nie ins Repository).
    // 'gsc_site' = Property, z. B. 'https://www.matthiaskoziorowski.de/' (Standard: site_url) oder 'sc-domain:matthiaskoziorowski.de'.
    // 'gsc_site' => '',

    // Sicherheit
    'session_idle_minutes' => 60,   // Abmeldung nach Inaktivität
    'session_max_hours'    => 12,   // maximale Sitzungsdauer
    'code_valid_minutes'   => 10,
    'require_password'     => true, // Passwort ist Pflicht (E-Mail-Code + Passwort); false erlaubt Anmeldung nur mit Code
    'login_max_fails'      => 5,    // Fehlversuche, danach vorübergehende Sperre (pro Adresse)
    'login_lock_minutes'   => 15,   // Dauer der Sperre / Zeitfenster für die Zählung
    'max_upload_mb'        => 8,

    // true = Systemcheck-Seite im Admin zeigt zusätzliche Details (nach Einrichtung auf false)
    'debug' => false,
];
