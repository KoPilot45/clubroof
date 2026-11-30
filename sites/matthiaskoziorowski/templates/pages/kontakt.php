<?php /** Kontakt: Agenturen, direkter Kontakt (Formular folgt in Phase 3). */
$ags = items_shown('agencies');
$mail = trim((string)$contact['email']);
?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['contact_title']) ?></h1>
<?php if (trim((string)$pages['contact_intro']) !== ''): ?><p class="pg-intro"><?= e($pages['contact_intro']) ?></p><?php endif; ?>
<?php if ($ags): ?>
  <div class="ag">
<?php foreach ($ags as $a): ?>
    <div class="ag-c">
      <?php if (trim((string)$a['role']) !== ''): ?><div class="eyebrow"><?= e($a['role']) ?></div><?php endif; ?>
      <h2><?= e($a['name']) ?></h2>
      <?php if (trim((string)$a['person']) !== ''): ?><div class="sub"><?= e($a['person']) ?></div><?php endif; ?>
      <address><?= addr_html((string)$a['address']) ?><?php foreach (['phone', 'mobile'] as $f): if (trim((string)$a[$f]) !== ''): ?><br><?= e($a[$f]) ?><?php endif; endforeach; ?><?php if (str_contains((string)$a['email'], '@')): ?><br><?= mail_span(trim((string)$a['email'])) ?><?php endif; ?></address>
      <?php $u = safe_url((string)$a['url']); if ($u): ?><a class="link" href="<?= e($u) ?>" target="_blank" rel="noopener noreferrer"><?= e(preg_replace('~^https?://(www\.)?|/$~', '', $u)) ?></a><?php endif; ?>
    </div>
<?php endforeach; ?>
  </div>
<?php endif; ?>
  <div class="direct">
    <div class="direct-a">
      <h2><?= e($contact['direct_title']) ?></h2>
      <address><?= addr_html((string)$contact['address']) ?></address>
      <address style="margin-top:14px"><?= e($contact['phone']) ?><?php if (str_contains($mail, '@')): ?><br><?= mail_span($mail) ?><?php endif; ?></address>
<?php if (trim((string)$contact['photo_name']) !== ''): $pu = safe_url((string)$contact['photo_url']); ?>
      <div class="ph"><?= e($contact['photo_label']) ?><br><?php if ($pu): ?><a href="<?= e($pu) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--gold-d);border-bottom:1px solid var(--gold-d)"><?= e($contact['photo_name']) ?></a><?php else: ?><?= e($contact['photo_name']) ?><?php endif; ?>, Düsseldorf</div>
<?php endif; ?>
    </div>
    <div class="fm"><p class="empty" style="margin-top:0"><?= e($contact['form_title']) ?></p></div>
  </div>
</div></section>
<div style="height:72px"></div>
