<?php

namespace App\Services\DataProcessing;

class StandardizationService
{
    /**
     * Pemetaan kategori penerima manfaat.
     */
    private array $pemetaanPenerima = [
        'anak' => 'Anak',
        'ANAK' => 'Anak',
        'Anak-anak' => 'Anak',

        'lansia' => 'Lansia',
        'Lansia/lanjut usia' => 'Lansia',

        'penyandang disabilitas' => 'Penyandang Disabilitas',
        'Disabilitas' => 'Penyandang Disabilitas',

        'keluarga penerima manfaat' => 'Keluarga Penerima Manfaat',
        'KELUARGA PENERIMA MANFAAT' => 'Keluarga Penerima Manfaat',
        'Keluarga Penerima Manfaat (KPM)' => 'Keluarga Penerima Manfaat',
    ];

    /**
     * Pemetaan kecamatan.
     */
    private array $pemetaanKecamatan = [
        'siliragung' => 'Siliragung',
        'GAMBIRAN' => 'Gambiran',
        'TEGALDLIMO' => 'Tegaldlimo',
        'tegaldlimo' => 'Tegaldlimo',
        'Cluringg' => 'Cluring',
        'SRONO' => 'Srono',
    ];

    /**
     * Pemetaan bidang.
     */
    private array $pemetaanBidang = [
    'Pemberdayaan perempuan dan perlindungan anak'
        => 'Pemberdayaan Perempuan dan Perlindungan Anak',

    'Pemberdayaan Perempuan & Perlindungan Anak'
        => 'Pemberdayaan Perempuan dan Perlindungan Anak',

    'Pemberdayaan dan rehabilitasi sosial'
        => 'Pemberdayaan dan Rehabilitasi Sosial',

    'PEMBERDAYAAN DAN REHABILITASI SOSIAL'
        => 'Pemberdayaan dan Rehabilitasi Sosial',

    'Perlindungan dan jaminan sosial'
        => 'Perlindungan dan Jaminan Sosial',

    'perlindungan dan jaminan sosial'
        => 'Perlindungan dan Jaminan Sosial',

    'Pengendalian penduduk dan keluarga berencana'
        => 'Pengendalian Penduduk dan Keluarga Berencana',
];

    /**
     * Pemetaan jenis kelamin SKM.
     */
    private array $pemetaanJenisKelamin = [
        'L' => 'Laki-laki',
        'Laki laki' => 'Laki-laki',
        'LAKI-LAKI' => 'Laki-laki',

        'P' => 'Perempuan',
        'perempuan' => 'Perempuan',
        'Perempun' => 'Perempuan',
        'wanita' => 'Perempuan',
    ];

    /**
     * Pemetaan pendidikan SKM.
     */
    private array $pemetaanPendidikan = [
        'smp' => 'SMP',
        'D3' => 'Diploma',
        'Tidak sekolah' => 'Tidak Sekolah',
    ];

    /**
     * Standardisasi berdasarkan jenis kategori.
     */
    public function standardize($value, string $type)
    {
        if (!is_string($value)) {
            return $value;
        }

        $mapping = match ($type) {
            'penerima' => $this->pemetaanPenerima,
            'kecamatan' => $this->pemetaanKecamatan,
            'bidang' => $this->pemetaanBidang,
            'jenis_kelamin' => $this->pemetaanJenisKelamin,
            'pendidikan' => $this->pemetaanPendidikan,
            default => [],
        };

        // Sama dengan pandas replace:
        // nilai yang tidak ditemukan tetap dipertahankan.
        return $mapping[$value] ?? $value;
    }

    /**
     * Standardisasi satu baris data.
     */
    public function standardizeRow(
        array $row,
        array $rules
    ): array {
        foreach ($rules as $column => $type) {
            if (array_key_exists($column, $row)) {
                $row[$column] = $this->standardize(
                    $row[$column],
                    $type
                );
            }
        }

        return $row;
    }
}
