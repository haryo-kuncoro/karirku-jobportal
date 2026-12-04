<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Penyematan lowongan: waktu disematkan (NULL = tidak disematkan). */
class AddJobPinned extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('pinned_at', 'jobs')) {
            $this->forge->addColumn('jobs', ['pinned_at' => ['type' => 'DATETIME', 'null' => true]]);
            $this->db->query("ALTER TABLE {$this->db->prefixTable('jobs')} ADD KEY idx_jobs_pinned_at (pinned_at)");
        }
    }

    public function down()
    {
        $this->db->query("ALTER TABLE {$this->db->prefixTable('jobs')} DROP INDEX idx_jobs_pinned_at");
        $this->forge->dropColumn('jobs', 'pinned_at');
    }
}
