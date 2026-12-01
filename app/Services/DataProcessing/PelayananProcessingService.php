<?php

namespace App\Services\DataProcessing;

class PelayananProcessingService
{
    private CleaningService $cleaning;
    private StandardizationService $standardization;
    private NumericParserService $numericParser;
    private PeriodProcessingService $periodProcessing;
    private ValidationService $validation;
    private DuplicateDetectionService $duplicateDetection;

    public function __construct()
    {
        $this->cleaning = new CleaningService();
        $this->standardization = new StandardizationService();
        $this->numericParser = new NumericParserService();
        $this->periodProcessing = new PeriodProcessingService();
        $this->validation = new ValidationService();
        $this->duplicateDetection = new DuplicateDetectionService();
    }

    /**
     * Memproses satu baris data pelayanan.
     */
    public function processRow(array $row): array
    {
          // 1. Menyesuaikan nama kolom.
         $row = $this->normalizeColumns($row);

        // 2. Cleaning
        $row = $this->cleaning->cleanRow($row);

        // 3. Standardisasi kategori
        $row = $this->standardization->standardizeRow(
            $row,
            [
                'Bidang' => 'bidang',
                'Kecamatan' => 'kecamatan',
            ]
        );

        // 4. Pengolahan periode
        $period = $this->periodProcessing->extractPeriod(
            $row['Periode'] ?? null
        );

        $row['Periode'] = $this->periodProcessing
            ->standardizePeriod($row['Periode'] ?? null);

        // 5. Konversi angka
        $numericColumns = [
            'Jumlah Permohonan',
            'Jumlah Selesai',
            'Jumlah Dalam Proses',
        ];

        $numericLogs = [];

        foreach ($numericColumns as $column) {

            $originalValue = $row[$column] ?? null;

            $result = $this->numericParser->parseNumeric(
                $originalValue
            );

            // Menyimpan nilai asli sesuai pendekatan notebook.
            $row[$column . '_Asli'] = $originalValue;

            // Mengganti nilai dengan hasil konversi.
            $row[$column] = $result['value'];

            // Menyimpan informasi konversi.
            $numericLogs[$column] = $result;
        }

        // 6. Validasi data
        $validation = $this->validation->validatePelayanan($row);

        // Mempertahankan informasi review dan invalid
        // dari NumericParserService.
        foreach ($numericLogs as $column => $result) {
            if ($result['status'] !== 'valid') {
                $validation['issues'][] =
                    $column . ': ' . $result['message'];
            }
        }

        $validation['issues'] = array_values(
            array_unique($validation['issues'])
        );

        if (!empty($validation['issues'])) {
            $validation['status'] = 'Perlu Diperiksa';
        }

        // 7. Perhitungan turunan
        $selesai = $row['Jumlah Selesai'];
        $proses = $row['Jumlah Dalam Proses'];
        $permohonan = $row['Jumlah Permohonan'];

        $totalStatus = null;
        $persentase = null;

        if (
            $selesai !== null &&
            $proses !== null
        ) {
            $totalStatus = $selesai + $proses;
        }

        if (
            $selesai !== null &&
            $permohonan !== null &&
            $permohonan > 0
        ) {
            $persentase = (
                $selesai / $permohonan
            ) * 100;
        }

        // 8. Hasil pengolahan
        return [
            'data' => $row,

            'periode' => $period,

            'perhitungan' => [
                'total_berdasarkan_status' => $totalStatus,
                'persentase_penyelesaian' => $persentase,
            ],

            'validasi' => $validation,

            'numeric_logs' => $numericLogs,
        ];
    }

    /**
     * Memproses sekumpulan data pelayanan.
     */

/**
 * Memproses sekumpulan data pelayanan.
 *
 * Urutan mengikuti notebook:
 * 1. Normalisasi nama kolom.
 * 2. Cleaning teks.
 * 3. Menghapus duplikasi.
 * 4. Pemrosesan setiap baris.
 */
public function processRows(array $rows): array
{
    $cleanedRows = [];

    // 1. Normalisasi kolom dan cleaning sebelum deduplikasi.
    foreach ($rows as $row) {
        $row = $this->normalizeColumns($row);

        $row = $this->cleaning->cleanRow($row);

        $cleanedRows[] = $row;
    }

    // 2. Menghapus baris duplikat identik.
    $uniqueRows = $this->removeDuplicates($cleanedRows);

    // 3. Memproses baris yang sudah bersih dan unik.
    $results = [];

    foreach ($uniqueRows as $row) {
        $results[] = $this->processRow($row);
    }

    return $results;
}


    /**
     * Menghapus duplikasi identik dalam dataset.
     */
    public function removeDuplicates(array $rows): array
    {
        return $this->duplicateDetection
            ->removeDuplicates($rows);
    }



/**
 * Menyesuaikan nama kolom Excel dengan struktur
 * kolom yang digunakan notebook Python.
 */
private function normalizeColumns(array $row): array
{
    $mapping = [
        'Jumlah'  => 'Jumlah Permohonan',
        'Selesai' => 'Jumlah Selesai',
        'Proses'  => 'Jumlah Dalam Proses',
    ];

    foreach ($mapping as $oldName => $newName) {
        if (array_key_exists($oldName, $row)) {

            // Jangan menimpa kolom tujuan jika sudah tersedia.
            if (!array_key_exists($newName, $row)) {
                $row[$newName] = $row[$oldName];
            }

            unset($row[$oldName]);
        }
    }

    return $row;
}


}
