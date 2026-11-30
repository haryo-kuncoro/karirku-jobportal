<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateApplicationTables extends Migration
{
    private function id(): array
    {
        return ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true];
    }

    public function up()
    {
        // ------------------------------------------------------------ applications
        $this->forge->addField([
            'id'           => $this->id(),
            'job_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'user_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'cover_letter' => ['type' => 'TEXT', 'null' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'pending'],
            'company_note' => ['type' => 'TEXT', 'null' => true],
            'decided_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['job_id', 'status']);
        $this->forge->addKey('user_id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('job_id', 'jobs', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('applications', true, ['ENGINE' => 'InnoDB']);

        // ------------------------------------------------------------ application_files
        $this->forge->addField([
            'id'             => $this->id(),
            'application_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'document_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'label'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'original_name'  => ['type' => 'VARCHAR', 'constraint' => 160],
            'stored_name'    => ['type' => 'CHAR', 'constraint' => 40],
            'mime'           => ['type' => 'VARCHAR', 'constraint' => 60],
            'size_bytes'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('application_id');
        $this->forge->addUniqueKey('stored_name');
        $this->forge->addForeignKey('application_id', 'applications', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('document_id', 'job_documents', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('application_files', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('application_files', true);
        $this->forge->dropTable('applications', true);
    }
}
