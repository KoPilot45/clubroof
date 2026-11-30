<?php /** Impressum und Datenschutz */ ?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e($pageName) ?></h1>
  <?php $legalBody = preg_replace('~^\s*<h2[^>]*>\s*' . preg_quote(htmlspecialchars((string)$pageName, ENT_QUOTES), '~') . '\s*</h2>~u', '', (string)$legalBody, 1); ?>
  <div class="legal" style="margin-top:28px"><?= $legalBody ?></div>
</div></section>
<div style="height:72px"></div>
