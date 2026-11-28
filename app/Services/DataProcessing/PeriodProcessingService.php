<?php

namespace App\Services\DataProcessing;

class PeriodProcessingService
{
    private array $namaBulan = [
        'Januari' => 1,
        'Februari' => 2,
        'Maret' => 3,
        'April' => 4,
        'Mei' => 5,
        'Juni' => 6,
        'Juli' => 7,
        'Agustus' => 8,
        'September' => 9,
        'Oktober' => 10,
        'November' => 11,
        'Desember' => 12,
    ];

    /**
     * Menyeragamkan format periode.
     * Mengikuti standardisasi_periode() pada notebook.
     */
    public function standardizePeriod($value)
    {
        if ($value === null) {
            return null;
        }

        $period = trim((string) $value);

        // Mengganti tanda - dan / menjadi spasi.
        $period = preg_replace('/[-\/]/u', ' ', $period);

        // Menghapus spasi berulang.
        $period = preg_replace('/\s+/u', ' ', $period);

        // Menyeragamkan huruf awal setiap kata.
        return mb_convert_case(
            $period,
            MB_CASE_TITLE,
            'UTF-8'
        );
    }

    /**
     * Memisahkan periode menjadi bulan dan tahun.
     */
    public function extractPeriod($value): array
    {
        $emptyResult = [
            'bulan' => null,
            'tahun' => null,
            'nomor_bulan' => null,
            'periode_id' => null,
        ];

        if ($value === null || trim((string) $value) === '') {
            return $emptyResult;
        }

        $period = $this->standardizePeriod($value);

        $parts = preg_split('/\s+/', $period);

        // Notebook mensyaratkan tepat dua bagian.
        if (count($parts) !== 2) {
            return $emptyResult;
        }

        [$month, $year] = $parts;

        // Nama bulan harus tersedia dalam mapping.
        if (!array_key_exists($month, $this->namaBulan)) {
            return $emptyResult;
        }

        // Tahun harus berupa angka.
        if (!ctype_digit($year)) {
            return $emptyResult;
        }

        $yearNumber = (int) $year;

        return [
            'bulan' => $month,
            'tahun' => $yearNumber,
            'nomor_bulan' => $this->namaBulan[$month],
            'periode_id' => sprintf(
                '%04d%02d',
                $yearNumber,
                $this->namaBulan[$month]
            ),
        ];
    }
}
