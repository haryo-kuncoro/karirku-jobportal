<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $pfx = $pfx ?? 'perusahaan'; $base = $job ? $pfx . '/lowongan/' . (int) $job->id . '/pelamar' : $pfx . '/pelamar'; ?>

<?php if ($job): ?>
    <div class="mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><a class="small fw-600" href="<?= base_url($pfx . '/lowongan') ?>"><i class="bi bi-arrow-left me-1"></i>Semua lowongan</a>
            <h2 class="h5 fw-bold mt-1 mb-0"><?= esc($job->title) ?></h2></div>
        <div><?= job_status_badge($job->status, $job->deadline) ?></div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form class="row g-2" method="get" action="<?= base_url($base) ?>">
            <div class="col-md-6"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari nama, email, atau lowongan…" aria-label="Cari"></div>
            <div class="col-md-3">
                <select class="form-select" name="status" data-autosubmit aria-label="Filter status">
                    <option value="">Semua status</option>
                    <?php foreach (['pending' => 'Menunggu', 'reviewed' => 'Ditinjau', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'] as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url($base) ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Pelamar</th><?php if (! $job): ?><th>Lowongan</th><?php endif; ?><th>Masuk</th><th class="text-center">Berkas</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $a): ?>
                    <tr>
                        <td><div class="d-flex align-items-center gap-2"><?= avatar_html((int) $a->applicant_id, $a->applicant_name, $a->applicant_avatar) ?><div class="min-w-0"><div class="fw-600"><?= esc($a->applicant_name) ?></div><div class="text-muted small-xs"><?= esc($a->applicant_email) ?></div></div></div></td>
                        <?php if (! $job): ?><td><?= esc($a->job_title) ?></td><?php endif; ?>
                        <td class="text-nowrap"><?= esc(tgl($a->created_at, true)) ?></td>
                        <td class="text-center"><span class="chip"><i class="bi bi-paperclip"></i><?= (int) $a->total_files ?></span></td>
                        <td><?= app_status_badge($a->status) ?></td>
                        <td class="text-end"><a class="btn btn-soft btn-sm" href="<?= base_url($pfx . '/pelamar/' . (int) $a->id) ?>">Tinjau</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-people', 'heading' => 'Belum ada pelamar', 'text' => 'Pelamar akan muncul di sini setelah ada yang melamar.']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
