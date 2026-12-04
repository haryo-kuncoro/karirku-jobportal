<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ---------------------------------------------------------------- Publik
$routes->get('/', 'Home::index');
$routes->get('lowongan', 'Home::jobs');
$routes->get('lowongan/([a-z0-9]{12})', 'Home::detail/$1');

// ---------------------------------------------------------------- Instalasi
$routes->get('install', 'Install::index');
$routes->post('install', 'Install::run');

// ---------------------------------------------------------------- Auth & akun
$routes->get('masuk', 'Auth::login');
$routes->post('masuk', 'Auth::attempt');
$routes->get('daftar', 'Auth::register');
$routes->post('daftar', 'Auth::store');
$routes->post('keluar', 'Auth::logout');
$routes->post('captcha', 'Challenge::issue');

// Lupa password (rute literal sebelum (:segment))
$routes->get('lupa-password', 'Password::forgot');
$routes->post('lupa-password', 'Password::send');
$routes->get('reset-password/(:segment)', 'Password::resetForm/$1');
$routes->post('reset-password/(:segment)', 'Password::reset/$1');

// Verifikasi email pencari kerja (urutan penting: rute literal sebelum (:segment))
$routes->get('verifikasi', 'Verify::notice');
$routes->get('verifikasi/kirim-ulang', 'Verify::resendForm');
$routes->post('verifikasi/kirim-ulang', 'Verify::resend');
$routes->get('verifikasi/(:segment)', 'Verify::confirm/$1');
$routes->get('dashboard', 'Dashboard::index');
$routes->get('akun', 'Account::index');
$routes->post('akun', 'Account::update');
$routes->post('akun/password', 'Account::password');
$routes->post('akun/foto', 'Account::avatar');
$routes->post('akun/foto/hapus', 'Account::avatarDelete');

// ---------------------------------------------------------------- Berkas (selalu lewat controller, bukan URL langsung)
$routes->get('berkas/(:num)', 'Files::application/$1');
$routes->get('logo/(:num)', 'Files::logo/$1');
$routes->get('foto/(:num)', 'Files::avatar/$1');
$routes->get('brand/(:segment)', 'Brand::image/$1');

// ---------------------------------------------------------------- Pelamar (job_seeker)
$routes->group('pelamar', ['namespace' => 'App\Controllers\Seeker'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');
    $routes->get('lamar/([a-z0-9]{12})', 'Applications::create/$1');
    $routes->post('lamar/([a-z0-9]{12})', 'Applications::store/$1');
    $routes->get('lamaran', 'Applications::index');
    $routes->get('lamaran/(:num)', 'Applications::show/$1');
    $routes->post('lamaran/(:num)/batal', 'Applications::cancel/$1');
    $routes->get('profil', 'Profile::index');
    $routes->post('profil', 'Profile::update');
});

// ---------------------------------------------------------------- Perusahaan (company)
$routes->group('perusahaan', ['namespace' => 'App\Controllers\Company'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');
    $routes->get('profil', 'Profile::index');
    $routes->post('profil', 'Profile::update');

    $routes->get('lowongan', 'Jobs::index');
    $routes->get('lowongan/baru', 'Jobs::create');
    $routes->post('lowongan', 'Jobs::store');
    $routes->get('lowongan/(:num)/ubah', 'Jobs::edit/$1');
    $routes->post('lowongan/(:num)', 'Jobs::update/$1');
    $routes->post('lowongan/(:num)/status', 'Jobs::status/$1');
    $routes->post('lowongan/(:num)/hapus', 'Jobs::delete/$1');
    $routes->get('sampah', 'Jobs::trash');
    $routes->post('sampah/(:num)/pulihkan', 'Jobs::restore/$1');

    $routes->get('pelamar', 'Applicants::index');
    $routes->get('lowongan/(:num)/pelamar', 'Applicants::byJob/$1');
    $routes->get('pelamar/(:num)', 'Applicants::show/$1');
    $routes->post('pelamar/(:num)/keputusan', 'Applicants::decide/$1');
});

// ---------------------------------------------------------------- Admin & Superadmin
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');

    $routes->get('pengguna', 'Users::index');
    $routes->get('pengguna/baru', 'Users::create');
    $routes->post('pengguna', 'Users::store');
    $routes->get('pengguna/(:num)/ubah', 'Users::edit/$1');
    $routes->post('pengguna/(:num)', 'Users::update/$1');
    $routes->post('pengguna/(:num)/status', 'Users::toggle/$1');
    $routes->post('pengguna/(:num)/verifikasi-email', 'Users::verifyEmail/$1');
    $routes->post('pengguna/(:num)/hapus', 'Users::delete/$1');

    $routes->get('perusahaan', 'Companies::index');
    $routes->post('perusahaan/(:num)/verifikasi', 'Companies::verify/$1');

    $routes->get('lowongan', 'Jobs::index');
    $routes->get('lowongan/baru', 'Jobs::create');
    $routes->post('lowongan', 'Jobs::store');
    $routes->get('lowongan/(:num)/ubah', 'Jobs::edit/$1');
    $routes->post('lowongan/(:num)', 'Jobs::update/$1');
    $routes->post('lowongan/(:num)/status', 'Jobs::status/$1');
    $routes->post('lowongan/(:num)/sematkan', 'Jobs::pin/$1');
    $routes->post('lowongan/(:num)/hapus', 'Jobs::delete/$1');

    // Pelamar pada lowongan yang diunggah admin
    $routes->get('pelamar', 'Applicants::index');
    $routes->get('lowongan/(:num)/pelamar', 'Applicants::byJob/$1');
    $routes->get('pelamar/(:num)', 'Applicants::show/$1');
    $routes->post('pelamar/(:num)/keputusan', 'Applicants::decide/$1');

    $routes->get('lamaran', 'Applications::index');

    $routes->get('kategori', 'Categories::index');
    $routes->post('kategori', 'Categories::store');
    $routes->post('kategori/(:num)', 'Categories::update/$1');
    $routes->post('kategori/(:num)/hapus', 'Categories::delete/$1');

    $routes->get('sampah', 'Trash::index');
    $routes->post('sampah/pulihkan', 'Trash::restore');
    $routes->post('sampah/hapus-permanen', 'Trash::purge');

    $routes->get('audit-log', 'AuditLogs::index');

    // Khusus superadmin
    $routes->get('pengaturan', 'Settings::index');
    $routes->post('pengaturan', 'Settings::save');
    $routes->post('pengaturan/tes-email', 'Settings::testEmail');
    $routes->post('pengaturan/gambar/(:segment)', 'Settings::image/$1');
    $routes->post('pengaturan/gambar/(:segment)/hapus', 'Settings::imageDelete/$1');
    $routes->get('backup', 'Backup::index');
    $routes->post('backup', 'Backup::create');
    $routes->get('backup/(:segment)/unduh', 'Backup::download/$1');
    $routes->post('backup/(:segment)/pulihkan', 'Backup::restore/$1');
    $routes->post('backup/(:segment)/hapus', 'Backup::delete/$1');
    $routes->get('migrasi', 'Migrate::index');
    $routes->post('migrasi', 'Migrate::run');
});
