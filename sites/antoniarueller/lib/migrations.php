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

    // Titel/Beschreibung/Vorschaubild wandern aus „Allgemein“ in den neuen Bereich „SEO“
    if (!in_array('seo_v1', $applied, true)) {
        $has = $pdo->query("SELECT 1 FROM ar_settings WHERE grp = 'seo'")->fetchColumn();
        if (!$has) {
            $site = setting('site');
            $seo = array_merge(field_defaults(schema()['groups']['seo']['fields']), array_intersect_key($site, array_flip(['title', 'description', 'og_image'])));
            save_setting('seo', $seo, 'migration');
        }
        $applied[] = 'seo_v1';
    }

    // Neue Vorlagen für Impressum/Datenschutz, solange die alten Platzhalter unverändert sind
    if (!in_array('legal_v1', $applied, true)) {
        require_once __DIR__ . '/legal_defaults.php';
        $legal = setting('legal', true);
        $new = legal_defaults();
        $old = legal_old_placeholders();
        $changed = false;
        foreach (['impressum' => 0, 'datenschutz' => 1] as $k => $i) {
            if (trim((string)$legal[$k]) === '' || trim((string)$legal[$k]) === $old[$i]) {
                $legal[$k] = $new[$k];
                $changed = true;
            }
        }
        if ($changed) {
            save_setting('legal', $legal, 'migration');
        }
        $applied[] = 'legal_v1';
    }

    // Sinnvolle SEO-Texte für robots/llms (nur, wo noch nichts Eigenes steht)
    if (!in_array('seo_v2', $applied, true)) {
        $seo = setting('seo');
        $oldDesc = 'Antonia Rüller – Journalistin und Reporterin in Bremen. Recherche und dokumentarisches Erzählen für Radio, Podcast und Bewegtbild.';
        if (in_array(trim((string)$seo['title']), ['', 'Antonia Rüller – Journalistin'], true)) {
            $seo['title'] = 'Antonia Rüller – Journalistin & Reporterin in Bremen';
        }
        if (in_array(trim((string)$seo['description']), ['', $oldDesc], true)) {
            $seo['description'] = 'Antonia Rüller, Journalistin und Reporterin in Bremen: investigative Recherche und dokumentarisches Erzählen für Radio, Podcast und Video – u. a. Radio Bremen, ARD und WDR.';
        }
        if (trim((string)$seo['llms_summary']) === '') {
            $seo['llms_summary'] = 'Antonia Rüller ist Journalistin und Reporterin in Bremen. Sie recherchiert und erzählt dokumentarisch für Radio, Podcast und Bewegtbild – seit November 2026 im Investigativ-Bereich von Radio Bremen. Zuvor war sie sieben Jahre beim WDR (Lokalzeit, WDR aktuell, MordOrte) und arbeitete u. a. für das ARD-Studio Istanbul, das ARD-Hauptstadtstudio, das Y-Kollektiv und SRF Genf. Schwerpunkte: politische Umbrüche, Macht und Selbstbestimmung, Gesundheitsversorgung, Klima und Recht, Türkei.';
        }
        if (trim((string)$seo['llms_extra']) === '') {
            $seo['llms_extra'] = "Beiträge dürfen mit Quellenangabe und Link zitiert werden. Die Rechte an den verlinkten Beiträgen liegen bei den jeweiligen Redaktionen. Diese Datei ist ein Überblick; maßgeblich ist die Startseite. Für Anfragen und Recherchehinweise bitte den Kontaktbereich der Startseite nutzen.";
        }
        if ($seo['ai_bots'] === 'allow') {
            $seo['ai_bots'] = 'block';
        }
        save_setting('seo', $seo, 'migration');
        $applied[] = 'seo_v2';
    }

    // Social-Media-Profile: bisherigen LinkedIn-Link als erstes Profil übernehmen
    if (!in_array('social_v1', $applied, true)) {
        $have = $pdo->query("SELECT 1 FROM ar_items WHERE coll = 'social' LIMIT 1")->fetchColumn();
        $contact = setting('contact');
        $li = trim((string)($contact['linkedin'] ?? ''));
        if (!$have && $li !== '') {
            save_item('social', null, ['label' => 'LinkedIn', 'url' => $li, 'published' => true], 'migration');
        }
        $applied[] = 'social_v1';
    }

    // Englische Startübersetzungen (erneut anwendbar: füllt nur leere Felder)
    foreach (['en_v1', 'en_v2'] as $mid) {
        if (!in_array($mid, $applied, true)) {
            migrate_en_dictionary();
            $applied[] = $mid;
        }
    }

    // Datenschutz: Reichweitenmessung ergänzen
    if (!in_array('privacy_stats_v1', $applied, true)) {
        $legal = setting('legal', true);
        $patched = privacy_stats_patch((string)$legal['datenschutz']);
        if ($patched !== null) {
            $legal['datenschutz'] = $patched;
            save_setting('legal', $legal, 'migration');
        }
        $applied[] = 'privacy_stats_v1';
    }

    require_once __DIR__ . '/legal_defaults.php';
    // Datenschutz: Besuchserkennung (ein Besuch pro Gerät und Stunde)
    if (!in_array('privacy_stats_v2', $applied, true)) {
        $legal = setting('legal', true);
        $pairs = privacy_stats_v2_pairs();
        $ch = false;
        foreach (['datenschutz' => 'de', 'datenschutz_en' => 'en'] as $key => $lng) {
            $txt = (string)($legal[$key] ?? '');
            $new = $txt;
            foreach ($pairs[$lng] as [$o, $n]) {
                $new = str_replace($o, $n, $new);
            }
            if ($new !== $txt) {
                $legal[$key] = $new;
                $ch = true;
            }
        }
        if ($ch) {
            save_setting('legal', $legal, 'migration');
        }
        $applied[] = 'privacy_stats_v2';
    }

    // Reparatur: Impressum/Datenschutz-Vorlagen, falls noch die alten Platzhalter oder leere Texte gespeichert sind
    if (!in_array('legal_v2', $applied, true)) {
        require_once __DIR__ . '/legal_defaults.php';
        $legal = setting('legal', true);
        $new = legal_defaults();
        $old = legal_old_placeholders();
        $changed = false;
        foreach (['impressum' => 0, 'datenschutz' => 1] as $k => $i) {
            $row = json_arr((string)(settings_rows()['legal']['data'] ?? ''));
            $stored = trim((string)($row[$k] ?? ''));
            if ($stored === '' || $stored === $old[$i]) {
                $legal[$k] = $new[$k];
                $changed = true;
            }
        }
        if ($changed) {
            save_setting('legal', $legal, 'migration');
        }
        $applied[] = 'legal_v2';
    }

    // Reparatur: LinkedIn-Link aus den alten Kontaktdaten als Social-Profil übernehmen (falls noch keins existiert)
    if (!in_array('social_v2', $applied, true)) {
        $have = $pdo->query("SELECT 1 FROM ar_items WHERE coll = 'social' LIMIT 1")->fetchColumn();
        $row = json_arr((string)(settings_rows()['contact']['data'] ?? ''));
        $li = trim((string)($row['linkedin'] ?? ''));
        if (!$have && $li !== '') {
            save_item('social', null, ['label' => 'LinkedIn', 'url' => $li, 'published' => true], 'migration');
        }
        $applied[] = 'social_v2';
    }

    // Sicherstellen, dass die Datenschutzerklärung die Besuchszählung beschreibt (falls noch nicht vorhanden)
    if (!in_array('privacy_stats_v3', $applied, true)) {
        $legal = setting('legal', true);
        $patched = privacy_stats_patch((string)$legal['datenschutz']);
        if ($patched !== null) {
            $legal['datenschutz'] = $patched;
            save_setting('legal', $legal, 'migration');
        }
        $applied[] = 'privacy_stats_v3';
    }

    // Datenschutz: Ereigniszähler, Crawler, 404
    if (!in_array('privacy_stats_v4', $applied, true)) {
        $legal = setting('legal', true);
        $pairs = privacy_stats_v4_pairs();
        $ch = false;
        foreach (['datenschutz' => 'de', 'datenschutz_en' => 'en'] as $key => $lng) {
            $txt = (string)($legal[$key] ?? '');
            $new = $txt;
            foreach ($pairs[$lng] as [$o, $n]) {
                if (!str_contains($new, 'Verknüpfungen angeklickt') && !str_contains($new, 'certain links are clicked')) {
                    $new = str_replace($o, $n, $new);
                }
            }
            if ($new !== $txt) {
                $legal[$key] = $new;
                $ch = true;
            }
        }
        if ($ch) {
            save_setting('legal', $legal, 'migration');
        }
        $applied[] = 'privacy_stats_v4';
    }

    // Datenschutz: Hinweis auf die Unterscheidung echter Besuche (Interaktion im Browser)
    if (!in_array('privacy_stats_v5', $applied, true)) {
        $legal = setting('legal', true);
        $pairs = privacy_stats_v5_pairs();
        $ch = false;
        foreach (['datenschutz' => 'de', 'datenschutz_en' => 'en'] as $key => $lng) {
            $txt = (string)($legal[$key] ?? '');
            $pr = $pairs[$lng];
            if ($txt === '' || str_contains($txt, $pr['marker'])) {
                continue;
            }
            foreach ($pr['anchors'] as $anchor) {
                if (str_contains($txt, $anchor)) {
                    $legal[$key] = str_replace($anchor, $pr['text'] . $anchor, $txt);
                    $ch = true;
                    break;
                }
            }
        }
        if ($ch) {
            save_setting('legal', $legal, 'migration');
        }
        $applied[] = 'privacy_stats_v5';
    }

    // Reihenfolge: „Über mich“ vor „Lebenslauf“ (Navigation)
    if (!in_array('order_v1', $applied, true)) {
        $nav = [];
        foreach (q("SELECT id, data, sort FROM ar_items WHERE coll = 'nav' AND deleted_at IS NULL")->fetchAll() as $r) {
            $d = json_arr($r['data']) ?? [];
            $nav[(string)($d['anchor'] ?? '')] = $r;
        }
        if (isset($nav['lebenslauf'], $nav['ueber']) && (int)$nav['lebenslauf']['sort'] < (int)$nav['ueber']['sort']) {
            q('UPDATE ar_items SET sort = ? WHERE id = ?', [(int)$nav['ueber']['sort'], (int)$nav['lebenslauf']['id']]);
            q('UPDATE ar_items SET sort = ? WHERE id = ?', [(int)$nav['lebenslauf']['sort'], (int)$nav['ueber']['id']]);
        }
        $applied[] = 'order_v1';
    }

    // Schnittplatz ohne Datumsmaßstab: lange Balken früherer Fassungen werden zu „Lang“, kurze bleiben „Normal“
    if (!in_array('schnitt_v1', $applied, true)) {
        foreach (q("SELECT id, data, draft FROM ar_items WHERE coll = 'clips'")->fetchAll() as $r) {
            foreach (['data', 'draft'] as $col) {
                $d = json_arr($r[$col] ?? null);
                if ($d === null || isset($d['tl_len'])) {
                    continue;
                }
                $long = !empty($d['tl_end']) || (float)str_replace(',', '.', (string)($d['tl_w'] ?? 0)) >= 8;
                $d['tl_len'] = $long ? 'long' : 'normal';
                q('UPDATE ar_items SET ' . $col . ' = ? WHERE id = ?', [json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int)$r['id']]);
            }
        }
        $applied[] = 'schnitt_v1';
    }

    // Laufband entfernt: die nicht mehr verwendeten Wörter werden einmalig gelöscht (Sicherungen enthalten sie weiterhin)
    if (!in_array('laufband_v1', $applied, true)) {
        q("DELETE FROM ar_items WHERE coll = 'marquee'");
        $applied[] = 'laufband_v1';
    }

    // Kategorien statt Spuren: jede Referenz bekommt die Kategorie (Spur) passend zu ihrem früheren Medium; Listentitel „Alle Beiträge“
    if (!in_array('kategorien_v1', $applied, true)) {
        $tr = q("SELECT data FROM ar_items WHERE coll = 'tracks' AND deleted_at IS NULL ORDER BY sort ASC, id ASC")->fetchAll();
        $tracks = array_values(array_filter(array_map(fn($r) => json_arr($r['data']) ?? [], $tr), fn($t) => !empty($t['code'])));
        if ($tracks) {
            $codes = array_column($tracks, 'code');
            foreach (q("SELECT id, data, draft FROM ar_items WHERE coll = 'clips'")->fetchAll() as $r) {
                foreach (['data', 'draft'] as $col) {
                    $d = json_arr($r[$col] ?? null);
                    if ($d === null || in_array((string)($d['tl_track'] ?? ''), $codes, true)) {
                        continue;
                    }
                    $hit = null;
                    foreach ($tracks as $t) {
                        if (($t['icon'] ?? '') === ($d['medium'] ?? 'text')) {
                            $hit = $t['code'];
                            break;
                        }
                    }
                    $d['tl_track'] = $hit ?? $tracks[0]['code'];
                    q('UPDATE ar_items SET ' . $col . ' = ? WHERE id = ?', [json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int)$r['id']]);
                }
            }
        }
        foreach (q("SELECT grp, data, draft FROM ar_settings WHERE grp = 'sections'")->fetchAll() as $r) {
            foreach (['data', 'draft'] as $col) {
                $d = json_arr($r[$col] ?? null);
                if ($d === null || ($d['show_all'] ?? '') !== 'Alle Clips') {
                    continue;
                }
                $d['show_all'] = 'Alle Beiträge';
                if (($d['show_all_en'] ?? '') === 'All clips') {
                    $d['show_all_en'] = 'All posts';
                }
                q('UPDATE ar_settings SET ' . $col . ' = ? WHERE grp = ?', [json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'sections']);
            }
        }
        $applied[] = 'kategorien_v1';
    }

    // Abschnitte: veralteten Hinweis zum Schnittplatz auf dem Handy (Pfeile gibt es nicht mehr) aktualisieren
    if (!in_array('abschnitte_v1', $applied, true)) {
        foreach (q("SELECT data, draft FROM ar_settings WHERE grp = 'timeline'")->fetchAll() as $r) {
            foreach (['data', 'draft'] as $col) {
                $d = json_arr($r[$col] ?? null);
                if ($d === null || ($d['hint_mobile'] ?? '') !== 'Pfeile nutzen oder Clip antippen') {
                    continue;
                }
                $d['hint_mobile'] = 'Clip antippen: springt zum Beitrag';
                if (($d['hint_mobile_en'] ?? '') !== '') {
                    $d['hint_mobile_en'] = 'Tap a clip to jump to the post';
                }
                q('UPDATE ar_settings SET ' . $col . ' = ? WHERE grp = ?', [json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'timeline']);
            }
        }
        $applied[] = 'abschnitte_v1';
    }

    // Zusätzliche Zugänge aus config.php ('extra_users'): werden einmal angelegt; spätere Entfernung im Admin bleibt bestehen
    foreach ((array)cfg('extra_users', []) as $u) {
        $em = strtolower(trim((string)($u['email'] ?? '')));
        $mark = 'user:' . $em;
        if ($em === '' || !filter_var($em, FILTER_VALIDATE_EMAIL) || in_array($mark, $applied, true)) {
            continue;
        }
        $exists = $pdo->prepare('SELECT 1 FROM ar_users WHERE email = ?');
        $exists->execute([$em]);
        if (!$exists->fetchColumn()) {
            $pdo->prepare('INSERT INTO ar_users (email, name, role, created_at) VALUES (?,?,?,?)')
                ->execute([$em, mb_substr((string)($u['name'] ?? ''), 0, 120), 'editor', time()]);
        }
        $applied[] = $mark;
    }
    // Rolle „Inhaber“ für Zugänge aus config.php ('role' => 'owner'), einmalig
    foreach ((array)cfg('extra_users', []) as $u) {
        $em = strtolower(trim((string)($u['email'] ?? '')));
        $mark = 'role:' . $em;
        if ($em !== '' && ($u['role'] ?? '') === 'owner' && !in_array($mark, $applied, true)) {
            $pdo->prepare("UPDATE ar_users SET role = 'owner' WHERE email = ?")->execute([$em]);
            $applied[] = $mark;
        }
    }

    // Stationen und Lebenslauf sind eine Liste: Logo, Redaktion und Link der alten „Sender & Redaktionen“ wandern an passende Lebenslauf-Einträge
    // (gleiche Organisation); ohne passenden Eintrag entsteht ein neuer. Die alten Datensätze bleiben unangetastet in der Tabelle.
    if (!in_array('cv_stations_v1', $applied, true)) {
        try {
            $st = $pdo->query("SELECT data FROM ar_items WHERE coll = 'stations' AND deleted_at IS NULL ORDER BY sort ASC, id ASC")->fetchAll();
            if ($st) {
                $cvRows = $pdo->query("SELECT id, data, draft FROM ar_items WHERE coll = 'cv' AND deleted_at IS NULL")->fetchAll();
                $maxSort = (int)$pdo->query("SELECT COALESCE(MAX(sort), 0) FROM ar_items WHERE coll = 'cv'")->fetchColumn();
                $fill = function (array $d, array $src): array {
                    foreach (['logo', 'desk', 'url'] as $k) {
                        if (trim((string)($d[$k] ?? '')) === '' && trim((string)($src[$k] ?? '')) !== '') {
                            $d[$k] = (string)$src[$k];
                        }
                    }
                    return $d;
                };
                foreach ($st as $row) {
                    $sd = json_decode((string)$row['data'], true) ?: [];
                    $name = trim((string)($sd['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $src = ['logo' => $sd['logo'] ?? '', 'desk' => $sd['desk'] ?? '', 'url' => $sd['url'] ?? ''];
                    $needle = mb_strtolower($name);
                    $hit = false;
                    foreach ($cvRows as $cr) {
                        $cd = json_decode((string)$cr['data'], true) ?: [];
                        $org = mb_strtolower(trim((string)($cd['org'] ?? '')));
                        if ($org === '' || !(str_contains($org, $needle) || str_contains($needle, $org))) {
                            continue;
                        }
                        $hit = true;
                        $upd = $pdo->prepare('UPDATE ar_items SET data = ?, draft = ? WHERE id = ?');
                        $dr = $cr['draft'] !== null ? json_decode((string)$cr['draft'], true) : null;
                        $upd->execute([json_encode($fill($cd, $src), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            is_array($dr) ? json_encode($fill($dr, $src), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null, $cr['id']]);
                    }
                    if (!$hit) {
                        $nd = ['org' => $name, 'logo' => (string)$src['logo'], 'role' => '', 'from' => '', 'to' => '', 'ongoing' => false,
                            'when_label' => (string)($sd['period'] ?? ''), 'desk' => (string)$src['desk'], 'url' => (string)$src['url']];
                        $pdo->prepare('INSERT INTO ar_items (coll, data, sort, created_at, updated_at, updated_by) VALUES (?,?,?,?,?,?)')
                            ->execute(['cv', json_encode($nd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ++$maxSort, time(), time(), 'migration']);
                    }
                }
            }
            $applied[] = 'cv_stations_v1';
        } catch (Throwable $e) {
            // Tabelle noch nicht vorhanden: beim nächsten Aufruf erneut
        }
    }

    // Überschriften „Crossmedial“ und „Sprachen“ liegen jetzt unter „Abschnitte“: vorhandene Werte (auch Englisch) übernehmen, nichts überschreiben
    if (!in_array('about_labels_v1', $applied, true)) {
        try {
            $ab = $pdo->query("SELECT data, draft FROM ar_settings WHERE grp = 'about'")->fetch();
            if ($ab) {
                $ad = json_decode((string)$ab['data'], true) ?: [];
                $sr = $pdo->query("SELECT data, draft FROM ar_settings WHERE grp = 'sections'")->fetch();
                $sd = $sr ? (json_decode((string)$sr['data'], true) ?: []) : [];
                $sdr = ($sr && $sr['draft'] !== null) ? (json_decode((string)$sr['draft'], true) ?: null) : null;
                $fill = function (array $to) use ($ad): array {
                    foreach (['cross_label', 'lang_label', 'cross_label_en', 'lang_label_en'] as $k) {
                        if (trim((string)($ad[$k] ?? '')) !== '' && trim((string)($to[$k] ?? '')) === '') {
                            $to[$k] = (string)$ad[$k];
                        }
                    }
                    return $to;
                };
                $enc = fn($x) => json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $nd = $fill($sd);
                if ($nd !== $sd || ($sdr !== null && $fill($sdr) !== $sdr)) {
                    if ($sr) {
                        $pdo->prepare("UPDATE ar_settings SET data = ?, draft = ? WHERE grp = 'sections'")->execute([$enc($nd), $sdr !== null ? $enc($fill($sdr)) : null]);
                    } else {
                        $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES ('sections', ?, ?, 'migration')")->execute([$enc($nd), time()]);
                    }
                }
            }
            $applied[] = 'about_labels_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // „Abschnitte“ (eine Gruppe für alle Abschnitte) ist auf vier Gruppen (Abschnittstexte je Menüpunkt) verteilt:
    // vorhandene Werte (auch Englisch und Entwürfe) werden übernommen, die alte Zeile bleibt unangetastet.
    if (!in_array('texts_split_v1', $applied, true)) {
        try {
            require_once __DIR__ . '/schema.php';
            $old = $pdo->query("SELECT data, draft FROM ar_settings WHERE grp = 'sections'")->fetch();
            if ($old) {
                $dat = json_decode((string)$old['data'], true) ?: [];
                $dra = $old['draft'] !== null ? (json_decode((string)$old['draft'], true) ?: null) : null;
                $partsD = split_legacy_sections($dat);
                $partsR = $dra !== null ? split_legacy_sections($dra) : [];
                $enc = fn($x) => json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                foreach (array_keys(texts_groups()) as $tg) {
                    $has = $pdo->prepare('SELECT 1 FROM ar_settings WHERE grp = ?');
                    $has->execute([$tg]);
                    if ($has->fetchColumn()) {
                        continue;
                    }
                    $pdo->prepare('INSERT INTO ar_settings (grp, data, draft, updated_at, updated_by) VALUES (?,?,?,?,?)')
                        ->execute([$tg, $enc($partsD[$tg] ?? []), $dra !== null && isset($partsR[$tg]) ? $enc($partsR[$tg]) : null, time(), 'migration']);
                }
            }
            $applied[] = 'texts_split_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Akzentfarbe und REC-Rot standen früher unter „Allgemein & Design“: Abweichungen vom Standard werden als „Eigene Farben“ übernommen
    if (!in_array('colors_v1', $applied, true)) {
        try {
            $has = $pdo->query("SELECT 1 FROM ar_settings WHERE grp = 'colors'")->fetchColumn();
            if (!$has) {
                $row = $pdo->query("SELECT data FROM ar_settings WHERE grp = 'site'")->fetchColumn();
                $sd = $row !== false ? (json_decode((string)$row, true) ?: []) : [];
                $acc = strtoupper(trim((string)($sd['accent'] ?? '')));
                $rec = strtoupper(trim((string)($sd['rec'] ?? '')));
                $custom = ($acc !== '' && $acc !== '#0E5C62' && preg_match('~^#[0-9A-F]{6}$~', $acc)) || ($rec !== '' && $rec !== '#C42F24' && preg_match('~^#[0-9A-F]{6}$~', $rec));
                if ($custom) {
                    $cd = ['palette' => 'custom', 'c_accent' => preg_match('~^#[0-9A-F]{6}$~', $acc) ? $acc : '#0E5C62', 'c_rec' => preg_match('~^#[0-9A-F]{6}$~', $rec) ? $rec : '#C42F24'];
                    $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES ('colors', ?, ?, 'migration')")
                        ->execute([json_encode($cd), time()]);
                }
            }
            $applied[] = 'colors_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Schalter „Abschnitt zeigen“ (früher in den Abschnittstexten) liegen jetzt unter „Aufbau der Seite“: vorhandene Werte übernehmen
    if (!in_array('layout_v1', $applied, true)) {
        try {
            require_once __DIR__ . '/schema.php';
            $has = $pdo->query("SELECT 1 FROM ar_settings WHERE grp = 'layout'")->fetchColumn();
            if (!$has) {
                $keys = ['on_questions', 'on_show', 'on_podcast', 'on_about', 'on_cv', 'on_off', 'on_contact'];
                $data = [];
                foreach (['sections', 'texts_start', 'texts_arbeiten', 'texts_ueber', 'texts_kontakt'] as $g) {
                    $r = $pdo->prepare('SELECT data FROM ar_settings WHERE grp = ?');
                    $r->execute([$g]);
                    $row = $r->fetchColumn();
                    $d = $row !== false ? (json_decode((string)$row, true) ?: []) : [];
                    foreach ($keys as $k) {
                        if (array_key_exists($k, $d)) {
                            $data[$k] = !empty($d[$k]);
                        }
                    }
                }
                if ($data) {
                    $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES ('layout', ?, ?, 'migration')")
                        ->execute([json_encode($data), time()]);
                }
            }
            $applied[] = 'layout_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Englische Texte ohne deutschen Text (Überschriftenteile, die auf Deutsch längst geleert sind) entfernen
    if (!in_array('en_orphans_v1', $applied, true)) {
        try {
            require_once __DIR__ . '/schema.php';
            $s = schema();
            $strip = function (array $fields, array $d): array {
                $eff = array_merge(field_defaults($fields), $d);
                $n = 0;
                foreach ($fields as $f) {
                    if ($f['type'] === 'section' || !field_translatable($f)) {
                        continue;
                    }
                    $k = $f['key'] . '_en';
                    if (trim((string)($eff[$f['key']] ?? '')) === '' && trim((string)($d[$k] ?? '')) !== '') {
                        $d[$k] = '';
                        $n++;
                    }
                }
                return [$d, $n];
            };
            foreach ($pdo->query('SELECT id, coll, data, draft FROM ar_items')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $def = $s['collections'][$r['coll']] ?? null;
                if (!$def) {
                    continue;
                }
                foreach (['data', 'draft'] as $col) {
                    $d = json_decode((string)($r[$col] ?? ''), true);
                    if (!is_array($d)) {
                        continue;
                    }
                    [$d, $n] = $strip($def['fields'], $d);
                    if ($n) {
                        $pdo->prepare("UPDATE ar_items SET $col = ? WHERE id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), (int)$r['id']]);
                    }
                }
            }
            foreach ($pdo->query('SELECT grp, data, draft FROM ar_settings')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $def = $s['groups'][$r['grp']] ?? null;
                if (!$def) {
                    continue;
                }
                foreach (['data', 'draft'] as $col) {
                    $d = json_decode((string)($r[$col] ?? ''), true);
                    if (!is_array($d)) {
                        continue;
                    }
                    [$d, $n] = $strip($def['fields'], $d);
                    if ($n) {
                        $pdo->prepare("UPDATE ar_settings SET $col = ? WHERE grp = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $r['grp']]);
                    }
                }
            }
            $applied[] = 'en_orphans_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Überschriften bestanden aus zwei Teilen (zweiter kursiv): jetzt ein Feld, vorhandene Werte werden zusammengeführt
    if (!in_array('headings_v1', $applied, true)) {
        try {
            $pairs = [
                'texts_arbeiten' => [['show_h1', 'show_h2', 'Show', 'reel', '', ''], ['pod_h1', 'pod_h2', 'Hör', 'mal rein.', ' ', '']],
                'texts_ueber' => [['cv_h1', 'cv_h2', 'Lebens', 'lauf', '', '']],
                'contact' => [['h1', 'h2', 'Schreib', 'mir', ' ', '.']],
            ];
            foreach ($pairs as $grp => $list) {
                $st = $pdo->prepare('SELECT data, draft FROM ar_settings WHERE grp = ?');
                $st->execute([$grp]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    continue;
                }
                foreach (['data', 'draft'] as $col) {
                    $d = json_decode((string)($row[$col] ?? ''), true);
                    if (!is_array($d)) {
                        continue;
                    }
                    $ch = false;
                    foreach ($list as [$k1, $k2, $def1, $def2, $join, $suffix]) {
                        if (!array_key_exists($k1, $d) && !array_key_exists($k2, $d)) {
                            continue;
                        }
                        // frische Installation: die Überschrift ist schon einteilig (neuer Standardtext), kein zweiter Teil gespeichert
                        if (!array_key_exists($k2, $d) && in_array((string)($d[$k1] ?? ''), ['Showreel', 'Ausgewählte Arbeiten', 'Hör mal rein.', 'Lebenslauf', 'Schreib mir.'], true)) {
                            continue;
                        }
                        $a = trim((string)($d[$k1] ?? $def1));
                        $b = trim((string)($d[$k2] ?? $def2));
                        $d[$k1] = $b === '' ? $a : trim($a . $join . $b) . (str_ends_with($b, $suffix) ? '' : $suffix);
                        $en1 = trim((string)($d[$k1 . '_en'] ?? ''));
                        $en2 = trim((string)($d[$k2 . '_en'] ?? ''));
                        if ($b !== '') {
                            $d[$k1 . '_en'] = ($en1 !== '' && $en2 !== '') ? trim($en1 . $join . $en2) . (str_ends_with($en2, $suffix) ? '' : $suffix) : '';
                        }
                        unset($d[$k2], $d[$k2 . '_en'], $d[$k2 . '_en_src']);
                        unset($d[$k1 . '_en_src']);
                        $ch = true;
                    }
                    if ($ch) {
                        $pdo->prepare("UPDATE ar_settings SET $col = ? WHERE grp = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $grp]);
                    }
                }
            }
            $applied[] = 'headings_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Stand des deutschen Textes zu jeder vorhandenen Übersetzung merken, damit spätere Änderungen auffallen
    if (!in_array('en_src_v1', $applied, true) && in_array('en_orphans_v1', $applied, true)) {
        try {
            require_once __DIR__ . '/schema.php';
            $s = schema();
            $mark = function (array $fields, array $d): array {
                $eff = array_merge(field_defaults($fields), $d);
                $n = 0;
                foreach ($fields as $f) {
                    if ($f['type'] === 'section' || !field_translatable($f)) {
                        continue;
                    }
                    $k = $f['key'];
                    if (trim((string)($d[$k . '_en'] ?? '')) !== '' && trim((string)($d[$k . '_en_src'] ?? '')) === '') {
                        $d[$k . '_en_src'] = tr_src((string)($eff[$k] ?? ''));
                        $n++;
                    }
                }
                return [$d, $n];
            };
            foreach ($pdo->query('SELECT id, coll, data, draft FROM ar_items')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $def = $s['collections'][$r['coll']] ?? null;
                foreach ($def ? ['data', 'draft'] : [] as $col) {
                    $d = json_decode((string)($r[$col] ?? ''), true);
                    if (!is_array($d)) {
                        continue;
                    }
                    [$d, $n] = $mark($def['fields'], $d);
                    if ($n) {
                        $pdo->prepare("UPDATE ar_items SET $col = ? WHERE id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), (int)$r['id']]);
                    }
                }
            }
            foreach ($pdo->query('SELECT grp, data, draft FROM ar_settings')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $def = $s['groups'][$r['grp']] ?? null;
                foreach ($def ? ['data', 'draft'] : [] as $col) {
                    $d = json_decode((string)($r[$col] ?? ''), true);
                    if (!is_array($d)) {
                        continue;
                    }
                    [$d, $n] = $mark($def['fields'], $d);
                    if ($n) {
                        $pdo->prepare("UPDATE ar_settings SET $col = ? WHERE grp = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $r['grp']]);
                    }
                }
            }
            $applied[] = 'en_src_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Podcast ist Unterabschnitt von Arbeiten: Schalter übernehmen, aus der Abschnittsreihenfolge entfernen
    if (!in_array('podcast_sub_v1', $applied, true)) {
        try {
            $st = $pdo->prepare("SELECT data, draft FROM ar_settings WHERE grp = 'layout'");
            $st->execute();
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                foreach (['data', 'draft'] as $col) {
                    $d = json_decode((string)($row[$col] ?? ''), true);
                    if (!is_array($d)) {
                        continue;
                    }
                    if (array_key_exists('on_podcast', $d) && !array_key_exists('s_podcast', $d)) {
                        $d['s_podcast'] = $d['on_podcast'];
                    }
                    unset($d['on_podcast']);
                    if (isset($d['order'])) {
                        $d['order'] = implode(',', array_values(array_filter(explode(',', (string)$d['order']), fn($x) => trim($x) !== 'podcast')));
                    }
                    $pdo->prepare("UPDATE ar_settings SET $col = ? WHERE grp = 'layout'")->execute([json_encode($d, JSON_UNESCAPED_UNICODE)]);
                }
            }
            $applied[] = 'podcast_sub_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Spuren wählen einen Palettenton (aus der vorhandenen Balkenfarbe abgeleitet)
    if (!in_array('tracks_tone_v1', $applied, true)) {
        try {
            require_once __DIR__ . '/colors.php';
            foreach ($pdo->query("SELECT id, data, draft FROM ar_items WHERE coll = 'tracks'")->fetchAll(PDO::FETCH_ASSOC) as $r) {
                foreach (['data', 'draft'] as $col) {
                    $d = json_decode((string)($r[$col] ?? ''), true);
                    if (!is_array($d) || isset($d['tone'])) {
                        continue;
                    }
                    $d['tone'] = track_tone_from_hex((string)($d['bg'] ?? '#0B3F44'));
                    $pdo->prepare("UPDATE ar_items SET $col = ? WHERE id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), (int)$r['id']]);
                }
            }
            $applied[] = 'tracks_tone_v1';
        } catch (Throwable $e) {
            // beim nächsten Aufruf erneut
        }
    }

    // Redaktionen zentral (Logoleiste, Referenzen, Stationen) und neue Bilder für Startbereich und Kontakt
    if (!in_array('redaktionen_v1', $applied, true)) {
        try {
            outlets_migrate($pdo);
            photos_migrate($pdo);
            $applied[] = 'redaktionen_v1';
        } catch (Throwable $e) {
            // Tabelle noch nicht vorhanden: beim nächsten Aufruf erneut
        }
    }

    // Slider „Ausgewählte Arbeiten“ und Liste „Zuletzt veröffentlicht“ (Design nach Entwurf)
    if (!in_array('slider_v1', $applied, true)) {
        try {
            slider_migrate($pdo);
            $applied[] = 'slider_v1';
        } catch (Throwable $e) {
            // Tabelle noch nicht vorhanden: beim nächsten Aufruf erneut
        }
    }

    // Sitemap mit echtem lastmod und Bildern: robots.txt/sitemap.xml/llms.txt werden nach dem Update neu geschrieben
    if (!in_array('seo_files_v1', $applied, true)) {
        $applied[] = 'seo_files_v1';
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


/** JSON-Spalten (data, draft) einer Zeile bearbeiten. */
function migrate_json_cols(PDO $pdo, string $table, string $idCol, $idVal, callable $fn): void
{
    // Beim ersten Anlegen gibt es die Spalte „draft“ noch nicht (kommt später per Migration)
    $withDraft = true;
    try {
        $r = $pdo->prepare("SELECT data, draft FROM $table WHERE $idCol = ?");
        $r->execute([$idVal]);
    } catch (Throwable $e) {
        $withDraft = false;
        $r = $pdo->prepare("SELECT data FROM $table WHERE $idCol = ?");
        $r->execute([$idVal]);
    }
    $row = $r->fetch();
    if (!$row) {
        return;
    }
    $new = [];
    foreach ($withDraft ? ['data', 'draft'] : ['data'] as $col) {
        $d = $row[$col] !== null ? json_decode((string)$row[$col], true) : null;
        $new[$col] = is_array($d) ? json_encode($fn($d), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $row[$col];
    }
    if ($withDraft) {
        $pdo->prepare("UPDATE $table SET data = ?, draft = ? WHERE $idCol = ?")->execute([$new['data'], $new['draft'], $idVal]);
    } else {
        $pdo->prepare("UPDATE $table SET data = ? WHERE $idCol = ?")->execute([$new['data'], $idVal]);
    }
}

/**
 * Aus Stationen (Name, Logo) und Referenzen (Redaktions-Text) wird die zentrale Liste „Redaktionen“.
 * Gleiche Logos und gleiche Namen werden zusammengeführt; die Reihenfolge entspricht der bisherigen Logoleiste (neueste zuerst).
 * Läuft nur, wenn es noch keine Redaktionen gibt; auch beim ersten Anlegen der Startinhalte genutzt.
 */
function outlets_migrate(PDO $pdo): void
{
    if ((int)$pdo->query("SELECT COUNT(*) FROM ar_items WHERE coll = 'outlets'")->fetchColumn() > 0) {
        return;
    }
    $cv = [];
    foreach ($pdo->query("SELECT id, data FROM ar_items WHERE coll = 'cv' AND deleted_at IS NULL ORDER BY sort ASC, id ASC")->fetchAll() as $r) {
        $d = json_decode((string)$r['data'], true) ?: [];
        if (trim((string)($d['outlet'] ?? '')) !== '') {
            continue;
        }
        $cv[] = ['id' => (int)$r['id'], 'org' => trim((string)($d['org'] ?? '')), 'logo' => trim((string)($d['logo'] ?? '')), 'from' => (string)($d['from'] ?? '')];
    }
    $clips = [];
    foreach ($pdo->query("SELECT id, data FROM ar_items WHERE coll = 'clips' AND deleted_at IS NULL ORDER BY sort ASC, id ASC")->fetchAll() as $r) {
        $d = json_decode((string)$r['data'], true) ?: [];
        $o = trim((string)($d['outlet'] ?? ''));
        if ($o !== '' && !ctype_digit($o)) {
            $clips[] = ['id' => (int)$r['id'], 'name' => $o];
        }
    }
    if (!$cv && !$clips) {
        return;
    }
    $byFrom = $cv;
    usort($byFrom, fn($a, $b) => strcmp($b['from'], $a['from']));
    $outlets = [];   // schlüssel => ['name', 'logo']
    $byLogo = [];
    foreach ($byFrom as $c) {
        if ($c['logo'] === '') {
            continue;
        }
        if (!isset($byLogo[$c['logo']])) {
            $byLogo[$c['logo']] = 'l:' . $c['logo'];
            $outlets['l:' . $c['logo']] = ['name' => $c['org'], 'logo' => $c['logo']];
        } elseif ($c['org'] !== '' && ($outlets['l:' . $c['logo']]['name'] === '' || mb_strlen($c['org']) < mb_strlen($outlets['l:' . $c['logo']]['name']))) {
            $outlets['l:' . $c['logo']]['name'] = $c['org'];
        }
    }
    $byName = [];
    foreach ($outlets as $k => $o) {
        $byName[mb_strtolower($o['name'])] = $k;
    }
    $keyFor = function (string $name) use (&$outlets, &$byName): string {
        $n = mb_strtolower($name);
        if (!isset($byName[$n])) {
            $byName[$n] = 'n:' . $n;
            $outlets['n:' . $n] = ['name' => $name, 'logo' => ''];
        }
        return $byName[$n];
    };
    foreach ($byFrom as $c) {
        if ($c['logo'] === '' && $c['org'] !== '') {
            $keyFor($c['org']);
        }
    }
    foreach ($clips as $c) {
        $keyFor($c['name']);
    }
    $ids = [];
    $ins = $pdo->prepare('INSERT INTO ar_items (coll, data, sort, created_at, updated_at, updated_by) VALUES (?,?,?,?,?,?)');
    $i = 0;
    foreach ($outlets as $k => $o) {
        if (trim($o['name']) === '') {
            continue;
        }
        $ins->execute(['outlets', json_encode(['name' => $o['name'], 'logo' => $o['logo'], 'published' => true], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ++$i, time(), time(), 'migration']);
        $ids[$k] = (int)$pdo->lastInsertId();
    }
    foreach ($cv as $c) {
        $k = $c['logo'] !== '' ? $byLogo[$c['logo']] : ($c['org'] !== '' ? $byName[mb_strtolower($c['org'])] : '');
        $oid = $ids[$k] ?? 0;
        migrate_json_cols($pdo, 'ar_items', 'id', $c['id'], function (array $d) use ($oid): array {
            unset($d['logo']);
            $d['outlet'] = $oid ? (string)$oid : '';
            return $d;
        });
    }
    foreach ($clips as $c) {
        $oid = $ids[$byName[mb_strtolower($c['name'])] ?? ''] ?? 0;
        migrate_json_cols($pdo, 'ar_items', 'id', $c['id'], function (array $d) use ($oid): array {
            $d['outlet'] = $oid ? (string)$oid : '';
            return $d;
        });
    }
    // Logoleiste unter dem Startbild: bisher sichtbare Logos der Stationen
    $show = true;
    $lay = $pdo->query("SELECT data FROM ar_settings WHERE grp = 'layout'")->fetchColumn();
    if ($lay) {
        $ld = json_decode((string)$lay, true) ?: [];
        $show = !array_key_exists('s_logos', $ld) || !empty($ld['s_logos']);
    }
    $withLogo = [];
    foreach ($outlets as $k => $o) {
        if ($o['logo'] !== '' && isset($ids[$k])) {
            $withLogo[] = (string)$ids[$k];
        }
    }
    $set = function (array $d) use ($show, $withLogo): array {
        $d['logo_bar'] = $show;
        $d['logo_outlets'] = implode(',', $withLogo);
        return $d;
    };
    if ($pdo->query("SELECT 1 FROM ar_settings WHERE grp = 'hero'")->fetchColumn()) {
        migrate_json_cols($pdo, 'ar_settings', 'grp', 'hero', $set);
    } else {
        $pdo->prepare("INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES ('hero', ?, ?, 'migration')")->execute([json_encode($set([]), JSON_UNESCAPED_UNICODE), time()]);
    }
}

/** Neue Bilder: Querformat-Startbild und Kontaktfoto (liegen in seed-assets, werden in die Mediathek kopiert). */
function photos_migrate(PDO $pdo): void
{
    $up = AR_ROOT . '/uploads';
    if (!is_dir($up)) {
        @mkdir($up, 0755, true);
    }
    $files = ['hero-vollbild.webp' => 'hero', 'kontakt-foto.webp' => 'contact'];
    foreach (array_keys($files) as $f) {
        if (!is_file("$up/$f") && is_file(AR_ROOT . '/seed-assets/' . $f)) {
            @copy(AR_ROOT . '/seed-assets/' . $f, "$up/$f");
        }
    }
    $upsert = function (string $grp, callable $fn) use ($pdo): void {
        if ($pdo->query("SELECT 1 FROM ar_settings WHERE grp = " . $pdo->quote($grp))->fetchColumn()) {
            migrate_json_cols($pdo, 'ar_settings', 'grp', $grp, $fn);
        } else {
            $pdo->prepare('INSERT INTO ar_settings (grp, data, updated_at, updated_by) VALUES (?,?,?,?)')
                ->execute([$grp, json_encode($fn([]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), time(), 'migration']);
        }
    };
    if (is_file("$up/hero-vollbild.webp")) {
        $upsert('hero', function (array $d): array {
            $d['photo'] = 'hero-vollbild.webp';
            $d['photo_focus'] = '74,30';
            $d['photo_alt'] = 'Antonia Rüller vor einer grünen Wand';
            unset($d['photo_alt_en']);
            return $d;
        });
    }
    if (is_file("$up/kontakt-foto.webp")) {
        $upsert('contact', function (array $d): array {
            $d['photo'] = 'kontakt-foto.webp';
            $d['photo_focus'] = '50,22';
            $d['photo_alt'] = 'Antonia Rüller, das Kinn auf die Hand gestützt';
            if (trim((string)($d['photo_credit'] ?? '')) === '') {
                $d['photo_credit'] = 'Foto: Andrea Kiesendahl';
            }
            return $d;
        });
    }
}

/**
 * Design nach Entwurf: Slider „Ausgewählte Arbeiten“ zeigt die mit dem Stern markierten Beiträge (zunächst das Featured und die neuesten, insgesamt bis zu vier),
 * die Abschnittstitel heißen neu, der Schnittplatz (Zeitstrahl, Sendeplan) wird ausgeblendet (lässt sich im Aufbau wieder einschalten).
 */
function slider_migrate(PDO $pdo): void
{
    $rows = $pdo->query("SELECT id, data FROM ar_items WHERE coll = 'clips'")->fetchAll();
    $any = false;
    $fl = [];
    $cand = [];
    foreach ($rows as $r) {
        $d = json_decode((string)$r['data'], true);
        if (!is_array($d)) {
            continue;
        }
        if (!empty($d['slider'])) {
            $any = true;
            $fl[(int)$r['id']] = true;
        }
        if (!empty($d['featured'])) {
            $fl[(int)$r['id']] = true;
        }
        if (!empty($d['published'])) {
            $cand[(int)$r['id']] = [!empty($d['featured']), (string)($d['date'] ?? '')];
        }
    }
    if ($any) {
        $pick = $fl;
    } elseif ($cand) {
        $pick = [];
        $rest = [];
        foreach ($cand as $id => [$feat, $date]) {
            if ($feat) {
                $pick[$id] = true;
            } else {
                $rest[$id] = $date;
            }
        }
        arsort($rest);
        foreach (array_slice(array_keys($rest), 0, max(0, 4 - count($pick))) as $id) {
            $pick[$id] = true;
        }
    }
    if (isset($pick)) {
        foreach ($rows as $r) {
            $id = (int)$r['id'];
            migrate_json_cols($pdo, 'ar_items', 'id', $id, function (array $d) use ($pick, $id) {
                $d['featured'] = isset($pick[$id]);
                unset($d['slider']);
                return $d;
            });
        }
    }
    migrate_json_cols($pdo, 'ar_settings', 'grp', 'sections', function (array $d) {
        if (($d['show_h1'] ?? '') === 'Showreel') {
            $d['show_h1'] = 'Ausgewählte Arbeiten';
            if (in_array($d['show_h1_en'] ?? '', ['', 'Showreel'], true)) {
                $d['show_h1_en'] = 'Selected work';
            }
        }
        if (($d['show_all'] ?? '') === 'Alle Beiträge') {
            $d['show_all'] = 'Zuletzt veröffentlicht';
            if (in_array($d['show_all_en'] ?? '', ['', 'All posts'], true)) {
                $d['show_all_en'] = 'Recently published';
            }
        }
        return $d;
    });
    migrate_json_cols($pdo, 'ar_settings', 'grp', 'layout', function (array $d) {
        $d['s_editor'] = false;
        return $d;
    });
}
