<?php // Stationen als schlichte Liste: Zeitraum links, Redaktion mit kleinem Logo, Rolle und Schwerpunkte rechts. ?>
<div class="stl" id="rf">
<?php foreach ($cvGroups as $year => $rows): foreach ($rows as $r):
    $when = cv_when($r, tr($sec['cv_since']));
    $lu = (string)$r['_logo'] !== '' ? upload_url((string)$r['_logo']) : '';
    $org = (string)$r['org'] !== '' ? (string)$r['org'] : (string)$r['role'];
?>
<div class="st">
<div class="when"><?= e($when) ?></div>
<div>
<div class="org"><b><?= e($org) ?></b><?php if ($lu !== ''): ?><img src="<?= e($lu) ?>"<?= img_attrs((string)$r['_logo']) ?> alt="" loading="lazy" decoding="async"><?php endif; ?></div>
<?php if ($r['role'] !== '' && (string)$r['org'] !== ''): ?><span class="role"><?= e($r['role']) ?></span><?php endif; ?>
<?php if (trim((string)$r['desk']) !== ''): ?><p><?= e($r['desk']) ?></p><?php endif; ?>
</div>
</div>
<?php endforeach; endforeach; ?>
<?php if ($before): ?>
<div class="before"><b><?= e($sec['cv_before']) ?></b>
<?php foreach ($before as $b): ?><span class="yb-r"><?= mk($b['text']) ?><?php if ($b['side'] !== ''): ?> <em><?= e($b['side']) ?></em><?php endif; ?></span>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
