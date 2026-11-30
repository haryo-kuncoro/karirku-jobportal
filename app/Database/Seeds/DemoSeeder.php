<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * DATA PERCOBAAN — jangan dipakai di server produksi.
 * Semua akun demo memakai password: Demo12345
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        helper('text');
        $now  = date('Y-m-d H:i:s');
        $hash = password_hash('Demo12345', PASSWORD_DEFAULT);
        $db   = $this->db;

        $mk = function (string $name, string $email, string $role) use ($db, $hash, $now): int {
            $row = $db->table('users')->select('id')->where('email', $email)->get()->getRow();
            if ($row) {
                return (int) $row->id;
            }
            $db->table('users')->insert([
                'name' => $name, 'email' => $email, 'password' => $hash, 'role' => $role,
                'is_active' => 1, 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            return (int) $db->insertID();
        };

        $mk('Admin Demo', 'admin@demo.test', 'admin');

        $seekerId = $mk('Budi Pelamar', 'pelamar@demo.test', 'job_seeker');
        if (! $db->table('seeker_profiles')->where('user_id', $seekerId)->countAllResults()) {
            $db->table('seeker_profiles')->insert([
                'user_id' => $seekerId, 'phone' => '081200000000', 'headline' => 'Fresh graduate Teknik Informatika',
                'location' => 'Medan', 'summary' => 'Berpengalaman magang sebagai web developer dan terbiasa bekerja dalam tim.',
                'updated_at' => $now,
            ]);
        }

        $companies = [
            ['hrd@nusatech.test', 'Nusa Teknologi', 'PT Nusa Teknologi Indonesia', 'Perangkat Lunak', 'Jakarta'],
            ['hrd@sumatra-retail.test', 'Sumatra Retail', 'PT Sumatra Retail Mandiri', 'Ritel', 'Medan'],
        ];

        $cats = array_column($db->table('job_categories')->select('id, slug')->get()->getResultArray(), 'id', 'slug');

        $jobs = [
            [0, 'Web Developer (CodeIgniter 4)', 'teknologi-informasi', 'Jakarta', 'full_time', 7000000, 12000000, "Mengembangkan dan memelihara aplikasi web internal menggunakan PHP CodeIgniter 4 dan MySQL.\nBekerja sama dengan tim produk untuk merilis fitur baru setiap sprint.", "Minimal D3/S1 Teknik Informatika atau sederajat.\nMenguasai PHP, MySQL, HTML, CSS, JavaScript.\nTerbiasa memakai Git."],
            [0, 'UI/UX Designer', 'desain-kreatif', 'Remote', 'contract', 6000000, 10000000, "Merancang antarmuka aplikasi web dan mobile yang rapi dan mudah digunakan.", "Portofolio desain.\nMenguasai Figma.\nMemahami prinsip aksesibilitas."],
            [1, 'Staf Administrasi Gudang', 'administrasi-perkantoran', 'Medan', 'full_time', 3500000, 4500000, "Mencatat keluar masuk barang, membuat laporan stok mingguan, dan koordinasi dengan tim logistik.", "Pendidikan minimal SMA/SMK.\nMahir Microsoft Excel.\nTeliti dan jujur."],
            [1, 'Sales Executive', 'pemasaran-penjualan', 'Medan', 'full_time', 4000000, 8000000, "Menjalin hubungan dengan pelanggan toko dan mencapai target penjualan bulanan.", "Pengalaman penjualan lebih disukai.\nKomunikatif dan berorientasi target."],
            [1, 'Magang Marketing Digital', 'pemasaran-penjualan', 'Medan', 'internship', null, null, "Membantu tim membuat konten media sosial dan laporan kampanye.", "Mahasiswa tingkat akhir.\nMemahami dasar media sosial."],
        ];

        $companyIds = [];
        foreach ($companies as $i => [$email, $contact, $coName, $industry, $city]) {
            $uid = $mk($contact, $email, 'company');
            $row = $db->table('companies')->select('id')->where('user_id', $uid)->get()->getRow();
            if (! $row) {
                $db->table('companies')->insert([
                    'user_id' => $uid, 'name' => $coName, 'industry' => $industry, 'location' => $city,
                    'website' => 'https://example.com', 'is_verified' => 1,
                    'description' => "{$coName} adalah perusahaan yang bergerak di bidang {$industry}. Kami menjunjung integritas dan pertumbuhan bersama.",
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $companyIds[$i] = (int) $db->insertID();
            } else {
                $companyIds[$i] = (int) $row->id;
            }
        }

        foreach ($jobs as [$ci, $title, $catSlug, $loc, $type, $min, $max, $desc, $req]) {
            $exists = $db->table('jobs')->where('company_id', $companyIds[$ci])->where('title', $title)->countAllResults();
            if ($exists) {
                continue;
            }
            $db->table('jobs')->insert([
                'company_id' => $companyIds[$ci], 'category_id' => $cats[$catSlug] ?? null, 'title' => $title,
                'location' => $loc, 'job_type' => $type, 'salary_min' => $min, 'salary_max' => $max,
                'public_token' => \App\Models\JobModel::newToken(), 'description' => $desc, 'requirements' => $req,
                'deadline' => date('Y-m-d', strtotime('+30 days')), 'status' => 'open',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $jobId = (int) $db->insertID();
            $db->table('job_documents')->insertBatch([
                ['job_id' => $jobId, 'label' => 'CV / Daftar Riwayat Hidup', 'is_required' => 1, 'is_active' => 1, 'sort_order' => 1],
                ['job_id' => $jobId, 'label' => 'Ijazah / Transkrip Nilai', 'is_required' => 1, 'is_active' => 1, 'sort_order' => 2],
                ['job_id' => $jobId, 'label' => 'Portofolio (opsional)', 'is_required' => 0, 'is_active' => 1, 'sort_order' => 3],
            ]);
        }
    }
}
