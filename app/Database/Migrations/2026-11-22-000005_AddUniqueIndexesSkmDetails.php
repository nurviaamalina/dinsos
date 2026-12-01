<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddUniqueIndexesSkmDetails extends Migration
{
    public function up()
    {
        // Migration dihentikan jika data lama memiliki duplikat.
        // Bersihkan/rekonsiliasi duplikat terlebih dahulu, jangan menghapus otomatis.
        $duplikatLayanan = $this->db->query("
            SELECT hasil_skm_id, nama_layanan, COUNT(*) AS total
            FROM hasil_skm_layanan
            GROUP BY hasil_skm_id, nama_layanan
            HAVING COUNT(*) > 1
            LIMIT 1
        ")->getRowArray();

        if ($duplikatLayanan) {
            throw new RuntimeException(
                'Migration dibatalkan: ditemukan duplikat pada hasil_skm_layanan. ' .
                'Periksa pasangan hasil_skm_id dan nama_layanan sebelum menjalankan migration.'
            );
        }

        $duplikatDemografi = $this->db->query("
            SELECT hasil_skm_id, jenis, kategori, COUNT(*) AS total
            FROM hasil_skm_demografi
            GROUP BY hasil_skm_id, jenis, kategori
            HAVING COUNT(*) > 1
            LIMIT 1
        ")->getRowArray();

        if ($duplikatDemografi) {
            throw new RuntimeException(
                'Migration dibatalkan: ditemukan duplikat pada hasil_skm_demografi. ' .
                'Periksa pasangan hasil_skm_id, jenis, dan kategori sebelum menjalankan migration.'
            );
        }

        $this->db->query("
            ALTER TABLE hasil_skm_layanan
            ADD UNIQUE KEY uq_hasil_skm_layanan_parent_nama
            (hasil_skm_id, nama_layanan)
        ");

        $this->db->query("
            ALTER TABLE hasil_skm_demografi
            ADD UNIQUE KEY uq_hasil_skm_demografi_parent_jenis_kategori
            (hasil_skm_id, jenis, kategori)
        ");
    }

    public function down()
    {
        $this->db->query("
            ALTER TABLE hasil_skm_layanan
            DROP INDEX uq_hasil_skm_layanan_parent_nama
        ");

        $this->db->query("
            ALTER TABLE hasil_skm_demografi
            DROP INDEX uq_hasil_skm_demografi_parent_jenis_kategori
        ");
    }
}
