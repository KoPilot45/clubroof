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

    // Neue Fotos (Nr. 6–10) und Bildplätze auf den Unterseiten: nur ergänzen, vorhandene Einträge und eigene Änderungen bleiben unberührt
    if (!in_array('photos_v2', $applied, true)) {
        $applied[] = 'photos_v2';
        try {
            migrate_photos_v2($pdo);
        } catch (Throwable $e) {
            error_log('photos_v2: ' . $e->getMessage());
        }
    }

    // SEO & Suche: Titel und Beschreibung je Seite (Deutsch und Englisch), Vorschaubild, Profile, KI-Kurzbeschreibung – nur leere Felder
    if (!in_array('seo_v2', $applied, true)) {
        $applied[] = 'seo_v2';
        try {
            migrate_seo_v2($pdo);
        } catch (Throwable $e) {
            error_log('seo_v2: ' . $e->getMessage());
        }
    }

    // „Überschriften der Seiten“ sind jetzt je Seite eine eigene Gruppe: vorhandene Werte (auch Entwürfe und Übersetzungen) übernehmen
    if (!in_array('pages_split_v1', $applied, true)) {
        $applied[] = 'pages_split_v1';
        try {
            migrate_pages_split($pdo);
        } catch (Throwable $e) {
            error_log('pages_split_v1: ' . $e->getMessage());
        }
    }

    // Startfotos in der Mediathek wie alle Uploads komprimieren (höchstens 1600 px, Qualität 72): spart rund die Hälfte der Dateigröße
    if (!in_array('seed_img_opt_v1', $applied, true)) {
        $applied[] = 'seed_img_opt_v1';
        try {
            migrate_seed_images_small();
        } catch (Throwable $e) {
            error_log('seed_img_opt_v1: ' . $e->getMessage());
        }
    }

    // Strukturierte Daten auf allen Seiten, Zeitstrahl, sticky Reiter: Seitenzwischenspeicher neu aufbauen
    if (!in_array('jsonld_v2', $applied, true)) {
        $applied[] = 'jsonld_v2';
    }

    // Englische Seiten liegen unter /en/: Seitenverzeichnis, Cache und Suchdateien neu schreiben
    if (!in_array('en_folder_v1', $applied, true)) {
        $applied[] = 'en_folder_v1';
    }

    // Navigation: Menüpunkte als bearbeitbare Liste (nur anlegen, wenn noch keine vorhanden sind)
    if (!in_array('navigation_v1', $applied, true)) {
        $applied[] = 'navigation_v1';
        try {
            $n = (int)$pdo->query("SELECT COUNT(*) FROM ar_items WHERE coll = 'navigation'")->fetchColumn();
            if ($n === 0) {
                $ins = $pdo->prepare('INSERT INTO ar_items (coll, data, sort, created_at, updated_at, updated_by) VALUES (?,?,?,?,?,?)');
                $i = 0;
                foreach (site_pages() as $k => $p) {
                    $ins->execute(['navigation', json_encode(['label' => $p[2], 'page' => $k, 'published' => true], JSON_UNESCAPED_UNICODE), ++$i, time(), time(), 'migration']);
                }
            }
        } catch (Throwable $e) {
            error_log('navigation_v1: ' . $e->getMessage());
        }
    }

    // Kontakt: kleine Überschriften „Management Deutschland“ und „Opernagentur“ entfallen (nur wenn noch unverändert)
    if (!in_array('kontakt_roles_v1', $applied, true)) {
        $applied[] = 'kontakt_roles_v1';
        try {
            foreach ($pdo->query("SELECT id, data, draft FROM ar_items WHERE coll = 'agencies'")->fetchAll() as $r) {
                $upd = [];
                foreach (['data', 'draft'] as $col) {
                    $d = $r[$col] !== null ? json_decode((string)$r[$col], true) : null;
                    if (is_array($d) && in_array($d['role'] ?? '', ['Management Deutschland', 'Opernagentur'], true)) {
                        $d['role'] = '';
                        unset($d['role_en'], $d['role_en_src']);
                        $upd[$col] = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                }
                foreach ($upd as $col => $json) {
                    $pdo->prepare("UPDATE ar_items SET $col = ? WHERE id = ?")->execute([$json, $r['id']]);
                }
            }
        } catch (Throwable $e) {
            error_log('kontakt_roles_v1: ' . $e->getMessage());
        }
    }

    // Schärfere Fotos: Standardqualität 82 / 2000 px; Startfotos aus den Originalen neu, zwei neue Fotos in der Galerie, Bildgrößen neu erzeugen
    if (!in_array('img_sharp_v1', $applied, true)) {
        $applied[] = 'img_sharp_v1';
        try {
            migrate_sharper_photos();
        } catch (Throwable $e) {
            error_log('img_sharp_v1: ' . $e->getMessage());
        }
    }

    // Name & Kopfzeile wandert in den Footer-Bereich; Vita-Entwurf A (Sofa-Porträt, Leiter-Band); fehlende englische Texte ergänzen
    if (!in_array('site_footer_v1', $applied, true)) {
        $applied[] = 'site_footer_v1';
        try {
            migrate_site_into_footer($pdo);
        } catch (Throwable $e) {
            error_log('site_footer_v1: ' . $e->getMessage());
        }
    }
    if (!in_array('vita_a_v1', $applied, true)) {
        $applied[] = 'vita_a_v1';
        try {
            migrate_vita_variant_a();
        } catch (Throwable $e) {
            error_log('vita_a_v1: ' . $e->getMessage());
        }
    }
    if (!in_array('en_fill_v3', $applied, true)) {
        $applied[] = 'en_fill_v3';
        try {
            migrate_en_fill_v3();
        } catch (Throwable $e) {
            error_log('en_fill_v3: ' . $e->getMessage());
        }
    }

    // Platzhalter „Neuer Satz. Noch einer.“ aus den Vita-Texten entfernen (stammt aus Entwurfstests)
    if (!in_array('vita_lead_fix_v1', $applied, true)) {
        $applied[] = 'vita_lead_fix_v1';
        try {
            $row = $pdo->query("SELECT data, draft FROM ar_settings WHERE grp = 'vita'")->fetch();
            if ($row) {
                foreach (['data', 'draft'] as $col) {
                    $d = $row[$col] !== null ? json_decode((string)$row[$col], true) : null;
                    if (!is_array($d)) {
                        continue;
                    }
                    $hit = false;
                    foreach ($d as $k => $v) {
                        if (is_string($v) && preg_match('~\s*(Neuer Satz\. Noch einer\.\s*)+$~u', $v)) {
                            $d[$k] = rtrim(preg_replace('~\s*(Neuer Satz\. Noch einer\.\s*)+$~u', '', $v));
                            $hit = true;
                        }
                    }
                    if ($hit) {
                        $pdo->prepare("UPDATE ar_settings SET $col = ? WHERE grp = 'vita'")->execute([json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('vita_lead_fix_v1: ' . $e->getMessage());
        }
    }

    // Alle automatisch erzeugten Bildgrößen verwerfen (werden mit schärferer Verkleinerung neu erzeugt)
    if (!in_array('img_sharp_v2', $applied, true)) {
        $applied[] = 'img_sharp_v2';
        try {
            require_once __DIR__ . '/imgvar.php';
            foreach (glob(imgvar_dir() . '/*.webp') ?: [] as $f) {
                if (!str_contains(basename($f), '.s240.')) {
                    @unlink($f);
                }
            }
        } catch (Throwable $e) {
            error_log('img_sharp_v2: ' . $e->getMessage());
        }
    }

    // Sprechende Dateinamen für die Startfotos (gut für Bildersuche); Verweise werden mitgeführt, alte Adressen leitet die .htaccess um
    if (!in_array('img_names_v1', $applied, true)) {
        $applied[] = 'img_names_v1';
        try {
            migrate_descriptive_image_names();
        } catch (Throwable $e) {
            error_log('img_names_v1: ' . $e->getMessage());
        }
    }

    // robots.txt, sitemap.xml (jetzt mit echtem Änderungsdatum je Seite) und llms.txt neu schreiben
    if (!in_array('seo_files_v3', $applied, true)) {
        $applied[] = 'seo_files_v3';
        try {
            require_once __DIR__ . '/render.php';
            require_once __DIR__ . '/seo_files.php';
            regenerate_seo_files();
        } catch (Throwable $e) {
            error_log('seo_files_v3: ' . $e->getMessage());
        }
    }

    // sitemap.xml mit Bildern und Browser-Darstellung (sitemap.xsl) neu schreiben
    if (!in_array('seo_files_v4', $applied, true)) {
        $applied[] = 'seo_files_v4';
        try {
            require_once __DIR__ . '/render.php';
            require_once __DIR__ . '/seo_files.php';
            regenerate_seo_files();
        } catch (Throwable $e) {
            error_log('seo_files_v4: ' . $e->getMessage());
        }
    }

    // Pressestimmen: geprüfte Quellenlinks eintragen (nur in leere Felder) und das Datum der Merker-Kritik korrigieren
    if (!in_array('quote_sources_v1', $applied, true)) {
        $applied[] = 'quote_sources_v1';
        try {
            migrate_quote_sources($pdo);
        } catch (Throwable $e) {
            error_log('quote_sources_v1: ' . $e->getMessage());
        }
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

/** Fotos aus seed-assets in die Mediathek und Galerie übernehmen und leere Bildplätze füllen (nichts wird überschrieben). */
function migrate_photos_v2(PDO $pdo): void
{
    $alts = [
        6 => ['Matthias Koziorowski im bunten Strickpullover und Jeans in einem roten Sessel vor rotem Hintergrund', 'Matthias Koziorowski in a colourful knitted sweater and jeans, sitting in a red armchair against a red backdrop'],
        7 => ['Matthias Koziorowski im grünen Frack mit Beethoven-Notenheft im Gras, daneben ein weißer Stuhl auf rotem Papier', 'Matthias Koziorowski in a green tailcoat holding a Beethoven score on the lawn, next to a white chair on red paper'],
        8 => ['Matthias Koziorowski sitzt mit den Füßen im Pool, umgeben von schwimmenden Notenblättern', 'Matthias Koziorowski sitting at the pool with his feet in the water, surrounded by floating sheets of music'],
        9 => ['Matthias Koziorowski treibt im Anzug auf dem Rücken im grünen Wasser', 'Matthias Koziorowski floating on his back in a suit in green water'],
        10 => ['Matthias Koziorowski mit Sonnenbrille im grünen Anzug vor Hortensien', 'Matthias Koziorowski wearing sunglasses and a green suit in front of hydrangeas'],
    ];
    $up = AR_ROOT . '/uploads';
    if (!is_dir($up)) {
        @mkdir($up, 0755, true);
    }
    $file = fn(int $n) => sprintf('mk-galerie-%02d.webp', $n);
    $have = [];
    foreach ($pdo->query("SELECT data FROM ar_items WHERE coll = 'gallery'")->fetchAll() as $r) {
        $d = json_decode((string)$r['data'], true);
        $have[(string)($d['image'] ?? '')] = true;
    }
    $max = (int)$pdo->query("SELECT COALESCE(MAX(sort), 0) FROM ar_items WHERE coll = 'gallery'")->fetchColumn();
    $now = time();
    $defaults = field_defaults(schema()['collections']['gallery']['fields']);
    $ins = $pdo->prepare('INSERT INTO ar_items (coll, data, sort, created_at, updated_at, updated_by) VALUES (?,?,?,?,?,?)');
    foreach ($alts as $n => [$de, $en]) {
        $name = $file($n);
        $src = AR_ROOT . '/seed-assets/' . sprintf('galerie-%02d.webp', $n);
        if (!is_file($up . '/' . $name) && is_file($src)) {
            @copy($src, $up . '/' . $name);
        }
        if (!is_file($up . '/' . $name) || isset($have[$name])) {
            continue;
        }
        $data = array_merge($defaults, ['image' => $name, 'alt' => $de, 'alt_en' => $en]);
        $ins->execute(['gallery', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ++$max, $now, $now, 'migration']);
    }
    // Bildplätze: nur füllen, wenn noch leer
    $slots = [
        'vita' => ['band_photo' => [9, 'Matthias Koziorowski treibt im Anzug auf dem Rücken im grünen Wasser', 'Matthias Koziorowski floating on his back in a suit in green water']],
        'pages' => [
            'press_photo' => [10, 'Matthias Koziorowski mit Sonnenbrille im grünen Anzug vor Hortensien', 'Matthias Koziorowski wearing sunglasses and a green suit in front of hydrangeas'],
            'rep_photo' => [5, 'Matthias Koziorowski mit Wagner-Klavierauszügen und losen Notenblättern am Pool', 'Matthias Koziorowski with Wagner vocal scores and loose sheets of music by the pool'],
            'ev_photo' => [8, 'Matthias Koziorowski sitzt mit den Füßen im Pool, umgeben von schwimmenden Notenblättern', 'Matthias Koziorowski sitting at the pool with his feet in the water, surrounded by floating sheets of music'],
            'contact_photo' => [4, 'Matthias Koziorowski im grünen Anzug im Gras vor blühenden Hortensien', 'Matthias Koziorowski in a green suit lying on the grass in front of blooming hydrangeas'],
        ],
    ];
    foreach ($slots as $grp => $fields) {
        $row = $pdo->prepare('SELECT data FROM ar_settings WHERE grp = ?');
        $row->execute([$grp]);
        $raw = $row->fetchColumn();
        $d = $raw === false ? [] : (json_decode((string)$raw, true) ?: []);
        $ch = false;
        foreach ($fields as $key => [$n, $de, $en]) {
            $cur = trim((string)($d[$key] ?? ''));
            // Leer oder noch der frühere, seit dem Entfernen der Bildbänder unsichtbare Startwert (Auftritte: Foto 4)
            $oldSeed = $key === 'ev_photo' && $cur === $file(4);
            if (($cur !== '' && !$oldSeed) || !is_file($up . '/' . $file($n))) {
                continue;
            }
            $d[$key] = $file($n);
            $d[$key . '_alt'] = $de;
            $d[$key . '_alt_en'] = $en;
            $ch = true;
        }
        if ($ch) {
            $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($raw === false) {
                $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES (?,?,?,'migration')")->execute([$grp, $json, time()]);
            } else {
                $pdo->prepare('UPDATE ar_settings SET data = ?, updated_at = ? WHERE grp = ?')->execute([$json, time(), $grp]);
            }
        }
    }
}

/** SEO-Texte ergänzen: leere Felder füllen, frühere Standardtexte der Startseite aktualisieren, eigene Texte bleiben. */
function migrate_seo_v2(PDO $pdo): void
{
    require_once __DIR__ . '/seo_defaults.php';
    $st = $pdo->prepare("SELECT data FROM ar_settings WHERE grp = 'seo'");
    $st->execute();
    $raw = $st->fetchColumn();
    $d = $raw === false ? [] : (json_decode((string)$raw, true) ?: []);
    foreach (seo_old_home() as $k => $olds) {
        if (isset($d[$k]) && in_array(trim((string)$d[$k]), $olds, true)) {
            unset($d[$k]); // wird unten mit dem neuen Text gefüllt
        }
    }
    foreach (seo_fill_values() as $k => $v) {
        if (trim((string)($d[$k] ?? '')) === '') {
            $d[$k] = $v;
        }
    }
    // Vorschaubild beim Teilen (1200 × 630)
    if (trim((string)($d['og_image'] ?? '')) === '') {
        $up = AR_ROOT . '/uploads';
        if (!is_dir($up)) {
            @mkdir($up, 0755, true);
        }
        $src = AR_ROOT . '/seed-assets/og-share.jpg';
        if (!is_file($up . '/mk-og-share.jpg') && is_file($src)) {
            @copy($src, $up . '/mk-og-share.jpg');
        }
        if (is_file($up . '/mk-og-share.jpg')) {
            $d['og_image'] = 'mk-og-share.jpg';
        }
    }
    $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($raw === false) {
        $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES ('seo', ?, ?, 'migration')")->execute([$json, time()]);
    } else {
        $pdo->prepare("UPDATE ar_settings SET data = ?, updated_at = ? WHERE grp = 'seo'")->execute([$json, time()]);
    }
}

/** Die frühere Gruppe „pages“ auf pg_presse, pg_repertoire, pg_auftritte, pg_media und pg_kontakt verteilen (nur leere Felder, danach alte Zeile löschen). */
function migrate_pages_split(PDO $pdo): void
{
    $st = $pdo->prepare("SELECT data, draft FROM ar_settings WHERE grp = 'pages'");
    $st->execute();
    $row = $st->fetch();
    if (!$row) {
        return;
    }
    $map = ['press_' => 'pg_presse', 'rep_' => 'pg_repertoire', 'ev_' => 'pg_auftritte', 'media_' => 'pg_media', 'contact_' => 'pg_kontakt'];
    foreach (['data', 'draft'] as $col) {
        $src = $row[$col] === null || $row[$col] === '' ? null : json_decode((string)$row[$col], true);
        if (!is_array($src)) {
            continue;
        }
        $by = [];
        foreach ($src as $k => $v) {
            foreach ($map as $prefix => $grp) {
                if (str_starts_with((string)$k, $prefix)) {
                    $by[$grp][$k] = $v;
                }
            }
        }
        foreach ($by as $grp => $vals) {
            $q = $pdo->prepare('SELECT data, draft FROM ar_settings WHERE grp = ?');
            $q->execute([$grp]);
            $cur = $q->fetch();
            if (!$cur) {
                $json = json_encode($vals, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $pdo->prepare("INSERT INTO ar_settings (grp, data, draft, updated_at, updated_by) VALUES (?,?,?,?, 'migration')")
                    ->execute([$grp, $col === 'data' ? $json : '{}', $col === 'draft' ? $json : null, time()]);
                continue;
            }
            $existing = $cur[$col] === null || $cur[$col] === '' ? [] : (json_decode((string)$cur[$col], true) ?: []);
            foreach ($vals as $k => $v) {
                if (trim((string)($existing[$k] ?? '')) === '') {
                    $existing[$k] = $v;
                }
            }
            $pdo->prepare('UPDATE ar_settings SET ' . $col . ' = ?, updated_at = ? WHERE grp = ?')
                ->execute([json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), time(), $grp]);
        }
    }
    $pdo->prepare("DELETE FROM ar_settings WHERE grp = 'pages'")->execute();
}

/** Die zehn Startfotos (mk-galerie-NN.webp) verkleinern, falls sie größer sind als die Standardkomprimierung ergibt. */
function migrate_seed_images_small(): void
{
    if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
        return;
    }
    require_once __DIR__ . '/imgvar.php';
    $dir = AR_ROOT . '/uploads';
    for ($n = 1; $n <= 10; $n++) {
        $name = sprintf('mk-galerie-%02d.webp', $n);
        $path = $dir . '/' . $name;
        if (!is_file($path) || filesize($path) < 200 * 1024) {
            continue;
        }
        $im = @imagecreatefromwebp($path);
        if (!$im) {
            continue;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        if (max($w, $h) > IMG_MAX_EDGE) {
            $r = IMG_MAX_EDGE / max($w, $h);
            $sc = imagescale($im, (int)round($w * $r), (int)round($h * $r), IMG_BICUBIC);
            if ($sc) {
                $im = $sc;
            }
        }
        $tmp = $path . '.tmp';
        if (@imagewebp($im, $tmp, IMG_QUALITY) && filesize($tmp) > 0 && filesize($tmp) < filesize($path)) {
            @rename($tmp, $path);
            purge_variants($name);
        } else {
            @unlink($tmp);
        }
    }
}


/** Startfotos (mk-galerie-NN) in besserer Qualität einsetzen (nur wenn der Upload noch der kleine Startstand ist), zwei neue Fotos in der Galerie ergänzen, Bildgrößen löschen. */
function migrate_sharper_photos(): void
{
    require_once __DIR__ . '/imgvar.php';
    $up = AR_ROOT . '/uploads';
    if (!is_dir($up)) {
        @mkdir($up, 0755, true);
    }
    for ($n = 1; $n <= 12; $n++) {
        $name = $n <= 10 ? sprintf('mk-galerie-%02d.webp', $n) : ($n === 11 ? 'mk-leiter.webp' : 'mk-sofa.webp');
        $src = AR_ROOT . '/seed-assets/' . ($n <= 10 ? sprintf('galerie-%02d.webp', $n) : substr($name, 3));
        $dst = $up . '/' . $name;
        if (!is_file($src)) {
            continue;
        }
        $cur = is_file($dst) ? @getimagesize($dst) : false;
        if ($n <= 10 && (!$cur || max($cur[0], $cur[1]) > 1600)) {
            continue; // fehlt oder wurde bereits ersetzt
        }
        if ($n > 10 && $cur) {
            continue;
        }
        if (@copy($src, $dst)) {
            @chmod($dst, 0644);
            purge_variants($name);
        }
    }
    // Zwei neue Fotos in der Galerie (nur, wenn noch nicht vorhanden)
    $def = schema()['collections']['gallery'];
    $have = array_column(items('gallery', false, true), 'image');
    $new = [
        11 => ['Matthias Koziorowski im schwarzen Anzug steigt im grünen Wasser eine Poolleiter hinauf', 'Matthias Koziorowski in a black suit climbing a pool ladder out of the green water'],
        12 => ['Matthias Koziorowski im lila gemusterten Hemd auf einem dunklen Sofa, den Kopf in die Hand gestützt', 'Matthias Koziorowski in a purple patterned shirt on a dark sofa, resting his head on his hand'],
    ];
    foreach ($new as $n => [$alt, $altEn]) {
        $name = $n === 11 ? 'mk-leiter.webp' : 'mk-sofa.webp';
        if (in_array($name, $have, true) || !is_file($up . '/' . $name)) {
            continue;
        }
        save_item('gallery', null, array_merge(field_defaults($def['fields']), ['image' => $name, 'alt' => $alt, 'alt_en' => $altEn, 'published' => true]), 'migration', true);
    }
    // Bildgrößen (srcset) mit der besseren Qualität neu erzeugen lassen; kleine Video-Vorschauen bleiben
    foreach (glob(imgvar_dir() . '/*.webp') ?: [] as $f) {
        if (!str_contains(basename($f), '.s240.')) {
            @unlink($f);
        }
    }
}


/** Vorname, Nachname und Untertitel (frühere Gruppe „site“) in die Gruppe „footer“ übernehmen, nur in leere Felder; danach die alte Zeile löschen. */
function migrate_site_into_footer(PDO $pdo): void
{
    $st = $pdo->prepare("SELECT data, draft FROM ar_settings WHERE grp = 'site'");
    $st->execute();
    $old = $st->fetch();
    if (!$old) {
        return;
    }
    $keys = ['first', 'last', 'tagline', 'tagline_en', 'tagline_en_src'];
    $st2 = $pdo->prepare("SELECT data, draft FROM ar_settings WHERE grp = 'footer'");
    $st2->execute();
    $new = $st2->fetch();
    if (!$new) {
        $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES ('footer', '{}', ?, 'migration')")->execute([time()]);
        $new = ['data' => '{}', 'draft' => null];
    }
    foreach (['data', 'draft'] as $col) {
        $o = $old[$col] !== null ? json_decode((string)$old[$col], true) : null;
        if (!is_array($o)) {
            continue;
        }
        $n = $new[$col] !== null ? json_decode((string)$new[$col], true) : ($col === 'draft' ? json_decode((string)$new['data'], true) : []);
        $n = is_array($n) ? $n : [];
        foreach ($keys as $k) {
            if (isset($o[$k]) && (!isset($n[$k]) || $n[$k] === '')) {
                $n[$k] = $o[$k];
            }
        }
        $pdo->prepare("UPDATE ar_settings SET $col = ? WHERE grp = 'footer'")->execute([json_encode($n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
    $pdo->prepare("DELETE FROM ar_settings WHERE grp = 'site'")->execute();
}

/** Vita nach Entwurf A: Sofa-Foto als Porträt, Poolleiter als breites Foto zwischen den Textblöcken. */
function migrate_vita_variant_a(): void
{
    $up = AR_ROOT . '/uploads/';
    if (!is_file($up . 'mk-sofa.webp') || !is_file($up . 'mk-leiter.webp')) {
        return;
    }
    $v = setting('vita', true);
    $v['portrait'] = 'mk-sofa.webp';
    $v['portrait_alt'] = 'Matthias Koziorowski im lila gemusterten Hemd auf einem dunklen Sofa, den Kopf in die Hand gestützt';
    $v['portrait_focus'] = '50,15';
    $v['band_photo'] = 'mk-leiter.webp';
    $v['band_photo_alt'] = 'Matthias Koziorowski im schwarzen Anzug steigt im grünen Wasser eine Poolleiter hinauf';
    $v['band_photo_focus'] = '60,25';
    save_setting('vita', $v, 'migration', true);
}

/** Englische Fassungen für bekannte deutsche Texte ergänzen (leer oder veraltet), eigene Übersetzungen bleiben unberührt. */
function migrate_en_fill_v3(): void
{
    $p = 'Matthias Koziorowski ';
    $dict = [
        $p . 'im Smoking allein auf der Bühne' => $p . 'alone on stage in a tuxedo',
        $p . 'in Schwarz-Weiß, die Arme verschränkt, an einer Steinsäule' => $p . 'in black and white, arms crossed, leaning against a stone column',
        $p . 'im blauen Sakko, die Arme verschränkt' => $p . 'in a blue blazer with his arms crossed',
        $p . 'im roten Cardigan vor einer rostigen Stahltür' => $p . 'in a red cardigan in front of a rusty steel door',
        $p . 'im roten Cardigan an einem rostigen Geländer' => $p . 'in a red cardigan at a rusty railing',
        $p . 'in Schwarz-Weiß beim Richten der Krawatte vor einem Spiegel' => $p . 'in black and white, adjusting his tie in front of a mirror',
        $p . 'im blauen Anzug auf einem Gartenweg' => $p . 'in a blue suit on a garden path',
        $p . 'in Schwarz-Weiß mit Mikrofon vor einem Publikum' => $p . 'in black and white with a microphone in front of an audience',
        $p . 'mit Mikrofon im weißen Hemd mit Hosenträgern' => $p . 'with a microphone, in a white shirt with suspenders',
        $p . 'im blauen Sakko vor blühenden Kirschbäumen' => $p . 'in a blue blazer in front of blossoming cherry trees',
        $p . 'mit einer Frau auf einer Treppe vor einem Schloss' => $p . 'with a woman on a staircase in front of a castle',
        $p . 'sitzt auf einer Leiter vor einem Hot-Dog-Schild' => $p . 'sitting on a ladder in front of a hot dog sign',
        'Szene aus einer Produktion der Oper Halle mit Matthias Koziorowski' => 'Scene from a production at Oper Halle with Matthias Koziorowski',
        'Szene auf der Bühne mit Matthias Koziorowski in einem weißen Raum' => 'Stage scene with Matthias Koziorowski in a white room',
        $p . 'in Kostüm in einer märchenhaften Bühnenszene' => $p . 'in costume in a fairy-tale stage scene',
        $p . 'im Smoking vor dem Ensemble auf der Bühne' => $p . 'in a tuxedo in front of the ensemble on stage',
        $p . 'als Figur im Westernkostüm vor einer Backsteinwand' => $p . 'as a character in a western costume in front of a brick wall',
        $p . 'mit einer Sängerin im weißen Kleid auf der Bühne' => $p . 'with a singer in a white dress on stage',
        $p . 'und eine Sängerin im gelb beleuchteten Mauerdurchbruch' => $p . 'and a singer in a yellow-lit wall opening',
        $p . 'im lila gemusterten Hemd auf einem dunklen Sofa, den Kopf in die Hand gestützt' => $p . 'in a purple patterned shirt on a dark sofa, resting his head on his hand',
        $p . 'im schwarzen Anzug steigt im grünen Wasser eine Poolleiter hinauf' => $p . 'in a black suit climbing a pool ladder out of the green water',
        'Über mich' => 'About me',
    ];
    foreach (ui_en() + ui_en_defaults() as $de => $en) {
        if ($en !== '' && !isset($dict[$de])) {
            $dict[$de] = $en;
        }
    }
    $s = schema();
    $changes = [];
    $scan = function (array $fields, array $vals, string $kind, string $ref) use ($dict, &$changes) {
        foreach ($fields as $f) {
            if ($f['type'] === 'section' || $f['type'] === 'gallery' || !field_translatable($f)) {
                continue;
            }
            $de = trim((string)($vals[$f['key']] ?? ''));
            if ($de === '' || !isset($dict[$de])) {
                continue;
            }
            $en = trim((string)($vals[$f['key'] . '_en'] ?? ''));
            $src = (string)($vals[$f['key'] . '_en_src'] ?? '');
            $stale = $en !== '' && $src !== '' && $src !== tr_src($de);
            if ($en === '' || $stale) {
                $changes[$kind . ':' . $ref . ':' . $f['key']] = $dict[$de];
            }
        }
    };
    foreach (['hero', 'vita', 'navigation_dummy'] as $g) {
        if (isset($s['groups'][$g])) {
            $scan($s['groups'][$g]['fields'], setting($g, true), 'g', $g);
        }
    }
    foreach (['gallery', 'navigation'] as $coll) {
        foreach (items($coll, false, true) as $it) {
            $scan($s['collections'][$coll]['fields'], $it, 'c', (string)$it['_id']);
        }
    }
    if ($changes) {
        save_translations($changes);
    }
}


/** Startfotos von „mk-galerie-NN“ usw. auf sprechende Namen umstellen (nur, wenn der alte Name noch existiert und der neue frei ist). */
function migrate_descriptive_image_names(): void
{
    require_once __DIR__ . '/media.php';
    require_once __DIR__ . '/imgvar.php';
    $map = [
        'mk-galerie-01.webp' => 'matthias-koziorowski-tenor-rolltreppe',
        'mk-galerie-02.webp' => 'matthias-koziorowski-tenor-frack-sessel',
        'mk-galerie-03.webp' => 'matthias-koziorowski-tenor-frack-treppenhaus',
        'mk-galerie-04.webp' => 'matthias-koziorowski-tenor-hortensien-wiese',
        'mk-galerie-05.webp' => 'matthias-koziorowski-tenor-pool-noten-bank',
        'mk-galerie-06.webp' => 'matthias-koziorowski-tenor-bunter-pullover',
        'mk-galerie-07.webp' => 'matthias-koziorowski-tenor-gruener-frack-beethoven',
        'mk-galerie-08.webp' => 'matthias-koziorowski-tenor-pool-fuesse-noten',
        'mk-galerie-09.webp' => 'matthias-koziorowski-tenor-pool-schwimmend',
        'mk-galerie-10.webp' => 'matthias-koziorowski-tenor-sonnenbrille-hortensien',
        'mk-leiter.webp' => 'matthias-koziorowski-tenor-poolleiter',
        'mk-sofa.webp' => 'matthias-koziorowski-tenor-lila-hemd-sofa',
    ];
    foreach ($map as $old => $newBase) {
        if (is_file(upload_dir() . '/' . $old)) {
            media_rename($old, $newBase);
        }
    }
}


/** Quellenlinks zu vier Pressestimmen (nur wenn noch keiner eingetragen ist); Datum der Kritik im Neuen Merker: 05.11.2023. */
function migrate_quote_sources(PDO $pdo): void
{
    $rules = [
        // [Medium enthält, Produktion enthält, Link, altes Datum => neues Datum]
        ['Der Standard', 'Hoffmanns', 'https://www.derstandard.at/story/3000000189302/wie-man-einen-dichter-zum-dichten-bringt', []],
        ['Neue Merker', 'Hoffmanns', 'https://onlinemerker.com/graz-oper-graz-les-contes-dhoffmann/', ['07.11.2023' => '05.11.2023']],
        ['Der Standard', 'War Requiem', 'https://www.derstandard.at/story/2000139582503/kriegsheimkehrer-platzen-in-trauerfeier-war-requiem-an-oper-graz', []],
        ['giornale della musica', 'Tagebuch', 'https://www.giornaledellamusica.it/recensioni/le-solitudini-di-janacek-e-poulenc', []],
    ];
    $rows = $pdo->query("SELECT id, data, draft FROM ar_items WHERE coll = 'quotes'")->fetchAll();
    foreach ($rows as $r) {
        foreach ($rules as [$med, $prod, $url, $dates]) {
            foreach (['data', 'draft'] as $col) {
                $d = $r[$col] !== null ? json_decode((string)$r[$col], true) : null;
                if (!is_array($d) || stripos((string)($d['medium'] ?? ''), $med) === false || stripos((string)($d['production'] ?? ''), $prod) === false) {
                    continue;
                }
                $changed = false;
                if (trim((string)($d['url'] ?? '')) === '') {
                    $d['url'] = $url;
                    $changed = true;
                }
                foreach ($dates as $old => $new) {
                    if (($d['issue'] ?? '') === $old) {
                        $d['issue'] = $new;
                        $changed = true;
                    }
                }
                if ($changed) {
                    $pdo->prepare("UPDATE ar_items SET $col = ? WHERE id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $r['id']]);
                }
            }
        }
    }
}
