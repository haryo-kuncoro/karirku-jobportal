<?php if (empty($files)): ?>
    <?= view('partials/empty', ['icon' => 'bi-file-earmark-x', 'heading' => 'Tidak ada berkas terlampir']) ?>
<?php else: ?>
    <div class="d-flex flex-column gap-2">
        <?php foreach ($files as $f): ?>
            <?php $isPdf = $f->mime === 'application/pdf'; ?>
            <div class="file-row">
                <span class="file-ico"><i class="bi <?= $isPdf ? 'bi-file-earmark-pdf' : 'bi-file-earmark-image' ?>"></i></span>
                <div class="min-w-0 flex-grow-1">
                    <div class="fw-600 text-truncate"><?= esc($f->label) ?></div>
                    <div class="text-muted small-xs text-truncate"><?= esc($f->original_name) ?> · <?= esc(fmt_bytes((int) $f->size_bytes)) ?></div>
                </div>
                <div class="d-flex gap-1">
                    <a class="btn btn-soft btn-icon" href="<?= base_url('berkas/' . (int) $f->id) ?>" target="_blank" rel="noopener" title="Lihat" aria-label="Lihat <?= esc($f->label, 'attr') ?>"><i class="bi bi-eye"></i></a>
                    <a class="btn btn-soft btn-icon" href="<?= base_url('berkas/' . (int) $f->id . '?unduh=1') ?>" title="Unduh" aria-label="Unduh <?= esc($f->label, 'attr') ?>"><i class="bi bi-download"></i></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
