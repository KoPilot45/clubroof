<?php
declare(strict_types=1);

/** Wie viel ist ins Englische übersetzt? */
function translation_progress(): array
{
    $s = schema();
    $total = 0;
    $done = 0;
    $byArea = [];
    $count = function (array $fields, array $vals, string $area) use (&$total, &$done, &$byArea) {
        foreach ($fields as $f) {
            if ($f['type'] === 'section' || !field_translatable($f) || !field_relevant($f, $vals)) {
                continue;
            }
            $de = trim((string)($vals[$f['key']] ?? ''));
            if ($de === '') {
                continue;
            }
            if (!empty($f['tr_opt']) && trim((string)($vals[$f['key'] . '_en'] ?? '')) === '') {
                continue; // freiwillige Übersetzung: leer = deutscher Text, zählt nicht als offen
            }
            $total++;
            if (trim((string)($vals[$f['key'] . '_en'] ?? '')) !== '') {
                $done++;
            } else {
                $byArea[$area] = ($byArea[$area] ?? 0) + 1;
            }
        }
    };
    foreach ($s['collections'] as $coll => $def) {
        foreach (items($coll, false, true) as $it) {
            $count($def['fields'], $it, $def['label']);
        }
    }
    foreach ($s['groups'] as $g => $def) {
        $count($def['fields'], setting($g, true), $def['label']);
    }
    arsort($byArea);
    return ['total' => $total, 'done' => $done, 'missing_by_area' => $byArea];
}

/**
 * Alle übersetzbaren Texte für die Übersetzungstabelle.
 * Zeile: key (c:ID:feld | g:gruppe:feld), area, area_key, item, label, de, en, multi, max, link
 */
/** Felder, die nur bei bestimmter Einstellung gelten (show_if) oder deren Standardtext das Wörterbuch übersetzt, werden nicht abgefragt. */
function field_relevant(array $f, array $vals): bool
{
    if (!empty($f['show_if']) && (string)($vals[$f['show_if'][0]] ?? '') !== (string)$f['show_if'][1]) {
        return false;
    }
    if (!empty($f['show_if2']) && (string)($vals[$f['show_if2'][0]] ?? '') !== (string)$f['show_if2'][1]) {
        return false;
    }
    if (!empty($f['dict']) && trim((string)($vals[$f['key']] ?? '')) === (string)($f['default'] ?? '')) {
        return false;
    }
    return true;
}

function translation_rows(): array
{
    $s = schema();
    $out = [];
    $add = function (array $fields, array $vals, string $kind, string $ref, string $area, string $areaKey, string $item, string $link) use (&$out) {
        foreach ($fields as $f) {
            if ($f['type'] === 'gallery') {
                foreach ((array)($vals[$f['key']] ?? []) as $g) {
                    if (trim((string)($g['cap'] ?? '')) === '') {
                        continue;
                    }
                    $out[] = [
                        'key' => $kind . ':' . $ref . ':gallery.' . $g['f'], 'area' => $area, 'area_key' => $areaKey, 'item' => $item, 'label' => 'Bildunterschrift',
                        'de' => trim((string)$g['cap']), 'en' => (string)($g['cap_en'] ?? ''), 'multi' => false, 'rich' => false, 'max' => 200, 'link' => $link,
                    ];
                }
                continue;
            }
            if ($f['type'] === 'section' || !field_translatable($f) || !field_relevant($f, $vals)) {
                continue;
            }
            $de = trim((string)($vals[$f['key']] ?? ''));
            if ($de === '') {
                continue;
            }
            $enV = (string)($vals[$f['key'] . '_en'] ?? '');
            if (!empty($f['tr_opt']) && trim($enV) === '') {
                continue; // freiwillige Übersetzung: leer = deutscher Text, nicht als offen aufführen
            }
            $srcV = (string)($vals[$f['key'] . '_en_src'] ?? '');
            $out[] = [
                'key' => $kind . ':' . $ref . ':' . $f['key'], 'area' => $area, 'area_key' => $areaKey, 'item' => $item, 'label' => $f['label'],
                'stale' => trim($enV) !== '' && $srcV !== '' && $srcV !== tr_src($de),
                'de' => $de, 'en' => $enV, 'multi' => $f['type'] === 'textarea', 'rich' => !empty($f['rich']), 'max' => (int)($f['max'] ?? 500), 'link' => $link,
            ];
        }
    };
    foreach ($s['groups'] as $g => $def) {
        $add($def['fields'], setting($g, true), 'g', $g, $def['label'], 'g:' . $g, '', a('p=group&g=' . $g));
    }
    foreach ($s['collections'] as $coll => $def) {
        foreach (items($coll, false, true) as $it) {
            $title = trim((string)($it[$def['title']] ?? '')) ?: '(ohne Titel)';
            $add($def['fields'], $it, 'c', (string)$it['_id'], $def['label'], 'c:' . $coll, mb_strimwidth($title, 0, 60, '…'), a('p=edit&c=' . $coll . '&id=' . $it['_id']));
        }
    }
    return $out;
}

/** Englische Texte, deren deutscher Text leer ist (bleiben unsichtbar in den Daten, sollten nicht vorkommen). */
function translation_orphans(): int
{
    $s = schema();
    $n = 0;
    $scan = function (array $fields, array $vals) use (&$n) {
        foreach ($fields as $f) {
            if ($f['type'] === 'section' || !field_translatable($f)) {
                continue;
            }
            if (trim((string)($vals[$f['key']] ?? '')) === '' && trim((string)($vals[$f['key'] . '_en'] ?? '')) !== '') {
                $n++;
            }
        }
    };
    foreach ($s['groups'] as $g => $def) {
        $scan($def['fields'], setting($g, true));
    }
    foreach ($s['collections'] as $coll => $def) {
        foreach (items($coll, false, true) as $it) {
            $scan($def['fields'], $it);
        }
    }
    return $n;
}

/** Übersicht für Übersicht und Prüfungen: offene, veraltete und verwaiste Übersetzungen. */
function translation_report(): array
{
    $rows = translation_rows();
    return [
        'total' => count($rows),
        'open' => count(array_filter($rows, fn($r) => trim($r['en']) === '')),
        'stale' => count(array_filter($rows, fn($r) => !empty($r['stale']))),
        'orphan' => translation_orphans(),
    ];
}

