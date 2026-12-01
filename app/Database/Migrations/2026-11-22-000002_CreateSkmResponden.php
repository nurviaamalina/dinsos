<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSkmResponden extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'import_batch_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'source_row_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'periode_bulan' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
            ],
            'periode_tahun' => [
                'type' => 'YEAR',
            ],
            'kecamatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'nama_layanan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            // Menampung atribut demografi/sumber yang dapat bervariasi.
            'data_responden' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'status_data' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'review',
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
        $this->forge->addKey(
            ['import_batch_id', 'source_row_key'],
            false,
            true,
            'uq_skm_responden_batch_row'
        );
        $this->forge->addKey(['periode_tahun', 'periode_bulan'], false, false, 'idx_skm_responden_periode');
        $this->forge->addKey('kecamatan', false, false, 'idx_skm_responden_kecamatan');

        $this->forge->addForeignKey(
            'import_batch_id',
            'skm_import_batches',
            'id',
            'RESTRICT',
            'CASCADE',
            'fk_skm_responden_batch'
        );

        $this->forge->createTable('skm_responden', true);
    }

    public function down()
    {
        $this->forge->dropTable('skm_responden', true);
    }
}
