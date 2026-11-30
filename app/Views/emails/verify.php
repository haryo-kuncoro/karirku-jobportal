<?php
/** @var string $name */
/** @var string $link */
/** @var int $hours */
/** @var string $site */
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>Verifikasi email</title>
</head>
<body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#0f1b33;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fb;padding:24px 12px;">
  <tr><td align="center">
    <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e3e9f3;">
      <tr><td style="background:#10294d;padding:22px 28px;">
        <span style="font-size:20px;font-weight:700;color:#ffffff;letter-spacing:.3px;"><?= esc($site) ?></span>
        <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#ff7a1a;margin-left:6px;"></span>
      </td></tr>
      <tr><td style="padding:30px 28px 10px;">
        <h1 style="margin:0 0 12px;font-size:21px;color:#10294d;">Verifikasi alamat email Anda</h1>
        <p style="margin:0 0 12px;line-height:1.6;font-size:15px;">Halo <strong><?= esc($name) ?></strong>,</p>
        <p style="margin:0 0 22px;line-height:1.6;font-size:15px;">Terima kasih telah mendaftar di <?= esc($site) ?>. Tekan tombol di bawah untuk mengaktifkan akun Anda. Tautan ini berlaku selama <strong><?= (int) $hours ?> jam</strong>.</p>
        <p style="margin:0 0 26px;">
          <a href="<?= esc($link, 'attr') ?>" style="display:inline-block;background:#ff7a1a;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:13px 26px;border-radius:10px;">Verifikasi Email</a>
        </p>
        <p style="margin:0 0 6px;line-height:1.5;font-size:13px;color:#5b6b86;">Jika tombol tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:</p>
        <p style="margin:0 0 22px;line-height:1.5;font-size:12px;word-break:break-all;"><a href="<?= esc($link, 'attr') ?>" style="color:#1e4585;"><?= esc($link) ?></a></p>
      </td></tr>
      <tr><td style="padding:16px 28px 26px;border-top:1px solid #e3e9f3;">
        <p style="margin:0;line-height:1.5;font-size:12px;color:#5b6b86;">Jika Anda tidak merasa mendaftar, abaikan email ini — tidak ada tindakan yang diperlukan.</p>
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
