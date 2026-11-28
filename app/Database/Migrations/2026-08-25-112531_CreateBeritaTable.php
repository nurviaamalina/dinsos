<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBeritaTable extends Migration
{
    public function up()
    {
        $this->forge->addField([

            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'kode' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],

            'judul' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],

            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],

            'isi' => [
                'type' => 'TEXT',
                'null' => false,
            ],


            'gambar' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],

            'publikator' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => false,
            ],

            'tanggal' => [
                'type' => 'DATE',
                'null' => false,
            ],


            'views' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],


            'status' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'draft',
                    'publik',
                ],
                'default'    => 'draft',
                'null'       => false,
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


        // ==========================================
        // PRIMARY KEY
        // ==========================================

        $this->forge->addKey('id', true);


        // ==========================================
        // UNIQUE SLUG
        // ==========================================

        $this->forge->addUniqueKey('slug');


        // ==========================================
        // CREATE TABLE
        // ==========================================

        $this->forge->createTable('berita');
    }


    public function down()
    {
        $this->forge->dropTable('berita');
    }
}