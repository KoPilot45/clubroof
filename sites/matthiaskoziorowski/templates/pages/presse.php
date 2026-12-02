<?php /** Presse: alle Pressestimmen, neueste zuerst (Reihenfolge der Liste). */ ?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['press_title']) ?></h1>
<?php if (trim((string)$pages['press_intro']) !== ''): ?><p class="pg-intro"><?= e($pages['press_intro']) ?></p><?php endif; ?>
<?php
$allQ = quotes_all();
// Hervorgehoben wird die oberste Pressestimme der Liste im Backend; sie steht dann nicht noch einmal in der Auflistung darunter
$featured = $allQ[0] ?? null;
$showFeat = $featured && upload_url((string)$pages['press_photo']) !== '';
if ($showFeat): ?>
  <div class="pl-feat rv">
    <div class="pl-feat-p"><?= pic((string)$pages['press_photo'], (string)$pages['press_photo_alt'], '', '(max-width: 860px) 80vw, 300px', false, (string)($pages['press_photo_focus'] ?? '')) ?></div>
    <div class="pl-feat-t">
      <div class="pl-feat-mark" aria-hidden="true"><?= current_lang() === 'en' ? '“' : '„' ?></div>
      <blockquote><?= e($featured['text']) ?><?= quote_source_html($featured) ?></blockquote>
      <div class="pl-feat-s"><?= e($featured['medium']) ?><?= $featured['issue'] !== '' ? ' · ' . e($featured['issue']) : '' ?></div>
<?php if (trim((string)$featured['production']) !== ''): ?>
      <div class="pl-feat-p2"><?= e($featured['production']) ?></div>
<?php endif; ?>
    </div>
  </div>
<?php endif; ?>
  <div class="pl">
<?php foreach ($showFeat ? array_slice($allQ, 1) : $allQ as $q): ?>
    <article class="pl-i">
      <div class="pl-m"><b><?= e($q['medium']) ?></b><span><?= e($q['issue']) ?><?= $q['issue'] !== '' && $q['production'] !== '' ? '<br>' : '' ?><?= e($q['production']) ?></span></div>
      <blockquote class="pl-q"><?= e($q['text']) ?><?= quote_source_html($q) ?></blockquote>
    </article>
<?php endforeach; ?>
  </div>
</div></section>
<div style="height:72px"></div>
