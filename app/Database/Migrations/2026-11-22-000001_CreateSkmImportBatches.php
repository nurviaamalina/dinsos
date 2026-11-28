<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSkmImportBatches extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'nama_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'file_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
            ],
            'format_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'processing',
            ],
            'jumlah_baris' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'jumlah_diterima' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'jumlah_review' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'jumlah_duplikat' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'ringkasan_error' => [
                'type' => 'TEXT',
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
        // Satu file identik hanya boleh tercatat satu kali.
        $this->forge->addKey('file_hash', false, true, 'uq_skm_import_file_hash');
        $this->forge->createTable('skm_import_batches', true);
    }

    public function down()
    {
        $this->forge->dropTable('skm_import_batches', true);
    }
}
