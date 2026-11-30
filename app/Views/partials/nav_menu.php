<?php
$menu = panel_menu($user->role ?? null);
?>
<ul class="nav flex-column gap-1">
    <?php foreach ($menu as $item): ?>
        <?php [$label, $icon, $path] = $item; $exact = $item[3] ?? false; $act = nav_active($path, $exact, $item[4] ?? []); ?>
        <li class="nav-item">
            <a class="nav-link <?= $act ?>" href="<?= base_url($path) ?>"<?= $act ? ' aria-current="page"' : '' ?>>
                <i class="bi <?= esc($icon, 'attr') ?>"></i><span><?= esc($label) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
