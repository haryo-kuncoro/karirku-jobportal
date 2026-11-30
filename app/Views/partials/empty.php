<div class="empty-state">
    <i class="bi <?= esc($icon ?? 'bi-inbox', 'attr') ?>"></i>
    <div class="fw-600 text-body"><?= esc($heading ?? 'Belum ada data') ?></div>
    <?php if (! empty($text)): ?><div class="small mt-1"><?= esc($text) ?></div><?php endif; ?>
</div>
