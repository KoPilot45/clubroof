<div class="muted list-h"><?= e($sec['show_all']) ?></div>
<ol class="clip-list">
<?php foreach ($clips as $n => $c): $ext = $c['_href']; $cat = $c['_cat'] !== '' ? $c['_cat'] : media_label($c['medium']);
$ctaIcon = $c['_hosted'] ? '<svg class="cl-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12h15M13 6l6 6-6 6"/></svg>' : '<svg class="cl-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 16L18 6M9 6h9v9M5 10v9h9"/></svg>';
$ctaHtml = '<span class="cl-cta"><span>' . e(tr($c['_cta'])) . '</span>' . $ctaIcon . '</span>'; ?>
<li class="ar-clip" id="clip-<?= $c['_id'] ?>" data-id="<?= $c['_id'] ?>">
<span class="cl-pin" aria-hidden="true"></span>
<?php if ($c['_hosted']): ?><button type="button" class="cl-link" data-gal="<?= (int)$c['_id'] ?>" data-ev="clip" data-k="<?= (int)$c['_id'] ?>">
<?php elseif ($ext !== ''): ?><a class="cl-link" data-ev="clip" data-k="<?= (int)$c['_id'] ?>" href="<?= e($ext) ?>" <?= $c['_blank'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
<?php else: ?><div class="cl-link">
<?php endif; ?>
<span class="cl-fld" data-pat="<?= e($c['_pat']) ?>">
<span class="cl-kick"><?= icon($c['medium'], 14) ?><?= e($cat) ?></span>
<span class="ar-clip-title"><?= e($c['title']) ?></span>
<?= outlet_plate((string)$c['_logo'], (string)$c['outlet'], 'lgp') ?>
<span class="cl-wm" aria-hidden="true"><?= icon($c['medium'], 150) ?></span>
</span>
<?php if (trim((string)$c['desc']) !== ''): ?><span class="cl-desc"><?= e($c['desc']) ?></span><?php endif; ?>
<span class="cl-foot"><span class="cl-nd"><span class="cl-no"><?= e($c['_no']) ?></span><?php if ($c['_date'] !== ''): ?><span class="cl-date"><?= e($c['_date']) ?></span><?php endif; ?></span><?php if ($c['_hosted'] || $ext !== ''): ?><?= $ctaHtml ?><?php if (!$c['_hosted'] && $c['_blank']): ?><span class="sr-only"> (<?= e(tr('öffnet in neuem Tab')) ?>)</span><?php endif; ?><?php endif; ?></span>
<?php if ($c['_hosted']): ?></button>
<?php elseif ($ext !== ''): ?></a>
<?php else: ?></div>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ol>
