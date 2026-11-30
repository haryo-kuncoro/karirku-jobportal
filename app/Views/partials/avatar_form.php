<?php
/** @var object $u pengguna yang masuk; $back = path tujuan setelah simpan; $note = teks tambahan */
$maxKb = (int) jp('avatarMaxKb');
?>
<?php $stack = ! empty($stack); ?>
<div class="d-flex flex-column <?= $stack ? 'align-items-stretch gap-3' : 'flex-sm-row align-items-sm-center gap-4' ?>">
    <div class="text-center">
        <?= avatar_html((int) $u->id, $u->name, $u->avatar ?? null, $stack ? 'lg' : 'xl', 'avatar-ring') ?>
    </div>
    <div class="flex-grow-1">
        <form method="post" action="<?= base_url('akun/foto') ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="back" value="<?= esc($back ?? 'akun', 'attr') ?>">
            <label class="form-label" for="photo">Unggah foto baru</label>
            <input type="file" class="form-control" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-max-kb="<?= $maxKb ?>" required>
            <div class="form-text">JPG, PNG, atau WebP, maks. <?= esc(\App\Libraries\FileStore::humanKb($maxKb)) ?>. Foto otomatis dipotong persegi dari tengah.</div>
            <?php if (! empty($note)): ?><div class="form-text text-warning-emphasis"><i class="bi bi-eye me-1"></i><?= esc($note) ?></div><?php endif; ?>
            <div class="mt-3 d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-camera me-1"></i>Simpan foto</button>
            </div>
        </form>
        <?php if (! empty($u->avatar)): ?>
            <form method="post" action="<?= base_url('akun/foto/hapus') ?>" class="mt-2"
                  data-confirm="Foto profil akan dihapus dan diganti inisial nama." data-confirm-title="Hapus foto profil?" data-confirm-btn="Ya, hapus" data-confirm-tone="danger" data-confirm-icon="warning">
                <?= csrf_field() ?>
                <input type="hidden" name="back" value="<?= esc($back ?? 'akun', 'attr') ?>">
                <button class="btn btn-soft btn-sm text-danger" type="submit"><i class="bi bi-trash me-1"></i>Hapus foto</button>
            </form>
        <?php endif; ?>
    </div>
</div>
