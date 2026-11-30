<?php /** Vita */ $L = current_lang(); ?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e(tr('Vita')) ?></h1>
  <div class="vita">
    <div class="vita-side">
<?php if (upload_url((string)$vita['portrait'])): ?>
      <?= pic((string)$vita['portrait'], (string)$vita['portrait_alt'], '', '(max-width: 860px) 100vw, 360px', true, (string)($vita['portrait_focus'] ?? '')) ?>
<?php endif; ?>
<?php if (trim((string)$vita['credit']) !== ''): $cu = safe_url((string)$vita['credit_url']); ?>
      <div class="credit"><?= e(tr('Foto:')) ?> <?php if ($cu): ?><a href="<?= e($cu) ?>" target="_blank" rel="noopener noreferrer"><?= e($vita['credit']) ?></a><?php else: ?><?= e($vita['credit']) ?><?php endif; ?></div>
<?php endif; ?>
      <dl class="facts">
        <div class="fact"><dt><?= e(tr('Geboren')) ?></dt><dd><?= e($vita['born']) ?></dd></div>
        <div class="fact"><dt><?= e(tr('Stimmfach')) ?></dt><dd><?= e($vita['voice']) ?></dd></div>
        <div class="fact"><dt><?= e(tr('Ausbildung')) ?></dt><dd><?= e($vita['education']) ?></dd></div>
        <div class="fact"><dt><?= e(tr('Betreut von')) ?></dt><dd><?= e($vita['mentor']) ?></dd></div>
      </dl>
    </div>
    <div class="vita-main">
      <div class="vita-lead"><?= e($vita['lead']) ?></div>
<?php if (upload_url((string)$vita['band_photo'])): ?>
      <div class="vita-blk"><h2><?= e(tr('Engagements')) ?></h2><?= paragraphs((string)$vita['engagements']) ?></div>
      <figure class="vita-band rv"><?= pic((string)$vita['band_photo'], (string)$vita['band_photo_alt'], '', '(max-width: 860px) 100vw, 760px', false, (string)($vita['band_photo_focus'] ?? '')) ?></figure>
      <div class="vita-blk"><h2><?= e(tr('Gastspiele')) ?></h2><?= paragraphs((string)$vita['guest']) ?></div>
<?php else: ?>
      <div class="vita-cols">
        <div><h2><?= e(tr('Engagements')) ?></h2><?= paragraphs((string)$vita['engagements']) ?></div>
        <div><h2><?= e(tr('Gastspiele')) ?></h2><?= paragraphs((string)$vita['guest']) ?></div>
      </div>
<?php endif; ?>
      <div class="vita-blk"><h2><?= e(tr('Konzert')) ?></h2><?= paragraphs((string)$vita['concerts']) ?></div>
<?php if (trim((string)$vita['repertoire_note']) !== ''): ?>
      <div class="vita-blk"><h2><?= e(tr('Repertoire')) ?></h2><?= paragraphs((string)$vita['repertoire_note']) ?><a class="link" href="<?= e(lang_url($L, 'repertoire')) ?>"><?= e($vita['repertoire_link']) ?></a></div>
<?php endif; ?>
    </div>
  </div>
</div></section>
<div style="height:72px"></div>
