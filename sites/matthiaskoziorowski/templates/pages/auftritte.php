<?php
/** Auftritte: kommende Termine (Monatskalender folgt in Phase 4). */
$L = current_lang();
$past = !empty($_GET['vergangene']);
$list = $past ? events_past() : $upcoming;
?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['ev_title']) ?></h1>
<?php if (!$list): ?>
  <p class="empty"><?= e(tr('Keine kommenden Termine.')) ?></p>
<?php else: ?>
  <div class="ev-l">
<?php foreach ($list as $ev): ?>
    <article class="ev-r">
      <div class="dd"><?= e(date('j', (int)$ev['_start'])) ?> <span><?= e(month_short()[(int)date('n', (int)$ev['_start']) - 1]) ?><?= $past ? ' ' . e(date('Y', (int)$ev['_start'])) : '' ?></span></div>
      <div class="tt"><?= e(event_title($ev)) ?></div>
      <div class="wh"><?= e((string)$ev['location']) ?></div>
      <div class="tm"><?= e(time_label((int)$ev['_start'])) ?><?= $L === 'de' ? ' Uhr' : '' ?></div>
    </article>
<?php endforeach; ?>
  </div>
<?php endif; ?>
  <p style="margin-top:28px"><a class="link" href="<?= e(lang_url($L, 'auftritte') . ($past ? '' : (str_contains(lang_url($L, 'auftritte'), '?') ? '&' : '?') . 'vergangene=1')) ?>"><?= $past ? e($pages['ev_title']) : e($pages['ev_past']) ?></a></p>
</div></section>
<div style="height:72px"></div>
