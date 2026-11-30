<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php
$pretty = static function (?string $json): string {
    if (! $json) {
        return '';
    }
    $d = json_decode($json, true);
    return is_array($d) ? json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $json;
};
$hasFilter = $q !== '' || $role !== '' || $act !== '' || $from !== '' || $to !== '';
?>

<div class="card">
    <div class="card-body">
        <form class="row g-2" method="get" action="<?= base_url('admin/audit-log') ?>">
            <div class="col-lg-3"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari deskripsi, pengguna, IP…" aria-label="Cari"></div>
            <div class="col-6 col-lg-2">
                <select class="form-select" name="peran" aria-label="Peran">
                    <option value="">Semua peran</option>
                    <?php foreach (['superadmin', 'admin', 'company', 'job_seeker'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= esc(role_label($r)) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <select class="form-select" name="aksi" aria-label="Jenis aksi">
                    <option value="">Semua aksi</option>
                    <?php foreach ($groups as $g): ?><option value="<?= esc($g, 'attr') ?>" <?= $act === $g ? 'selected' : '' ?>><?= esc($g) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-2"><input type="date" class="form-control" name="dari" value="<?= esc($from, 'attr') ?>" aria-label="Dari tanggal"></div>
            <div class="col-6 col-lg-2"><input type="date" class="form-control" name="sampai" value="<?= esc($to, 'attr') ?>" aria-label="Sampai tanggal"></div>
            <div class="col-lg-1 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
                <?php if ($hasFilter): ?><a class="btn btn-soft btn-icon" href="<?= base_url('admin/audit-log') ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $l): ?>
                    <tr>
                        <td class="text-nowrap small"><?= esc(tgl($l->created_at)) ?><div class="text-muted small-xs"><?= esc(date('H:i:s', strtotime($l->created_at))) ?></div></td>
                        <td>
                            <div class="fw-600 small"><?= esc($l->user_name ?: 'Sistem / tamu') ?></div>
                            <?php if ($l->user_role): ?><div class="text-muted small-xs"><?= esc(role_label($l->user_role)) ?></div><?php endif; ?>
                        </td>
                        <td><span class="badge badge-soft-<?= audit_tone($l->action) ?>"><?= esc($l->action) ?></span></td>
                        <td style="min-width:260px">
                            <div class="small"><?= esc($l->description ?: '-') ?></div>
                            <?php if ($l->entity): ?><div class="text-muted small-xs mono"><?= esc($l->entity) ?><?= $l->entity_id ? ' #' . (int) $l->entity_id : '' ?></div><?php endif; ?>
                            <?php if ($l->old_values || $l->new_values): ?>
                                <details class="mt-1">
                                    <summary class="small-xs text-muted" style="cursor:pointer">Lihat perubahan</summary>
                                    <div class="row g-2 mt-1">
                                        <?php if ($l->old_values): ?><div class="col-md-6"><div class="diff-box"><div class="fw-600 small-xs mb-1">Sebelum</div><pre class="audit-pre"><?= esc($pretty($l->old_values)) ?></pre></div></div><?php endif; ?>
                                        <?php if ($l->new_values): ?><div class="col-md-6"><div class="diff-box"><div class="fw-600 small-xs mb-1">Sesudah</div><pre class="audit-pre"><?= esc($pretty($l->new_values)) ?></pre></div></div><?php endif; ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </td>
                        <td class="small mono" title="<?= esc((string) $l->user_agent, 'attr') ?>"><?= esc($l->ip_address ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-journal-text', 'heading' => 'Log tidak ditemukan', 'text' => 'Ubah filter pencarian atau rentang tanggal.']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
