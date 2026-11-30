<?= $this->extend('emails/layout') ?>
<?= $this->section('body') ?>
<h1 style="margin:0 0 12px;font-size:21px;color:#10294d;">Atur ulang password Anda</h1>
<p style="margin:0 0 12px;line-height:1.6;font-size:15px;">Halo <strong><?= esc($name) ?></strong>,</p>
<p style="margin:0 0 22px;line-height:1.6;font-size:15px;">Kami menerima permintaan untuk mengatur ulang password akun <?= esc($site) ?> Anda. Tekan tombol di bawah untuk membuat password baru. Tautan berlaku selama <strong><?= (int) $minutes ?> menit</strong> dan hanya dapat dipakai satu kali.</p>
<p style="margin:0 0 26px;">
  <a href="<?= esc($link, 'attr') ?>" style="display:inline-block;background:#ff7a1a;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:13px 26px;border-radius:10px;">Buat Password Baru</a>
</p>
<p style="margin:0 0 6px;line-height:1.5;font-size:13px;color:#5b6b86;">Jika tombol tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:</p>
<p style="margin:0 0 22px;line-height:1.5;font-size:12px;word-break:break-all;"><a href="<?= esc($link, 'attr') ?>" style="color:#1e4585;"><?= esc($link) ?></a></p>
<?= $this->endSection() ?>
<?= $this->section('footer') ?>
Permintaan ini dibuat dari alamat IP <?= esc($ip) ?>. Jika Anda tidak merasa memintanya, abaikan email ini — password Anda tidak akan berubah.
<?= $this->endSection() ?>
