<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Pengaturan website yang dapat diubah superadmin dari halaman admin (menimpa nilai bawaan Config\Jobportal). */
class CreateSettings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'setting_key' => ['type' => 'VARCHAR', 'constraint' => 80],
            'value'       => ['type' => 'TEXT', 'null' => true],
            'updated_by'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('setting_key', true);
        $this->forge->createTable('settings', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('settings', true);
    }
}
