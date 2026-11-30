<?php
/** Auftritte: Monatskalender mit Liste des Monats; vergangene Termine über ?vergangene=1. */
$L = current_lang();
$base = lang_url($L, 'auftritte');
$sep = str_contains($base, '?') ? '&' : '?';
$past = !empty($_GET['vergangene']);
$thisM = (int)date('n');
$thisY = (int)date('Y');
if (preg_match('~^(\d{4})-(\d{2})$~', (string)($_GET['m'] ?? ''), $mm) && (int)$mm[2] >= 1 && (int)$mm[2] <= 12) {
    [$y, $m] = [(int)$mm[1], (int)$mm[2]];
} elseif ($nextEvent) {
    [$y, $m] = [(int)date('Y', (int)$nextEvent['_start']), (int)date('n', (int)$nextEvent['_start'])];
} else {
    [$y, $m] = [$thisY, $thisM];
}
// Auf sinnvollen Bereich begrenzen: ein Jahr zurück bis zwei Jahre voraus
$idx = $y * 12 + $m - 1;
$idx = max($thisY * 12 + $thisM - 1 - 12, min($thisY * 12 + $thisM - 1 + 24, $idx));
[$y, $m] = [intdiv($idx, 12), $idx % 12 + 1];
$prev = sprintf('%04d-%02d', intdiv($idx - 1, 12), ($idx - 1) % 12 + 1);
$next = sprintf('%04d-%02d', intdiv($idx + 1, 12), ($idx + 1) % 12 + 1);
$canPrev = $idx > $thisY * 12 + $thisM - 1 - 12;
$canNext = $idx < $thisY * 12 + $thisM - 1 + 24;
$monthEvents = events_in_month($y, $m);
$days = event_days($monthEvents, $y, $m);
$first = (int)date('N', mktime(0, 0, 0, $m, 1, $y));
$last = (int)date('t', mktime(0, 0, 0, $m, 1, $y));
$todayD = ($y === $thisY && $m === $thisM) ? (int)date('j') : 0;
$mname = month_names()[$m - 1];
$list = $past ? events_past() : $monthEvents;
?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['ev_title']) ?></h1>
<?php if (!$past && $nextEvent && upload_url((string)$pages['ev_photo'])): $nd = (int)floor(((int)$nextEvent['_start'] - strtotime('today')) / 86400); ?>
  <div class="ev-hero rv">
    <div class="ev-hero-t">
      <div class="ev-hero-top"><span><?= e($hero['next_label']) ?></span><span><?= $L === 'en' ? ($nd <= 0 ? 'today' : 'in ' . $nd . ($nd === 1 ? ' day' : ' days')) : ($nd <= 0 ? 'heute' : 'in ' . $nd . ($nd === 1 ? ' Tag' : ' Tagen')) ?></span></div>
      <div class="ev-hero-d"><b><?= e(date('j', (int)$nextEvent['_start'])) ?></b><span><?= e(month_names()[(int)date('n', (int)$nextEvent['_start']) - 1] . ' ' . date('Y', (int)$nextEvent['_start'])) ?></span></div>
      <div class="ev-hero-n"><?= e(event_title($nextEvent)) ?></div>
      <div class="ev-hero-w"><?= e(implode(' · ', array_filter([(string)$nextEvent['location'], event_time_range($nextEvent)]))) ?></div>
    </div>
    <div class="ev-hero-p"><?= pic((string)$pages['ev_photo'], (string)$pages['ev_photo_alt'], '', '(max-width: 860px) 100vw, 480px', false, (string)($pages['ev_photo_focus'] ?? '')) ?></div>
  </div>
<?php endif; ?>
<?php if (!$past): ?>
  <div class="ev-wrap" id="kalender">
    <div class="cal" role="group" aria-label="<?= e($mname . ' ' . $y) ?>">
      <div class="cal-nav">
<?php if ($canPrev): ?><a href="<?= e($base . $sep . 'm=' . $prev . '#kalender') ?>" aria-label="<?= e(tr('Zurück')) ?>">←</a><?php else: ?><span aria-hidden="true">←</span><?php endif; ?>
        <strong><?= e($mname . ' ' . $y) ?></strong>
<?php if ($canNext): ?><a href="<?= e($base . $sep . 'm=' . $next . '#kalender') ?>" aria-label="<?= e(tr('Weiter')) ?>">→</a><?php else: ?><span aria-hidden="true">→</span><?php endif; ?>
      </div>
      <div class="cal-g cal-wd" aria-hidden="true"><?php foreach (weekday_short() as $w): ?><span><?= e($w) ?></span><?php endforeach; ?></div>
      <div class="cal-g">
<?php for ($i = 1; $i < $first; $i++): ?><span class="cal-d blank"></span><?php endfor; ?>
<?php for ($d = 1; $d <= $last; $d++): $has = isset($days[$d]); ?>
<?php if ($has): ?><a class="cal-d on<?= $d === $todayD ? ' today' : '' ?>" href="#t<?= $d ?>"><span><?= $d ?></span><i aria-hidden="true"></i></a>
<?php else: ?><span class="cal-d<?= $d === $todayD ? ' today' : '' ?>"><?= $d ?></span>
<?php endif; ?>
<?php endfor; ?>
      </div>
    </div>
    <div class="ev-month">
      <h2 class="vh"><?= e($L === 'en' ? 'Performances in ' . $mname : 'Termine im ' . $mname) ?></h2>
<?php if (!$list): ?>
      <p class="empty" style="margin-top:12px"><?= e(tr('Keine Termine in diesem Monat.')) ?></p>
<?php endif; ?>
<?php foreach ($list as $ev): $d0 = (int)date('j', (int)$ev['_start']); ?>
      <article class="ev-m"<?= (int)date('n', (int)$ev['_start']) === $m ? ' id="t' . $d0 . '"' : '' ?>>
        <div class="ev-m-d"><?= e(date_long((int)$ev['_start'])) ?><?= event_time_range($ev) !== '' ? ' · ' . e(event_time_range($ev)) : '' ?></div>
        <div class="ev-m-t"><?= e(event_title($ev)) ?></div>
<?php if (trim((string)$ev['location']) !== ''): ?><div class="ev-m-w"><?= e((string)$ev['location']) ?></div><?php endif; ?>
      </article>
<?php endforeach; ?>
    </div>
  </div>
<?php else: ?>
  <div class="ev-l">
<?php if (!$list): ?><p class="empty"><?= e(tr('Keine vergangenen Termine.')) ?></p><?php endif; ?>
<?php foreach ($list as $ev): ?>
    <article class="ev-r">
      <div class="dd"><?= e(date('j', (int)$ev['_start'])) ?> <span><?= e(month_short()[(int)date('n', (int)$ev['_start']) - 1] . ' ' . date('Y', (int)$ev['_start'])) ?></span></div>
      <div class="tt"><?= e(event_title($ev)) ?></div>
      <div class="wh"><?= e((string)$ev['location']) ?></div>
      <div class="tm"><?= e(event_time_range($ev)) ?></div>
    </article>
<?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if (!$past): $all = events_upcoming(); if ($all): $byMonth = []; foreach ($all as $ev) { $byMonth[date('Y-m', (int)$ev['_start'])][] = $ev; } $first1 = true; ?>
  <section class="ev-all" aria-labelledby="ev-all-t">
    <h2 id="ev-all-t" class="sec-t"><?= e(tr('Alle Auftritte')) ?></h2>
<?php foreach ($byMonth as $ym => $evs): [$yy, $mm2] = array_map('intval', explode('-', $ym)); ?>
    <div class="tl-m">
      <div class="tl-h"><span class="it"><?= e(month_names()[$mm2 - 1]) ?></span> <small><?= (int)$yy ?></small></div>
      <ol class="tl">
<?php foreach ($evs as $ev): ?>
        <li class="tl-i<?= $first1 ? ' first' : '' ?>">
          <div class="tl-d"><?= e(date_long((int)$ev['_start'])) ?><?= event_time_range($ev) !== '' ? ' · ' . e(event_time_range($ev)) : '' ?></div>
          <div class="tl-t"><?= e(event_title($ev)) ?></div>
          <div class="tl-w"><?php if (trim((string)$ev['location']) !== ''): ?><span><?= e((string)$ev['location']) ?></span><?php endif; ?><a class="link" href="<?= e(AR_BASE . '/ics.php?e=' . (int)$ev['_id']) ?>"><?= e(tr('Im Kalender speichern')) ?></a></div>
        </li>
<?php $first1 = false; endforeach; ?>
      </ol>
    </div>
<?php endforeach; ?>
  </section>
<?php endif; endif; ?>
  <p style="margin-top:32px"><a class="link" href="<?= e($past ? $base : $base . $sep . 'vergangene=1') ?>"><?= $past ? e($pages['ev_title']) : e($pages['ev_past']) ?></a></p>
</div></section>
<div style="height:72px"></div>
