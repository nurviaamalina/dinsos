<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKategoriPenerimaTable extends Migration
{
    public function up()
    {
        // Membuat struktur tabel kategori_penerima
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'nama_kategori' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],

            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['aktif', 'tidak_aktif'],
                'default'    => 'aktif',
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

        // Primary key
        $this->forge->addKey('id', true);

        // Nama kategori tidak boleh duplikat
        $this->forge->addKey(
            'nama_kategori',
            false,
            true
        );

        // Membuat tabel
        $this->forge->createTable('kategori_penerima');

        /*
         * Mengambil kategori yang sudah tersimpan
         * pada tabel penerima_manfaat.
         *
         * Tujuannya agar data lama otomatis menjadi
         * data awal pada master kategori.
         */

        $kategoriLama = $this->db->table('penerima_manfaat')
            ->select('kategori')
            ->distinct()
            ->get()
            ->getResultArray();

        $dataKategori = [];

        foreach ($kategoriLama as $item) {

            $namaKategori = trim(
                $item['kategori'] ?? ''
            );

            if ($namaKategori === '') {
                continue;
            }

            $dataKategori[] = [
                'nama_kategori' => $namaKategori,
                'status'        => 'aktif',
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ];
        }

        // Memasukkan kategori lama ke tabel master
        if (!empty($dataKategori)) {
            $this->db->table('kategori_penerima')
                ->insertBatch($dataKategori);
        }
    }

    public function down()
    {
        $this->forge->dropTable('kategori_penerima');
    }
}