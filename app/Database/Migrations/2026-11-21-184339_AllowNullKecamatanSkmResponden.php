<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AllowNullKecamatanSkmResponden extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('skm_responden', [
            'kecamatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {

    }
}
