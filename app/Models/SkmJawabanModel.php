<?php

namespace App\Models;

use CodeIgniter\Model;

class SkmJawabanModel extends Model
{
    protected $table            = 'skm_jawaban';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'responden_id',
        'kode_indikator',
        'nilai_asli',
        'nilai_jawaban',
        'status_data',
    ];

    protected $validationRules = [
        'responden_id'   => 'required|is_natural_no_zero',
        'kode_indikator' => 'required|max_length[20]',
        'status_data'    => 'required|in_list[accepted,review]',
    ];
}
