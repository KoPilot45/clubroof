<?php // Liste „Zuletzt veröffentlicht“: alle Beiträge, die nicht im Slider stehen; fünf sichtbar, der Rest per „Mehr laden“. ?>
<?php $step = 5; $nR = count($recent); ?>
<div class="recent">
<h2 class="sec-t"><?= e(tr((string)$sec['show_all'])) ?></h2>
<div class="rlist" id="rlist" data-step="<?= $step ?>">
<?php foreach ($recent as $i => $c): $ext = (string)$c['_href']; $by = trim((string)$c['outlet']);
$inner = '<span class="d">' . e((string)$c['_date']) . '</span><span class="t">' . e($c['title']) . '<span class="ic" aria-hidden="true">↗</span></span><span class="o">' . e($by) . '</span>';
$hid = $i >= $step ? ' hidden' : '';
$id = (int)$c['_id'];
$xl = $c['_ext'] !== '' ? '<a class="x" href="' . e($c['_ext']) . '"' . ($c['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '') . ' data-ev="clip" data-k="' . $id . '">' . e(tr($c['_extTxt'])) . ' ↗</a>' : '';
$nt = ' target="_blank" rel="noopener noreferrer"';
$sr = '<span class="sr-only"> ' . e('(' . tr('öffnet in neuem Tab') . ')') . '</span>';
$icl = ['video' => 'Video', 'audio' => 'Audio', 'pdf' => 'PDF', 'gallery' => 'Bilder'][$c['_kind']] ?? '↗';
$ic = '<span class="ic" aria-hidden="true">' . ($icl === '↗' ? '↗' : e(tr($icl)) . ' ↗') . '</span>';
$d = '<span class="d">' . e((string)$c['_date']) . '</span>'; $o = '<span class="o">' . e($by) . '</span>'; $t = e($c['title']); ?>
<?php if ($c['_kind'] === 'link' && $ext !== ''): ?><a class="rrow" id="clip-<?= $id ?>" href="<?= e($ext) ?>"<?= $c['_blank'] ? $nt : '' ?> data-ev="clip" data-k="<?= $id ?>"<?= $hid ?>><?= $inner ?><?= $c['_blank'] ? $sr : '' ?></a>
<?php elseif ($c['_kind'] === 'link'): ?><div class="rrow" id="clip-<?= $id ?>"<?= $hid ?>><?= $inner ?></div>
<?php else: ?><div class="rrow" id="clip-<?= $id ?>"<?= $hid ?>><?= $d ?>
<?php if ($c['_kind'] === 'gallery'): ?><button type="button" class="t" data-gal="<?= $id ?>" data-ev="clip" data-k="<?= $id ?>"><?= $t ?><?= $ic ?></button>
<?php else: ?><a class="t" href="<?= e($ext) ?>"<?= $nt ?> data-ev="clip" data-k="<?= $id ?>"><?= $t ?><?= $ic ?><?= $sr ?></a>
<?php endif; ?><?= $o ?><?= $xl ?></div>
<?php endif; ?>
<?php endforeach; ?>
</div>
<?php if ($nR > $step): ?>
<noscript><style>.rrow[hidden]{display:grid!important}.more-wrap{display:none}</style></noscript>
<div class="more-wrap"><button type="button" class="more-btn" id="more" aria-controls="rlist"><?= e(tr((string)$sec['show_more'])) ?> <span id="more-n">(<?= $nR - $step ?>)</span></button></div>
<?php endif; ?>
</div>
