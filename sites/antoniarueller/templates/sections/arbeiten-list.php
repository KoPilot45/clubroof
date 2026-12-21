<?php // Liste „Zuletzt veröffentlicht“: alle Beiträge, die nicht im Slider stehen; fünf sichtbar, der Rest per „Mehr laden“. ?>
<?php $step = 5; $nR = count($recent); ?>
<div class="recent">
<h2 class="sec-t"><?= e(tr((string)$sec['show_all'])) ?></h2>
<div class="rlist" id="rlist" data-step="<?= $step ?>">
<?php foreach ($recent as $i => $c): $ext = (string)$c['_href']; $by = trim((string)$c['outlet']);
$inner = '<span class="d">' . e((string)$c['_date']) . '</span><span class="t">' . e($c['title']) . '</span><span class="o">' . e($by) . '</span>';
$hid = $i >= $step ? ' hidden' : ''; ?>
<?php if ($c['_kind'] === 'gallery'): ?><button type="button" class="rrow" id="clip-<?= (int)$c['_id'] ?>" data-gal="<?= (int)$c['_id'] ?>" data-ev="clip" data-k="<?= (int)$c['_id'] ?>"<?= $hid ?>><?= $inner ?></button>
<?php elseif ($ext !== ''): ?><a class="rrow" id="clip-<?= (int)$c['_id'] ?>" href="<?= e($ext) ?>"<?= $c['_blank'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?> data-ev="clip" data-k="<?= (int)$c['_id'] ?>"<?= $hid ?>><?= $inner ?><?= $c['_blank'] ? '<span class="sr-only"> ' . e('(' . tr('öffnet in neuem Tab') . ')') . '</span>' : '' ?></a>
<?php else: ?><div class="rrow" id="clip-<?= (int)$c['_id'] ?>"<?= $hid ?>><?= $inner ?></div>
<?php endif; ?>
<?php endforeach; ?>
</div>
<?php if ($nR > $step): ?>
<noscript><style>.rrow[hidden]{display:grid!important}.more-wrap{display:none}</style></noscript>
<div class="more-wrap"><button type="button" class="more-btn" id="more" aria-controls="rlist"><?= e(tr((string)$sec['show_more'])) ?> <span id="more-n">(<?= $nR - $step ?>)</span></button></div>
<?php endif; ?>
</div>
