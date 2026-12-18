<?php if ($sec['on_about']): ?>
<section id="ueber" aria-label="<?= e(tr($sec['about_label'])) ?>">
<h2 class="sr-only"><?= e(tr($sec['about_label'])) ?></h2>
<div class="about">
<?php if ($about['headline'] !== ''): ?><p class="about-h"><?= mk($about['headline']) ?></p><?php endif; ?>
<div class="about-grid<?= $langs && $sub['lang'] ? ' has-lang' : '' ?>">
<div class="about-cols"><?php foreach ([$about['text1'], $about['text2']] as $t): if ($t === '') { continue; } ?><p><?= nl2br(e($t)) ?></p><?php endforeach; ?></div>
<?php if ($sub['lang']) { include __DIR__ . '/about-lang.php'; } ?>
</div>
<?php if ($sub['cross']) { include __DIR__ . '/about-cross.php'; } ?>
</div>
</section>
<?php endif; ?>
