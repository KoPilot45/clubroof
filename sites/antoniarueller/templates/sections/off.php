<?php if ($off && $sec['on_off']): ?>
<section id="offtherecord" aria-label="<?= e(tr($sec['off_label'])) ?>">
<h2 class="big-h" style="margin-bottom:16px"><span class="oh1">Off <span class="the">the<span class="strike" aria-hidden="true"></span></span></span> <span class="oh2">record</span></h2>
<p class="muted" style="margin:0 0 32px;font-size:12px;letter-spacing:.05em;text-transform:uppercase;font-family:var(--mono)"><?= e($sec['off_hint']) ?></p>
<dl class="off">
<?php foreach ($off as $o): ?><div class="off-r"><dt><?= e($o['question']) ?></dt><dd><button type="button" class="ar-redact"><?= e($o['answer']) ?></button></dd></div>
<?php endforeach; ?>
</dl>
</section>
<?php endif; ?>
