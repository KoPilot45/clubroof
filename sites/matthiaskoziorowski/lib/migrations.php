<?php
declare(strict_types=1);

/**
 * Einmalige Anpassungen bestehender Installationen (laufen automatisch beim nächsten Aufruf).
 */
function run_migrations(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $row = $pdo->query("SELECT data FROM ar_settings WHERE grp = '_migrations'")->fetchColumn();
    $applied = $row ? (json_decode((string)$row, true) ?: []) : [];
    $before = count($applied);

    // Entwürfe, Versionen, Passwort, Geräteliste
    if (!in_array('schema_v2', $applied, true)) {
        $my = db_is_mysql();
        $txt = $my ? 'MEDIUMTEXT' : 'TEXT';
        $id = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $tail = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
        foreach ([
            "ALTER TABLE ar_items ADD COLUMN draft $txt NULL",
            "ALTER TABLE ar_items ADD COLUMN live INT NOT NULL DEFAULT 1",
            "ALTER TABLE ar_settings ADD COLUMN draft $txt NULL",
            "ALTER TABLE ar_users ADD COLUMN pw_hash VARCHAR(255) NULL",
            "ALTER TABLE ar_sessions ADD COLUMN ua_text VARCHAR(190) NOT NULL DEFAULT ''",
            "CREATE TABLE IF NOT EXISTS ar_versions (id $id, kind VARCHAR(10) NOT NULL, ref VARCHAR(60) NOT NULL, data $txt NOT NULL, saved_by VARCHAR(190) NOT NULL DEFAULT '', saved_at INT NOT NULL)$tail",
            "CREATE INDEX ar_versions_r ON ar_versions (kind, ref)",
        ] as $sql) {
            try {
                $pdo->exec($sql);
            } catch (Throwable $e) {
                // Spalte/Tabelle existiert bereits
            }
        }
        $applied[] = 'schema_v2';
    }

    // Tabelle für „Passwort vergessen“
    if (!in_array('resets_v1', $applied, true)) {
        $my = db_is_mysql();
        $id = $my ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $tail = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS ar_resets (id $id, email VARCHAR(190) NOT NULL, token_hash VARCHAR(64) NOT NULL, expires INT NOT NULL, used INT NOT NULL DEFAULT 0, created_at INT NOT NULL)$tail");
        } catch (Throwable $e) {
            error_log('ar_resets: ' . $e->getMessage());
        }
        $applied[] = 'resets_v1';
    }

    // Vita: Schreibweise wie im Dokument von Matthias (Rolle ohne Anführungszeichen) auch in bestehenden Daten
    if (!in_array('vita_text_v1', $applied, true)) {
        try {
            foreach ($pdo->query("SELECT grp, data, draft FROM ar_settings WHERE grp = 'vita'")->fetchAll() as $r) {
                $fix = fn($t) => $t === null ? null : str_replace(['Erik („Der fliegende Holländer“)', 'Erik (“The Flying Dutchman”)'], ['Erik (Der fliegende Holländer)', 'Erik (The Flying Dutchman)'], (string)$t);
                $pdo->prepare("UPDATE ar_settings SET data = ?, draft = ? WHERE grp = 'vita'")->execute([$fix($r['data']), $fix($r['draft'])]);
            }
        } catch (Throwable $e) {
            error_log('vita_text_v1: ' . $e->getMessage());
        }
        $applied[] = 'vita_text_v1';
    }

    // Impressum und Datenschutz (Stand 30.11.2026): nur ersetzen, solange noch der alte Vorlagentext mit Platzhaltern steht
    if (!in_array('legal_v2', $applied, true)) {
        try {
            require_once __DIR__ . '/legal_defaults.php';
            $row = $pdo->query("SELECT data FROM ar_settings WHERE grp = 'legal'")->fetchColumn();
            if ($row !== false) {
                $d = json_decode((string)$row, true);
                $d = is_array($d) ? $d : [];
                $de = legal_defaults();
                $en = legal_defaults_en();
                $old = ['impressum' => ['[Falls vorhanden', '[Die Berufsbezeichnung'], 'datenschutz' => ['[Datum eintragen]', '[Aufsichtsbehörde prüfen']];
                $oldEn = ['impressum' => 'Third-party content', 'datenschutz' => 'Controller: Matthias Koziorowski'];
                $ch = false;
                foreach (['impressum', 'datenschutz'] as $k) {
                    $cur = (string)($d[$k] ?? '');
                    if ($cur === '' || array_filter($old[$k], fn($m) => str_contains($cur, $m))) {
                        $d[$k] = $de[$k];
                        $ch = true;
                    }
                    $curEn = (string)($d[$k . '_en'] ?? '');
                    if ($curEn === '' || (str_contains($curEn, $oldEn[$k]) && strlen($curEn) < 1500 && !str_contains($curEn, 'Lukas'))) {
                        $d[$k . '_en'] = $en[$k];
                        $ch = true;
                    }
                }
                if ($ch) {
                    $pdo->prepare("UPDATE ar_settings SET data = ?, updated_at = ? WHERE grp = 'legal'")->execute([json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), time()]);
                }
            }
        } catch (Throwable $e) {
            error_log('legal_v2: ' . $e->getMessage());
        }
        $applied[] = 'legal_v2';
    }

    // Fehlende englische Texte aus dem Wörterbuch ergänzen (nur leere Felder)
    if (!in_array('en_dict_v2', $applied, true)) {
        $applied[] = 'en_dict_v2';
        try {
            migrate_en_dictionary();
        } catch (Throwable $e) {
            error_log('en_dict_v2: ' . $e->getMessage());
        }
    }

    // Englische Seiten liegen unter /en/: Seitenverzeichnis, Cache und Suchdateien neu schreiben
    if (!in_array('en_folder_v1', $applied, true)) {
        $applied[] = 'en_folder_v1';
    }

    if (count($applied) !== $before) {
        $json = json_encode($applied);
        $exists = $pdo->query("SELECT 1 FROM ar_settings WHERE grp = '_migrations'")->fetchColumn();
        if ($exists) {
            $pdo->prepare("UPDATE ar_settings SET data = ?, updated_at = ? WHERE grp = '_migrations'")->execute([$json, time()]);
        } else {
            $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES ('_migrations', ?, ?, 'system')")->execute([$json, time()]);
        }
        require_once __DIR__ . '/render.php';
        clear_page_cache();
        // robots.txt, sitemap.xml, llms.txt als echte Dateien bereitstellen
        require_once __DIR__ . '/seo_files.php';
        regenerate_seo_files();
    }
}

function migrate_en_dictionary(): void
{
    require_once __DIR__ . '/en_seed.php';
    $dict = en_dictionary();
    $s = schema();
    foreach (q('SELECT id, coll, data FROM ar_items')->fetchAll() as $r) {
        $def = $s['collections'][$r['coll']] ?? null;
        if (!$def) {
            continue;
        }
        $d = json_arr($r['data']) ?? [];
        $eff = array_merge(field_defaults($def['fields']), $d);
        $ch = false;
        foreach ($def['fields'] as $f) {
            if ($f['type'] === 'section' || !field_translatable($f)) {
                continue;
            }
            $de = (string)($eff[$f['key']] ?? '');
            if ($de !== '' && trim((string)($d[$f['key'] . '_en'] ?? '')) === '' && isset($dict[$de])) {
                $d[$f['key'] . '_en'] = $dict[$de];
                $ch = true;
            }
        }
        if ($ch) {
            q('UPDATE ar_items SET data = ? WHERE id = ?', [enc($d), (int)$r['id']]);
        }
    }
    foreach ($s['groups'] as $g => $def) {
        $row = q('SELECT data FROM ar_settings WHERE grp = ?', [$g])->fetch();
        $d = $row ? (json_arr($row['data']) ?? []) : [];
        $eff = array_merge(field_defaults($def['fields']), $d);
        $ch = false;
        foreach ($def['fields'] as $f) {
            if ($f['type'] === 'section' || !field_translatable($f)) {
                continue;
            }
            $de = (string)($eff[$f['key']] ?? '');
            if ($de !== '' && trim((string)($d[$f['key'] . '_en'] ?? '')) === '' && isset($dict[$de])) {
                $d[$f['key'] . '_en'] = $dict[$de];
                $ch = true;
            }
        }
        if ($g === 'seo') {
            foreach (en_seo_defaults() as $k => $v) {
                if (trim((string)($d[$k] ?? '')) === '') {
                    $d[$k] = $v;
                    $ch = true;
                }
            }
        }
        if ($g === 'legal') {
            foreach (legal_defaults_en() as $k => $v) {
                if (trim((string)($d[$k . '_en'] ?? '')) === '') {
                    $d[$k . '_en'] = $v;
                    $ch = true;
                }
            }
        }
        if ($ch) {
            if ($row) {
                q('UPDATE ar_settings SET data = ? WHERE grp = ?', [enc($d), $g]);
            } else {
                q('INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES (?,?,?,?)', [$g, enc($d), time(), 'migration']);
            }
        }
    }
}
