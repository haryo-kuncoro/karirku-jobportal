<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run()
    {
        helper('url');

        $names = [
            'Teknologi Informasi', 'Keuangan & Akuntansi', 'Pemasaran & Penjualan', 'Administrasi & Perkantoran',
            'Pendidikan & Pelatihan', 'Kesehatan', 'Manufaktur & Produksi', 'Logistik & Transportasi',
            'Desain & Kreatif', 'Perhotelan & Pariwisata', 'Hukum & Kepatuhan', 'Sumber Daya Manusia',
        ];

        $now = date('Y-m-d H:i:s');
        foreach ($names as $name) {
            $slug = url_title($name, '-', true);
            if ($this->db->table('job_categories')->where('slug', $slug)->countAllResults() === 0) {
                $this->db->table('job_categories')->insert(['name' => $name, 'slug' => $slug, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
