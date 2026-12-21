<?php // Slider „Ausgewählte Arbeiten“: ein Beitrag je Folie, Vorschau links, Text rechts. Native Scroll-Leiste mit Pfeilen und Zähler. ?>
<?php $nS = count($slider); ?>
<section class="work"<?= $idPlaced ? '' : ' id="arbeiten"' ?> aria-label="<?= e(tr($sec['feat_label'])) ?>">
<?php if (trim((string)$sec['show_h1']) !== ''): ?><h2 class="sec-t"><?= e(tr((string)$sec['show_h1'])) ?></h2><?php else: ?><h2 class="sr-only"><?= e(tr($sec['feat_label'])) ?></h2><?php endif; ?>
<div class="car" id="car" tabindex="0" role="region" aria-roledescription="carousel" aria-label="<?= e(tr($sec['feat_label'])) ?>">
<?php foreach ($slider as $i => $c): $by = trim((string)$c['outlet']); $cat = $c['_cat'] !== '' ? $c['_cat'] : media_label($c['medium']); ?>
<div class="slide" id="clip-<?= (int)$c['_id'] ?>" data-i="<?= $i ?>" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> / <?= $nS ?>">
<div class="slide-in">
<div class="media"><?php include __DIR__ . '/arbeiten-media.php'; ?></div>
<div class="meta">
<span class="kicker"><?= e(implode(' · ', array_filter([$cat, $by]))) ?></span>
<h3><?= e($c['title']) ?></h3>
<?php if (trim((string)$c['desc']) !== ''): ?><p><?= e($c['desc']) ?></p><?php endif; ?>
<?php if ($c['_date'] !== ''): ?><span class="date"><?= e($c['_date']) ?></span><?php endif; ?>
<?php if ($c['_kind'] === 'pdf' || ($c['_kind'] === 'link' && $c['_href'] !== '')): ?><a class="go" href="<?= e($c['_href']) ?>"<?= $c['_blank'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?> data-ev="clip" data-k="<?= (int)$c['_id'] ?>"><?= e(tr($c['_cta'])) ?> ↗</a>
<?php elseif ($c['_kind'] === 'gallery'): ?><button type="button" class="go" data-gal="<?= (int)$c['_id'] ?>" data-ev="clip" data-k="<?= (int)$c['_id'] ?>"><?= e(tr($c['_cta'])) ?> →</button><?php endif; ?>
<?php if ($c['_ext'] !== ''): ?><a class="go ext" href="<?= e($c['_ext']) ?>"<?= $c['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?> data-ev="clip" data-k="<?= (int)$c['_id'] ?>"><?= e(tr($c['_extTxt'])) ?> ↗</a><?php endif; ?>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
<?php if ($nS > 1): ?>
<div class="ctrl"><span id="cnt" aria-live="polite">1 / <?= $nS ?></span><div>
<button type="button" id="prev" aria-label="<?= e(tr('Vorherige Arbeit')) ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
<button type="button" id="next" aria-label="<?= e(tr('Nächste Arbeit')) ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
</div></div>
<?php endif; ?>
</section>
