<?= $this->extend('emails/layout') ?>
<?= $this->section('body') ?>
<h1 style="margin:0 0 12px;font-size:21px;color:#10294d;">Password berhasil diganti</h1>
<p style="margin:0 0 12px;line-height:1.6;font-size:15px;">Halo <strong><?= esc($name) ?></strong>,</p>
<p style="margin:0 0 16px;line-height:1.6;font-size:15px;">Password akun <?= esc($site) ?> Anda <strong>telah berhasil diganti</strong>.</p>
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 22px;font-size:14px;line-height:1.6;background:#f4f7fb;border-radius:10px;padding:12px 16px;width:100%;">
  <tr><td style="color:#5b6b86;width:110px;padding:2px 0;">Waktu</td><td style="padding:2px 0;"><?= esc($time) ?></td></tr>
  <tr><td style="color:#5b6b86;padding:2px 0;">Cara</td><td style="padding:2px 0;"><?= esc($how) ?></td></tr>
  <tr><td style="color:#5b6b86;padding:2px 0;">Alamat IP</td><td style="padding:2px 0;"><?= esc($ip) ?></td></tr>
</table>
<p style="margin:0 0 22px;line-height:1.6;font-size:15px;">Semua sesi masuk lain di perangkat berbeda otomatis ditutup demi keamanan.</p>
<p style="margin:0 0 22px;line-height:1.6;font-size:14px;color:#b4230a;"><strong>Bukan Anda?</strong> Segera atur ulang password lewat <a href="<?= esc($forgotLink, 'attr') ?>" style="color:#1e4585;">halaman lupa password</a> dan hubungi administrator.</p>
<?= $this->endSection() ?>
<?= $this->section('footer') ?>
Email ini dikirim otomatis sebagai pemberitahuan keamanan akun.
<?= $this->endSection() ?>
