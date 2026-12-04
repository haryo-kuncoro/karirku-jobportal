<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * DATA CONTOH: 5 perusahaan + 20 lowongan agar halaman publik tidak kosong saat instalasi/uji coba.
 *
 * - Akun perusahaan contoh memakai password acak yang tidak diketahui siapa pun (tidak bisa login).
 *   Lowongannya tetap dapat dimoderasi admin (tutup/hapus/sematkan) lewat menu Lowongan.
 * - Idempoten: dijalankan ulang tidak menggandakan data.
 * - Hapus semuanya: rollback migrasi ini, atau pindahkan lowongan ke Tong Sampah lewat panel admin.
 * - TIDAK untuk produksi: hapus berkas ini sebelum menjalankan migrasi di server produksi.
 */
class SeedSampleJobs extends Migration
{
    private const DOMAIN = '@contoh.karirku.invalid';

    public function up()
    {
        helper(['url', 'text']);
        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        // Kategori (sama dengan CategorySeeder; dibuat bila belum ada).
        $names = [
            'Teknologi Informasi', 'Keuangan & Akuntansi', 'Pemasaran & Penjualan', 'Administrasi & Perkantoran',
            'Pendidikan & Pelatihan', 'Kesehatan', 'Manufaktur & Produksi', 'Logistik & Transportasi',
            'Desain & Kreatif', 'Perhotelan & Pariwisata', 'Hukum & Kepatuhan', 'Sumber Daya Manusia',
        ];
        foreach ($names as $name) {
            $slug = url_title($name, '-', true);
            if (! $db->table('job_categories')->where('slug', $slug)->countAllResults()) {
                $db->table('job_categories')->insert(['name' => $name, 'slug' => $slug, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $cats = array_column($db->table('job_categories')->select('id, slug')->get()->getResultArray(), 'id', 'slug');

        // Perusahaan contoh.
        $companies = [
            ['nusa-teknologi', 'PT Nusa Teknologi Indonesia', 'Perangkat Lunak', 'Jakarta'],
            ['sumatra-retail', 'PT Sumatra Retail Mandiri', 'Ritel', 'Medan'],
            ['borneo-logistik', 'PT Borneo Logistik Utama', 'Logistik', 'Balikpapan'],
            ['cahaya-medika', 'RS Cahaya Medika', 'Kesehatan', 'Surabaya'],
            ['kreasi-nusantara', 'CV Kreasi Nusantara', 'Kreatif & Media', 'Yogyakarta'],
        ];
        $cid = [];
        foreach ($companies as $i => [$handle, $name, $industry, $city]) {
            $email = $handle . self::DOMAIN;
            $u = $db->table('users')->select('id')->where('email', $email)->get()->getRow();
            if (! $u) {
                $db->table('users')->insert([
                    'name' => 'HRD ' . $name, 'email' => $email,
                    'password' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
                    'role' => 'company', 'is_active' => 1, 'email_verified_at' => $now,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $uid = (int) $db->insertID();
            } else {
                $uid = (int) $u->id;
            }
            $c = $db->table('companies')->select('id')->where('user_id', $uid)->get()->getRow();
            if (! $c) {
                $db->table('companies')->insert([
                    'user_id' => $uid, 'name' => $name, 'industry' => $industry, 'location' => $city,
                    'website' => 'https://example.com', 'is_verified' => 1,
                    'description' => "{$name} adalah perusahaan di bidang {$industry} yang berkomitmen pada integritas, kerja sama tim, dan pengembangan karyawan.",
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $cid[$i] = (int) $db->insertID();
            } else {
                $cid[$i] = (int) $c->id;
            }
        }

        // [perusahaan, judul, kategori, lokasi, tipe, gaji min, gaji max, deskripsi, persyaratan, umur (hari), sematkan]
        $jobs = [
            [0, 'Backend Developer (PHP/CodeIgniter 4)', 'teknologi-informasi', 'Jakarta', 'full_time', 9000000, 15000000, "Membangun dan memelihara layanan backend serta API untuk aplikasi internal dan pelanggan.\nBerkolaborasi dengan tim frontend dan QA dalam siklus sprint dua mingguan.", "Pengalaman minimal 2 tahun dengan PHP dan MySQL.\nMemahami REST API dan keamanan aplikasi web.\nTerbiasa memakai Git.", 1, true],
            [0, 'Frontend Developer (Bootstrap/JavaScript)', 'teknologi-informasi', 'Remote', 'full_time', 8000000, 13000000, "Mengimplementasikan antarmuka web responsif dari desain yang sudah disiapkan.\nMenjaga performa dan aksesibilitas halaman.", "Menguasai HTML, CSS, JavaScript.\nPengalaman dengan Bootstrap.\nPortofolio proyek web.", 2, false],
            [0, 'QA Engineer', 'teknologi-informasi', 'Jakarta', 'contract', 6500000, 9500000, "Menyusun skenario uji, menjalankan pengujian manual maupun otomatis, dan melaporkan bug secara rinci.", "Teliti dan sistematis.\nMemahami siklus pengembangan perangkat lunak.\nPengalaman Postman/Playwright menjadi nilai tambah.", 3, false],
            [0, 'IT Support (Helpdesk)', 'teknologi-informasi', 'Jakarta', 'full_time', 5000000, 7000000, "Membantu pengguna menyelesaikan kendala perangkat dan jaringan kantor.", "Minimal D3 Teknik Komputer/Informatika.\nKomunikatif dan sabar.\nMemahami dasar jaringan.", 4, false],
            [1, 'Staf Administrasi Gudang', 'administrasi-perkantoran', 'Medan', 'full_time', 3500000, 4800000, "Mencatat keluar masuk barang, membuat laporan stok mingguan, dan berkoordinasi dengan tim logistik.", "Pendidikan minimal SMA/SMK.\nMahir Microsoft Excel.\nTeliti dan jujur.", 5, false],
            [1, 'Sales Executive', 'pemasaran-penjualan', 'Medan', 'full_time', 4000000, 9000000, "Membangun hubungan dengan pelanggan toko dan mencapai target penjualan bulanan.", "Pengalaman penjualan lebih disukai.\nKomunikatif dan berorientasi target.\nBersedia mobilitas dalam kota.", 6, false],
            [1, 'Kasir Toko', 'administrasi-perkantoran', 'Binjai', 'part_time', 2200000, 2800000, "Melayani transaksi pelanggan, menutup kas harian, dan menjaga kerapian area kasir.", "Jujur dan ramah.\nBersedia kerja shift.\nPengalaman sebagai kasir lebih disukai.", 7, false],
            [1, 'Magang Marketing Digital', 'pemasaran-penjualan', 'Medan', 'internship', null, null, "Membantu tim membuat konten media sosial dan laporan performa kampanye.", "Mahasiswa tingkat akhir.\nMemahami dasar media sosial.\nKreatif dan mau belajar.", 8, false],
            [1, 'Staf Akuntansi', 'keuangan-akuntansi', 'Medan', 'full_time', 4500000, 6500000, "Menyusun jurnal, rekonsiliasi bank, dan laporan keuangan bulanan.", "Minimal D3/S1 Akuntansi.\nMemahami PSAK dasar.\nMenguasai Excel dan software akuntansi.", 9, false],
            [2, 'Supervisor Operasional Gudang', 'logistik-transportasi', 'Balikpapan', 'full_time', 7000000, 10000000, "Mengawasi alur penerimaan, penyimpanan, dan pengiriman barang serta memimpin tim gudang.", "Pengalaman minimal 3 tahun di bidang gudang/logistik.\nMampu memimpin tim.\nMemahami K3.", 10, false],
            [2, 'Driver Pengiriman', 'logistik-transportasi', 'Balikpapan', 'contract', 3800000, 5000000, "Mengantar barang sesuai rute dan jadwal serta menjaga kondisi kendaraan.", "SIM A/B1 aktif.\nHafal area Balikpapan dan sekitarnya.\nDisiplin waktu.", 11, false],
            [2, 'Admin Operasional Logistik', 'administrasi-perkantoran', 'Samarinda', 'full_time', 4200000, 5500000, "Menyiapkan dokumen pengiriman, memantau status armada, dan membuat laporan harian.", "Minimal D3 semua jurusan.\nMahir Microsoft Office.\nTeliti dan responsif.", 12, false],
            [2, 'Staf Pajak & Kepabeanan', 'hukum-kepatuhan', 'Balikpapan', 'full_time', 6000000, 9000000, "Mengurus dokumen kepabeanan serta pelaporan pajak perusahaan.", "Minimal S1 Akuntansi/Hukum/Administrasi Bisnis.\nMemahami regulasi ekspor-impor.\nTeliti.", 13, false],
            [3, 'Perawat Pelaksana', 'kesehatan', 'Surabaya', 'full_time', 4500000, 6500000, "Memberikan asuhan keperawatan kepada pasien rawat inap sesuai standar prosedur rumah sakit.", "Minimal D3 Keperawatan.\nSTR aktif.\nBersedia kerja shift.", 14, false],
            [3, 'Staf Rekam Medis', 'kesehatan', 'Surabaya', 'full_time', 4000000, 5500000, "Mengelola berkas dan data rekam medis pasien serta menjaga kerahasiaannya.", "Minimal D3 Rekam Medis.\nTeliti dan menjaga kerahasiaan.\nMemahami SIMRS lebih disukai.", 15, false],
            [3, 'Staf Rekrutmen (HR Officer)', 'sumber-daya-manusia', 'Surabaya', 'full_time', 5500000, 8000000, "Mengelola proses rekrutmen, wawancara awal, dan administrasi karyawan baru.", "Minimal S1 Psikologi/Manajemen.\nKomunikatif.\nPengalaman rekrutmen 1 tahun.", 16, false],
            [4, 'Desainer Grafis', 'desain-kreatif', 'Yogyakarta', 'full_time', 4500000, 7500000, "Membuat materi visual untuk kampanye klien: poster, media sosial, dan kemasan.", "Menguasai Adobe Illustrator/Photoshop atau Figma.\nPortofolio desain.\nMampu bekerja dengan tenggat.", 17, false],
            [4, 'Content Writer', 'desain-kreatif', 'Remote', 'part_time', 2500000, 4500000, "Menulis artikel, naskah media sosial, dan copywriting untuk berbagai klien.", "Kemampuan menulis Bahasa Indonesia yang baik.\nMemahami dasar SEO.\nKontribusi tulisan sebelumnya menjadi nilai tambah.", 18, false],
            [4, 'Video Editor', 'desain-kreatif', 'Yogyakarta', 'contract', 4000000, 7000000, "Menyunting video promosi dan konten pendek untuk media sosial klien.", "Menguasai Premiere Pro/DaVinci Resolve.\nPaham ritme dan storytelling visual.\nPortofolio video.", 19, true],
            [4, 'Guru Les Bahasa Inggris', 'pendidikan-pelatihan', 'Sleman', 'part_time', 2000000, 3500000, "Mengajar kelas conversation dan persiapan ujian untuk siswa SMP-SMA.", "Minimal S1 Pendidikan Bahasa Inggris atau skor TOEFL 550.\nSabar dan komunikatif.", 20, false],
        ];

        foreach ($jobs as [$ci, $title, $catSlug, $loc, $type, $min, $max, $desc, $req, $age, $pin]) {
            if ($db->table('jobs')->where('company_id', $cid[$ci])->where('title', $title)->countAllResults()) {
                continue;
            }
            $created = date('Y-m-d H:i:s', strtotime("-{$age} days -" . random_int(1, 20) . ' hours'));
            $db->table('jobs')->insert([
                'public_token' => \App\Models\JobModel::newToken(),
                'company_id'   => $cid[$ci], 'category_id' => $cats[$catSlug] ?? null,
                'title'        => $title, 'location' => $loc, 'job_type' => $type,
                'salary_min'   => $min, 'salary_max' => $max,
                'description'  => $desc, 'requirements' => $req,
                'deadline'     => date('Y-m-d', strtotime('+' . (30 + $age) . ' days')),
                'status'       => 'open', 'pinned_at' => $pin ? $now : null,
                'created_at'   => $created, 'updated_at' => $created,
            ]);
            $jobId = (int) $db->insertID();
            $db->table('job_documents')->insertBatch([
                ['job_id' => $jobId, 'label' => 'CV / Daftar Riwayat Hidup', 'is_required' => 1, 'is_active' => 1, 'sort_order' => 1],
                ['job_id' => $jobId, 'label' => 'Ijazah / Transkrip Nilai', 'is_required' => 1, 'is_active' => 1, 'sort_order' => 2],
                ['job_id' => $jobId, 'label' => 'Portofolio / Sertifikat (opsional)', 'is_required' => 0, 'is_active' => 1, 'sort_order' => 3],
            ]);
        }
    }

    public function down()
    {
        // Hapus permanen data contoh (perusahaan contoh dikenali dari domain email .invalid).
        $users = $this->db->table('users')->select('id')->like('email', self::DOMAIN, 'before')->get()->getResultArray();
        foreach (array_column($users, 'id') as $uid) {
            $co = $this->db->table('companies')->select('id')->where('user_id', $uid)->get()->getRow();
            if ($co) {
                $jobIds = array_column($this->db->table('jobs')->select('id')->where('company_id', $co->id)->get()->getResultArray(), 'id');
                if ($jobIds) {
                    $this->db->table('applications')->whereIn('job_id', $jobIds)->delete();
                    $this->db->table('job_documents')->whereIn('job_id', $jobIds)->delete();
                    $this->db->table('jobs')->whereIn('id', $jobIds)->delete();
                }
                $this->db->table('companies')->where('id', $co->id)->delete();
            }
            $this->db->table('users')->where('id', $uid)->delete();
        }
    }
}
