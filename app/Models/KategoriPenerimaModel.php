<?php

namespace App\Models;

use CodeIgniter\Model;

class KategoriPenerimaModel extends Model
{
    protected $table = 'kategori_penerima';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $useTimestamps = true;

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';

    protected $allowedFields = [
        'nama_kategori',
        'status',
    ];
}