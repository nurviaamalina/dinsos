<?php

namespace App\Models;

use CodeIgniter\Model;

class SkmImportBatchModel extends Model
{
    protected $table            = 'skm_import_batches';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'nama_file',
        'file_hash',
        'format_file',
        'status',
        'jumlah_baris',
        'jumlah_diterima',
        'jumlah_review',
        'jumlah_duplikat',
        'ringkasan_error',
    ];

    protected $validationRules = [
        'nama_file'  => 'required|max_length[255]',
        'file_hash'  => 'required|exact_length[64]',
        'format_file'=> 'required|max_length[20]',
        'status'     => 'required|in_list[processing,review,completed,failed]',
    ];
}
