<?php
/** Media & Galerie: YouTube-Playlist und Spotify (erst nach Einwilligung) und die Foto-Galerie mit Lightbox. */
$L = current_lang();
$vids = videos_shown();
$gal = items_shown('gallery');
$cu = safe_url((string)$integ['channel_url']);
$spId = trim((string)$media['spotify_artist']);
$privacy = lang_url($L, 'datenschutz');
$thumbOf = fn(array $v) => upload_url((string)$v['thumb']);
$thumbSm = fn(array $v) => (string)$v['thumb'] === '' ? '' : youtube_thumb_small((string)$v['thumb']);
/** Karte der Einwilligung über einem Bereich. */
$overlay = function (string $svc, string $title, string $text, string $yes) use ($consent, $privacy, $L): void { ?>
      <div class="ov" data-ov="<?= e($svc) ?>">
        <div class="ov-card" role="group" aria-labelledby="ov-<?= e($svc) ?>-t">
          <h2 id="ov-<?= e($svc) ?>-t"><?= e($title) ?></h2>
          <p><?= e($text) ?> <a href="<?= e($privacy) ?>"><?= e(tr('Datenschutz')) ?></a></p>
          <label class="ov-al"><input type="checkbox" data-always><span><?= e(($svc === 'youtube' ? 'YouTube ' : 'Spotify ') . $consent['always']) ?></span></label>
          <div class="ov-b"><button type="button" class="ov-no" data-no><?= e($consent['no']) ?></button><button type="button" class="ov-yes" data-yes><?= e($yes) ?></button></div>
        </div>
        <button type="button" class="ov-again" data-again hidden><?= e(tr('Zustimmung ändern')) ?></button>
      </div>
<?php };
?>
<section class="media-ink">
  <div class="wrap">
    <h1 class="pg-title"><?= e($pages['media_title']) ?></h1>
<?php if (trim((string)$pages['media_intro']) !== ''): ?><p class="pg-intro" style="color:var(--on-ink-mute)"><?= e($pages['media_intro']) ?></p><?php endif; ?>
<?php if ($vids): $first = $vids[0]; ?>
    <div class="vid" data-consent="youtube" data-videos>
      <div class="vid-main" data-stage>
        <?php if ($thumbOf($first) !== ''): ?><img class="vid-thumb" src="<?= e($thumbOf($first)) ?>" alt="" width="640" height="360" fetchpriority="high" data-thumb><?php endif; ?>
        <div class="vid-cap" data-cap><?= e($first['_title']) ?></div>
      </div>
      <div class="vid-list">
        <h2><span><?= e(tr('Alle Videos')) ?></span><span><?= count($vids) ?></span></h2>
        <div class="vid-scroll">
<?php foreach ($vids as $i => $v): ?>
          <button type="button" class="vid-it<?= $i === 0 ? ' on' : '' ?>" data-id="<?= e($v['yt_id']) ?>" data-title="<?= e($v['_title']) ?>" data-img="<?= e($thumbOf($v)) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
            <?php if ($thumbOf($v) !== ''): ?><img src="<?= e($thumbSm($v)) ?>" alt="" loading="lazy" decoding="async" width="92" height="52"><?php else: ?><span class="vid-ph"></span><?php endif; ?>
            <span><?= e($v['_title']) ?><br><small><?= e(preg_match('~^(\d{4})-(\d{2})-(\d{2})$~', (string)$v['yt_date'], $d) ? month_names()[(int)$d[2] - 1] . ' ' . $d[1] : '') ?></small></span>
          </button>
<?php endforeach; ?>
        </div>
      </div>
<?php $overlay('youtube', (string)$consent['yt_title'], (string)$consent['yt_text'], (string)$consent['yes_yt']); ?>
    </div>
<?php else: ?>
    <p class="pg-intro" style="color:var(--on-ink-mute);margin-top:28px"><?= e(tr('Keine Videos gefunden.')) ?></p>
<?php endif; ?>
<?php if ($cu): ?><p style="margin-top:28px"><a class="link" href="<?= e($cu) ?>" target="_blank" rel="noopener noreferrer"><?= e($media['channel_link']) ?></a></p><?php endif; ?>
  </div>
</section>

<?php if ($spId !== '' && preg_match('~^[A-Za-z0-9]{10,40}$~', $spId)): ?>
<section class="sec" style="padding-bottom:0">
  <div class="wrap">
    <div class="sec-h"><h2><?= e($media['spotify_title']) ?></h2></div>
    <div class="sp" data-consent="spotify" data-spotify="<?= e($spId) ?>">
      <div class="sp-ph" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
<?php $overlay('spotify', (string)$consent['sp_title'], (string)$consent['sp_text'], (string)$consent['yes_sp']); ?>
    </div>
    <p style="margin-top:14px"><a class="link" href="https://open.spotify.com/artist/<?= e($spId) ?>" target="_blank" rel="noopener noreferrer"><?= e(tr('Auf Spotify anhören')) ?></a></p>
  </div>
</section>
<?php endif; ?>

<section class="sec">
  <div class="wrap">
    <div class="sec-h"><h2><?= e($media['gallery_title']) ?></h2></div>
<?php if ($gal): ?>
<?php $cr = array_values(array_unique(array_filter(array_map(fn($g) => trim((string)$g['credit']), $gal)))); if (count($cr) === 1): $c1 = array_values(array_filter($gal, fn($g) => trim((string)$g['credit']) === $cr[0]))[0]; $cl = safe_url((string)$c1['credit_url']); ?>
    <p class="credit credit-top"><?= e(tr('Fotos:')) ?> <?php if ($cl): ?><a href="<?= e($cl) ?>" target="_blank" rel="noopener noreferrer"><?= e($cr[0]) ?></a><?php else: ?><?= e($cr[0]) ?><?php endif; ?></p>
<?php endif; ?>
    <div class="gal" data-gallery>
<?php foreach ($gal as $g): ?>
      <a href="<?= e(upload_url((string)$g['image'])) ?>" data-alt="<?= e($g['alt']) ?>" data-credit="<?= e($g['credit']) ?>"><?= pic((string)$g['image'], (string)$g['alt'], '', '(max-width: 480px) 100vw, (max-width: 860px) 50vw, 33vw') ?></a>
<?php endforeach; ?>
    </div>
<?php endif; ?>
  </div>
</section>
