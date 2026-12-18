<?php $fc = $featured; $fBy = trim((string)$fc['outlet']); ?>
<section<?= $idPlaced ? '' : ' id="arbeiten"' ?> aria-label="<?= tr('Featured Clip') ?>">
<article class="fa" data-pat="<?= e($fc['_pat']) ?>">
<div class="fa-mast"><span><?= e(tr($sec['feat_label'])) ?></span><span><?= e($fc['_cat'] !== '' ? $fc['_cat'] : media_label($fc['medium'])) ?></span><span><?= e(implode(' · ', array_filter([$fBy, (string)$fc['_date']]))) ?></span></div>
<div class="fa-body">
<div class="fa-main">
<?php $kick = implode(' · ', array_filter([(string)$fc['_cat'], (string)$fc['short']])); if ($kick !== ''): ?><p class="fa-kick"><?= e($kick) ?></p><?php endif; ?>
<h2 class="ar-feat-h"><?= e($fc['title']) ?></h2>
<?php if ($fc['desc'] !== ''): ?><p class="fa-stand"><?= e($fc['desc']) ?></p><?php endif; ?>
<div class="fa-foot">
<span class="fa-by"><?= outlet_plate((string)$fc['_logo'], $fBy, 'lgp') ?></span>
<?php if ($fc['_hosted']): ?><button type="button" class="fa-cta" data-gal="<?= (int)$fc['_id'] ?>" data-ev="clip" data-k="<?= (int)$fc['_id'] ?>"><?= icon($fc['medium'], 16) ?><span><?= e(tr($fc['_cta'])) ?></span><span aria-hidden="true">→</span></button>
<?php elseif ($fc['_href'] !== ''): ?><a class="fa-cta" data-ev="clip" data-k="<?= (int)$fc['_id'] ?>" href="<?= e($fc['_href']) ?>" <?= $fc['_blank'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= icon($fc['medium'], 16) ?><span><?= e(tr($fc['_cta'])) ?></span><span aria-hidden="true">→</span></a><?php endif; ?>
</div>
</div>
<div class="fa-ico" aria-hidden="true"><?= icon($fc['medium'], 300) ?></div>
</div>
</article>
</section>
