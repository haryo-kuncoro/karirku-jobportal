<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $me = auth_user(); ?>

<div class="card">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-lg">
                <form class="row g-2" method="get" action="<?= base_url('admin/pengguna') ?>">
                    <div class="col-md-4"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari nama, email, perusahaan…" aria-label="Cari"></div>
                    <div class="col-md-3">
                        <select class="form-select" name="role" data-autosubmit aria-label="Filter peran">
                            <option value="">Semua peran</option>
                            <?php foreach ($roles as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= esc(role_label($r)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="aktif" data-autosubmit aria-label="Filter status">
                            <option value="">Semua</option>
                            <option value="1" <?= $active === '1' ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= $active === '0' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                        <?php if ($q !== '' || $role !== '' || $active !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url('admin/pengguna') ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-lg-auto"><a class="btn btn-accent w-100" href="<?= base_url('admin/pengguna/baru') ?>"><i class="bi bi-plus-lg me-1"></i>Tambah pengguna</a></div>
        </div>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th>Login terakhir</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $u): $self = (int) $u->id === (int) $me->id; ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?= avatar_html((int) $u->id, $u->name, $u->avatar ?? null) ?>
                                <div class="min-w-0">
                                    <div class="fw-600"><?= esc($u->name) ?><?= $self ? ' <span class="text-muted small-xs">(Anda)</span>' : '' ?></div>
                                    <div class="text-muted small-xs"><?= esc($u->email) ?><?= $u->company_name ? ' · ' . esc($u->company_name) : '' ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= badge(role_label($u->role), $u->role === 'superadmin' ? 'danger' : ($u->role === 'admin' ? 'primary' : ($u->role === 'company' ? 'accent' : 'secondary'))) ?></td>
                        <td>
                            <?= active_badge($u->is_active) ?>
                            <?php if ($u->role === 'job_seeker'): ?>
                                <?= empty($u->email_verified_at) ? badge('Email belum verifikasi', 'warning', 'bi-envelope-exclamation') : '' ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap small"><?= $u->last_login_at ? esc(tgl($u->last_login_at, true)) : '<span class="text-muted">Belum pernah</span>' ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-soft btn-icon" href="<?= base_url('admin/pengguna/' . (int) $u->id . '/ubah') ?>" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
                            <?php if ($u->role === 'job_seeker' && empty($u->email_verified_at)): ?>
                                <form class="d-inline" method="post" action="<?= base_url('admin/pengguna/' . (int) $u->id . '/verifikasi-email') ?>"
                                      data-confirm="Tandai email <?= esc($u->email, 'attr') ?> sebagai terverifikasi tanpa menunggu tautan email?" data-confirm-title="Verifikasi manual?" data-confirm-btn="Ya, verifikasi" data-confirm-icon="question">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-soft btn-icon" type="submit" title="Verifikasi email manual" aria-label="Verifikasi email manual"><i class="bi bi-envelope-check"></i></button>
                                </form>
                            <?php endif; ?>
                            <?php if (! $self): ?>
                                <form class="d-inline" method="post" action="<?= base_url('admin/pengguna/' . (int) $u->id . '/status') ?>"
                                      data-confirm="<?= $u->is_active ? 'Akun ini tidak akan dapat masuk sampai diaktifkan kembali.' : 'Akun ini akan dapat masuk kembali.' ?>"
                                      data-confirm-title="<?= $u->is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?' ?>" data-confirm-btn="<?= $u->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan' ?>" data-confirm-tone="<?= $u->is_active ? 'danger' : 'primary' ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-soft btn-icon" type="submit" title="<?= $u->is_active ? 'Nonaktifkan' : 'Aktifkan' ?>" aria-label="Ubah status"><i class="bi <?= $u->is_active ? 'bi-person-slash' : 'bi-person-check' ?>"></i></button>
                                </form>
                                <form class="d-inline" method="post" action="<?= base_url('admin/pengguna/' . (int) $u->id . '/hapus') ?>"
                                      data-confirm="<?= esc($u->name, 'attr') ?> dipindahkan ke tong sampah dan tidak dapat masuk. Data dapat dipulihkan dari Tong Sampah."
                                      data-confirm-title="Hapus pengguna?" data-confirm-btn="Ya, hapus" data-confirm-tone="danger">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-soft btn-icon text-danger" type="submit" title="Hapus" aria-label="Hapus"><i class="bi bi-trash3"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-people', 'heading' => 'Pengguna tidak ditemukan']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
