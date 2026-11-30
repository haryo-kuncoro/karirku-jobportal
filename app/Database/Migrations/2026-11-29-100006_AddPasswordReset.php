<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Lupa password lewat email: token sekali pakai (disimpan sebagai hash) + penanda waktu ganti password
 * (dipakai untuk menutup sesi lama setelah password diganti).
 */
class AddPasswordReset extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'password_changed_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'password'],
        ]);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addKey('user_id');
        $this->forge->addKey('expires_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('password_resets', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('password_resets', true);
        $this->forge->dropColumn('users', 'password_changed_at');
    }
}
