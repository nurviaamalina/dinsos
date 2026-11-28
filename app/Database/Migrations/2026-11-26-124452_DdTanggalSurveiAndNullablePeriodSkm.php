<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTanggalSurveiAndNullablePeriodSkm extends Migration
{
    public function up()
    {
        $this->forge->addColumn('skm_responden', [
            'tanggal_survei' => [
                'type' => 'DATE',
                'null' => true,
                'after' => 'periode_tahun',
            ],
        ]);

        $this->forge->modifyColumn('skm_responden', [
            'periode_bulan' => [
                'type' => 'TINYINT',
                'unsigned' => true,
                'null' => true,
            ],
            'periode_tahun' => [
                'type' => 'YEAR',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        // Tidak menghapus tanggal_survei dan mengembalikan NOT NULL
        // secara otomatis agar data yang sudah tersimpan tetap aman.
    }
}