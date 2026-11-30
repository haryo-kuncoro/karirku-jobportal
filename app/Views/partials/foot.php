<?php
$flash = [];
foreach (['success', 'error', 'warning', 'info'] as $k) {
    $m = session()->getFlashdata($k);
    if (is_string($m) && $m !== '') {
        $flash[$k] = $m;
    }
}
if (! isset($flash['error']) && flash_errors()) {
    $flash['error'] = 'Periksa kembali isian Anda; ada data yang belum sesuai.';
}
// Halaman auth menampilkan galat sebagai alert inline, jadi toast galat dilewati.
if (! empty($inlineError)) {
    unset($flash['error']);
}
?>
<div id="flash-data" hidden<?php foreach ($flash as $k => $m): ?> data-<?= $k ?>="<?= esc($m, 'attr') ?>"<?php endforeach; ?>></div>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
