<?php
$light    = brand_url('logo');
$dark     = brand_url('logo-dark');
$showName = (bool) jp('brandShowName');
$name     = jp('siteName');
?>
<a class="brand" href="<?= base_url('/') ?>">
    <?php if ($light || $dark): ?>
        <?php $same = ! ($light && $dark); ?>
        <img class="brand-logo brand-logo-light<?= $same ? ' brand-logo-same' : '' ?>" src="<?= esc($light ?: $dark, 'attr') ?>" alt="<?= esc($name, 'attr') ?>" decoding="async">
        <img class="brand-logo brand-logo-dark<?= $same ? ' brand-logo-same' : '' ?>" src="<?= esc($dark ?: $light, 'attr') ?>" alt="<?= esc($name, 'attr') ?>" decoding="async">
        <?php if ($showName): ?><span><?= esc($name) ?></span><?php endif; ?>
    <?php else: ?>
        <span class="brand-mark"><i class="bi bi-briefcase-fill" aria-hidden="true"></i></span>
        <span><?= esc($name) ?></span>
    <?php endif; ?>
</a>
