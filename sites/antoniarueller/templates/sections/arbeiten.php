<?php
// Arbeiten: Featured, Schnittplatz und Beitragsliste in der gewählten Reihenfolge. Aufeinanderfolgende Teile teilen sich einen Abschnitt;
// die Kopfzeile („REC 01 — Showreel“) steht vor dem ersten Teil des Showreels, die id „arbeiten“ am ersten Abschnitt.
$idPlaced = false;
$open = false;
$headDone = false;
foreach ($subOrder['arbeiten'] as $subId):
    if ($subId === 'featured' || $subId === 'podcast') {
        if ($subId === 'featured' ? (!$slider || !$sub['featured']) : (!$episodes || !$sub['podcast'])) {
            continue;
        }
        if ($open) {
            echo "</section>\n";
            $open = false;
        }
        include __DIR__ . '/arbeiten-' . $subId . '.php';
        $idPlaced = true;
        continue;
    }
    if (!$clips || !$sec['on_show'] || !$sub[$subId] || ($subId === 'list' && !$recent)) {
        continue;
    }
    $first = $clips[0];
    if (!$open):
        $open = true;
?>
<section aria-label="<?= e(tr($sec['show_label'])) ?>"<?= $idPlaced ? '' : ' id="arbeiten"' ?><?= $headDone ? ' style="padding-top:80px"' : '' ?>>
<?php
        $idPlaced = true;
    endif;
    if (!$headDone) {
        $headDone = true;
        include __DIR__ . '/arbeiten-head.php';
    }
    include __DIR__ . '/arbeiten-' . $subId . '.php';
endforeach;
if ($open) {
    echo "</section>\n";
}
