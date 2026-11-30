<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuditLogs extends Migration
{
    public function up()
    {
        // Sengaja tanpa foreign key: log harus tetap ada walau pengguna dihapus permanen.
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'user_name'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'user_role'   => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'entity_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'description' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'old_values'  => ['type' => 'TEXT', 'null' => true],
            'new_values'  => ['type' => 'TEXT', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('action');
        $this->forge->addKey(['entity', 'entity_id']);
        $this->forge->addKey('created_at');
        $this->forge->createTable('audit_logs', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('audit_logs', true);
    }
}
