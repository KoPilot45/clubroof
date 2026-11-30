<?php /** Presse: alle Pressestimmen, neueste zuerst (Reihenfolge der Liste). */ ?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['press_title']) ?></h1>
<?php if (trim((string)$pages['press_intro']) !== ''): ?><p class="pg-intro"><?= e($pages['press_intro']) ?></p><?php endif; ?>
  <div class="pl">
<?php foreach (quotes_all() as $q): ?>
    <article class="pl-i">
      <div class="pl-m"><b><?= e($q['medium']) ?></b><span><?= e($q['issue']) ?><?= $q['issue'] !== '' && $q['production'] !== '' ? '<br>' : '' ?><?= e($q['production']) ?></span></div>
      <blockquote class="pl-q"><?= e($q['text']) ?></blockquote>
    </article>
<?php endforeach; ?>
  </div>
</div></section>
<div style="height:72px"></div>
