<?php $u = $user ?? null; ?>
<?php if ($u): ?>
<div class="dropdown">
    <button class="btn btn-soft d-flex align-items-center gap-2 py-1 ps-1 pe-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <?= avatar_html((int) $u->id, $u->name, $u->avatar ?? null) ?>
        <span class="d-none d-sm-block text-start lh-sm">
            <span class="d-block fw-600 small"><?= esc(mb_strimwidth($u->name, 0, 22, '…')) ?></span>
            <span class="d-block text-muted small-xs"><?= esc(role_label($u->role)) ?></span>
        </span>
        <i class="bi bi-chevron-down small text-muted"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow">
        <li><a class="dropdown-item" href="<?= base_url('dashboard') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
        <li><a class="dropdown-item" href="<?= base_url('akun') ?>"><i class="bi bi-shield-lock me-2"></i>Akun &amp; Password</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
            <form method="post" action="<?= base_url('keluar') ?>" data-confirm="Anda akan keluar dari akun ini." data-confirm-title="Keluar?" data-confirm-btn="Ya, keluar" data-confirm-icon="question">
                <?= csrf_field() ?>
                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
            </form>
        </li>
    </ul>
</div>
<?php endif; ?>
