<?php
// Vorschaufläche eines Beitrags im Slider: Video und Audio mit Player (Vorschau in Petrol mit Play-Symbol), PDF als Vorschau-Link,
// Bilder als Galerie, sonst der externe Link. Erwartet $c (angereicherter Beitrag).
$k = (string)$c['_kind'];
$cat = $c['_cat'] !== '' ? $c['_cat'] : media_label($c['medium']);
$plate = outlet_plate((string)$c['_logo'], (string)$c['outlet'], 'lgp');
$playIc = '<svg class="pv-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>';
$tag = '<span class="pv-tag">' . icon($c['medium'], 14) . e($cat) . '</span>';
$id = (int)$c['_id'];
if ($k === 'video' || $k === 'audio'): ?>
<div class="pv pv-<?= $k ?>" data-pat="<?= e($c['_pat']) ?>" data-player>
<a class="pv-main" href="<?= e($c['_href']) ?>" target="_blank" rel="noopener noreferrer" data-play data-ev="clip" data-k="<?= $id ?>" aria-label="<?= e(tr($k === 'video' ? 'Video abspielen' : 'Audio abspielen')) ?>: <?= e($c['title']) ?>"><?= $tag ?><span class="pv-btn"><?= $playIc ?></span></a>
<?php if ($k === 'video'): ?><video class="pv-el" controls playsinline preload="none" hidden src="<?= e($c['_video']) ?>"><?= e(tr('Dein Browser kann dieses Video nicht abspielen.')) ?></video>
<?php else: ?><audio class="pv-el" controls preload="none" hidden src="<?= e($c['_audio']) ?>"><?= e(tr('Dein Browser kann diese Audiodatei nicht abspielen.')) ?></audio>
<?php endif; ?>
<?= $plate ?>
</div>
<?php elseif ($k === 'pdf'): ?>
<a class="pv pv-pdf" data-pat="<?= e($c['_pat']) ?>" href="<?= e($c['_pdf']) ?>" target="_blank" rel="noopener noreferrer" data-ev="clip" data-k="<?= $id ?>" aria-label="<?= e(tr('PDF öffnen')) ?>: <?= e($c['title']) ?>">
<?= $tag ?><span class="pv-doc"><?= icon('doc', 56) ?><b>PDF</b></span><span class="pv-open"><?= e(tr('PDF öffnen')) ?> ↗</span><?= $plate ?>
</a>
<?php elseif ($k === 'gallery'): ?>
<?php $g0 = (array)($c['gallery'][0] ?? []); $gu = upload_url((string)($g0['f'] ?? '')); ?>
<button type="button" class="pv pv-gal" data-pat="<?= e($c['_pat']) ?>" data-gal="<?= $id ?>" data-ev="clip" data-k="<?= $id ?>" aria-label="<?= e(tr($c['_cta'])) ?>: <?= e($c['title']) ?>">
<?php if ($gu !== ''): ?><img class="pv-img" src="<?= e($gu) ?>"<?= img_attrs((string)$g0['f']) ?> alt="" loading="lazy" decoding="async"><?php endif; ?>
<?= $tag ?><span class="pv-open"><?= e(tr($c['_cta'])) ?> →</span><?= $plate ?>
</button>
<?php else: $href = (string)$c['_href']; $isPlay = in_array($c['medium'], ['video', 'tv', 'film', 'camera', 'play', 'radio', 'podcast', 'live'], true); ?>
<<?= $href !== '' ? 'a href="' . e($href) . '"' . ($c['_blank'] ? ' target="_blank" rel="noopener noreferrer"' : '') . ' data-ev="clip" data-k="' . $id . '" aria-label="' . e(tr($c['_cta'])) . ': ' . e($c['title']) . '"' : 'div' ?> class="pv pv-link" data-pat="<?= e($c['_pat']) ?>">
<?= $tag ?><?php if ($isPlay): ?><span class="pv-btn"><?= $playIc ?></span><?php else: ?><span class="pv-doc"><?= icon($c['medium'], 56) ?></span><?php endif; ?><?= $plate ?>
</<?= $href !== '' ? 'a' : 'div' ?>>
<?php endif; ?>
