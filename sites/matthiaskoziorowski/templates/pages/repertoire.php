<?php
/** Repertoire: drei Listen als Tabs (ohne JavaScript stehen alle untereinander). */
$groups = repertoire_groups();
$cats = repertoire_categories();
?>
<?php $band = upload_url((string)$pages['rep_photo']) !== ''; ?>
<?php if ($band): ?>
<section class="band">
  <?= pic((string)$pages['rep_photo'], (string)$pages['rep_photo_alt'], 'band-img', '100vw', true, (string)($pages['rep_photo_focus'] ?? '')) ?>
  <div class="band-fade"></div>
  <div class="wrap band-in">
    <p class="eyebrow"><?= e($pages['rep_intro']) ?></p>
    <h1 class="pg-title"><?= e($pages['rep_title']) ?></h1>
    <div class="band-nums">
<?php foreach ($cats as $key => $label): ?>
      <div><b><?= count($groups[$key]) ?></b><span><?= e(tr($label)) ?></span></div>
<?php endforeach; ?>
    </div>
  </div>
</section>
<section class="pg-hero pg-after-band"><div class="wrap" data-tabs>
<?php else: ?>
<section class="pg-hero"><div class="wrap" data-tabs>
  <p class="eyebrow"><?= e($pages['rep_intro']) ?></p>
  <h1 class="pg-title"><?= e($pages['rep_title']) ?></h1>
<?php endif; ?>
  <div class="rep-sticky" data-sticky>
  <div class="tabs" role="tablist" aria-label="<?= e(tr('Liste wählen')) ?>">
<?php $i = 0; foreach ($cats as $key => $label): ?>
    <button class="tab" role="tab" type="button" id="tab-<?= e($key) ?>" aria-controls="p-<?= e($key) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e(tr($label)) ?> <em><?= count($groups[$key]) ?></em></button>
<?php $i++; endforeach; ?>
  </div>
  </div>
<?php $i = 0; foreach ($cats as $key => $label): $withRole = $key !== 'konzert'; ?>
  <div class="rep-panel" role="tabpanel" id="p-<?= e($key) ?>" aria-labelledby="tab-<?= e($key) ?>">
    <table class="rep">
      <caption class="sr" style="position:absolute;left:-9999px"><?= e(tr($label)) ?></caption>
      <thead><tr><th scope="col"><?= e(tr('Komponist')) ?></th><th scope="col"><?= e(tr('Werk')) ?></th><?php if ($withRole): ?><th scope="col"><?= e(tr('Partie')) ?></th><?php endif; ?></tr></thead>
      <tbody>
<?php foreach ($groups[$key] as $r): ?>
        <tr><td class="c"><?= e($r['composer']) ?></td><td class="w"><?= e($r['work']) ?></td><?php if ($withRole): ?><td><?= e($r['role']) ?></td><?php endif; ?></tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php $i++; endforeach; ?>
</div></section>
<div style="height:72px"></div>
