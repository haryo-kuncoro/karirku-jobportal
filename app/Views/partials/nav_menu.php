<?php
$groups = panel_menu($user->role ?? null);
?>
<nav aria-label="Menu panel">
    <?php foreach ($groups as $gi => $grp): ?>
        <?php if (! empty($grp['group'])): ?>
            <div class="sidebar-label" id="nav-grp-<?= (int) $gi ?>-<?= esc($navScope ?? 'd', 'attr') ?>"><?= esc($grp['group']) ?></div>
        <?php endif; ?>
        <ul class="nav flex-column gap-1 mb-1"<?= ! empty($grp['group']) ? ' aria-labelledby="nav-grp-' . (int) $gi . '-' . esc($navScope ?? 'd', 'attr') . '"' : '' ?>>
            <?php foreach ($grp['items'] as $item): ?>
                <?php [$label, $icon, $path] = $item; $exact = $item[3] ?? false; $act = nav_active($path, $exact, $item[4] ?? []); ?>
                <li class="nav-item">
                    <a class="nav-link <?= $act ?>" href="<?= base_url($path) ?>"<?= $act ? ' aria-current="page"' : '' ?>>
                        <i class="bi <?= esc($icon, 'attr') ?>"></i><span><?= esc($label) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>
</nav>
