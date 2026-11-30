<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="mb-3"><a class="small fw-600" href="<?= base_url('pelamar/lamaran') ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke riwayat</a></div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div class="min-w-0">
                    <h2 class="h5 fw-bold mb-1"><?= esc($app->title) ?></h2>
                    <div class="text-muted"><?= esc($app->company_name) ?> · <?= esc($app->location) ?></div>
                </div>
                <div><?= app_status_badge($app->status) ?></div>
            </div>
            <dl class="row kv mb-0">
                <dt class="col-sm-4">Dikirim</dt><dd class="col-sm-8"><?= esc(tgl($app->created_at, true)) ?></dd>
                <?php if ($app->decided_at): ?>
                    <dt class="col-sm-4">Diputuskan</dt><dd class="col-sm-8"><?= esc(tgl($app->decided_at, true)) ?></dd>
                <?php endif; ?>
                <?php if (! empty($app->cover_letter)): ?>
                    <dt class="col-sm-4">Surat lamaran</dt><dd class="col-sm-8"><div class="prose"><?= multiline($app->cover_letter) ?></div></dd>
                <?php endif; ?>
            </dl>
        </div></div>

        <?php if (! empty($app->company_note) && in_array($app->status, ['accepted', 'rejected'], true)): ?>
            <div class="alert <?= $app->status === 'accepted' ? 'alert-success' : 'alert-secondary' ?>">
                <div class="fw-600 mb-1"><i class="bi bi-chat-left-text me-1"></i>Catatan dari perusahaan</div>
                <?= multiline($app->company_note) ?>
            </div>
        <?php endif; ?>

        <div class="card"><div class="card-header">Berkas terlampir</div><div class="card-body"><?= view('partials/file_list', ['files' => $files]) ?></div></div>
    </div>

    <div class="col-lg-4">
        <div class="card"><div class="card-body p-4">
            <h3 class="h6 fw-bold mb-3">Tindakan</h3>
            <?php if (! $app->job_deleted): ?>
                <a class="btn btn-soft w-100 mb-2" href="<?= base_url('lowongan/' . $app->job_token) ?>"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat lowongan</a>
            <?php endif; ?>
            <?php if (in_array($app->status, ['pending', 'reviewed'], true)): ?>
                <form method="post" action="<?= base_url('pelamar/lamaran/' . (int) $app->id . '/batal') ?>"
                      data-confirm="Lamaran ini akan dibatalkan dan perusahaan tidak lagi melihatnya. Anda dapat melamar ulang selama lowongan masih dibuka."
                      data-confirm-title="Batalkan lamaran?" data-confirm-btn="Ya, batalkan" data-confirm-tone="danger">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i>Batalkan lamaran</button>
                </form>
            <?php else: ?>
                <div class="text-muted small">Lamaran yang sudah diputuskan tidak dapat dibatalkan.</div>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<?= $this->endSection() ?>
