<?php $hPhoto = upload_url((string)$hero['photo']); ?>
<section class="ar-hero<?= $hPhoto !== '' ? ' has-ph' : '' ?>" aria-label="<?= e(tr($sec['intro_label'])) ?>">
<?php if ($hPhoto !== ''): ?><?php $hv = img_width_set((string)$hero['photo'], [640, 960, 1280, 1600]); ?><img class="hero-bg" src="<?= e($hPhoto) ?>"<?= $hv ? ' srcset="' . e($hv['srcset']) . '" sizes="100vw"' : '' ?><?= img_attrs((string)$hero['photo']) ?> alt="<?= e($hero['photo_alt']) ?>" fetchpriority="high" decoding="async" style="object-position:<?= e(focus_pos((string)($hero['photo_focus'] ?? ''))) ?>"><?php endif; ?>
<div class="hero-in">
<div class="hero-tx">
<h1 aria-label="<?= e(trim($hero['first'] . ' ' . $hero['last'])) ?>">
<span class="h1-first" aria-hidden="true"><span class="h1-in"><?= e($hero['first']) ?></span></span>
<span class="h1-last" aria-hidden="true"><span class="h1-in"><?= e($hero['last']) ?></span></span>
</h1>
<?php if (trim((string)$hero['meta']) !== ''): ?><p class="hero-role"><?= e($hero['meta']) ?></p><?php endif; ?>
<div class="hero-copy">
<?php if ($hero['lead'] !== ''): ?><p class="hero-lead"><?= e($hero['lead']) ?></p><?php endif; ?>
<?php $nl = array_values(array_filter(array_map('trim', explode("\n", (string)$hero['now_lines'])))); if ($nl): ?>
<div class="hero-now"><span class="muted"><?= e($hero['now_label']) ?></span><?php foreach ($nl as $l): ?><span><?= e($l) ?></span><?php endforeach; ?></div>
<?php endif; ?>
</div>
</div>
</div>
</section>
<?php if ($logoBar): ?>
<div class="logobar"><ul role="list" aria-label="<?= e(tr('Redaktionen, für die ich arbeite')) ?>">
<?php foreach ($logoBar as $o): ?><li><img src="<?= e(upload_url((string)$o['logo'])) ?>"<?= img_attrs((string)$o['logo']) ?> alt="<?= e($o['name']) ?>" loading="lazy" decoding="async"></li>
<?php endforeach; ?>
</ul></div>
<?php endif; ?>
