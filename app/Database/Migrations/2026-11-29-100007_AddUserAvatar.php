<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Foto profil semua pengguna (nama berkas acak di writable/uploads/avatars). */
class AddUserAvatar extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'avatar' => ['type' => 'CHAR', 'constraint' => 40, 'null' => true, 'after' => 'email_verified_at'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'avatar');
    }
}
