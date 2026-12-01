<?php

namespace App\Services\DataProcessing;

class ValidationService
{
    /**
     * Memeriksa nilai numerik.
     * Menghasilkan daftar masalah yang ditemukan.
     */
    public function validateNumeric($value): array
    {
        $issues = [];

        if ($value === null || $value === '') {
            $issues[] = 'Missing Value';

            return $issues;
        }

        if (!is_numeric($value)) {
            $issues[] = 'Format Tidak Valid';

            return $issues;
        }

        $number = (float) $value;

        if ($number < 0) {
            $issues[] = 'Nilai Negatif';
        }

        if (floor($number) != $number) {
            $issues[] = 'Nilai Desimal';
        }

        return $issues;
    }

    /**
     * Validasi jumlah penerima manfaat.
     */
    public function validatePenerima(array $row): array
    {
        $issues = [];

        $category = $row['Kategori Penerima Manfaat'] ?? null;
        $amount = $row['Jumlah Penerima'] ?? null;

        if ($category === null || trim((string) $category) === '') {
            $issues[] = 'Kategori Penerima Kosong';
        }

        if ($amount === null || $amount === '') {
            $issues[] = 'Jumlah Penerima Kosong';
        } elseif (is_numeric($amount)) {
            $numberIssues = $this->validateNumeric($amount);

            $issues = array_merge($issues, $numberIssues);
        }

        return [
            'status' => empty($issues) ? 'Valid' : 'Perlu Diperiksa',
            'issues' => array_values(array_unique($issues)),
        ];
    }

    /**
     * Validasi angka pelayanan.
     */
    
/**
 * Validasi angka dan konsistensi data pelayanan.
 *
 * Mempertahankan dua pemeriksaan konsistensi dari notebook:
 * 1. Cell 71: Jumlah Permohonan dibandingkan Total Berdasarkan Status.
 * 2. Cell 106: Total Status Pelayanan dibandingkan Jumlah Permohonan.
 */
public function validatePelayanan(array $row): array
{
    $columns = [
        'Jumlah Permohonan',
        'Jumlah Selesai',
        'Jumlah Dalam Proses',
    ];

    $issues = [];
    $negativeFound = false;
    $decimalFound = false;
    $missingFound = false;

    // 1. Validasi numerik setiap kolom.
    foreach ($columns as $column) {
        $value = $row[$column] ?? null;

        $numberIssues = $this->validateNumeric($value);

        foreach ($numberIssues as $issue) {
            $issues[] = $column . ': ' . $issue;

            if ($issue === 'Missing Value') {
                $missingFound = true;
            }

            if ($issue === 'Nilai Negatif') {
                $negativeFound = true;
            }

            if ($issue === 'Nilai Desimal') {
                $decimalFound = true;
            }
        }
    }

    $permohonan = $row['Jumlah Permohonan'] ?? null;
    $selesai = $row['Jumlah Selesai'] ?? null;
    $proses = $row['Jumlah Dalam Proses'] ?? null;

    $allComplete = (
        is_numeric($permohonan) &&
        is_numeric($selesai) &&
        is_numeric($proses)
    );

    // Total tidak dihitung jika salah satu nilai kosong.
    $totalStatus = null;

    if ($allComplete) {
        $totalStatus = (float) $selesai + (float) $proses;
    }

    /*
     * PEMERIKSAAN 1 — Notebook cell 71
     * Membandingkan jumlah permohonan dengan total status.
     */
    if (!$allComplete) {
        $statusKonsistensi = 'Tidak dapat diperiksa';
    } elseif ((float) $permohonan !== $totalStatus) {
        $statusKonsistensi = 'Tidak sesuai';
    } else {
        $statusKonsistensi = 'Sesuai';
    }

    /*
     * PEMERIKSAAN 2 — Notebook cell 106
     * Memeriksa kelengkapan dan apakah total status
     * melebihi jumlah permohonan.
     */
    if (!$allComplete) {
        $statusKonsistensiLanjutan = 'Data Tidak Lengkap';
    } elseif ($totalStatus > (float) $permohonan) {
        $statusKonsistensiLanjutan =
            'Total Status Melebihi Permohonan';
    } else {
        $statusKonsistensiLanjutan = 'Konsisten';
    }

    /*
     * Pemeriksaan anomali dari notebook cell 73.
     */
    $selesaiMelebihiPermohonan = (
        is_numeric($selesai) &&
        is_numeric($permohonan) &&
        (float) $selesai > (float) $permohonan
    );

    $totalTidakSesuai = (
        $statusKonsistensi === 'Tidak sesuai'
    );

    /*
     * Status validasi numerik mengikuti cell 105:
     * missing tidak menjadi penentu status ini;
     * nilai negatif dan desimal menjadi penentu.
     */
    $statusValidasiNumerik = (
        $negativeFound || $decimalFound
    )
        ? 'Perlu Pemeriksaan'
        : 'Valid';

    /*
     * Keterangan anomali mengikuti cell 73.
     */
    $anomalies = [];

    if ($statusValidasiNumerik !== 'Valid') {
        $anomalies[] = $statusValidasiNumerik;
    }

    if ($selesaiMelebihiPermohonan) {
        $anomalies[] = 'Selesai melebihi permohonan';
    }

    if ($totalTidakSesuai) {
        $anomalies[] = 'Total tidak sesuai';
    }

    $keteranganAnomali = empty($anomalies)
        ? 'Sesuai'
        : implode('; ', $anomalies);

    // Menambahkan informasi masalah konsistensi
    // ke daftar issues yang sudah digunakan aplikasi.
    if ($totalTidakSesuai) {
        $issues[] = 'Jumlah Permohonan Tidak Sesuai';
    }

    $issues = array_values(array_unique($issues));

    return [
        'status' => empty($issues)
            ? 'Valid'
            : 'Perlu Diperiksa',

        'issues' => $issues,

        // Hasil pemeriksaan numerik.
        'status_validasi_numerik' => $statusValidasiNumerik,
        'ada_nilai_kosong' => $missingFound,
        'ada_nilai_negatif' => $negativeFound,
        'ada_nilai_desimal' => $decimalFound,

        // Hasil pemeriksaan konsistensi cell 71.
        'total_berdasarkan_status' => $totalStatus,
        'status_konsistensi' => $statusKonsistensi,

        // Hasil pemeriksaan konsistensi cell 106.
        'total_status_pelayanan' => $totalStatus,
        'status_konsistensi_lanjutan' =>
            $statusKonsistensiLanjutan,

        // Hasil pemeriksaan anomali cell 73.
        'selesai_melebihi_permohonan' =>
            $selesaiMelebihiPermohonan,

        'total_tidak_sesuai' => $totalTidakSesuai,
        'keterangan_anomali' => $keteranganAnomali,
    ];
}


   
/**
 * Validasi jawaban U1 sampai U9.
 * Mengikuti struktur kolom pada notebook Python.
 */
public function validateSKM(array $row): array
{
    $issues = [];

    // Nama kolom sesuai dataset SKM.
    $indicators = [
        'U1', 'U2', 'U3',
        'U4', 'U5', 'U6',
        'U7', 'U8', 'U9'
    ];

    foreach ($indicators as $indicator) {

        $value = $row[$indicator] ?? null;

        // Memeriksa nilai kosong.
        if ($value === null || $value === '') {
            $issues[] = $indicator . ': Missing Value';
            continue;
        }

        // Memeriksa apakah nilai berupa angka.
        if (!is_numeric($value)) {
            $issues[] = $indicator . ': Format Tidak Valid';
            continue;
        }

        // Nilai SKM harus berada pada rentang 1-4.
        if ((float) $value < 1 || (float) $value > 4) {
            $issues[] = $indicator . ': Nilai di luar rentang 1-4';
        }
    }

    return [
        'status' => empty($issues) ? 'Valid' : 'Perlu Diperiksa',
        'issues' => $issues,
    ];
}

}