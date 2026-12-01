<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="mb-3"><a class="small fw-600" href="<?= base_url(($pfx ?? 'perusahaan') . '/lowongan/' . (int) $app->job_id . '/pelamar') ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke daftar pelamar</a></div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3"><div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div class="d-flex gap-3 align-items-center min-w-0">
                    <?= avatar_html((int) $app->applicant_id, $app->applicant_name, $app->applicant_avatar, 'lg', 'avatar-ring') ?>
                    <div class="min-w-0">
                        <h2 class="h5 fw-bold mb-0"><?= esc($app->applicant_name) ?></h2>
                        <div class="text-muted small"><?= esc($app->headline ?: 'Pencari kerja') ?></div>
                    </div>
                </div>
                <div><?= app_status_badge($app->status) ?></div>
            </div>
            <dl class="row kv mb-0">
                <dt class="col-sm-4">Melamar untuk</dt><dd class="col-sm-8 fw-600"><?= esc($app->job_title) ?></dd>
                <dt class="col-sm-4">Dikirim</dt><dd class="col-sm-8"><?= esc(tgl($app->created_at, true)) ?></dd>
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><a href="mailto:<?= esc($app->applicant_email, 'attr') ?>"><?= esc($app->applicant_email) ?></a></dd>
                <?php if ($app->phone): ?><dt class="col-sm-4">Telepon</dt><dd class="col-sm-8"><?= esc($app->phone) ?></dd><?php endif; ?>
                <?php if ($app->applicant_location): ?><dt class="col-sm-4">Domisili</dt><dd class="col-sm-8"><?= esc($app->applicant_location) ?></dd><?php endif; ?>
                <?php if ($app->summary): ?><dt class="col-sm-4">Ringkasan</dt><dd class="col-sm-8"><div class="prose"><?= multiline($app->summary) ?></div></dd><?php endif; ?>
                <?php if ($app->cover_letter): ?><dt class="col-sm-4">Surat lamaran</dt><dd class="col-sm-8"><div class="prose"><?= multiline($app->cover_letter) ?></div></dd><?php endif; ?>
            </dl>
        </div></div>

        <div class="card"><div class="card-header">Berkas terlampir</div><div class="card-body"><?= view('partials/file_list', ['files' => $files]) ?></div></div>
    </div>

    <div class="col-lg-4">
        <div class="card sticky-side"><div class="card-body p-4">
            <h3 class="h6 fw-bold mb-3">Keputusan</h3>

            <?php if ($app->decided_at): ?>
                <div class="small text-muted mb-3">Diputuskan <?= esc(tgl($app->decided_at, true)) ?></div>
            <?php endif; ?>
            <?php if (! empty($app->company_note)): ?>
                <div class="diff-box mb-3"><div class="fw-600 small mb-1">Catatan terkirim</div><?= multiline($app->company_note) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= base_url(($pfx ?? 'perusahaan') . '/pelamar/' . (int) $app->id . '/keputusan') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="note" value="">
                <div class="d-grid gap-2">
                    <button type="submit" name="decision" value="accepted" class="btn btn-success"
                            data-confirm="<?= esc('Pelamar ' . $app->applicant_name . ' akan dinyatakan DITERIMA dan dapat melihat keputusan ini di riwayat lamarannya.', 'attr') ?>"
                            data-confirm-title="Terima pelamar?" data-confirm-btn="Ya, terima" data-confirm-icon="question" data-confirm-input="note">
                        <i class="bi bi-check-circle me-1"></i>Terima pelamar
                    </button>
                    <button type="submit" name="decision" value="rejected" class="btn btn-outline-danger"
                            data-confirm="<?= esc('Pelamar ' . $app->applicant_name . ' akan dinyatakan DITOLAK dan dapat melihat keputusan ini di riwayat lamarannya.', 'attr') ?>"
                            data-confirm-title="Tolak pelamar?" data-confirm-btn="Ya, tolak" data-confirm-tone="danger" data-confirm-input="note">
                        <i class="bi bi-x-circle me-1"></i>Tolak pelamar
                    </button>
                    <?php if ($app->status === 'pending'): ?>
                        <button type="submit" name="decision" value="reviewed" class="btn btn-soft"><i class="bi bi-eye me-1"></i>Tandai sudah ditinjau</button>
                    <?php endif; ?>
                </div>
            </form>
            <div class="text-muted small-xs mt-3">Catatan pada dialog konfirmasi bersifat opsional dan dapat dilihat pelamar.</div>
        </div></div>
    </div>
</div>

<?= $this->endSection() ?>
