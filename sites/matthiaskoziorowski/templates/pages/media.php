<?php /** Media & Galerie: Videos und Spotify folgen in Phase 5; die Galerie steht. */
$gal = items_shown('gallery');
$cu = safe_url((string)$integ['channel_url']);
?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['media_title']) ?></h1>
  <p class="pg-intro"><?= e($pages['media_intro']) ?></p>
<?php if ($cu): ?><p style="margin-top:24px"><a class="link" href="<?= e($cu) ?>" target="_blank" rel="noopener noreferrer"><?= e($media['channel_link']) ?></a></p><?php endif; ?>
  <h2 style="font-size:44px;margin-top:56px"><?= e($media['gallery_title']) ?></h2>
<?php if ($gal): ?>
  <div class="gal">
<?php foreach ($gal as $g): ?>
    <a href="<?= e(upload_url((string)$g['image'])) ?>"><?= pic((string)$g['image'], (string)$g['alt'], '', '(max-width: 860px) 50vw, 33vw') ?></a>
<?php endforeach; ?>
  </div>
<?php $cr = array_values(array_unique(array_filter(array_map(fn($g) => trim((string)$g['credit']), $gal)))); if (count($cr) === 1): $c1 = array_values(array_filter($gal, fn($g) => trim((string)$g['credit']) === $cr[0]))[0]; $cl = safe_url((string)$c1['credit_url']); ?>
  <p class="credit"><?= e(tr('Fotos:')) ?> <?php if ($cl): ?><a href="<?= e($cl) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--gold-d);border-bottom:1px solid var(--gold-d)"><?= e($cr[0]) ?></a><?php else: ?><?= e($cr[0]) ?><?php endif; ?></p>
<?php endif; endif; ?>
</div></section>
<div style="height:72px"></div>
