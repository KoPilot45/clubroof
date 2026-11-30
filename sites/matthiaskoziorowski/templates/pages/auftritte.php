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
      <div class="ev-hero-d"><b><?= e(date('j', (int)$nextEvent['_start'])) ?></b><span><?= e(weekday_name((int)$nextEvent['_start']) . ' · ' . month_names()[(int)date('n', (int)$nextEvent['_start']) - 1] . ' ' . date('Y', (int)$nextEvent['_start'])) ?></span></div>
      <div class="ev-hero-n"><?= e(event_title($nextEvent)) ?></div>
      <div class="ev-hero-w"><?= e(implode(' · ', array_filter([(string)$nextEvent['location'], event_time_range($nextEvent)]))) ?></div>
    </div>
    <div class="ev-hero-p"><?= pic((string)$pages['ev_photo'], (string)$pages['ev_photo_alt'], '', '(max-width: 860px) 100vw, 480px', false, (string)($pages['ev_photo_focus'] ?? '')) ?></div>
  </div>
<?php $pc = photo_credit_html($contact); if ($pc !== ''): ?>
  <p class="ph-note"><?= $pc ?></p>
<?php endif; ?>
<?php endif; ?>
<?php if (!$past): ?>
<?php
// Zeitstrahl: alle kommenden Termine auf einer Linie, ab dem 1. des aktuellen Monats, mindestens sechs Monate
$up = events_upcoming();
if ($up):
    $t0 = strtotime(date('Y-m-01'));
    $lastTs = (int)end($up)['_start'];
    $nMonths = max(6, ((int)date('Y', $lastTs) - (int)date('Y', $t0)) * 12 + (int)date('n', $lastTs) - (int)date('n', $t0) + 1);
    $tEnd = strtotime('+' . $nMonths . ' months', $t0);
    $totalDays = max(1, (int)round(($tEnd - $t0) / 86400));
    $pct = fn(int $ts): float => round(max(0, min(100, (($ts - $t0) / 86400) / $totalDays * 100)), 3);
    $markers = [];
    foreach ($up as $ev) {
        $dayNo = (int)floor(((int)$ev['_start'] - $t0) / 86400);
        $k = count($markers) - 1;
        if ($k >= 0 && $dayNo - $markers[$k]['last'] <= 2) {
            $markers[$k]['evs'][] = $ev;
            $markers[$k]['last'] = $dayNo;
        } else {
            $markers[] = ['evs' => [$ev], 'last' => $dayNo];
        }
    }
    $mNames = [];
    for ($i = 0; $i < $nMonths; $i++) {
        $mt = strtotime('+' . $i . ' months', $t0);
        $mNames[] = month_names()[(int)date('n', $mt) - 1] . ' ' . date('Y', $mt);
    }
?>
  <section class="tls<?= empty($pages['tls_desktop']) ? ' tls-nd' : '' ?><?= empty($pages['tls_mobile']) ? ' tls-nm' : '' ?>" id="kalender" data-tls data-n="<?= $nMonths ?>" data-names="<?= e(json_encode($mNames, JSON_UNESCAPED_UNICODE)) ?>" style="--n:<?= $nMonths ?>" aria-label="<?= e(tr('Kalender')) ?>">
    <div class="tls-head">
      <span class="tls-range" data-range aria-live="polite"><?= e($mNames[0] . ' – ' . $mNames[min(5, $nMonths - 1)]) ?></span>
      <span class="tls-btns"><button type="button" class="tls-b" data-prev aria-label="<?= e(tr('Zurück')) ?>" disabled>‹</button><button type="button" class="tls-b" data-next aria-label="<?= e(tr('Weiter')) ?>"<?= $nMonths <= 6 ? ' disabled' : '' ?>>›</button></span>
    </div>
    <div class="tls-vp" data-vp tabindex="-1"><div class="tls-track"><div class="tls-in"><span class="tls-line"></span>
<?php for ($i = 0; $i < $nMonths; $i++): $mt = strtotime('+' . $i . ' months', $t0); ?>
      <span class="tls-m" style="left:<?= $pct($mt) ?>%"><?= e(month_names()[(int)date('n', $mt) - 1]) ?><?= (int)date('n', $mt) === 1 || $i === 0 ? ' ' . date('Y', $mt) : '' ?></span>
<?php endfor; ?>
<?php foreach ($markers as $mi => $mk): $evs = $mk['evs']; $first = $evs[0]; $cnt = count($evs);
    $lbl = $cnt === 1 ? date_wd((int)$first['_start']) . ': ' . event_title($first) : $cnt . ' ' . tr('Termine') . ', ' . date_long((int)$first['_start']) . ' – ' . date_long((int)end($evs)['_start']); ?>
      <button type="button" class="tls-dot<?= $mi === 0 ? ' on first' : '' ?><?= $cnt > 1 ? ' multi' : '' ?>" data-i="<?= $mi ?>" style="left:<?= $pct((int)$first['_start'] + (int)((((int)end($evs)['_start']) - (int)$first['_start']) / 2)) ?>%" aria-label="<?= e($lbl) ?>"><i><?= $cnt > 1 ? $cnt : '' ?></i></button>
<?php endforeach; ?>
    </div></div></div>
    <div class="tls-cards">
<?php foreach ($markers as $mi => $mk): ?>
      <div class="tls-card" data-pane="<?= $mi ?>"<?= $mi === 0 ? '' : ' hidden' ?>>
<?php foreach ($mk['evs'] as $ev): ?>
        <div class="tls-ev">
          <div class="tls-d"><?= e(date_wd((int)$ev['_start'])) ?><?= event_time_range($ev) !== '' ? ' · ' . e(event_time_range($ev)) : '' ?></div>
          <div class="tls-t"><?= e(event_title($ev)) ?></div>
          <div class="tls-w"><?php if (trim((string)$ev['location']) !== ''): ?><span><?= e((string)$ev['location']) ?></span><?php endif; ?><a class="link" href="<?= e(AR_BASE . '/ics.php?e=' . (int)$ev['_id']) ?>"><?= e(tr('Im Kalender speichern')) ?></a></div>
        </div>
<?php endforeach; ?>
      </div>
<?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
<?php else: ?>
  <div class="ev-l">
<?php if (!$list): ?><p class="empty"><?= e(tr('Keine vergangenen Termine.')) ?></p><?php endif; ?>
<?php foreach ($list as $ev): ?>
    <article class="ev-r">
      <div class="dd"><?= e(date('j', (int)$ev['_start'])) ?> <span><?= e(month_short()[(int)date('n', (int)$ev['_start']) - 1] . ' ' . date('Y', (int)$ev['_start'])) ?></span></div>
      <div class="tt"><?= e(event_title($ev)) ?></div>
      <div class="wh"><?= e((string)$ev['location']) ?></div>
      <div class="tm"><?= e(weekday_abbr((int)$ev['_start']) . (event_time_range($ev) !== '' ? ', ' . event_time_range($ev) : '')) ?></div>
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
        <li class="tl-i<?= $first1 ? ' first' : '' ?>" id="termin-<?= (int)($ev['_id'] ?? 0) ?>">
          <div class="tl-d"><?= e(date_wd((int)$ev['_start'])) ?><?= event_time_range($ev) !== '' ? ' · ' . e(event_time_range($ev)) : '' ?></div>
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
