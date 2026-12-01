<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDataQualityIssues extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'jenis_data' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'record_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'record_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'import_batch_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],
            'nama_kolom' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'nilai_asli' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'jenis_masalah' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'keterangan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status_review' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'pending',
            ],
            'nilai_koreksi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'reviewed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['jenis_data', 'status_review'], false, false, 'idx_quality_type_status');
        $this->forge->addKey('import_batch_id', false, false, 'idx_quality_import_batch');

        // record_id bersifat polymorphic (dapat menunjuk ke tabel berbeda),
        // sehingga tidak diberi foreign key langsung.
        $this->forge->addForeignKey(
            'import_batch_id',
            'skm_import_batches',
            'id',
            'SET NULL',
            'CASCADE',
            'fk_quality_import_batch'
        );

        $this->forge->createTable('data_quality_issues', true);
    }

    public function down()
    {
        $this->forge->dropTable('data_quality_issues', true);
    }
}
