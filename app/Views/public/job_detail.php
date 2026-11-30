<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $me = auth_user(); ?>

<div class="container pt-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= base_url('lowongan') ?>">Lowongan</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= esc(mb_strimwidth($job->title, 0, 60, '…')) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-3"><div class="card-body p-4">
                <div class="d-flex gap-3 align-items-start">
                    <?= company_logo((int) $job->company_id, $job->company_logo, $job->company_name, 'lg') ?>
                    <div class="min-w-0">
                        <h1 class="h3 fw-bold mb-1"><?= esc($job->title) ?></h1>
                        <div class="text-muted"><?= esc($job->company_name) ?><?php if ($job->company_industry): ?> · <?= esc($job->company_industry) ?><?php endif; ?></div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="chip"><i class="bi bi-geo-alt"></i><?= esc($job->location) ?></span>
                    <span class="chip"><i class="bi bi-clock"></i><?= esc(job_type_label($job->job_type)) ?></span>
                    <?php if ($job->category_name): ?><span class="chip"><i class="bi bi-tag"></i><?= esc($job->category_name) ?></span><?php endif; ?>
                    <?php if ($job->deadline): ?><span class="chip"><i class="bi bi-calendar-event"></i>Batas <?= esc(tgl($job->deadline)) ?></span><?php endif; ?>
                </div>
                <div class="salary fs-5 mt-3"><i class="bi bi-cash-stack me-1"></i><?= esc(salary_range($job->salary_min, $job->salary_max)) ?></div>
                <div class="text-muted small mt-1">Diposting <?= esc(ago($job->created_at)) ?></div>
            </div></div>

            <div class="card mb-3"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Deskripsi pekerjaan</h2>
                <div class="prose"><?= multiline($job->description) ?></div>
                <?php if (! empty($job->requirements)): ?>
                    <h2 class="h5 fw-bold mt-4 mb-3">Persyaratan</h2>
                    <div class="prose"><?= multiline($job->requirements) ?></div>
                <?php endif; ?>
            </div></div>

            <?php if (! empty($job->company_description)): ?>
            <div class="card"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Tentang <?= esc($job->company_name) ?></h2>
                <div class="prose"><?= multiline($job->company_description) ?></div>
                <?php if (! empty($job->company_website) && preg_match('#^https?://#i', $job->company_website)): ?>
                    <a class="d-inline-block mt-3 small fw-600" href="<?= esc($job->company_website, 'attr') ?>" target="_blank" rel="noopener noreferrer nofollow"><i class="bi bi-globe2 me-1"></i>Kunjungi website</a>
                <?php endif; ?>
            </div></div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="sticky-side">
                <div class="card mb-3"><div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">Berkas yang diperlukan</h2>
                    <?php if ($docs): ?>
                        <ul class="list-unstyled mb-0 small">
                            <?php foreach ($docs as $d): ?>
                                <li class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span><i class="bi bi-file-earmark-text text-orange me-1"></i><?= esc($d->label) ?></span>
                                    <?= (int) $d->is_required ? badge('Wajib', 'accent') : badge('Opsional', 'secondary') ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="text-muted small-xs mt-2">Format PDF, JPG, atau PNG — maksimal <?= esc(\App\Libraries\FileStore::humanKb(jp('maxUploadKb'))) ?> per berkas.</div>
                    <?php else: ?>
                        <div class="text-muted small">Perusahaan tidak meminta berkas tambahan.</div>
                    <?php endif; ?>
                </div></div>

                <div class="card"><div class="card-body p-4">
                    <?php if (! $me): ?>
                        <p class="small text-muted">Masuk atau daftar sebagai pencari kerja untuk melamar posisi ini.</p>
                        <div class="d-grid gap-2">
                            <a class="btn btn-accent btn-lg" href="<?= base_url('pelamar/lamar/' . $job->public_token) ?>"><i class="bi bi-send me-1"></i>Lamar Sekarang</a>
                            <a class="btn btn-soft" href="<?= base_url('daftar?sebagai=job_seeker') ?>">Belum punya akun? Daftar</a>
                        </div>
                    <?php elseif ($me->role === 'job_seeker'): ?>
                        <?php if ($applied): ?>
                            <div class="alert alert-success small mb-3"><i class="bi bi-check2-circle me-1"></i>Anda sudah melamar posisi ini.</div>
                            <a class="btn btn-soft w-100" href="<?= base_url('pelamar/lamaran') ?>">Lihat riwayat lamaran</a>
                        <?php else: ?>
                            <div class="d-grid"><a class="btn btn-accent btn-lg" href="<?= base_url('pelamar/lamar/' . $job->public_token) ?>"><i class="bi bi-send me-1"></i>Lamar Sekarang</a></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-info small mb-0">Hanya akun <strong>Pencari Kerja</strong> yang dapat melamar lowongan.</div>
                    <?php endif; ?>
                </div></div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
