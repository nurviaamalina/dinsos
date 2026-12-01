<?php

namespace App\Models;

use CodeIgniter\Model;

class SkmRespondenModel extends Model
{
    protected $table            = 'skm_responden';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'import_batch_id',
        'source_row_key',
        'periode_bulan',
        'periode_tahun',
        'kecamatan',
        'nama_layanan',
        'data_responden',
        'status_data',
    ];

    protected $validationRules = [
        'import_batch_id' => 'required|is_natural_no_zero',
        'source_row_key'  => 'required|max_length[100]',
        'periode_bulan'   => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[12]',
        'periode_tahun'   => 'required|integer|greater_than_equal_to[2000]|less_than_equal_to[2155]',
        'kecamatan'       => 'required|max_length[100]',
        'status_data'     => 'required|in_list[accepted,review]',
    ];

    /**
     * Encode atribut responden menjadi JSON sebelum insert/update.
     * Jika sudah berupa string JSON, nilai dibiarkan apa adanya.
     */
    protected function encodeJsonField(array $data): array
    {
        if (isset($data['data']['data_responden']) && is_array($data['data']['data_responden'])) {
            $data['data']['data_responden'] = json_encode(
                $data['data']['data_responden'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        return $data;
    }

    protected function beforeInsert(array $data): array
    {
        return $this->encodeJsonField($data);
    }

    protected function beforeUpdate(array $data): array
    {
        return $this->encodeJsonField($data);
    }
}
