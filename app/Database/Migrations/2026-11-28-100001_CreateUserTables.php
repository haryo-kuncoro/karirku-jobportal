<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUserTables extends Migration
{
    private function id(): array
    {
        return ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true];
    }

    public function up()
    {
        // ------------------------------------------------------------ users
        $this->forge->addField([
            'id'            => $this->id(),
            'name'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 160],
            'password'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('role');
        $this->forge->addKey('deleted_at');
        $this->forge->createTable('users', true, ['ENGINE' => 'InnoDB']);

        // ------------------------------------------------------------ companies
        $this->forge->addField([
            'id'          => $this->id(),
            'user_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 160],
            'industry'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'location'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'website'     => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'phone'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'logo'        => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'is_verified' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addKey('is_verified');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('companies', true, ['ENGINE' => 'InnoDB']);

        // ------------------------------------------------------------ seeker_profiles
        $this->forge->addField([
            'user_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'headline'   => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'location'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'summary'    => ['type' => 'TEXT', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('seeker_profiles', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('seeker_profiles', true);
        $this->forge->dropTable('companies', true);
        $this->forge->dropTable('users', true);
    }
}
