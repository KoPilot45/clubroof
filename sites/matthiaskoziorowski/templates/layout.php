<?php
/** @var string $route @var string $tpl @var array $site @var array $seo @var array $footer @var array $social @var array|null $nextEvent */
$L = current_lang();
$other = $L === 'en' ? 'de' : 'en';
$name = trim($site['first'] . ' ' . $site['last']);
$isHome = $route === 'home';
$desc = (string)($metaDesc ?? $seo['description']);
$canonical = abs_url($route === 'notfound' ? '/' : page_path($L, $route));
$ogImg = upload_url((string)($seo['og_image'] ?: $hero['photo']));
$asset = fn(string $f) => AR_BASE . '/assets/' . $f . '?v=' . @filemtime(AR_ROOT . '/assets/' . $f);
?>
<!DOCTYPE html>
<html lang="<?= e($L) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if ($noindex || $route === 'notfound'): ?><meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if ($route !== 'notfound'): ?>
<link rel="alternate" hreflang="de" href="<?= e(abs_url(page_path('de', $route))) ?>">
<link rel="alternate" hreflang="en" href="<?= e(abs_url(page_path('en', $route))) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e(abs_url(page_path('de', $route))) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="<?= $L === 'en' ? 'en_GB' : 'de_DE' ?>">
<?php if ($ogImg): ?><meta property="og:image" content="<?= e(abs_url($ogImg)) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<?php if (trim((string)$seo['google_verify']) !== ''): ?><meta name="google-site-verification" content="<?= e($seo['google_verify']) ?>">
<?php endif; ?>
<?php if (trim((string)$seo['bing_verify']) !== ''): ?><meta name="msvalidate.01" content="<?= e($seo['bing_verify']) ?>">
<?php endif; ?>
<?php require __DIR__ . '/favicon.php'; ?>
<link rel="preload" href="<?= e(AR_BASE . '/assets/fonts/cormorant-garamond-normal-400-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(AR_BASE . '/assets/fonts/cormorant-garamond-italic-400-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(AR_BASE . '/assets/fonts/jost-normal-400-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e($asset('site.css')) ?>">
<?php if ($jsonld !== ''): ?><script type="application/ld+json"><?= $jsonld ?></script>
<?php endif; ?>
</head>
<body class="<?= $isHome ? 'home' : 'sub' ?>" data-route="<?= e($route) ?>" data-stat="<?= e(AR_BASE . '/stat.php') ?>" data-page="<?= e($route . ($L === 'en' ? '-en' : '')) ?>" data-lb="<?= e(tr('Bild vergrößern')) ?>|<?= e(tr('Vorheriges Foto')) ?>|<?= e(tr('Nächstes Foto')) ?>|<?= e(tr('Foto schließen')) ?>|<?= e(tr('von')) ?>">
<a class="skip" href="#inhalt"><?= e(tr('Zum Inhalt springen')) ?></a>
<a class="m-name" href="<?= e(lang_url($L, 'home')) ?>" aria-label="<?= e(trim($site['first'] . ' ' . $site['last'])) ?>"><?php if (trim((string)$site['tagline']) !== ''): ?><span class="m-tag"><?= e($site['tagline']) ?></span><?php endif; ?><span><?= e($site['first']) ?></span><span class="it"><?= e($site['last']) ?></span></a>
<header class="hd<?= $isHome ? ' over' : '' ?>" id="kopf" data-hd>
  <div class="hd-in">
    <?= brand_html($navBrand, lang_url($L, 'home')) ?>
    <nav class="nav" aria-label="<?= e(tr('Hauptnavigation')) ?>">
<?php foreach (nav_pages() as $k => $p): ?>
      <a href="<?= e(lang_url($L, $k)) ?>"<?= $route === $k ? ' aria-current="page"' : '' ?>><?= e($p[2]) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="lang" aria-label="<?= e(tr('Sprache')) ?>"><a href="<?= e(lang_url('de', $route === 'notfound' ? 'home' : $route)) ?>" data-ev="lang:de" lang="de" hreflang="de"<?= $L === 'de' ? ' aria-current="true"' : '' ?>>DE</a> / <a href="<?= e(lang_url('en', $route === 'notfound' ? 'home' : $route)) ?>" data-ev="lang:en" lang="en" hreflang="en"<?= $L === 'en' ? ' aria-current="true"' : '' ?>>EN</a></div>
    <span class="m-label" aria-hidden="true"><?= e(tr('Menü')) ?></span>
    <button class="burger" type="button" aria-expanded="false" aria-controls="mnav" aria-label="<?= e(tr('Menü öffnen')) ?>"><i></i><i></i><i></i></button>
  </div>
</header>
<button class="totop" type="button" aria-label="<?= e(tr('Nach oben')) ?>" hidden><svg class="tt-ring" viewBox="0 0 48 48" aria-hidden="true"><circle class="tt-t" cx="24" cy="24" r="22"/><circle class="tt-p" cx="24" cy="24" r="22"/></svg><svg class="tt-ar" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V6M6 11.5L12 5.5l6 6"/></svg></button>
<div class="mnav" id="mnav" hidden role="dialog" aria-modal="true" aria-label="<?= e(tr('Mobile Navigation')) ?>">
  <div class="mnav-top"><?= brand_html($navBrand, lang_url($L, 'home')) ?><button class="mclose" type="button" aria-label="<?= e(tr('Menü schließen')) ?>">×</button></div>
<?php foreach (nav_pages() as $k => $p): ?>
  <a class="m" href="<?= e(lang_url($L, $k)) ?>"<?= $route === $k ? ' aria-current="page"' : '' ?>><?= e($p[2]) ?></a>
<?php endforeach; ?>
  <div class="lang"><a href="<?= e(lang_url('de', $route === 'notfound' ? 'home' : $route)) ?>" data-ev="lang:de"<?= $L === 'de' ? ' aria-current="true"' : '' ?>>DE</a> / <a href="<?= e(lang_url('en', $route === 'notfound' ? 'home' : $route)) ?>" data-ev="lang:en"<?= $L === 'en' ? ' aria-current="true"' : '' ?>>EN</a></div>
</div>

<main id="inhalt">
<?php
if ($route === 'notfound') {
    require __DIR__ . '/pages/notfound.php';
} else {
    require __DIR__ . '/pages/' . $tpl . '.php';
}
?>
</main>

<footer class="ft">
  <div class="wrap">
<?php $ftAgs = items_shown('agencies'); ?>
    <div class="ft-g<?= $ftAgs ? ' has-ag' : '' ?>">
      <div>
        <div class="ft-n"><span class="it"><?= e($site['first']) ?></span> <?= e($site['last']) ?></div>
        <div class="tag"><?= e($site['tagline']) ?></div>
<?php if ($nextEvent): ?>
        <p class="nx"><?= e($hero['next_label']) ?>: <?= e(date_wd((int)$nextEvent['_start'])) ?>, <?= e(event_title($nextEvent)) ?><?= $nextEvent['location'] !== '' ? ', ' . e(explode(',', (string)$nextEvent['location'])[0]) : '' ?>.</p>
<?php endif; ?>
      </div>
      <div>
        <p class="ft-h"><?= e($footer['pages_label']) ?></p>
        <ul class="two">
<?php foreach (nav_pages() as $k => $p): ?>
          <li><a href="<?= e(lang_url($L, $k)) ?>"><?= e($p[2]) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
      <div>
        <p class="ft-h"><?= e($footer['follow']) ?></p>
        <ul>
<?php foreach ($social as $s): ?>
          <li><a href="<?= e($s['url']) ?>" data-ev="social:<?= e(trim((string)preg_replace('~[^a-z0-9]+~', '-', strtolower((string)$s['label'])), '-')) ?>" target="_blank" rel="noopener noreferrer"><?= e($s['label']) ?></a></li>
<?php endforeach; ?>
        </ul>
        <p style="margin-top:22px;font-size:14px;color:var(--on-ink-mute)"><a href="<?= e(lang_url('de', $route === 'notfound' ? 'home' : $route)) ?>" data-ev="lang:de"<?= $L === 'de' ? ' style="color:var(--on-ink)"' : '' ?>>DE</a> / <a href="<?= e(lang_url('en', $route === 'notfound' ? 'home' : $route)) ?>" data-ev="lang:en"<?= $L === 'en' ? ' style="color:var(--on-ink)"' : '' ?>>EN</a></p>
      </div>
<?php if ($ftAgs): ?>
      <div class="ft-ag">
        <p class="ft-h"><?= e($footer['agencies_label']) ?></p>
        <ul>
<?php foreach ($ftAgs as $a): $sub = implode(' · ', array_filter([trim((string)$a['person']), trim((string)$a['role'])])); ?>
          <li><a href="<?= e(lang_url($L, 'kontakt')) ?>#ag-<?= (int)$a['_id'] ?>"><b><?= e($a['name']) ?></b><?php if ($sub !== ''): ?><small><?= e($sub) ?></small><?php endif; ?></a></li>
<?php endforeach; ?>
        </ul>
        <a class="ft-more" href="<?= e(lang_url($L, 'kontakt')) ?>"><?= e($footer['agencies_more']) ?> →</a>
      </div>
<?php endif; ?>
    </div>
    <div class="ft-b">
      <span><?= e($footer['copyright']) ?><?php $pc = photo_credit_html($contact); if ($pc !== ''): ?> · <?= $pc ?><?php endif; ?></span>
      <nav>
        <a href="<?= e(lang_url($L, 'impressum')) ?>"><?= e($footer['foot_imprint']) ?></a>
        <a href="<?= e(lang_url($L, 'datenschutz')) ?>"><?= e($footer['foot_privacy']) ?></a>
        <button class="lk" type="button" data-consent-open><?= e($footer['media_settings']) ?></button>
      </nav>
    </div>
  </div>
</footer>
<dialog class="cdlg" id="consent-dlg" aria-labelledby="cdlg-t">
  <p id="cdlg-t" class="cdlg-t"><?= e($footer['media_settings']) ?></p>
  <p><?= e(tr('Ihre Auswahl wird nur in Ihrem Browser gespeichert.')) ?></p>
<?php foreach (['youtube' => 'YouTube', 'spotify' => 'Spotify'] as $svc => $lbl): ?>
  <div class="crow" data-svc="<?= e($svc) ?>">
    <span><b><?= e(tr($lbl)) ?></b> <em data-state data-on="<?= e(tr('erlaubt')) ?>" data-off="<?= e(tr('nicht erlaubt')) ?>"></em></span>
    <button type="button" data-toggle data-allow="<?= e(tr('Erlauben')) ?>" data-revoke="<?= e(tr('Widerrufen')) ?>"></button>
  </div>
<?php endforeach; ?>
  <form method="dialog"><button class="cdlg-x"><?= e(tr('Schließen')) ?></button></form>
</dialog>
<script src="<?= e($asset('site.js')) ?>" defer></script>
</body>
</html>
