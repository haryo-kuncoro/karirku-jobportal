<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $maxKb = (int) jp('maxUploadKb'); ?>

<div class="row g-3">
    <div class="col-lg-8">
        <form class="card" method="post" action="<?= base_url('pelamar/lamar/' . $job->public_token) ?>" enctype="multipart/form-data" novalidate
              data-confirm="Pastikan data dan berkas sudah benar. Lamaran yang sudah dikirim tidak dapat diubah, hanya dapat dibatalkan selama belum diputuskan."
              data-confirm-title="Kirim lamaran?" data-confirm-btn="Ya, kirim lamaran" data-confirm-tone="accent" data-confirm-icon="question">
            <?= csrf_field() ?>
            <div class="card-body p-4">
                <?php $me = auth_user(); ?>
                <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded-3" style="background:var(--surface-2)">
                    <?= avatar_html((int) $me->id, $me->name, $me->avatar ?? null, 'md') ?>
                    <div class="small">
                        <?php if (! empty($me->avatar)): ?>
                            Perusahaan akan melihat <strong>foto profil</strong> Anda bersama lamaran ini. <a href="<?= base_url('pelamar/profil') ?>">Ganti foto</a>
                        <?php else: ?>
                            Anda belum punya foto profil. Perusahaan melihat foto pelamar di lamaran — <a href="<?= base_url('pelamar/profil') ?>">tambahkan foto</a> agar profil lebih meyakinkan.
                        <?php endif; ?>
                    </div>
                </div>
                <h2 class="h5 fw-bold mb-1">Formulir lamaran</h2>
                <p class="text-muted small mb-4">Unggah berkas yang diminta perusahaan (PDF, JPG, atau PNG, maks. <?= esc(\App\Libraries\FileStore::humanKb($maxKb)) ?> per berkas).</p>

                <?php if ($docs): ?>
                    <div class="d-flex flex-column gap-3 mb-4">
                        <?php foreach ($docs as $d): $key = 'doc_' . (int) $d->id; ?>
                            <div>
                                <label class="form-label" for="<?= $key ?>">
                                    <?= esc($d->label) ?>
                                    <?= (int) $d->is_required ? '<span class="text-danger">*</span>' : '<span class="text-muted fw-normal">(opsional)</span>' ?>
                                </label>
                                <input type="file" class="form-control<?= is_invalid($key) ?>" id="<?= $key ?>" name="<?= $key ?>"
                                       accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-max-kb="<?= $maxKb ?>" <?= (int) $d->is_required ? 'required' : '' ?>>
                                <?= field_error($key) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info small">Perusahaan tidak meminta berkas tambahan untuk lowongan ini.</div>
                <?php endif; ?>

                <div class="mb-2">
                    <label class="form-label" for="cover_letter">Surat lamaran / pesan untuk perusahaan <span class="text-muted fw-normal">(opsional)</span></label>
                    <textarea id="cover_letter" name="cover_letter" rows="6" maxlength="3000" class="form-control<?= is_invalid('cover_letter') ?>" placeholder="Perkenalkan diri dan jelaskan mengapa Anda cocok untuk posisi ini."><?= esc(old('cover_letter')) ?></textarea>
                    <?= field_error('cover_letter') ?>
                </div>
            </div>
            <div class="card-footer bg-transparent d-flex flex-wrap gap-2 justify-content-between p-3">
                <a class="btn btn-soft" href="<?= base_url('lowongan/' . $job->public_token) ?>"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                <button class="btn btn-accent" type="submit"><i class="bi bi-send me-1"></i>Kirim lamaran</button>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card"><div class="card-body p-4">
            <div class="d-flex gap-3 mb-3">
                <?= company_logo((int) $job->company_id, $job->company_logo, $job->company_name) ?>
                <div class="min-w-0">
                    <div class="fw-bold"><?= esc($job->title) ?></div>
                    <div class="text-muted small"><?= esc($job->company_name) ?></div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="chip"><i class="bi bi-geo-alt"></i><?= esc($job->location) ?></span>
                <span class="chip"><i class="bi bi-clock"></i><?= esc(job_type_label($job->job_type)) ?></span>
            </div>
            <div class="salary small"><?= esc(salary_range($job->salary_min, $job->salary_max)) ?></div>
            <?php if ($job->deadline): ?><div class="text-muted small mt-2">Batas lamaran: <?= esc(tgl($job->deadline)) ?></div><?php endif; ?>
        </div></div>
    </div>
</div>

<?= $this->endSection() ?>
