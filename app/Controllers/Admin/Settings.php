<?php

namespace App\Controllers\Admin;

use App\Libraries\BrandImage;
use App\Libraries\Mailer;
use App\Libraries\Settings as Setting;

/** Pengaturan website (nama, logo, kontak, pendaftaran, batas, pemeliharaan) — hanya superadmin. */
class Settings extends SuperBase
{
    private function tabUrl(string $tab): string
    {
        return 'admin/pengaturan?tab=' . $tab;
    }

    /** Batas unggah efektif server (KB): yang terkecil antara upload_max_filesize dan post_max_size. */
    private function serverMaxKb(): int
    {
        $toKb = static function (string $v): int {
            $v = trim($v);
            $n = (int) $v;
            return match (strtolower(substr($v, -1))) {
                'g'     => $n * 1024 * 1024,
                'm'     => $n * 1024,
                'k'     => $n,
                default => intdiv($n, 1024),
            };
        };
        $u = $toKb((string) ini_get('upload_max_filesize'));
        $p = $toKb((string) ini_get('post_max_size'));

        return max(1, min($u ?: PHP_INT_MAX, $p ?: PHP_INT_MAX));
    }

    public function index()
    {
        $tab = (string) $this->request->getGet('tab');
        if (! isset(Setting::GROUPS[$tab])) {
            $tab = 'umum';
        }

        $mail = config('Email');

        return view('admin/settings', [
            'title'       => 'Pengaturan Website — ' . jp('siteName'),
            'tab'         => $tab,
            'groups'      => Setting::GROUPS,
            'serverMaxKb' => $this->serverMaxKb(),
            'smtp'        => [
                'ok'       => Mailer::configured(),
                'protocol' => $mail->protocol,
                'host'     => $mail->SMTPHost,
                'port'     => $mail->SMTPPort,
                'crypto'   => $mail->SMTPCrypto,
                'from'     => $mail->fromEmail,
                'auth'     => $mail->SMTPUser !== '',
            ],
        ]);
    }

    public function save()
    {
        $group = (string) $this->request->getPost('group');
        $keys  = isset(Setting::GROUPS[$group]) ? Setting::keysIn($group) : [];
        if (! $keys) {
            return $this->fail($this->tabUrl('umum'), 'Kelompok pengaturan tidak valid.');
        }
        $back = $this->tabUrl($group);

        $fields = [];
        foreach ($keys as $k) {
            [, $type, $label, $rules] = Setting::SCHEMA[$k];
            if ($type !== 'bool') {
                $fields[$k] = [$label, $rules];
            }
        }
        if ($fields && ! $this->validateInput($fields)) {
            return $this->backWithErrors([], null, $back);
        }

        $values = [];
        foreach ($keys as $k) {
            $type = Setting::SCHEMA[$k][1];
            $values[$k] = $type === 'bool'
                ? $this->request->getPost($k) === '1'
                : $this->clean($this->request->getPost($k));
        }

        // Aturan lintas-kolom.
        if (isset($values['maxUploadKb']) && (int) $values['maxUploadKb'] > $this->serverMaxKb()) {
            return $this->backWithErrors(['maxUploadKb' => 'Melebihi batas server (' . $this->serverMaxKb() . ' KB). Naikkan upload_max_filesize/post_max_size di PHP terlebih dahulu.'], null, $back);
        }
        if (! empty($values['requireEmailVerification']) && ! Mailer::configured()) {
            return $this->backWithErrors(['requireEmailVerification' => 'Email (SMTP) belum dikonfigurasi di .env, sehingga verifikasi email tidak dapat diwajibkan.'], null, $back);
        }

        [$old, $new] = Setting::save($values, (int) $this->user->id);
        if (! $new) {
            return $this->ok($back, 'Tidak ada perubahan pada pengaturan.');
        }

        audit('settings.update', 'settings', null,
            'Mengubah pengaturan website (' . Setting::GROUPS[$group][0] . '): ' . implode(', ', array_keys($new)) . '.', $old, $new);

        return $this->ok($back, 'Pengaturan berhasil disimpan.');
    }

    public function image($kind = '')
    {
        $kind = (string) $kind;
        if (! isset(BrandImage::KINDS[$kind])) {
            return $this->notFound();
        }
        $back = $this->tabUrl('branding');
        $key  = BrandImage::KINDS[$kind][0];

        $res = BrandImage::save($this->request->getFile('image'), $kind);
        if (is_string($res)) {
            return $this->fail($back, $res);
        }

        $prev = (string) jp($key);
        Setting::save([$key => $res['stored']], (int) $this->user->id);
        BrandImage::delete($prev);
        audit('settings.image', 'settings', null, 'Memperbarui gambar branding: ' . $kind . '.');

        return $this->ok($back, 'Gambar berhasil diperbarui.');
    }

    public function imageDelete($kind = '')
    {
        $kind = (string) $kind;
        if (! isset(BrandImage::KINDS[$kind])) {
            return $this->notFound();
        }
        $key  = BrandImage::KINDS[$kind][0];
        $prev = (string) jp($key);

        if ($prev !== '') {
            Setting::save([$key => ''], (int) $this->user->id);
            BrandImage::delete($prev);
            audit('settings.image', 'settings', null, 'Menghapus gambar branding: ' . $kind . ' (kembali ke bawaan).');
        }

        return $this->ok($this->tabUrl('branding'), 'Gambar dihapus; tampilan kembali ke bawaan.');
    }

    public function testEmail()
    {
        $back = $this->tabUrl('email');
        $key  = 'tm_' . (int) $this->user->id;
        if (cache($key)) {
            return $this->fail($back, 'Mohon tunggu 30 detik sebelum mengirim email uji lagi.');
        }
        cache()->save($key, 1, 30);

        $site = jp('siteName');
        $html = '<p>Halo <strong>' . esc($this->user->name) . '</strong>,</p><p>Ini email uji dari <strong>' . esc($site)
            . '</strong>. Jika Anda menerimanya, pengaturan SMTP sudah berfungsi.</p><p style="color:#5b6b86;font-size:12px">Dikirim ' . date('d M Y H:i T') . '.</p>';
        $sent = Mailer::send($this->user->email, 'Email uji ' . $site, $html, "Ini email uji dari {$site}. Pengaturan SMTP berfungsi.");

        audit('settings.test_email', 'settings', null, 'Mengirim email uji ke ' . $this->user->email . ($sent ? '.' : ' (GAGAL).'));

        return $sent
            ? $this->ok($back, 'Email uji terkirim ke ' . $this->user->email . '. Periksa kotak masuk (dan spam).')
            : $this->fail($back, 'Email uji gagal dikirim: ' . (Mailer::$lastError ?: 'periksa konfigurasi SMTP di .env.'));
    }
}
