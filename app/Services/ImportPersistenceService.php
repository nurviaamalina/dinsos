<?php

namespace App\Services;

use Config\Database;
use RuntimeException;
use Throwable;

class ImportPersistenceService
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Menyimpan seluruh hasil pengolahan Python ke database.
     */

public function persist(int $batchId, array $hasilPython): array
{
    if (empty($hasilPython['success'])) {
        throw new RuntimeException(
            'Hasil pengolahan Python tidak berhasil.'
        );
    }

    $batch = $this->db->table('skm_import_batches')
        ->where('id', $batchId)
        ->get()
        ->getRowArray();

    if (! $batch) {
        throw new RuntimeException(
            'Data batch import tidak ditemukan.'
        );
    }

    $datasets = $hasilPython['datasets'] ?? [];

    // Ambil dataset yang tersedia.
    $rowsPenerima = $this->getDataset(
        $datasets,
        ['penerima', 'Penerima Manfaat', 'penerima manfaat']
    );

    $rowsPelayanan = $this->getDataset(
        $datasets,
        ['pelayanan', 'Pelayanan']
    );

    $rowsSKM = $this->getDataset(
        $datasets,
        ['skm', 'SKM']
    );

    // Minimal satu dataset harus tersedia.
    if (
        $rowsPenerima === null &&
        $rowsPelayanan === null &&
        $rowsSKM === null
    ) {
        throw new RuntimeException(
            'Tidak ditemukan dataset yang dapat disimpan dari hasil Python.'
        );
    }

    // Pastikan dataset yang tersedia berbentuk array.
    foreach ([
        'Penerima Manfaat' => $rowsPenerima,
        'Pelayanan' => $rowsPelayanan,
        'SKM' => $rowsSKM,
    ] as $nama => $rows) {
        if ($rows !== null && ! is_array($rows)) {
            throw new RuntimeException(
                "Format dataset {$nama} tidak valid."
            );
        }
    }

    // Nilai awal ringkasan.
    $hasilPenerima = [
        'diterima' => 0,
        'review' => 0,
        'duplikat' => 0,
    ];

    $hasilPelayanan = [
        'diterima' => 0,
        'review' => 0,
        'duplikat' => 0,
    ];

    $hasilSKM = [
        'diterima' => 0,
        'review' => 0,
        'duplikat' => 0,
    ];

    $this->db->transBegin();

    try {
        // Simpan hanya dataset yang tersedia.
        if ($rowsPenerima !== null) {
            $hasilPenerima = $this->savePenerimaManfaat(
                $rowsPenerima,
                $batchId
            );
        }

        if ($rowsPelayanan !== null) {
            $hasilPelayanan = $this->savePelayanan(
                $rowsPelayanan,
                $batchId
            );
        }

        if ($rowsSKM !== null) {
            $hasilSKM = $this->saveSKM(
                $rowsSKM,
                $batchId
            );
        }

        // Gabungkan ringkasan seluruh dataset yang diproses.
        $jumlahBaris =
            ($rowsPenerima !== null ? count($rowsPenerima) : 0) +
            ($rowsPelayanan !== null ? count($rowsPelayanan) : 0) +
            ($rowsSKM !== null ? count($rowsSKM) : 0);

        $ringkasan = [
            'jumlah_baris' => $jumlahBaris,

            'jumlah_diterima' =>
                $hasilPenerima['diterima'] +
                $hasilPelayanan['diterima'] +
                $hasilSKM['diterima'],

            'jumlah_review' =>
                $hasilPenerima['review'] +
                $hasilPelayanan['review'] +
                $hasilSKM['review'],

            'jumlah_duplikat' =>
                $hasilPenerima['duplikat'] +
                $hasilPelayanan['duplikat'] +
                $hasilSKM['duplikat'],

            'modul_diproses' => array_values(array_filter([
                $rowsPenerima !== null ? 'Penerima Manfaat' : null,
                $rowsPelayanan !== null ? 'Pelayanan' : null,
                $rowsSKM !== null ? 'SKM' : null,
            ])),
        ];

        $statusBatch = $ringkasan['jumlah_review'] > 0
            ? 'review'
            : 'completed';

        $this->db->table('skm_import_batches')
            ->where('id', $batchId)
            ->update([
                'jumlah_baris' => $ringkasan['jumlah_baris'],
                'jumlah_diterima' => $ringkasan['jumlah_diterima'],
                'jumlah_review' => $ringkasan['jumlah_review'],
                'jumlah_duplikat' => $ringkasan['jumlah_duplikat'],
                'status' => $statusBatch,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($this->db->transStatus() === false) {
            throw new RuntimeException(
                'Terjadi kesalahan saat menyimpan data import.'
            );
        }

        $this->db->transCommit();

        return $ringkasan;

    } catch (Throwable $e) {
        $this->db->transRollback();
        throw $e;
    }
}


    /**
     * Mengambil dataset berdasarkan beberapa kemungkinan nama key.
     */
    protected function getDataset(
        array $datasets,
        array $alternatifNama
    ): ?array {
        foreach ($alternatifNama as $nama) {
            if (array_key_exists($nama, $datasets)) {
                if (! is_array($datasets[$nama])) {
                    throw new RuntimeException(
                        "Format dataset {$nama} tidak valid."
                    );
                }

                return $datasets[$nama];
            }
        }

        return null;
    }

    /**
     * Menyimpan data Penerima Manfaat.
     */
    protected function savePenerimaManfaat(
        array $rows,
        int $batchId
    ): array {
        $hasil = [
            'diterima' => 0,
            'review' => 0,
            'duplikat' => 0,
        ];

        foreach ($rows as $row) {
            $bulan = $row['Nomor_Bulan'] ?? null;
            $tahun = $row['Tahun'] ?? null;

            $kategori = trim(
                (string) ($row['Kategori Penerima Manfaat'] ?? '')
            );

            $jumlah = $row['Jumlah Penerima'] ?? null;

            $masalah = [];

            if (
                ! is_numeric($bulan) ||
                (int) $bulan < 1 ||
                (int) $bulan > 12
            ) {
                $masalah[] = 'Periode bulan tidak valid atau kosong.';
            }

            if (! is_numeric($tahun) || (int) $tahun < 2000) {
                $masalah[] = 'Tahun tidak valid atau kosong.';
            }

            if ($kategori === '') {
                $masalah[] = 'Kategori penerima manfaat kosong.';
            }

            if (! $this->isValidInteger($jumlah)) {
                $masalah[] = 'Jumlah penerima kosong, negatif, atau desimal.';
            }

            if (($row['Status Validasi Jumlah'] ?? '') !== 'Valid') {
                $masalah[] = 'Status validasi jumlah dari Python bukan Valid.';
            }

            if (($row['Status Kelengkapan'] ?? '') !== 'Lengkap') {
                $masalah[] = 'Data penerima manfaat belum lengkap.';
            }

            if (! empty($masalah)) {
                $this->saveQualityIssue(
                    'penerima_manfaat',
                    'penerima_manfaat',
                    $batchId,
                    $row,
                    implode(' ', $masalah)
                );

                $hasil['review']++;
                continue;
            }

            $identitas = [
                'periode_bulan' => (int) $bulan,
                'periode_tahun' => (int) $tahun,
                'kategori' => $kategori,
            ];

            $data = [
                'jumlah' => (int) $jumlah,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $existing = $this->db->table('penerima_manfaat')
                ->where($identitas)
                ->get()
                ->getRowArray();

            if ($existing) {
                // Data dengan identitas sama diperbarui.
                $this->db->table('penerima_manfaat')
                    ->where('id', $existing['id'])
                    ->update($data);
            } else {
                $this->db->table('penerima_manfaat')
                    ->insert(array_merge($identitas, $data, [
                        'created_at' => date('Y-m-d H:i:s'),
                    ]));
            }

            $hasil['diterima']++;
        }

        return $hasil;
    }

    /**
     * Menyimpan data Pelayanan.
     */
    protected function savePelayanan(
        array $rows,
        int $batchId
    ): array {
        $hasil = [
            'diterima' => 0,
            'review' => 0,
            'duplikat' => 0,
        ];

        foreach ($rows as $row) {
            $periode = trim((string) ($row['Periode'] ?? ''));
            $layanan = trim((string) ($row['Nama Layanan'] ?? ''));
            $bidang = trim((string) ($row['Bidang'] ?? ''));
            $kecamatan = trim((string) ($row['Kecamatan'] ?? ''));

            $jumlah = $row['Jumlah Permohonan'] ?? null;
            $selesai = $row['Jumlah Selesai'] ?? null;
            $proses = $row['Jumlah Dalam Proses'] ?? null;

            $masalah = [];

            if ($periode === '') {
                $masalah[] = 'Periode kosong.';
            }

            if ($layanan === '') {
                $masalah[] = 'Nama layanan kosong.';
            }

            if ($bidang === '') {
                $masalah[] = 'Bidang kosong.';
            }

            if ($kecamatan === '') {
                $masalah[] = 'Kecamatan kosong.';
            }

            foreach ([
                'Jumlah Permohonan' => $jumlah,
                'Jumlah Selesai' => $selesai,
                'Jumlah Dalam Proses' => $proses,
            ] as $namaKolom => $nilai) {
                if (! $this->isValidInteger($nilai)) {
                    $masalah[] = $namaKolom .
                        ' kosong, negatif, atau desimal.';
                }
            }

            if (($row['Status Validasi Numerik'] ?? '') !== 'Valid') {
                $masalah[] = 'Status validasi numerik dari Python bukan Valid.';
            }

            if (($row['Status Kategorikal'] ?? '') !== 'Lengkap') {
                $masalah[] = 'Data bidang atau kecamatan belum lengkap.';
            }

            /*
             * Status Konsistensi masih berdasarkan asumsi sementara.
             * Karena itu, ketidaksesuaian diarahkan ke review,
             * bukan dianggap sebagai kesalahan definitif.
             */
            if (($row['Status Konsistensi'] ?? '') === 'Tidak sesuai') {
                $masalah[] =
                    'Jumlah permohonan dan rincian penyelesaian perlu diperiksa.';
            }

            if (! empty($masalah)) {
                $this->saveQualityIssue(
                    'pelayanan',
                    'datalayanan',
                    $batchId,
                    $row,
                    implode(' ', $masalah)
                );

                $hasil['review']++;
                continue;
            }

            $identitas = [
                'periode' => $periode,
                'layanan' => $layanan,
                'bidang' => $bidang,
                'kecamatan' => $kecamatan,
            ];

            $data = [
                'jumlah' => (int) $jumlah,
                'selesai' => (int) $selesai,
                'proses' => (int) $proses,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $existing = $this->db->table('datalayanan')
                ->where($identitas)
                ->get()
                ->getRowArray();

            if ($existing) {
                $this->db->table('datalayanan')
                    ->where('id', $existing['id'])
                    ->update($data);
            } else {
                $this->db->table('datalayanan')
                    ->insert(array_merge($identitas, $data, [
                        'created_at' => date('Y-m-d H:i:s'),
                    ]));
            }

            $hasil['diterima']++;
        }

        return $hasil;
    }

    /**
     * Menyimpan data SKM dengan satu baris utama per responden.
     * Jawaban U1 sampai U9 disimpan pada tabel skm_jawaban.
     */
protected function saveSKM(
    array $rows,
    int $batchId
): array {
    $hasil = [
        'diterima' => 0,
        'review' => 0,
        'duplikat' => 0,
    ];

    $indikator = [
        'U1' => 'U1 Persyaratan',
        'U2' => 'U2 Prosedur',
        'U3' => 'U3 Waktu Pelayanan',
        'U4' => 'U4 Biaya/Tarif',
        'U5' => 'U5 Produk Pelayanan',
        'U6' => 'U6 Kompetensi Pelaksana',
        'U7' => 'U7 Perilaku Pelaksana',
        'U8' => 'U8 Penanganan Pengaduan',
        'U9' => 'U9 Sarana Prasarana',
    ];

    foreach ($rows as $row) {
        $sourceRowKey = trim(
            (string) ($row['_source_row_key'] ?? '')
        );

        $alasanReview = [];

        // Identitas baris sumber wajib tersedia.
        if ($sourceRowKey === '') {
            $this->saveQualityIssue(
                'skm',
                'skm_responden',
                $batchId,
                $row,
                'Identitas baris sumber tidak ditemukan.'
            );

            $hasil['review']++;
            continue;
        }

        // Ambil dan validasi tanggal.
        $tanggal = $row['Tanggal Survei'] ?? null;
        $timestampTanggal = $tanggal
            ? strtotime((string) $tanggal)
            : false;

        $tanggalDatabase = $timestampTanggal !== false
            ? date('Y-m-d', $timestampTanggal)
            : null;

        if ($tanggalDatabase === null) {
            $alasanReview[] = 'Tanggal survei kosong atau tidak valid.';
        }

        // Validasi bulan.
        $bulan = $row['Nomor_Bulan'] ?? null;

        if (empty($bulan)) {
            $bulan = $this->convertMonthToNumber(
                (string) ($row['Bulan'] ?? '')
            );
        }

        if (
            ! is_numeric($bulan) ||
            (int) $bulan < 1 ||
            (int) $bulan > 12
        ) {
            $alasanReview[] = 'Bulan survei tidak valid.';
        }

        // Validasi tahun.
        $tahun = $row['Tahun'] ?? null;

        if (
            ! is_numeric($tahun) ||
            (int) $tahun < 2000 ||
            (int) $tahun > 2100
        ) {
            $alasanReview[] = 'Tahun survei tidak valid.';
        }

        // Validasi nama layanan dan bidang.
        $namaLayanan = trim(
            (string) ($row['Nama Layanan'] ?? '')
        );

        $bidang = trim(
            (string) ($row['Bidang'] ?? '')
        );

        if ($namaLayanan === '') {
            $alasanReview[] = 'Nama layanan belum tersedia.';
        }

        if ($bidang === '') {
            $alasanReview[] = 'Bidang belum tersedia.';
        }

        // Validasi sembilan jawaban.
        $jawaban = [];

        foreach ($indikator as $kode => $namaKolom) {
            $nilaiAsli = $row[$namaKolom] ?? null;

            $nilaiValid = (
                is_numeric($nilaiAsli) &&
                (float) $nilaiAsli >= 1 &&
                (float) $nilaiAsli <= 4 &&
                floor((float) $nilaiAsli) == (float) $nilaiAsli
            );

            if (! $nilaiValid) {
                $alasanReview[] =
                    "{$namaKolom} tidak valid atau kosong.";
            }

            $jawaban[$kode] = $nilaiValid
                ? (int) $nilaiAsli
                : null;
        }

        // Data tidak valid hanya dicatat sebagai quality issue.
        // Tidak dimasukkan ke tabel utama.
        if (! empty($alasanReview)) {
            $this->saveQualityIssue(
                'skm',
                'skm_responden',
                $batchId,
                $row,
                implode(' ', $alasanReview)
            );

            $hasil['review']++;
            continue;
        }

        // Cegah penyimpanan ulang baris yang sama dalam batch.
        $respondenLama = $this->db->table('skm_responden')
            ->where('import_batch_id', $batchId)
            ->where('source_row_key', $sourceRowKey)
            ->get()
            ->getRowArray();

        if ($respondenLama) {
            $hasil['duplikat']++;
            continue;
        }

        // Simpan informasi demografi.
        $demografi = [
            'id_responden' => $row['ID Responden'] ?? null,
            'jenis_kelamin' => $row['Jenis Kelamin'] ?? null,
            'pendidikan' => $row['Pendidikan'] ?? null,
            'bidang' => $bidang,
        ];

        $dataResponden = [
            'import_batch_id' => $batchId,
            'source_row_key' => $sourceRowKey,
            'periode_bulan' => (int) $bulan,
            'periode_tahun' => (int) $tahun,
            'tanggal_survei' => $tanggalDatabase,
            'kecamatan' => null,
            'nama_layanan' => $namaLayanan,
            'data_responden' => json_encode(
                $demografi,
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES
            ),
            'status_data' => 'accepted',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->table('skm_responden')
            ->insert($dataResponden);

        $respondenId = (int) $this->db->insertID();

        if ($respondenId <= 0) {
            throw new RuntimeException(
                'Gagal menyimpan data responden SKM.'
            );
        }

        // Simpan jawaban U1-U9.
        foreach ($indikator as $kode => $namaKolom) {
            $this->db->table('skm_jawaban')->insert([
                'responden_id' => $respondenId,
                'kode_indikator' => $kode,
                'nilai_asli' => (string) $jawaban[$kode],
                'nilai_jawaban' => $jawaban[$kode],
                'status_data' => 'accepted',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $hasil['diterima']++;
    }

    return $hasil;
}

    /**
     * Mengubah nama bulan Indonesia menjadi angka.
     */
    protected function convertMonthToNumber(?string $bulan): ?int
    {
        if (empty($bulan)) {
            return null;
        }

        $daftarBulan = [
            'januari' => 1,
            'februari' => 2,
            'maret' => 3,
            'april' => 4,
            'mei' => 5,
            'juni' => 6,
            'juli' => 7,
            'agustus' => 8,
            'september' => 9,
            'oktober' => 10,
            'november' => 11,
            'desember' => 12,
        ];

        $namaBulan = strtolower(trim($bulan));

        return $daftarBulan[$namaBulan] ?? null;
    }

    /**
     * Mencatat data yang memerlukan pemeriksaan administrator.
     */
    protected function saveQualityIssue(
        string $jenisData,
        string $recordType,
        int $batchId,
        array $row,
        string $keterangan
    ): void {
        $this->db->table('data_quality_issues')->insert([
            'jenis_data' => $jenisData,
            'record_type' => $recordType,
            'record_id' => null,
            'import_batch_id' => $batchId,
            'nama_kolom' => null,
            'nilai_asli' => json_encode(
                $row,
                JSON_UNESCAPED_UNICODE |
                JSON_PARTIAL_OUTPUT_ON_ERROR
            ),
            'jenis_masalah' => 'validation_review',
            'keterangan' => $keterangan,
            'status_review' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Memastikan nilai merupakan bilangan bulat dan tidak negatif.
     */
    protected function isValidInteger($value): bool
    {
        if (
            $value === null ||
            $value === '' ||
            ! is_numeric($value)
        ) {
            return false;
        }

        return (float) $value >= 0 &&
            floor((float) $value) == (float) $value;
    }
}
