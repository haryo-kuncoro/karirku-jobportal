<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Penanda lowongan yang diunggah & dikelola admin (berisi ID admin pengunggah). */
class AddJobPostedByAdmin extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('posted_by_admin', 'jobs')) {
            $this->forge->addColumn('jobs', [
                'posted_by_admin' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'company_id'],
            ]);
            $this->db->query("ALTER TABLE {$this->db->prefixTable('jobs')} ADD KEY idx_jobs_posted_by_admin (posted_by_admin)");
        }
    }

    public function down()
    {
        $this->db->query("ALTER TABLE {$this->db->prefixTable('jobs')} DROP INDEX idx_jobs_posted_by_admin");
        $this->forge->dropColumn('jobs', 'posted_by_admin');
    }
}
