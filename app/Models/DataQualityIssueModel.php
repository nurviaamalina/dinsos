<?php

namespace App\Models;

use CodeIgniter\Model;

class DataQualityIssueModel extends Model
{
    protected $table            = 'data_quality_issues';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'jenis_data',
        'record_type',
        'record_id',
        'import_batch_id',
        'nama_kolom',
        'nilai_asli',
        'jenis_masalah',
        'keterangan',
        'status_review',
        'nilai_koreksi',
        'reviewed_at',
    ];

    protected $validationRules = [
        'jenis_data'    => 'required|max_length[50]',
        'jenis_masalah' => 'required|max_length[100]',
        'status_review' => 'required|in_list[pending,approved,corrected,rejected]',
    ];
}
