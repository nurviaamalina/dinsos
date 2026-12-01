<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\HasilSKMModel;
use App\Models\HasilSKMLayananModel;
use App\Models\HasilSKMDemografiModel;
use App\Models\HasilSKMImportModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use App\Services\DataProcessing\PythonProcessingService;
use App\Services\ImportPersistenceService;
use RuntimeException;

class HasilSKM extends BaseController
{
    protected $hasilSKMModel;
    protected $hasilSKMLayananModel;
    protected $hasilSKMDemografiModel;
    protected $hasilSKMImportModel;

    public function __construct()
    {
        $this->hasilSKMModel = new HasilSKMModel();
        $this->hasilSKMLayananModel = new HasilSKMLayananModel();
        $this->hasilSKMDemografiModel = new HasilSKMDemografiModel();
        $this->hasilSKMImportModel = new HasilSKMImportModel();
    }


    private function buatWorkbookSKMStandar(
        array $rows,
        array $mapping,
        string $outputPath
    ): void {
        $kolomStandar = [
            'id_responden' => 'ID Responden',
            'tanggal' => 'Tanggal Survei',
            'periode_bulan' => 'Bulan',
            'periode_tahun' => 'Tahun',
            'nama_layanan' => 'Nama Layanan',
            'bidang' => 'Bidang',
            'demografi_jenis_kelamin' => 'Jenis Kelamin',
            'demografi_pendidikan' => 'Pendidikan',
            'u1' => 'U1 Persyaratan',
            'u2' => 'U2 Prosedur',
            'u3' => 'U3 Waktu Pelayanan',
            'u4' => 'U4 Biaya/Tarif',
            'u5' => 'U5 Produk Pelayanan',
            'u6' => 'U6 Kompetensi Pelaksana',
            'u7' => 'U7 Perilaku Pelaksana',
            'u8' => 'U8 Penanganan Pengaduan',
            'u9' => 'U9 Sarana Prasarana',
        ];

        $kolomMapping = [];
        foreach ($mapping as $kolomAsli => $role) {
            $kolomMapping[$role] = $kolomAsli;
        }

        $spreadsheet = new Spreadsheet();
        try {
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Raw_SKM');
            $roles = array_keys($kolomStandar);

            foreach ($roles as $index => $role) {
                $kolomExcel = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1);
                $sheet->setCellValue($kolomExcel . '1', $kolomStandar[$role]);
            }

            $barisExcel = 2;
            foreach ($rows as $row) {
                $adaIsi = false;
                foreach ($row as $nilai) {
                    if ($nilai !== null && trim((string) $nilai) !== '') {
                        $adaIsi = true;
                        break;
                    }
                }
                if (! $adaIsi) {
                    continue;
                }

                $dataStandar = [];
                foreach ($roles as $role) {
                    $kolomAsli = $kolomMapping[$role] ?? null;
                    $dataStandar[$role] = $kolomAsli !== null
                        ? ($row[$kolomAsli] ?? null)
                        : null;
                }

                // Kolom periode tunggal dapat melengkapi Bulan dan Tahun.
                if (! empty($kolomMapping['periode'])) {
                    $periode = $this->parsePeriode($row[$kolomMapping['periode']] ?? null);
                    if ($periode) {
                        $dataStandar['periode_bulan'] = $periode['bulan'];
                        $dataStandar['periode_tahun'] = $periode['tahun'];
                    }
                }

                // Tanggal distandarkan agar notebook menerima format konsisten.
                // Bulan dan tahun juga diisi dari tanggal jika tidak dipetakan
                // langsung, karena persistence SKM memerlukan ketiga informasi ini.
                if ($dataStandar['tanggal'] !== null && $dataStandar['tanggal'] !== '') {
                    $tanggal = $this->parseDate($dataStandar['tanggal']);
                    if ($tanggal) {
                        $dataStandar['tanggal'] = $tanggal->format('Y-m-d');
                        if ($dataStandar['periode_bulan'] === null || $dataStandar['periode_bulan'] === '') {
                            $dataStandar['periode_bulan'] = $this->namaBulan((int) $tanggal->format('n'));
                        }
                        if ($dataStandar['periode_tahun'] === null || $dataStandar['periode_tahun'] === '') {
                            $dataStandar['periode_tahun'] = (int) $tanggal->format('Y');
                        }
                    }
                }

                // Samakan nama bulan ke format Indonesia (contoh: November),
                // agar dapat dikenali oleh ImportPersistenceService.
                if ($dataStandar['periode_bulan'] !== null && $dataStandar['periode_bulan'] !== '') {
                    $nomorBulan = $this->parseMonth($dataStandar['periode_bulan']);
                    if ($nomorBulan !== null) {
                        $dataStandar['periode_bulan'] = $this->namaBulan($nomorBulan);
                    }
                }
                if ($dataStandar['periode_tahun'] !== null && $dataStandar['periode_tahun'] !== '') {
                    $tahun = $this->parseYear($dataStandar['periode_tahun']);
                    if ($tahun !== null) {
                        $dataStandar['periode_tahun'] = $tahun;
                    }
                }

                foreach ($roles as $index => $role) {
                    $kolomExcel = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1);
                    $sheet->setCellValue($kolomExcel . $barisExcel, $dataStandar[$role]);
                }
                $barisExcel++;
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($outputPath);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }



    /* =========================================================
       INDEX
    ========================================================= */

    public function index()
    {
        $keyword = $this->request->getGet('keyword');

        $builder = $this->hasilSKMModel;

        if (!empty($keyword)) {
            $builder = $builder
                ->groupStart()
                ->like('kecamatan', $keyword)
                ->orLike('periode_tahun', $keyword)
                ->groupEnd();
        }

        $hasilSKM = $builder
            ->orderBy('periode_tahun', 'DESC')
            ->orderBy('periode_bulan', 'DESC')
            ->paginate(10);

        $totalResponden = $this->hasilSKMModel
            ->selectSum('jumlah_responden')
            ->first();

        $totalResponden =
            $totalResponden['jumlah_responden'] ?? 0;

        return view(
            'admin/HasilSKM/index',
            [
                'title' => 'Data Survei Kepuasan Masyarakat',

                'hasilSKM' => $hasilSKM,

                'pager' => $this->hasilSKMModel->pager,

                'keyword' => $keyword,

                'totalResponden' => $totalResponden,

                'rataIKM' => $this->hitungRataIKM(),

                'periodeTerakhir' =>
                    $this->ambilPeriodeTerakhir(),
            ]
        );
    }


    /* =========================================================
       HALAMAN IMPORT
    ========================================================= */

    public function import()
    {
        return view(
            'admin/HasilSKM/import',
            [
                'title' =>
                    'Import Data Survei Kepuasan Masyarakat',
            ]
        );
    }


    /* =========================================================
       IMPORT PROCESS
       
       Upload Excel
       ↓
       Baca semua sheet
       ↓
       Cari sheet data utama
       ↓
       Baca header
       ↓
       Deteksi kolom
       ↓
       Mapping
    ========================================================= */

    public function importProcess()
    {
        $file = $this->request->getFile('file_excel');

        if (! $file || ! $file->isValid()) {
            return redirect()->to(base_url('admin/hasil-skm/import'))
                ->with('error', 'File Excel tidak valid atau gagal diunggah.');
        }

        $extension = strtolower((string) $file->getClientExtension());
        if (! in_array($extension, ['xlsx', 'xls'], true)) {
            return redirect()->to(base_url('admin/hasil-skm/import'))
                ->with('error', 'Format file harus XLS atau XLSX.');
        }

        $uploadPath = WRITEPATH . 'uploads/skm';
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0775, true) && ! is_dir($uploadPath)) {
            return redirect()->to(base_url('admin/hasil-skm/import'))
                ->with('error', 'Folder penyimpanan sementara tidak dapat dibuat.');
        }

        $filePath = null;
        $spreadsheet = null;

        try {
            $newName = $file->getRandomName();
            $file->move($uploadPath, $newName);
            $filePath = $uploadPath . DIRECTORY_SEPARATOR . $newName;

            $spreadsheet = IOFactory::load($filePath);
            $sheetInfo = [];
            $bestSheet = null;
            $bestScore = 0;

            foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
                $headerData = $this->ambilHeader($worksheet);
                $headers = $headerData['headers'];
                $score = $this->nilaiSheet($headers);

                $sheetInfo[] = [
                    'name' => $worksheet->getTitle(),
                    'headers' => $headers,
                    'score' => $score,
                ];

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestSheet = $worksheet->getTitle();
                }
            }

            if ($bestSheet === null || $bestScore <= 0) {
                throw new RuntimeException('Tidak ditemukan sheet yang memiliki header data SKM.');
            }

            $worksheet = $spreadsheet->getSheetByName($bestSheet);
            $headerData = $this->ambilHeader($worksheet);
            $headers = $headerData['headers'];
            $headerRow = $headerData['row'];

            if (empty($headers)) {
                throw new RuntimeException('Header pada sheet terpilih tidak dapat dibaca.');
            }

            $autoMapping = $this->deteksiMapping($headers);
            $preview = $this->ambilPreview($worksheet, $headerRow, 5);

            // Bersihkan file upload sebelumnya dari sesi agar tidak tertukar.
            $oldTempFile = session()->get('skm_import_temp_file');
            if ($oldTempFile && $oldTempFile !== $filePath && is_file($oldTempFile)) {
                @unlink($oldTempFile);
            }

            session()->set([
                'skm_import_temp_file' => $filePath,
                'skm_import_file_name' => $file->getClientName(),
                'skm_import_extension' => $extension,
                'skm_import_sheet' => $bestSheet,
                'skm_import_header_row' => $headerRow,
            ]);

            return view('admin/HasilSKM/mapping', [
                'title' => 'Mapping Kolom Data SKM',
                'fileName' => $file->getClientName(),
                'headers' => $headers,
                'autoMapping' => $autoMapping,
                'preview' => $preview,
                'sheetInfo' => $sheetInfo,
                'selectedSheet' => $bestSheet,
            ]);
        } catch (\Throwable $e) {
            if ($filePath && is_file($filePath)) {
                @unlink($filePath);
            }
            log_message('error', 'Import SKM - importProcess: ' . $e->getMessage());

            return redirect()->to(base_url('admin/hasil-skm/import'))
                ->with('error', 'File Excel gagal diproses. Periksa format file dan coba unggah kembali.');
        } finally {
            if ($spreadsheet instanceof Spreadsheet) {
                $spreadsheet->disconnectWorksheets();
            }
        }
    }



    /* =========================================================
       SIMPAN HASIL MAPPING
    ========================================================= */

    public function importSave()
    {
        $redirectImport = base_url('admin/hasil-skm/import');
        $tempFile = session()->get('skm_import_temp_file');

        if (! $tempFile || ! is_file($tempFile)) {
            return redirect()->to($redirectImport)
                ->with('error', 'File import tidak tersedia atau sesi upload telah berakhir. Silakan upload ulang.');
        }

        $mapping = $this->request->getPost('mapping');
        if (! is_array($mapping) || $mapping === []) {
            return redirect()->to($redirectImport)
                ->with('error', 'Mapping kolom tidak valid. Silakan upload ulang file.');
        }

        // Daftar role yang memang dikenali controller.
        $roleDiizinkan = [
            'id_responden', 'tanggal', 'periode_bulan', 'periode_tahun', 'periode',
            'nama_layanan', 'bidang', 'kecamatan', 'demografi_jenis_kelamin',
            'demografi_pendidikan', 'nilai_ikm', 'jumlah_responden',
            'u1', 'u2', 'u3', 'u4', 'u5', 'u6', 'u7', 'u8', 'u9',
        ];

        $mappingClean = [];
        foreach ($mapping as $column => $role) {
            $column = strtoupper(trim((string) $column));
            $role = trim((string) $role);

            if ($role === '') {
                continue;
            }

            if (! preg_match('/^(?:[0-9]{1,4}|[A-Z]{1,3})$/', $column)) {
                return redirect()->to($redirectImport)
                    ->with('error', 'Identitas kolom Excel pada mapping tidak valid.');
            }

            if (! in_array($role, $roleDiizinkan, true)) {
                return redirect()->to($redirectImport)
                    ->with('error', 'Terdapat jenis mapping yang tidak dikenali: ' . $role);
            }

            $mappingClean[$column] = $role;
        }

        $roleTerpetakan = array_values($mappingClean);
        if (count($roleTerpetakan) !== count(array_unique($roleTerpetakan))) {
            return redirect()->to($redirectImport)
                ->with('error', 'Satu jenis data hanya boleh dipetakan ke satu kolom Excel.');
        }

        // Tanggal tetap wajib karena pipeline Python dan tabel responden
        // menggunakan tanggal survei sebagai sumber pembentukan periode.
        $roleWajib = [
            'tanggal', 'nama_layanan', 'bidang',
            'u1', 'u2', 'u3', 'u4', 'u5', 'u6', 'u7', 'u8', 'u9',
        ];
        foreach ($roleWajib as $role) {
            if (! in_array($role, $roleTerpetakan, true)) {
                return redirect()->to($redirectImport)
                    ->with('error', "Kolom wajib belum dipetakan: {$role}. Silakan periksa mapping.");
            }
        }

        $sheetName = session()->get('skm_import_sheet');
        $fileName = session()->get('skm_import_file_name') ?: basename($tempFile);
        $extension = session()->get('skm_import_extension') ?: strtolower(pathinfo($tempFile, PATHINFO_EXTENSION));
        $pythonInputPath = null;
        $spreadsheet = null;
        $db = null;
        $aggregateTransactionStarted = false;

        try {
            $spreadsheet = IOFactory::load($tempFile);
            $worksheet = $spreadsheet->getSheetByName($sheetName);
            if (! $worksheet) {
                throw new RuntimeException('Sheet data tidak ditemukan. Silakan upload ulang file.');
            }

            $headerData = $this->ambilHeader($worksheet);
            $headerRow = $headerData['row'];
            $headers = $headerData['headers'];

            // Pastikan seluruh kolom mapping benar-benar ada pada header sheet.
            foreach (array_keys($mappingClean) as $column) {
                if (! array_key_exists($column, $headers)) {
                    throw new RuntimeException("Kolom {$column} tidak ditemukan pada header sheet terpilih.");
                }
            }

            $rows = $this->ambilData($worksheet, $headerRow);
            if (empty($rows)) {
                throw new RuntimeException('Sheet tidak memiliki baris data untuk diimport.');
            }

            // Proses agregasi untuk tabel hasil_skm, layanan, dan demografi.
            $hasil = $this->prosesData($rows, $mappingClean);
            if (empty($hasil)) {
                throw new RuntimeException('Tidak ada baris valid yang dapat dihitung. Periksa tanggal dan nilai U1-U9.');
            }

            $pythonDirectory = WRITEPATH . 'python/uploads';
            if (! is_dir($pythonDirectory) && ! mkdir($pythonDirectory, 0775, true) && ! is_dir($pythonDirectory)) {
                throw new RuntimeException('Folder writable/python/uploads tidak dapat dibuat.');
            }

            $pythonInputPath = $pythonDirectory . DIRECTORY_SEPARATOR . 'skm_' . bin2hex(random_bytes(8)) . '.xlsx';
            $this->buatWorkbookSKMStandar($rows, $mappingClean, $pythonInputPath);

            // Jalankan notebook hanya untuk modul SKM.
            $pythonService = new PythonProcessingService();
            $hasilPython = $pythonService->processWorkbook($pythonInputPath, 'skm');

            if (! is_array($hasilPython) || empty($hasilPython['success'])) {
                throw new RuntimeException('Pengolahan data SKM oleh Python tidak berhasil. Periksa log Python.');
            }

            $datasets = $hasilPython['datasets'] ?? [];
            $rowsSKM = $datasets['SKM'] ?? $datasets['skm'] ?? null;
            if (! is_array($rowsSKM) || $rowsSKM === []) {
                throw new RuntimeException('Notebook Python tidak menghasilkan dataset SKM. Periksa nama sheet Raw_SKM dan hasil notebook.');
            }

            $db = \Config\Database::connect();

            // Transaksi induk mencakup batch, responden/jawaban Python,
            // rekap agregat, layanan, demografi, dan riwayat import.
            // ImportPersistenceService menggunakan koneksi default bersama.
            $db->transBegin();
            $aggregateTransactionStarted = true;

            $fileHash = hash_file('sha256', $tempFile);
            if ($fileHash === false) {
                throw new RuntimeException('File Excel gagal dihitung checksum-nya.');
            }

            // Satu file yang sama menggunakan batch yang sama agar source_row_key
            // tetap mencegah responden tersimpan dua kali.
            $batch = $db->table('skm_import_batches')
                ->where('file_hash', $fileHash)
                ->get()
                ->getRowArray();

            if ($batch) {
                $batchId = (int) $batch['id'];
            } else {
                $db->table('skm_import_batches')->insert([
                    'nama_file' => $fileName,
                    'file_hash' => $fileHash,
                    'format_file' => $extension,
                    'status' => 'processing',
                    'jumlah_baris' => count($rowsSKM),
                    'jumlah_diterima' => 0,
                    'jumlah_review' => 0,
                    'jumlah_duplikat' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $batchId = (int) $db->insertID();
            }

            if ($batchId <= 0) {
                throw new RuntimeException('Gagal membuat atau mengambil batch import SKM.');
            }

            // Service ini menjalankan transaksinya sendiri untuk responden,
            // jawaban, quality issue, dan ringkasan batch.
            $persistenceService = new ImportPersistenceService();
            $ringkasanPython = $persistenceService->persist($batchId, $hasilPython);

            // Simpan rekap agregat pada transaksi induk yang sama.
            foreach ($hasil as $group) {
                $periodeBulan = (int) $group['periode_bulan'];
                $periodeTahun = (int) $group['periode_tahun'];
                $kecamatan = trim((string) ($group['kecamatan'] ?? '')) ?: 'Kabupaten Banyuwangi';

                $existing = $this->hasilSKMModel
                    ->where('periode_bulan', $periodeBulan)
                    ->where('periode_tahun', $periodeTahun)
                    ->where('kecamatan', $kecamatan)
                    ->first();

                $parentData = [
                    'periode_bulan' => $periodeBulan,
                    'periode_tahun' => $periodeTahun,
                    'kecamatan' => $kecamatan,
                    'jumlah_responden' => (int) $group['jumlah_responden'],
                    'nilai_ikm' => round((float) $group['nilai_ikm'], 2),
                    'dokumen' => $fileName,
                ];

                if ($existing) {
                    $hasilSKMId = (int) $existing['id'];
                    if (! $this->hasilSKMModel->update($hasilSKMId, $parentData)) {
                        throw new RuntimeException('Gagal memperbarui rekap SKM periode ' . $periodeBulan . '/' . $periodeTahun . '.');
                    }
                } else {
                    $hasilSKMId = (int) $this->hasilSKMModel->insert($parentData, true);
                }

                if ($hasilSKMId <= 0) {
                    throw new RuntimeException('Gagal menyimpan rekap utama SKM.');
                }

                foreach (($group['layanan'] ?? []) as $layanan) {
                    $dataLayanan = [
                        'hasil_skm_id' => $hasilSKMId,
                        'nama_layanan' => $layanan['nama_layanan'],
                        'jumlah_responden' => (int) $layanan['jumlah_responden'],
                        'nilai_ikm' => round((float) $layanan['nilai_ikm'], 2),
                    ];

                    $layananLama = $db->table('hasil_skm_layanan')
                        ->where('hasil_skm_id', $hasilSKMId)
                        ->where('nama_layanan', $layanan['nama_layanan'])
                        ->get()->getRowArray();

                    if ($layananLama) {
                        $db->table('hasil_skm_layanan')->where('id', $layananLama['id'])->update($dataLayanan);
                    } else {
                        $this->hasilSKMLayananModel->insert($dataLayanan);
                    }
                }

                foreach (($group['demografi'] ?? []) as $demografi) {
                    $dataDemografi = [
                        'hasil_skm_id' => $hasilSKMId,
                        'jenis' => $demografi['jenis'],
                        'kategori' => $demografi['kategori'],
                        'jumlah' => (int) $demografi['jumlah'],
                    ];

                    $demografiLama = $db->table('hasil_skm_demografi')
                        ->where('hasil_skm_id', $hasilSKMId)
                        ->where('jenis', $demografi['jenis'])
                        ->where('kategori', $demografi['kategori'])
                        ->get()->getRowArray();

                    if ($demografiLama) {
                        $db->table('hasil_skm_demografi')->where('id', $demografiLama['id'])->update($dataDemografi);
                    } else {
                        $this->hasilSKMDemografiModel->insert($dataDemografi);
                    }
                }

                $riwayat = $this->hasilSKMImportModel->insert([
                    'hasil_skm_id' => $hasilSKMId,
                    'nama_file' => $fileName,
                    'format_file' => $extension,
                    'mapping_kolom' => json_encode($mappingClean, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                    'header_asli' => json_encode($headers, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                    'data_asli' => json_encode($group['raw'] ?? [], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                    'created_at' => date('Y-m-d H:i:s'),
                ], true);

                if (! $riwayat) {
                    throw new RuntimeException('Gagal menyimpan riwayat import SKM.');
                }
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException('Database melaporkan kegagalan saat menyimpan rekap agregat SKM.');
            }
            $db->transCommit();
            $aggregateTransactionStarted = false;

            // File sumber hanya dihapus setelah kedua tahap penyimpanan selesai.
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
            session()->remove([
                'skm_import_temp_file',
                'skm_import_file_name',
                'skm_import_extension',
                'skm_import_sheet',
                'skm_import_header_row',
            ]);

            $pesan = sprintf(
                'Import SKM berhasil. Diterima: %d, perlu review: %d, duplikat: %d.',
                (int) ($ringkasanPython['jumlah_diterima'] ?? 0),
                (int) ($ringkasanPython['jumlah_review'] ?? 0),
                (int) ($ringkasanPython['jumlah_duplikat'] ?? 0)
            );

            return redirect()->to(base_url('admin/hasil-skm'))->with('success', $pesan);
        } catch (\Throwable $e) {
            if ($aggregateTransactionStarted && $db) {
                $db->transRollback();
            }

            log_message('error', 'Import SKM gagal: ' . $e->getMessage());

            return redirect()->to($redirectImport)
                ->with('error', 'Import SKM belum berhasil. Periksa kembali data dan pemetaan kolom, lalu coba lagi. Detail teknis tersimpan di log sistem.');
        } finally {
            if ($spreadsheet instanceof Spreadsheet) {
                $spreadsheet->disconnectWorksheets();
            }
            if ($pythonInputPath && is_file($pythonInputPath)) {
                @unlink($pythonInputPath);
            }
        }
    }



    /* =========================================================
       PROSES DATA EXCEL
    ========================================================= */

    private function prosesData(
        array $rows,
        array $mapping
    ) {
        /*
         * Cari mapping
         */
        $roles = array_values($mapping);


        /*
         * Unsur U1-U9
         */
        $unsur = [];

        for ($i = 1; $i <= 9; $i++) {

            $role = 'u' . $i;

            $column =
                array_search(
                    $role,
                    $mapping,
                    true
                );

            if ($column !== false) {

                $unsur[$i] =
                    $column;
            }
        }


        /*
         * Periode
         */
        $bulanColumn =
            array_search(
                'periode_bulan',
                $mapping,
                true
            );

        $tahunColumn =
            array_search(
                'periode_tahun',
                $mapping,
                true
            );

        $tanggalColumn =
            array_search(
                'tanggal',
                $mapping,
                true
            );

        $periodeColumn =
            array_search(
                'periode',
                $mapping,
                true
            );


        /*
         * Layanan
         */
        $layananColumn =
            array_search(
                'nama_layanan',
                $mapping,
                true
            );


        /*
         * Kecamatan
         */
        $kecamatanColumn =
            array_search(
                'kecamatan',
                $mapping,
                true
            );


        /*
         * Bidang
         */
        $bidangColumn =
            array_search(
                'bidang',
                $mapping,
                true
            );


        /*
         * IKM langsung
         */
        $ikmColumn =
            array_search(
                'nilai_ikm',
                $mapping,
                true
            );


        /*
         * Jumlah responden
         */
        $respondenColumn =
            array_search(
                'jumlah_responden',
                $mapping,
                true
            );


        /*
         * Demografi
         */
        $genderColumn =
            array_search(
                'demografi_jenis_kelamin',
                $mapping,
                true
            );

        $pendidikanColumn =
            array_search(
                'demografi_pendidikan',
                $mapping,
                true
            );


        /*
         * Validasi periode
         */
        if (
            $bulanColumn === false &&
            $periodeColumn === false &&
            $tanggalColumn === false
        ) {

            throw new \Exception(
                'Kolom periode/bulan/tanggal belum dipetakan.'
            );
        }


        $groups = [];


        foreach ($rows as $row) {

            /*
             * Lewati baris kosong
             */
            $hasValue = false;

            foreach ($row as $value) {

                if (
                    $value !== null &&
                    trim((string) $value) !== ''
                ) {

                    $hasValue = true;

                    break;
                }
            }

            if (!$hasValue) {
                continue;
            }


            /*
             * ================================
             * PERIODE
             * ================================
             */

            $bulan = null;
            $tahun = null;


            if (
                $bulanColumn !== false
            ) {

                $bulan =
                    $this->parseMonth(
                        $row[$bulanColumn] ?? null
                    );
            }


            if (
                $tahunColumn !== false
            ) {

                $tahun =
                    $this->parseYear(
                        $row[$tahunColumn] ?? null
                    );
            }


            /*
             * Kalau ada tanggal
             */
            if (
                $tanggalColumn !== false &&
                (
                    !$bulan ||
                    !$tahun
                )
            ) {

                $tanggal =
                    $this->parseDate(
                        $row[$tanggalColumn] ?? null
                    );


                if ($tanggal) {

                    $bulan =
                        (int) $tanggal->format('n');

                    $tahun =
                        (int) $tanggal->format('Y');
                }
            }


            /*
             * Kalau menggunakan kolom periode
             */
            if (
                $periodeColumn !== false &&
                (
                    !$bulan ||
                    !$tahun
                )
            ) {

                $periode =
                    $this->parsePeriode(
                        $row[$periodeColumn] ?? null
                    );


                if ($periode) {

                    $bulan =
                        $periode['bulan'];

                    $tahun =
                        $periode['tahun'];
                }
            }


            if (!$bulan || !$tahun) {
                continue;
            }


            /*
             * ================================
             * KECAMATAN
             * ================================
             */

            $kecamatan =
                $kecamatanColumn !== false
                    ? trim(
                        (string) (
                            $row[$kecamatanColumn]
                            ?? ''
                        )
                    )
                    : 'Kabupaten Banyuwangi';


            /*
             * ================================
             * HITUNG IKM
             * ================================
             */

            $nilaiIKM = null;


            /*
             * Mode 1:
             * Excel sudah memiliki IKM
             */
            if (
                $ikmColumn !== false
            ) {

                $nilaiIKM =
                    $this->parseNumber(
                        $row[$ikmColumn]
                        ?? null
                    );
            }


            /*
             * Mode 2:
             * Excel mentah U1-U9
             */
            if (
                $nilaiIKM === null &&
                !empty($unsur)
            ) {

                $nilai = [];
                $semuaUnsurValid = count($unsur) === 9;

                foreach ($unsur as $u => $column) {
                    $value = $this->parseNumber($row[$column] ?? null);
                    if ($value === null || $value < 1 || $value > 4 || floor($value) != $value) {
                        $semuaUnsurValid = false;
                        break;
                    }
                    $nilai[] = $value;
                }

                // Jangan menghitung IKM dari sebagian unsur karena hasilnya bias.
                if ($semuaUnsurValid && count($nilai) === 9) {
                    $nilaiIKM = (array_sum($nilai) / 9) * 25;
                }
            }


            if ($nilaiIKM === null) {
                continue;
            }


            /*
             * Jumlah responden
             */
            if (
                $respondenColumn !== false
            ) {

                $jumlah =
                    $this->parseNumber(
                        $row[$respondenColumn]
                        ?? null
                    );

                $jumlah =
                    $jumlah !== null
                        ? (int) $jumlah
                        : 1;

            } else {

                /*
                 * Data mentah:
                 * satu baris = satu responden
                 */
                $jumlah = 1;
            }


            /*
             * Group key
             */
            $groupKey =
                $tahun .
                '-' .
                str_pad(
                    $bulan,
                    2,
                    '0',
                    STR_PAD_LEFT
                ) .
                '-' .
                strtolower($kecamatan);


            if (!isset($groups[$groupKey])) {

                $groups[$groupKey] = [

                    'periode_bulan' =>
                        $bulan,

                    'periode_tahun' =>
                        $tahun,

                    'kecamatan' =>
                        $kecamatan,

                    'jumlah_responden' =>
                        0,

                    'total_nilai' =>
                        0,

                    'nilai_ikm' =>
                        0,

                    'layanan' => [],

                    'demografi' => [],

                    'raw' => [],
                ];
            }


            /*
             * Simpan raw
             */
            $groups[$groupKey]['raw'][] =
                $row;


            /*
             * Total
             */
            $groups[$groupKey]
                ['jumlah_responden']
                += $jumlah;


            /*
             * Weighted average
             */
            $groups[$groupKey]
                ['total_nilai']
                += $nilaiIKM * $jumlah;


            /*
             * ================================
             * LAYANAN
             * ================================
             */

            if (
                $layananColumn !== false
            ) {

                $namaLayanan =
                    trim(
                        (string) (
                            $row[$layananColumn]
                            ?? ''
                        )
                    );


                if ($namaLayanan !== '') {

                    if (
                        !isset(
                            $groups[$groupKey]
                            ['layanan']
                            [$namaLayanan]
                        )
                    ) {

                        $groups[$groupKey]
                            ['layanan']
                            [$namaLayanan] = [

                                'nama_layanan' =>
                                    $namaLayanan,

                                'jumlah_responden' =>
                                    0,

                                'total_nilai' =>
                                    0,

                                'nilai_ikm' =>
                                    0,
                            ];
                    }


                    $groups[$groupKey]
                        ['layanan']
                        [$namaLayanan]
                        ['jumlah_responden']
                        += $jumlah;


                    $groups[$groupKey]
                        ['layanan']
                        [$namaLayanan]
                        ['total_nilai']
                        += $nilaiIKM * $jumlah;
                }
            }


            /*
             * ================================
             * DEMOGRAFI
             * ================================
             */

            if (
                $genderColumn !== false
            ) {

                $gender =
                    trim(
                        (string) (
                            $row[$genderColumn]
                            ?? ''
                        )
                    );


                if ($gender !== '') {

                    $key =
                        'Jenis Kelamin|' .
                        $gender;


                    if (
                        !isset(
                            $groups[$groupKey]
                            ['demografi']
                            [$key]
                        )
                    ) {

                        $groups[$groupKey]
                            ['demografi']
                            [$key] = [

                                'jenis' =>
                                    'Jenis Kelamin',

                                'kategori' =>
                                    $gender,

                                'jumlah' =>
                                    0,
                            ];
                    }


                    $groups[$groupKey]
                        ['demografi']
                        [$key]
                        ['jumlah']
                        += $jumlah;
                }
            }


            if (
                $pendidikanColumn !== false
            ) {

                $pendidikan =
                    trim(
                        (string) (
                            $row[$pendidikanColumn]
                            ?? ''
                        )
                    );


                if ($pendidikan !== '') {

                    $key =
                        'Pendidikan|' .
                        $pendidikan;


                    if (
                        !isset(
                            $groups[$groupKey]
                            ['demografi']
                            [$key]
                        )
                    ) {

                        $groups[$groupKey]
                            ['demografi']
                            [$key] = [

                                'jenis' =>
                                    'Pendidikan',

                                'kategori' =>
                                    $pendidikan,

                                'jumlah' =>
                                    0,
                            ];
                    }


                    $groups[$groupKey]
                        ['demografi']
                        [$key]
                        ['jumlah']
                        += $jumlah;
                }
            }
        }


        /*
         * Finalisasi
         */
        foreach ($groups as &$group) {

            if (
                $group['jumlah_responden'] > 0
            ) {

                $group['nilai_ikm'] =
                    $group['total_nilai']
                    /
                    $group['jumlah_responden'];
            }


            /*
             * Layanan
             */
            foreach (
                $group['layanan']
                as &$layanan
            ) {

                if (
                    $layanan['jumlah_responden']
                    > 0
                ) {

                    $layanan['nilai_ikm'] =
                        $layanan['total_nilai']
                        /
                        $layanan['jumlah_responden'];
                }
            }


            /*
             * Ubah associative array
             * menjadi list
             */
            $group['layanan'] =
                array_values(
                    $group['layanan']
                );


            $group['demografi'] =
                array_values(
                    $group['demografi']
                );
        }


        return $groups;
    }


    /* =========================================================
       DETEKSI HEADER
    ========================================================= */

    private function ambilHeader($worksheet)
    {
        $highestColumn =
            $worksheet->getHighestColumn();


        $highestRow =
            min(
                $worksheet->getHighestRow(),
                15
            );


        $rows =
            $worksheet->rangeToArray(
                'A1:' .
                $highestColumn .
                $highestRow,
                null,
                true,
                true
            );


        $bestRow = 1;
        $bestScore = -1;


        foreach ($rows as $index => $row) {

            $score = 0;

            foreach ($row as $value) {

                if (
                    $value === null ||
                    trim((string) $value) === ''
                ) {
                    continue;
                }


                $text =
                    $this->normalisasi(
                        $value
                    );


                if (
                    str_contains(
                        $text,
                        'responden'
                    )
                ) {
                    $score += 2;
                }

                if (
                    str_contains(
                        $text,
                        'layanan'
                    )
                ) {
                    $score += 2;
                }

                if (
                    preg_match(
                        '/^u[1-9]/',
                        $text
                    )
                ) {
                    $score += 3;
                }

                if (
                    str_contains(
                        $text,
                        'tanggal'
                    )
                ) {
                    $score += 2;
                }

                if (
                    str_contains(
                        $text,
                        'tahun'
                    )
                ) {
                    $score += 2;
                }

                if (
                    str_contains(
                        $text,
                        'bulan'
                    )
                ) {
                    $score += 2;
                }

                if (
                    str_contains(
                        $text,
                        'pendidikan'
                    )
                ) {
                    $score += 1;
                }

                if (
                    str_contains(
                        $text,
                        'jenis kelamin'
                    )
                ) {
                    $score += 1;
                }
            }


            if ($score > $bestScore) {

                $bestScore = $score;

                $bestRow =
                    $index + 1;
            }
        }


        $headerRow =
            $worksheet->rangeToArray(
                'A' .
                $bestRow .
                ':' .
                $highestColumn .
                $bestRow,
                null,
                true,
                true
            )[0];


        $headers = [];


        foreach (
            $headerRow as $column => $value
        ) {

            $value =
                trim((string) $value);


            if ($value === '') {
                continue;
            }


            $headers[$column] =
                $value;
        }


        return [

            'row' =>
                $bestRow,

            'headers' =>
                $headers,
        ];
    }


    /* =========================================================
       DETEKSI SHEET DATA UTAMA
    ========================================================= */

    private function nilaiSheet($headers)
    {
        $score = 0;


        foreach ($headers as $header) {

            $text =
                $this->normalisasi(
                    $header
                );


            if (
                preg_match(
                    '/^u[1-9]/',
                    $text
                )
            ) {

                $score += 5;
            }


            if (
                str_contains(
                    $text,
                    'responden'
                )
            ) {

                $score += 3;
            }


            if (
                str_contains(
                    $text,
                    'layanan'
                )
            ) {

                $score += 3;
            }


            if (
                str_contains(
                    $text,
                    'tanggal'
                )
            ) {

                $score += 2;
            }
        }


        return $score;
    }


    /* =========================================================
       AUTO MAPPING
    ========================================================= */

    private function deteksiMapping($headers)
    {
        $mapping = [];


        foreach (
            $headers as $column => $header
        ) {

            $text =
                $this->normalisasi(
                    $header
                );


            $role = '';


            /*
             * U1 - U9
             */
            if (
                preg_match(
                    '/^u\s*([1-9])/',
                    $text,
                    $match
                )
            ) {

                $role =
                    'u' . $match[1];
            }


            /*
             * ID
             */
            elseif (
                str_contains(
                    $text,
                    'id responden'
                ) ||
                $text === 'id'
            ) {

                $role =
                    'id_responden';
            }


            /*
             * Tanggal
             */
            elseif (
                str_contains(
                    $text,
                    'tanggal survei'
                ) ||
                $text === 'tanggal'
            ) {

                $role =
                    'tanggal';
            }


            /*
             * Bulan
             */
            elseif (
                $text === 'bulan' ||
                str_contains(
                    $text,
                    'periode bulan'
                )
            ) {

                $role =
                    'periode_bulan';
            }


            /*
             * Tahun
             */
            elseif (
                $text === 'tahun' ||
                str_contains(
                    $text,
                    'periode tahun'
                )
            ) {

                $role =
                    'periode_tahun';
            }


            /*
             * Periode
             */
            elseif (
                $text === 'periode'
            ) {

                $role =
                    'periode';
            }


            /*
             * Layanan
             */
            elseif (
                str_contains(
                    $text,
                    'nama layanan'
                ) ||
                $text === 'layanan'
            ) {

                $role =
                    'nama_layanan';
            }


            /*
             * Bidang
             */
            elseif (
                $text === 'bidang' ||
                str_contains(
                    $text,
                    'bidang layanan'
                )
            ) {

                $role =
                    'bidang';
            }


            /*
             * Kecamatan
             */
            elseif (
                str_contains(
                    $text,
                    'kecamatan'
                ) ||
                $text === 'wilayah'
            ) {

                $role =
                    'kecamatan';
            }


            /*
             * Gender
             */
            elseif (
                str_contains(
                    $text,
                    'jenis kelamin'
                ) ||
                $text === 'gender'
            ) {

                $role =
                    'demografi_jenis_kelamin';
            }


            /*
             * Pendidikan
             */
            elseif (
                str_contains(
                    $text,
                    'pendidikan'
                )
            ) {

                $role =
                    'demografi_pendidikan';
            }


            /*
             * IKM
             */
            elseif (
                str_contains(
                    $text,
                    'nilai ikm'
                ) ||
                $text === 'ikm'
            ) {

                $role =
                    'nilai_ikm';
            }


            /*
             * Responden
             */
            elseif (
                str_contains(
                    $text,
                    'jumlah responden'
                ) ||
                $text === 'responden'
            ) {

                $role =
                    'jumlah_responden';
            }


            $mapping[$column] =
                $role;
        }


        return $mapping;
    }


    /* =========================================================
       PREVIEW
    ========================================================= */

    private function ambilPreview(
        $worksheet,
        $headerRow,
        $limit = 5
    ) {
        $highestColumn =
            $worksheet->getHighestColumn();

        $highestRow =
            $worksheet->getHighestRow();


        $endRow =
            min(
                $headerRow + $limit,
                $highestRow
            );


        if ($endRow <= $headerRow) {
            return [];
        }


        return $worksheet->rangeToArray(
            'A' .
            ($headerRow + 1) .
            ':' .
            $highestColumn .
            $endRow,
            null,
            true,
            true
        );
    }


    /* =========================================================
       AMBIL SEMUA DATA
    ========================================================= */

    private function ambilData(
        $worksheet,
        $headerRow
    ) {
        $highestColumn =
            $worksheet->getHighestColumn();

        $highestRow =
            $worksheet->getHighestRow();


        if (
            $highestRow <= $headerRow
        ) {

            return [];
        }


        return $worksheet->rangeToArray(
            'A' .
            ($headerRow + 1) .
            ':' .
            $highestColumn .
            $highestRow,
            null,
            true,
            true
        );
    }


    /* =========================================================
       NORMALISASI
    ========================================================= */

    private function normalisasi($value)
    {
        $value =
            strtolower(
                trim((string) $value)
            );


        $value =
            preg_replace(
                '/\s+/',
                ' ',
                $value
            );


        return $value;
    }


    /* =========================================================
       PARSE NUMBER
    ========================================================= */

    private function parseNumber($value)
    {
        if (
            $value === null ||
            trim((string) $value) === ''
        ) {

            return null;
        }


        if (is_numeric($value)) {

            return (float) $value;
        }


        $value =
            str_replace(
                '%',
                '',
                (string) $value
            );


        $value =
            str_replace(
                ',',
                '.',
                $value
            );


        $value =
            preg_replace(
                '/[^0-9.\-]/',
                '',
                $value
            );


        return is_numeric($value)
            ? (float) $value
            : null;
    }


    /* =========================================================
       PARSE MONTH
    ========================================================= */

    private function parseMonth($value)
    {
        if (
            $value === null ||
            trim((string) $value) === ''
        ) {

            return null;
        }


        if (
            is_numeric($value) &&
            (int) $value >= 1 &&
            (int) $value <= 12
        ) {

            return (int) $value;
        }


        $bulan = [

            'januari' => 1, 'jan' => 1,
            'februari' => 2, 'feb' => 2,
            'maret' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5,
            'juni' => 6, 'jun' => 6,
            'juli' => 7, 'jul' => 7,
            'agustus' => 8, 'agu' => 8, 'ags' => 8,
            'september' => 9, 'sep' => 9,
            'oktober' => 10, 'okt' => 10,
            'november' => 11, 'nov' => 11,
            'desember' => 12, 'des' => 12,

        ];


        $text =
            strtolower(
                trim((string) $value)
            );


        foreach ($bulan as $nama => $nomor) {
            if ($text === $nama || preg_match('/\b' . preg_quote($nama, '/') . '\b/u', $text)) {
                return $nomor;
            }
        }


        return null;
    }


    /* =========================================================
       PARSE YEAR
    ========================================================= */

    private function parseYear($value)
    {
        if (
            $value === null ||
            trim((string) $value) === ''
        ) {

            return null;
        }


        if (
            is_numeric($value)
        ) {

            $year =
                (int) $value;

            if (
                $year >= 1900 &&
                $year <= 2100
            ) {

                return $year;
            }
        }


        if (
            preg_match(
                '/(19|20)\d{2}/',
                (string) $value,
                $match
            )
        ) {

            return (int) $match[0];
        }


        return null;
    }


    /* =========================================================
       PARSE DATE
    ========================================================= */

    private function parseDate($value)
    {
        if ($value instanceof \DateTimeInterface) {
            return new \DateTime($value->format('Y-m-d'));
        }

        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $text = trim((string) $value);
        $formats = [
            'Y-m-d', 'Y/m/d',
            'd-m-Y', 'd/m/Y', 'd.m.Y',
            'm/d/Y', 'm-d-Y',
            'd-m-y', 'd/m/y',
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat('!' . $format, $text);
            $errors = \DateTime::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date;
            }
        }

        $timestamp = strtotime($text);
        if ($timestamp === false) {
            return null;
        }

        return (new \DateTime())->setTimestamp($timestamp)->setTime(0, 0, 0);
    }



    /* =========================================================
       PARSE PERIODE
    ========================================================= */

    private function parsePeriode($value)
    {
        if (
            $value === null
        ) {

            return null;
        }


        $bulan =
            $this->parseMonth(
                $value
            );


        $tahun =
            $this->parseYear(
                $value
            );


        if (
            $bulan &&
            $tahun
        ) {

            return [

                'bulan' =>
                    $bulan,

                'tahun' =>
                    $tahun,
            ];
        }


        return null;
    }


    /* =========================================================
       RATA-RATA IKM
    ========================================================= */

    private function hitungRataIKM()
    {
        $result =
            $this->hasilSKMModel
                ->selectAvg('nilai_ikm')
                ->first();


        return round(
            (float) (
                $result['nilai_ikm']
                ?? 0
            ),
            2
        );
    }


    /* =========================================================
       PERIODE TERAKHIR
    ========================================================= */

    private function ambilPeriodeTerakhir()
    {
        $data =
            $this->hasilSKMModel
                ->orderBy(
                    'periode_tahun',
                    'DESC'
                )
                ->orderBy(
                    'periode_bulan',
                    'DESC'
                )
                ->first();


        if (!$data) {

            return '-';
        }


        return $this->namaBulan(
            $data['periode_bulan']
        )
        . ' '
        . $data['periode_tahun'];
    }


    /* =========================================================
       BULAN
    ========================================================= */

    private function namaBulan($bulan)
    {
        $nama = [

            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',

        ];


        return $nama[
            (int) $bulan
        ] ?? '-';
    }


    /* =========================================================
       DELETE
    ========================================================= */

    public function delete($id)
    {
        $data =
            $this->hasilSKMModel
                ->find($id);


        if (!$data) {

            return redirect()
                ->to(
                    base_url(
                        'admin/hasil-skm'
                    )
                )
                ->with(
                    'error',
                    'Data SKM tidak ditemukan.'
                );
        }


        $this->hasilSKMModel
            ->delete($id);


        return redirect()
            ->to(
                base_url(
                    'admin/hasil-skm'
                )
            )
            ->with(
                'success',
                'Data SKM berhasil dihapus.'
            );
    }
}