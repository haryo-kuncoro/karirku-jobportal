# KarirKu — Portal Lowongan Kerja (CodeIgniter 4.7 + PHP 8.2+)

Peran: **superadmin, admin, company, job_seeker**. Bootstrap 5 + Bootstrap Icons + SweetAlert2,
tema terang/gelap (tombol di setiap halaman, termasuk login), glassmorphism ringan tanpa animasi berat.

## Pemasangan (tanpa `php spark`)
1. Unggah semua isi folder ini. **Disarankan** document root diarahkan ke folder `public/`.
   (Jika tidak bisa, `.htaccess` di root sudah mengalihkan ke `public/`.)
2. Salin `env.example` → `.env`, isi `app.baseURL`, kredensial database, dan SMTP.
3. Buat database kosong (utf8mb4), lalu buka `https://domain-anda/install`:
   isi akun superadmin; centang "data demo" bila ingin contoh data.
   Installer menjalankan migrasi lewat web dan **terkunci** setelah selesai.
4. Pastikan folder `writable/` dapat ditulis PHP. Folder ini tertutup dari web (`.htaccess`
   + berkas hanya dilayani lewat controller `Files`).
5. Ekstensi PHP yang dibutuhkan: intl, mbstring, mysqli, fileinfo, **gd** (foto profil; WebP butuh GD dengan dukungan WebP).
6. Vendor sudah disertakan. Jika ingin memperbarui: `composer install --no-dev`.

Akun demo (bila data demo dipasang, password `Demo12345`): `admin@demo.test`, `pelamar@demo.test`,
`hrd@nusatech.test`, `hrd@sumatra-retail.test`. **Hapus/ganti sebelum produksi.**

## Fitur utama
- Pencarian + filter + paginasi lowongan; company: kelola lowongan, berkas persyaratan, pelamar, terima/tolak.
- job_seeker: daftar sendiri → **verifikasi email via SMTP** (token di-hash, berlaku 24 jam, batas kirim ulang), melamar, riwayat lamaran.
- company didaftarkan lalu diverifikasi admin; admin dapat memverifikasi email manual.
- Superadmin: **Migrasi** (menu *Migrasi Database*: jalankan pembaruan skema dari browser), **Backup/Restore** DB (.sql.gz, restore minta password + backup pengaman otomatis), **Tong sampah** (pulihkan / hapus permanen), **Audit log** lengkap.

## Fitur v1.1
- **"Saya bukan robot"** di halaman masuk, daftar, dan lupa password. Tombol kirim terkunci sampai verifikasi selesai, dan server
  memeriksa token (sesi, sekali pakai, jeda minimum 2 dtk, kedaluwarsa 15 mnt) **sebelum** email/password diproses.
  Ini penghalang bot sederhana buatan sendiri (tanpa layanan pihak ketiga); bukan pengganti reCAPTCHA/Turnstile.
  Nonaktifkan dengan `jobportal.captchaEnabled = false`.
- **Lupa password** (`/lupa-password`): tautan sekali pakai berlaku 60 menit dikirim ke email (token disimpan sebagai hash),
  lalu halaman password baru. Setelah berhasil, email notifikasi "password berhasil diganti" (waktu, cara, IP) dikirim,
  dan semua sesi login lain otomatis ditutup. Notifikasi yang sama juga dikirim saat password diganti dari halaman Akun
  atau direset admin. Respons selalu sama agar keberadaan akun tidak bisa ditebak; ada batas kirim per email/IP.
- **Foto profil** untuk semua pengguna (menu *Akun & Password*, dan *Profil Saya* untuk pelamar). Foto digambar ulang
  menjadi JPEG persegi 400x400 (metadata dan muatan tersembunyi hilang), disimpan di `writable/uploads/avatars`
  dengan nama acak, dan hanya dapat dilihat oleh pemiliknya, admin, serta perusahaan yang menerima lamaran pengguna itu.
  Foto pelamar tampil di daftar dan detail pelamar milik perusahaan.

## Fitur v1.2 — Pengaturan Website (superadmin: menu *Pengaturan*)
- **Umum**: nama website, tagline, deskripsi meta SEO, teks footer. Berlaku di judul halaman, logo teks, footer, dan email.
- **Logo & Tampilan**: logo mode terang, logo mode gelap, dan favicon (PNG/JPG/WebP; diproses ulang oleh GD, SVG tidak diterima).
  File disimpan di `writable/uploads/branding` dan dilayani lewat `/brand/{logo|logo-dark|favicon}`.
- **Kontak & Sosial**: email, telepon, alamat, dan tautan Instagram/Facebook/LinkedIn/X (hanya `https://`) tampil di footer.
- **Pendaftaran & Keamanan**: buka/tutup pendaftaran pencari kerja dan perusahaan, wajib verifikasi email, "Saya bukan robot",
  batas percobaan login dan lama pemblokiran.
- **Batas & Paginasi**: baris per halaman dan ukuran maks. berkas lamaran (dibatasi oleh batas PHP server).
- **Email**: status SMTP (read-only) dan tombol kirim email uji. Kredensial SMTP tetap di `.env`, tidak disimpan di database.
- **Pemeliharaan**: mode 503 untuk semua orang selain admin/superadmin; `/masuk` tetap terbuka.
- Nilai yang disimpan dari halaman ini (tabel `settings`) **menimpa** nilai `jobportal.*` di `.env`. Semua perubahan tercatat di audit log.

## Pembaruan dari v1.0.x / v1.1.x
Unggah berkas baru, masuk sebagai superadmin → *Migrasi Database* → jalankan (v1.1: reset password & foto profil; v1.2: tabel pengaturan).
Saat migrasi belum dijalankan, login superadmin tetap berfungsi agar halaman Migrasi bisa dibuka.

## Keamanan
- Query terparameter (Query Builder), output di-escape, CSRF di semua POST, header keamanan + CSP tanpa inline script.
- Berkas lamaran di `writable/uploads` dengan nama acak, validasi MIME asli; hanya pemilik, company pemilik lowongan, dan admin yang dapat membukanya (lainnya 404); akses admin/company dicatat di audit.
- Login: pembatasan percobaan, sesi diregenerasi, respons verifikasi tidak membocorkan keberadaan akun.
- Produksi: set `CI_ENVIRONMENT = production` dan gunakan HTTPS (`app.forceGlobalSecureRequests = true`).

Lakukan backup database sebelum setiap pembaruan.

## v1.3.0 — Pratinjau tautan (Open Graph)
- Halaman publik kini memiliki meta `og:*`, `twitter:*`, dan `canonical`, sehingga tautan lowongan yang dibagikan ke WhatsApp/Telegram/Facebook menampilkan judul, ringkasan (perusahaan · lokasi · tipe · gaji · cuplikan deskripsi), dan gambar.
- Gambar pratinjau memakai logo perusahaan (`/logo/{id}`, publik) bila ada; jika tidak, `public/assets/img/og-default.png` (ganti dengan gambar Anda sendiri, disarankan ≤300 KB).
- Catatan: WhatsApp menyimpan cache pratinjau; setelah mengubah meta, gunakan tautan dengan parameter baru (mis. `?v=2`) untuk menguji ulang. Pratinjau hanya bekerja pada domain publik (bukan localhost) dengan `app.baseURL` yang benar.

## v1.3.1 — Tautan lowongan memakai token acak
- URL publik lowongan kini `/lowongan/{token}` (12 karakter acak, mis. `/lowongan/u2v57pfy7xj2`) dan formulir lamar `/pelamar/lamar/{token}`; ID berurutan tidak lagi tampil. URL lama berformat `/lowongan/1` menghasilkan 404.
- Migrasi baru `AddJobPublicToken` menambah kolom `jobs.public_token` (unik) dan mengisi token untuk lowongan yang sudah ada. Jalankan lewat menu **Migrasi Database** (superadmin).
- Halaman panel (admin/perusahaan) tetap memakai ID karena sudah dilindungi login dan pemeriksaan kepemilikan.

## v1.4.0 — Admin memasang lowongan & mengelola lamaran
- Admin/superadmin dapat memasang lowongan lewat **Lowongan → Pasang lowongan** (pilih perusahaan terverifikasi & aktif sebagai identitas yang tampil; atur berkas persyaratan seperti di panel perusahaan). Lowongan unggahan admin diberi lencana "Diunggah admin" dan bisa difilter (Semua sumber / Diunggah admin / Diunggah perusahaan).
- Lowongan unggahan admin **dikelola penuh oleh admin**: ubah, buka/tutup, hapus (tong sampah), dan kelola pelamar (menu **Pelamar Admin** atau ikon pelamar di daftar lowongan): tinjau profil + foto + berkas, tandai ditinjau, terima/tolak dengan catatan. Pelamar melihat keputusan di riwayat lamarannya.
- Perusahaan pemilik identitas **tidak** dapat melihat lowongan, pelamar, berkas, atau foto pelamar dari lowongan unggahan admin (dibatasi di query). Admin tidak dapat mengubah isi lowongan buatan perusahaan; menu Lamaran tetap baca-saja untuk lowongan perusahaan.
- Semua aksi tercatat di audit log (`job.create`, `job.update`, `application.decide`, akses berkas).
- Migrasi baru `AddJobPostedByAdmin` (kolom `jobs.posted_by_admin`): jalankan lewat menu **Migrasi Database**.

## v1.5.0 — Sematkan lowongan
- Admin/superadmin dapat **menyematkan** lowongan (ikon pin di **Lowongan**); lowongan tersemat tampil paling atas di beranda dan daftar `/lowongan` (termasuk saat dicari/difilter), dengan lencana "Disematkan" dan bingkai oranye. Maksimal 5 sekaligus (`Jobportal::$maxPinned`); lepas sematan lewat ikon yang sama.
- Perusahaan tidak dapat menyematkan lowongannya sendiri. Aksi tercatat di audit log (`job.pin`, `job.unpin`).
- Migrasi baru `AddJobPinned` (kolom `jobs.pinned_at`): jalankan lewat menu **Migrasi Database**.

## v1.5.1 — Data contoh lowongan (di dalam migrasi)
- Migrasi `SeedSampleJobs` membuat **5 perusahaan contoh + 20 lowongan** (berbagai kategori, kota, tipe kerja, gaji; 2 di antaranya tersemat) beserta berkas persyaratan, sehingga beranda/daftar lowongan langsung terisi setelah instalasi atau **Migrasi Database**.
- Akun perusahaan contoh (`*@contoh.karirku.invalid`) berpassword acak yang tidak diketahui siapa pun, jadi tidak bisa login; lowongannya dimoderasi admin (tutup/hapus/sematkan).
- Idempoten. Untuk menghapus: rollback migrasi ini, atau pindahkan ke Tong Sampah lewat panel admin.
- **Produksi:** hapus berkas `app/Database/Migrations/2026-12-04-100012_SeedSampleJobs.php` sebelum menjalankan migrasi bila tidak ingin data contoh.

## v1.5.2 — Sidebar dikelompokkan
- Menu sidebar (dan menu seluler) kini memiliki grup berjudul: **Rekrutmen**, **Pengguna**, **Sistem**, **Akun** (admin/superadmin); **Rekrutmen**, **Akun** (perusahaan); **Lowongan**, **Akun** (pelamar). Dashboard berdiri sendiri di atas. Struktur ada di `panel_menu()` (`app/Helpers/app_helper.php`).
