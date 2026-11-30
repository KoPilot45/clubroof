<?php /** Presse: alle Pressestimmen, neueste zuerst (Reihenfolge der Liste). */ ?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['press_title']) ?></h1>
<?php if (trim((string)$pages['press_intro']) !== ''): ?><p class="pg-intro"><?= e($pages['press_intro']) ?></p><?php endif; ?>
<?php
$allQ = quotes_all();
$featured = null;
foreach ($allQ as $fq) { if (!empty($fq['favorite'])) { $featured = $fq; break; } }
$featured ??= $allQ[0] ?? null;
if ($featured && upload_url((string)$pages['press_photo'])): ?>
  <div class="pl-feat rv">
    <div class="pl-feat-p"><?= pic((string)$pages['press_photo'], (string)$pages['press_photo_alt'], '', '(max-width: 860px) 80vw, 300px', false, (string)($pages['press_photo_focus'] ?? '')) ?></div>
    <div class="pl-feat-t">
      <div class="pl-feat-mark" aria-hidden="true"><?= current_lang() === 'en' ? '“' : '„' ?></div>
      <blockquote><?= e($featured['text']) ?></blockquote>
      <div class="pl-feat-s"><?= e($featured['medium']) ?><?= $featured['issue'] !== '' ? ' · ' . e($featured['issue']) : '' ?></div>
    </div>
  </div>
<?php endif; ?>
  <div class="pl">
<?php foreach ($allQ as $q): ?>
    <article class="pl-i">
      <div class="pl-m"><b><?= e($q['medium']) ?></b><span><?= e($q['issue']) ?><?= $q['issue'] !== '' && $q['production'] !== '' ? '<br>' : '' ?><?= e($q['production']) ?></span></div>
      <blockquote class="pl-q"><?= e($q['text']) ?></blockquote>
    </article>
<?php endforeach; ?>
  </div>
</div></section>
<div style="height:72px"></div>
