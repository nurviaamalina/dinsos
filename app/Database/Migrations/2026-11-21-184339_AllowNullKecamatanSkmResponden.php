<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AllowNullKecamatanSkmResponden extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('skm_responden')) {
            return;
        }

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
        // Tidak ada perubahan rollback.
    }
}
