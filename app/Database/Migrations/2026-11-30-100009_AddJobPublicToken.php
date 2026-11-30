<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Token publik acak untuk tautan lowongan (menyembunyikan ID berurutan dari URL publik). */
class AddJobPublicToken extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('public_token', 'jobs')) {
            $this->forge->addColumn('jobs', [
                'public_token' => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true, 'after' => 'id'],
            ]);
        }

        // Isi token untuk lowongan yang sudah ada (termasuk yang di tong sampah).
        $rows = $this->db->table('jobs')->select('id')->where('public_token', null)->get()->getResult();
        foreach ($rows as $r) {
            $this->db->table('jobs')->where('id', $r->id)->update(['public_token' => \App\Models\JobModel::newToken()]);
        }

        $exists = $this->db->query("SHOW INDEX FROM {$this->db->prefixTable('jobs')} WHERE Key_name = 'uq_jobs_public_token'")->getNumRows();
        if (! $exists) {
            $this->db->query("ALTER TABLE {$this->db->prefixTable('jobs')} ADD UNIQUE KEY uq_jobs_public_token (public_token)");
        }
    }

    public function down()
    {
        $this->db->query("ALTER TABLE {$this->db->prefixTable('jobs')} DROP INDEX uq_jobs_public_token");
        $this->forge->dropColumn('jobs', 'public_token');
    }
}
