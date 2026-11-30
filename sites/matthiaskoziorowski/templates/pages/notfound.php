<?php $L = current_lang(); ?>
<section class="pg-hero"><div class="wrap">
  <h1 class="pg-title"><?= e(tr('Seite nicht gefunden')) ?></h1>
  <p class="pg-intro"><?= e(tr('Der Link ist vielleicht veraltet oder falsch geschrieben. Hier geht es weiter:')) ?></p>
  <p style="margin-top:24px"><a class="link" href="<?= e(lang_url($L, 'home')) ?>"><?= e(tr('Zur Startseite')) ?></a></p>
</div></section>
<div style="height:120px"></div>
