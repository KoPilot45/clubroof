<?php
/** Startseite: Hero, Über Matthias, Zitat-Slider (Favoriten), Termin-Teaser. */
$favs = array_values(array_filter(quotes_all(), fn($q) => !empty($q['favorite'])));
$L = current_lang();
?>
<section class="hero" aria-label="<?= e(trim($site['first'] . ' ' . $site['last'])) ?>">
<?php if (upload_url((string)$hero['photo'])): ?>
  <div class="hero-photo"><?= pic((string)$hero['photo'], (string)$hero['photo_alt'], '', '(max-width: 860px) 100vw, 66vw', true, (string)($hero['photo_focus'] ?? '')) ?></div>
<?php endif; ?>
  <div class="hero-fade"></div>
  <div class="wrap hero-in">
    <p class="hero-tag"><?= e($site['tagline']) ?></p>
    <h1><?= e($site['first']) ?> <span class="it"><?= e($site['last']) ?></span></h1>
<?php if (trim((string)$hero['quote']) !== ''): ?>
    <p class="hero-quote"><?= $L === 'en' ? '“' : '„' ?><?= mk((string)$hero['quote']) ?><?= $L === 'en' ? '”' : '“' ?></p>
    <p class="hero-src"><?= e($hero['quote_source']) ?></p>
<?php endif; ?>
<?php if (trim((string)$hero['listen_label']) !== ''): ?>
    <a class="hero-listen" href="<?= e(AR_BASE . page_path($L, 'media')) ?>"><span class="hl-pl" aria-hidden="true"><svg width="7" height="8" viewBox="0 0 11 12"><path d="M1 1l9 5-9 5z" fill="currentColor"/></svg></span><span><?= e($hero['listen_label']) ?></span></a>
<?php endif; ?>
  </div>
<?php if ($nextEvent): ?>
  <div class="hero-next"><?= e($hero['next_label']) ?><br><b><?= e(date_wd((int)$nextEvent['_start'])) ?> · <?= e(event_title($nextEvent)) ?></b><?php if ($nextEvent['location'] !== ''): ?><br><?= e(explode(',', (string)$nextEvent['location'])[0]) ?><?php endif; ?></div>
<?php endif; ?>
</section>
<div class="gold-rule"></div>

<section class="sec">
  <div class="wrap about">
    <div class="about-h">
      <p class="eyebrow"><?= e($home['about_label']) ?></p>
      <h2><?= e($home['about_title']) ?></h2>
    </div>
    <div class="about-b">
      <?= paragraphs((string)$home['about_text']) ?>
      <a class="link" href="<?= e(lang_url($L, 'vita')) ?>"><?= e($home['about_link']) ?></a>
    </div>
<?php if (upload_url((string)$home['about_photo'])): ?>
    <figure class="about-ph rv"><?= pic((string)$home['about_photo'], (string)$home['about_photo_alt'], '', '(max-width: 860px) 80vw, 340px', false, (string)($home['about_photo_focus'] ?? '')) ?></figure>
<?php endif; ?>
  </div>
</section>

<?php if ($favs): ?>
<section class="qs" aria-label="<?= e($home['press_label']) ?>" data-qs>
  <div class="wrap" style="position:relative">
    <div class="qs-mark" aria-hidden="true"><?= $L === 'en' ? '“' : '„' ?></div>
    <div class="qs-list">
<?php foreach ($favs as $i => $q): ?>
      <figure class="q<?= $i === 0 ? ' on' : '' ?>" style="margin:14px auto 0" <?= $i === 0 ? '' : 'aria-hidden="true"' ?>>
        <blockquote><?= e($q['text']) ?><?= quote_source_html($q) ?></blockquote>
        <figcaption><div class="src"><?= e($q['medium']) ?><?= $q['issue'] !== '' ? ' · ' . e($q['issue']) : '' ?></div><?php if ($q['production'] !== ''): ?><div class="prod"><?= e($q['production']) ?></div><?php endif; ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
<?php if (count($favs) > 1): ?>
    <div class="qs-ctl">
      <button class="qs-btn" type="button" data-prev aria-label="<?= e(tr('Vorheriges Zitat')) ?>">←</button>
      <div class="qs-dots">
<?php foreach ($favs as $i => $q): ?><button type="button" data-go="<?= $i ?>" class="<?= $i === 0 ? 'on' : '' ?>" aria-label="<?= e(tr('Zitat anzeigen')) ?> <?= $i + 1 ?>"></button><?php endforeach; ?>
      </div>
      <button class="qs-btn" type="button" data-next aria-label="<?= e(tr('Nächstes Zitat')) ?>">→</button>
    </div>
<?php endif; ?>
    <a class="link qs-more" href="<?= e(lang_url($L, 'presse')) ?>"><?= e($home['press_more']) ?></a>
  </div>
</section>
<?php endif; ?>

<section class="sec" style="padding-top:24px">
  <div class="wrap">
    <div class="sec-h"><h2><?= e($home['events_title']) ?></h2><a class="link" href="<?= e(lang_url($L, 'auftritte')) ?>"><?= e($home['events_more']) ?></a></div>
<?php if ($nextEvent): $days = (int)floor(((int)$nextEvent['_start'] - strtotime('today')) / 86400); ?>
    <div class="next-grid">
      <a class="next-card" href="<?= e(lang_url($L, 'auftritte')) ?>">
        <div class="next-top"><span><?= e($hero['next_label']) ?></span><span><?= $L === 'en' ? ($days <= 0 ? 'today' : 'in ' . $days . ($days === 1 ? ' day' : ' days')) : ($days <= 0 ? 'heute' : 'in ' . $days . ($days === 1 ? ' Tag' : ' Tagen')) ?></span></div>
        <div class="next-d"><b><?= e(date('j', (int)$nextEvent['_start'])) ?></b><span><?= e(weekday_name((int)$nextEvent['_start']) . ' · ' . month_names()[(int)date('n', (int)$nextEvent['_start']) - 1] . ' ' . date('Y', (int)$nextEvent['_start'])) ?></span></div>
        <div class="next-t"><?= e(event_title($nextEvent)) ?></div>
        <div class="next-w"><?= e((string)$nextEvent['location']) ?><small><?= e(event_time_range($nextEvent)) ?></small></div>
      </a>
      <div class="ev-s">
<?php foreach (array_slice($upcoming, 1, 3) as $ev): ?>
        <a href="<?= e(lang_url($L, 'auftritte')) ?>">
          <div class="d"><?= e(date('j', (int)$ev['_start'])) ?><small><?= e(month_short()[(int)date('n', (int)$ev['_start']) - 1]) ?></small></div>
          <div><div class="t"><?= e(event_title($ev)) ?></div><div class="w"><?= e(implode(' · ', array_filter([weekday_name((int)$ev['_start']), event_place($ev), event_all_day($ev) ? '' : time_label((int)$ev['_start'])]))) ?></div></div>
        </a>
<?php endforeach; ?>
      </div>
    </div>
<?php else: ?>
    <p class="empty"><?= e(tr('Keine kommenden Termine.')) ?></p>
<?php endif; ?>
  </div>
</section>
