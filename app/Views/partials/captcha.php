<?php if (\App\Libraries\Captcha::enabled()): ?>
<div class="captcha mb-3" data-captcha data-url="<?= base_url('captcha') ?>">
    <input type="hidden" name="captcha_token" value="" data-captcha-token>
    <label class="captcha-box" for="captcha-check-<?= esc($captchaId ?? 'x', 'attr') ?>">
        <input type="checkbox" class="captcha-check" id="captcha-check-<?= esc($captchaId ?? 'x', 'attr') ?>" data-captcha-check>
        <span class="captcha-label" data-captcha-label>Saya bukan robot</span>
        <span class="captcha-mark" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
    </label>
    <div class="form-text" data-captcha-hint>Centang kotak ini untuk melanjutkan.</div>
    <noscript><div class="text-danger small mt-1">Aktifkan JavaScript untuk menyelesaikan verifikasi ini.</div></noscript>
</div>
<?php endif; ?>
