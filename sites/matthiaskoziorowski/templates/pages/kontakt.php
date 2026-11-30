<?php /** Kontakt: Agenturen, direkter Kontakt (Formular folgt in Phase 3). */
$ags = items_shown('agencies');
$mail = trim((string)$contact['email']);
?>
<?php $band = upload_url((string)$pages['contact_photo']) !== ''; ?>
<?php if ($band): ?>
<section class="band">
  <?= pic((string)$pages['contact_photo'], (string)$pages['contact_photo_alt'], 'band-img', '100vw', true, (string)($pages['contact_photo_focus'] ?? '')) ?>
  <div class="band-fade"></div>
  <div class="wrap band-in">
    <h1 class="pg-title"><?= e($pages['contact_title']) ?></h1>
<?php if (trim((string)$pages['contact_intro']) !== ''): ?><p class="band-sub"><?= e($pages['contact_intro']) ?></p><?php endif; ?>
  </div>
</section>
<section class="pg-hero pg-after-band"><div class="wrap">
<?php else: ?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pages['contact_title']) ?></h1>
<?php if (trim((string)$pages['contact_intro']) !== ''): ?><p class="pg-intro"><?= e($pages['contact_intro']) ?></p><?php endif; ?>
<?php endif; ?>
<?php if ($ags): ?>
  <div class="ag">
<?php foreach ($ags as $a): ?>
    <div class="ag-c">
      <?php if (trim((string)$a['role']) !== ''): ?><div class="eyebrow"><?= e($a['role']) ?></div><?php endif; ?>
      <h2><?= e($a['name']) ?></h2>
      <?php if (trim((string)$a['person']) !== ''): ?><div class="sub"><?= e($a['person']) ?></div><?php endif; ?>
      <address><?= addr_html((string)$a['address']) ?><?php foreach (['phone', 'mobile'] as $f): if (trim((string)$a[$f]) !== ''): ?><br><?= e($a[$f]) ?><?php endif; endforeach; ?><?php if (str_contains((string)$a['email'], '@')): ?><br><?= mail_span(trim((string)$a['email'])) ?><?php endif; ?></address>
      <?php $u = safe_url((string)$a['url']); if ($u): ?><a class="link" href="<?= e($u) ?>" data-ev="agency:<?= (int)$a['_id'] ?>" target="_blank" rel="noopener noreferrer"><?= e(preg_replace('~^https?://(www\.)?|/$~', '', $u)) ?></a><?php endif; ?>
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
    <form class="fm" id="formular" method="post" action="<?= e(lang_url($L, 'kontakt')) ?>#formular" novalidate>
      <h2 style="font-size:34px;margin-bottom:22px"><?= e($contact['form_title']) ?></h2>
<?php if ($formSent): ?><p class="ok" role="status"><?= e($contact['form_sent']) ?></p><?php endif; ?>
<?php if ($formResult && $formResult['error'] !== ''): ?><p class="err" role="alert"><?= e(tr($formResult['error'])) ?></p><?php endif; ?>
<?php $fv = $formResult['values'] ?? []; ?>
      <div class="fm-r">
        <div><label class="l" for="f-name"><?= e(tr('Name')) ?> *</label><input id="f-name" name="name" type="text" required maxlength="120" autocomplete="name" value="<?= e($fv['name'] ?? '') ?>"></div>
        <div><label class="l" for="f-mail"><?= e(tr('E-Mail')) ?> *</label><input id="f-mail" name="email" type="email" required maxlength="160" autocomplete="email" value="<?= e($fv['email'] ?? '') ?>"></div>
      </div>
      <div class="f"><label class="l" for="f-sub"><?= e(tr('Betreff')) ?> *</label><input id="f-sub" name="subject" type="text" required maxlength="160" value="<?= e($fv['subject'] ?? '') ?>"></div>
      <div class="f"><label class="l" for="f-msg"><?= e(tr('Nachricht')) ?> *</label><textarea id="f-msg" name="message" required maxlength="5000"><?= e($fv['message'] ?? '') ?></textarea></div>
      <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <input type="hidden" name="t" value="<?= e(contact_token()) ?>">
      <div class="f"><label class="pv" for="f-priv"><input id="f-priv" name="privacy" type="checkbox" value="1" required><span><?= str_replace('{link}', '<a href="' . e(lang_url($L, 'datenschutz')) . '" target="_blank" rel="noopener" style="color:var(--gold-d);border-bottom:1px solid var(--gold-d)">' . e(tr('Datenschutzerklärung')) . '</a>', e(tr('Ich habe die {link} gelesen und bin mit der Verarbeitung meiner Angaben zur Beantwortung einverstanden.'))) ?> *</span></label></div>
      <div class="f" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap"><button class="btn" type="submit"><?= e(tr('Absenden')) ?></button><span style="font-size:12px;color:var(--mute)">* <?= e(tr('Pflichtfelder')) ?></span></div>
    </form>
  </div>
</div></section>
<div style="height:72px"></div>
