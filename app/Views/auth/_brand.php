<div class="auth-brand">
    <div><?= $this->include('partials/brand') ?></div>
    <div class="my-4">
        <h2 class="h3 fw-bold mb-2"><?= esc($brandTitle ?? 'Karier impian dimulai dari sini.') ?></h2>
        <p class="mb-0" style="color:rgba(255,255,255,.78)"><?= esc($brandText ?? jp('tagline')) ?></p>
    </div>
    <ul class="auth-points mb-0">
        <li><i class="bi bi-patch-check-fill"></i><span>Perusahaan terverifikasi oleh admin</span></li>
        <li><i class="bi bi-shield-lock-fill"></i><span>Berkas lamaran tersimpan privat &amp; aman</span></li>
        <li><i class="bi bi-clock-history"></i><span>Pantau status lamaran kapan saja</span></li>
    </ul>
</div>
