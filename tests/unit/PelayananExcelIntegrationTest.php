<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Services\DataProcessing\PelayananProcessingService;

class PelayananExcelIntegrationTest extends CIUnitTestCase
{
    public function testProcessExcelPelayanan(): void
    {
        // 1. Lokasi file Excel
        $filePath = ROOTPATH
            . 'tests/fixtures/DATA DUMMY PELAYANAN.xlsx';

        $this->assertFileExists(
            $filePath,
            'File Excel pengujian tidak ditemukan.'
        );

        // 2. Membaca file Excel
        $spreadsheet = IOFactory::load($filePath);

        $sheet = $spreadsheet->getActiveSheet();

        $excelRows = $sheet->toArray(
            null,
            true,
            true,
            false
        );

        // 3. Mengambil header kolom
        $headers = array_map(
            fn($header) => trim((string) $header),
            $excelRows[0]
        );

        // Pastikan kolom Excel sesuai
        $expectedHeaders = [
            'Periode',
            'Nama Layanan',
            'Kecamatan',
            'Bidang',
            'Jumlah',
            'Selesai',
            'Proses',
        ];

        $this->assertSame(
            $expectedHeaders,
            $headers,
            'Struktur kolom Excel tidak sesuai.'
        );

        // 4. Mengubah baris Excel menjadi associative array
        $rows = [];

        foreach (array_slice($excelRows, 1) as $row) {

            // Lewati baris kosong
            if (
                count(
                    array_filter(
                        $row,
                        fn($value) =>
                            $value !== null &&
                            trim((string) $value) !== ''
                    )
                ) === 0
            ) {
                continue;
            }

            $rows[] = array_combine(
                $headers,
                array_slice($row, 0, count($headers))
            );
        }

        // 5. Memastikan jumlah data terbaca
        $this->assertCount(52, $rows);

        // 6. Memproses data menggunakan service
        $service = new PelayananProcessingService();

        $results = $service->processRows($rows);

        // 6.1 Mengekspor hasil pengolahan PHP untuk pengujian parity
$jsonResults = json_encode(
    $results,
    JSON_PRETTY_PRINT |
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_PARTIAL_OUTPUT_ON_ERROR
);

if ($jsonResults === false) {
    throw new \RuntimeException(
        'Gagal mengubah hasil PHP menjadi JSON: '
        . json_last_error_msg()
    );
}

$exportPath = WRITEPATH . 'referensi_php_pelayanan_raw.json';

file_put_contents($exportPath, $jsonResults);

echo "\nFile JSON PHP berhasil dibuat: "
    . $exportPath . "\n";

        // 7. Memastikan seluruh data diproses
        $this->assertCount(52, $results);

        $validNumericRows = 0;
        $inconsistentRows = 0;

        foreach ($results as $result) {

            // Memastikan struktur hasil pemrosesan
            $this->assertArrayHasKey('data', $result);
            $this->assertArrayHasKey('periode', $result);
            $this->assertArrayHasKey('perhitungan', $result);
            $this->assertArrayHasKey('validasi', $result);
            $this->assertArrayHasKey('numeric_logs', $result);

            $data = $result['data'];

            // Memastikan kolom hasil normalisasi tersedia
            $this->assertArrayHasKey(
                'Jumlah Permohonan',
                $data
            );

            $this->assertArrayHasKey(
                'Jumlah Selesai',
                $data
            );

            $this->assertArrayHasKey(
                'Jumlah Dalam Proses',
                $data
            );

            // Memeriksa status parsing angka
            $allNumericValid = true;

            foreach ($result['numeric_logs'] as $log) {
                if ($log['status'] !== 'valid') {
                    $allNumericValid = false;
                }
            }

            if ($allNumericValid) {
                $validNumericRows++;
            }

            // Memeriksa kesesuaian jumlah
            $jumlah = $data['Jumlah Permohonan'];
            $selesai = $data['Jumlah Selesai'];
            $proses = $data['Jumlah Dalam Proses'];

            if (
                $jumlah !== null &&
                $selesai !== null &&
                $proses !== null
            ) {
                if ($jumlah != ($selesai + $proses)) {
                    $inconsistentRows++;
                }
            }
        }

        // 8. Hasil pemeriksaan keseluruhan
        $this->assertSame(
            52,
            $validNumericRows,
            'Ada data numerik yang belum berhasil diproses.'
        );

        $this->assertSame(
            0,
            $inconsistentRows,
            'Ada data dengan jumlah permohonan tidak sesuai.'
        );

        $spreadsheet->disconnectWorksheets();
    }
}
