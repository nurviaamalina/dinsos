<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSkmJawaban extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'responden_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'kode_indikator' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'nilai_asli' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'nilai_jawaban' => [
                'type'       => 'DECIMAL',
                'constraint' => '8,2',
                'null'       => true,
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
            ['responden_id', 'kode_indikator'],
            false,
            true,
            'uq_skm_jawaban_responden_indikator'
        );
        $this->forge->addForeignKey(
            'responden_id',
            'skm_responden',
            'id',
            'CASCADE',
            'CASCADE',
            'fk_skm_jawaban_responden'
        );

        $this->forge->createTable('skm_jawaban', true);
    }

    public function down()
    {
        $this->forge->dropTable('skm_jawaban', true);
    }
}
