<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJobTables extends Migration
{
    private function id(): array
    {
        return ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true];
    }

    public function up()
    {
        // ------------------------------------------------------------ job_categories
        $this->forge->addField([
            'id'         => $this->id(),
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('job_categories', true, ['ENGINE' => 'InnoDB']);

        // ------------------------------------------------------------ jobs
        $this->forge->addField([
            'id'           => $this->id(),
            'company_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'category_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'title'        => ['type' => 'VARCHAR', 'constraint' => 160],
            'location'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'job_type'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'full_time'],
            'salary_min'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'salary_max'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'description'  => ['type' => 'TEXT'],
            'requirements' => ['type' => 'TEXT', 'null' => true],
            'deadline'     => ['type' => 'DATE', 'null' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'open'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'deleted_at']);
        $this->forge->addKey('company_id');
        $this->forge->addKey('category_id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('company_id', 'companies', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('category_id', 'job_categories', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('jobs', true, ['ENGINE' => 'InnoDB']);

        // ------------------------------------------------------------ job_documents (berkas yang diminta per lowongan)
        $this->forge->addField([
            'id'          => $this->id(),
            'job_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'label'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'is_required' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'  => ['type' => 'SMALLINT', 'constraint' => 5, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('job_id');
        $this->forge->addForeignKey('job_id', 'jobs', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('job_documents', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('job_documents', true);
        $this->forge->dropTable('jobs', true);
        $this->forge->dropTable('job_categories', true);
    }
}
