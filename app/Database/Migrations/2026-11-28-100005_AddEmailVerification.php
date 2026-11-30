<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Verifikasi email pencari kerja (job_seeker) via SMTP.
 * Akun yang sudah ada sebelum migrasi ini dianggap sudah terverifikasi.
 */
class AddEmailVerification extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'email_verified_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'is_active'],
        ]);

        $this->db->table('users')->where('email_verified_at', null)->update(['email_verified_at' => date('Y-m-d H:i:s')]);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addKey('user_id');
        $this->forge->addKey('expires_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('email_verifications', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('email_verifications', true);
        $this->forge->dropColumn('users', 'email_verified_at');
    }
}
