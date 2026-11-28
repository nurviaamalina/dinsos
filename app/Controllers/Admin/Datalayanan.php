<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BidangModel;
use App\Models\DatalayananModel;
use App\Models\KecamatanModel;
use App\Models\LayananModel;
use App\Services\DataProcessing\PythonProcessingService;
use App\Services\ImportPersistenceService;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Datalayanan extends BaseController
{
    protected $datalayananModel;
    protected $bidangModel;
    protected $kecamatanModel;
    protected $layananModel;

    public function __construct()
    {
        $this->datalayananModel = new DatalayananModel();
        $this->bidangModel = new BidangModel();
        $this->kecamatanModel = new KecamatanModel();
        $this->layananModel = new LayananModel();
        helper(['form', 'url']);
    }

    public function index()
    {
        $keyword = $this->request->getGet('search');
        
        if ($keyword) {
            $this->datalayananModel
                ->groupStart()
                ->like('periode', $keyword)
                ->orLike('layanan', $keyword)
                ->orLike('bidang', $keyword)
                ->orLike('kecamatan', $keyword)
                ->groupEnd();
        }

        $data['layanan'] = $this->datalayananModel
            ->orderBy('id', 'DESC')
            ->paginate(10);
        $data['pager'] = $this->datalayananModel->pager;
        
        $data['title'] = 'Data Pelayanan';
        $data['statistik'] = $this->datalayananModel->getStatistik();
        $data['total_data'] = $this->datalayananModel->getTotalData();
        $data['search'] = $keyword;

        return view('admin/datalayanan/index', $data);
    }

    public function create()
    {
        $data = [
            'title' => 'Tambah Data Pelayanan',
            'bidang' => $this->getActiveBidang(),
            'kecamatan' => $this->getActiveKecamatan(),
            'layananMaster' => $this->getActiveLayanan(),
        ];

        return view('admin/datalayanan/create', $data);
    }

    public function store()
    {
        $rules = [
            'periode'   => 'required|max_length[50]',
            'layanan'   => 'required|max_length[200]',
            'bidang'    => 'required|max_length[100]',
            'kecamatan' => 'required|max_length[100]',
            'selesai'   => 'required|integer|greater_than_equal_to[0]',
            'proses'    => 'required|integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $selesai = (int) $this->request->getPost('selesai');
        $proses  = (int) $this->request->getPost('proses');

        $data = [
            'periode'   => trim($this->request->getPost('periode')),
            'layanan'   => trim($this->request->getPost('layanan')),
            'bidang'    => trim($this->request->getPost('bidang')),
            'kecamatan' => trim($this->request->getPost('kecamatan')),
            'selesai'   => $selesai,
            'proses'    => $proses,
            'jumlah'    => $selesai + $proses,
        ];

        $existing = $this->datalayananModel
            ->where('periode', $data['periode'])
            ->where('layanan', $data['layanan'])
            ->where('bidang', $data['bidang'])
            ->where('kecamatan', $data['kecamatan'])
            ->first();

        if ($existing) {
            $this->datalayananModel->update($existing->id, $data);
            $message = 'Data pelayanan dengan kombinasi yang sama berhasil diperbarui.';
        } else {
            $this->datalayananModel->insert($data);
            $message = 'Data pelayanan berhasil ditambahkan.';
        }

        return redirect()->to('/admin/datalayanan')->with('success', $message);
    }

    public function edit($id)
    {
        $data['title'] = 'Edit Data Pelayanan';
        $data['layanan'] = $this->datalayananModel->find($id);
        
        if (empty($data['layanan'])) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Data tidak ditemukan');
        }

        $data['bidang'] = $this->getActiveBidang($data['layanan']->bidang);
        $data['kecamatan'] = $this->getActiveKecamatan($data['layanan']->kecamatan);
        $data['layananMaster'] = $this->getActiveLayanan($data['layanan']->layanan);

        return view('admin/datalayanan/edit', $data);
    }

    private function getActiveBidang($current = null)
    {
        $builder = $this->bidangModel->where('status', 'aktif');
        $items = $builder->orderBy('nama_bidang', 'ASC')->findAll();

        if ($current && !array_filter($items, static fn ($item) => $item['nama_bidang'] === $current)) {
            $selected = $this->bidangModel->where('nama_bidang', $current)->first();
            if ($selected) {
                array_unshift($items, $selected);
            }
        }

        return $items;
    }

    private function getActiveKecamatan($current = null)
    {
        $builder = $this->kecamatanModel->where('status', 'aktif');
        $items = $builder->orderBy('nama_kecamatan', 'ASC')->findAll();

        if ($current && !array_filter($items, static fn ($item) => $item['nama_kecamatan'] === $current)) {
            $selected = $this->kecamatanModel->where('nama_kecamatan', $current)->first();
            if ($selected) {
                array_unshift($items, $selected);
            }
        }

        return $items;
    }

    private function getActiveLayanan($current = null)
    {
        $items = $this->layananModel
            ->where('status_layanan', 'Aktif')
            ->orderBy('nama_layanan', 'ASC')
            ->findAll();

        if ($current && !array_filter($items, static fn ($item) => $item['nama_layanan'] === $current)) {
            $selected = $this->layananModel->where('nama_layanan', $current)->first();
            if ($selected) {
                array_unshift($items, $selected);
            }
        }

        return $items;
    }

    public function update($id)
    {
        $existing = $this->datalayananModel->find($id);
        if (!$existing) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Data tidak ditemukan');
        }

        $rules = [
            'periode'   => 'required|max_length[50]',
            'layanan'   => 'required|max_length[200]',
            'bidang'    => 'required|max_length[100]',
            'kecamatan' => 'required|max_length[100]',
            'selesai'   => 'required|integer|greater_than_equal_to[0]',
            'proses'    => 'required|integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $selesai = (int) $this->request->getPost('selesai');
        $proses  = (int) $this->request->getPost('proses');

        $data = [
            'periode'   => trim($this->request->getPost('periode')),
            'layanan'   => trim($this->request->getPost('layanan')),
            'bidang'    => trim($this->request->getPost('bidang')),
            'kecamatan' => trim($this->request->getPost('kecamatan')),
            'selesai'   => $selesai,
            'proses'    => $proses,
            'jumlah'    => $selesai + $proses,
        ];

        $duplicate = $this->datalayananModel
            ->where('periode', $data['periode'])
            ->where('layanan', $data['layanan'])
            ->where('bidang', $data['bidang'])
            ->where('kecamatan', $data['kecamatan'])
            ->where('id !=', $id)
            ->first();

        if ($duplicate) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kombinasi periode, layanan, bidang, dan kecamatan sudah dimiliki data lain.');
        }

        $this->datalayananModel->update($id, $data);

        return redirect()->to('/admin/datalayanan')
            ->with('success', 'Data pelayanan berhasil diperbarui. Jumlah dihitung otomatis.');
    }

    public function delete($id)
    {
        $this->datalayananModel->delete($id);
        session()->setFlashdata('success', 'Data pelayanan berhasil dihapus!');
        
        return redirect()->to('/admin/datalayanan');
    }

    public function export()
    {
        $data = $this->datalayananModel->getDataForExport();
        
        $filename = 'data_pelayanan_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($output, ['No', 'Periode', 'Layanan', 'Bidang', 'Kecamatan', 'Jumlah', 'Selesai', 'Proses']);
        
        $no = 1;
        foreach ($data as $row) {
            fputcsv($output, [
                $no++,
                $row->periode,
                $row->layanan,
                $row->bidang,
                $row->kecamatan,
                $row->jumlah,
                $row->selesai ?? 0,
                $row->proses ?? 0
            ]);
        }
        
        fclose($output);
        exit;
    }

    public function import()
    {
        $data['title'] = 'Import Data Pelayanan';
        return view('admin/datalayanan/import', $data);
    }

    public function importProcess()
    {
        $file = $this->request->getFile('file_import');

        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Silakan pilih file terlebih dahulu.');
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->back()->with('error', 'Ukuran file maksimal 10 MB.');
        }

        // Runner/notebook saat ini membutuhkan workbook Excel dengan tiga sheet Raw_*.
        $extension = strtolower($file->getClientExtension());
        if (!in_array($extension, ['xlsx', 'xlsm'], true)) {
            return redirect()->back()->with(
                'error',
                'Integrasi Python saat ini menerima file .xlsx atau .xlsm. File harus memiliki sheet Raw_Penerima, Raw_Pelayanan, dan Raw_SKM.'
            );
        }

        $db = \Config\Database::connect();
        $batchId = null;
        $batchBaru = false;

        try {
            $temporaryPath = $file->getTempName();
            $fileHash = hash_file('sha256', $temporaryPath);
            if ($fileHash === false) {
                throw new \RuntimeException('File unggahan tidak dapat dihitung hash-nya.');
            }

            // Satu workbook dapat diproses per modul secara bertahap.
            // Batch yang sama dipakai kembali untuk file identik agar tidak
            // bertabrakan dengan indeks unik file_hash.
            $batch = $db->table('skm_import_batches')
                ->where('file_hash', $fileHash)
                ->get()
                ->getRowArray();

            if ($batch) {
                $batchId = (int) $batch['id'];
            } else {
                $db->table('skm_import_batches')->insert([
                    'nama_file' => $file->getClientName(),
                    'file_hash' => $fileHash,
                    'format_file' => $extension,
                    'status' => 'processing',
                    'jumlah_baris' => 0,
                    'jumlah_diterima' => 0,
                    'jumlah_review' => 0,
                    'jumlah_duplikat' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $batchId = (int) $db->insertID();
                $batchBaru = true;
            }


            $pythonService = new PythonProcessingService();

            // Siapkan direktori sementara untuk file yang akan diproses Python.
            $pythonInputDir = WRITEPATH
                . 'python'
                . DIRECTORY_SEPARATOR
                . 'uploads';

            if (
                !is_dir($pythonInputDir)
                && !mkdir($pythonInputDir, 0775, true)
                && !is_dir($pythonInputDir)
            ) {
                throw new \RuntimeException(
                    'Direktori sementara Python tidak dapat dibuat.'
                );
            }

            // Buat nama file sementara dengan ekstensi Excel asli.
            $pythonInputPath = $pythonInputDir
                . DIRECTORY_SEPARATOR
                . bin2hex(random_bytes(8))
                . '.' . $extension;

            // Salin file upload ke lokasi sementara dengan ekstensi yang benar.
            if (!copy($temporaryPath, $pythonInputPath)) {
                throw new \RuntimeException(
                    'File Excel gagal disiapkan untuk proses Python.'
                );
            }

           try {
    $hasilPython = $pythonService->processWorkbook(
        $pythonInputPath,
        'pelayanan'
    );

    log_message(
        'error',
        'HASIL DATASET PYTHON: ' . json_encode(
            array_keys($hasilPython['datasets'] ?? []),
            JSON_UNESCAPED_UNICODE
        )
    );

} finally {
    // Hapus salinan sementara setelah Python selesai.
    if (is_file($pythonInputPath)) {
        @unlink($pythonInputPath);
    }
}


            $datasets = $hasilPython['datasets'] ?? [];
            $rowsPelayanan = $datasets['Pelayanan'] ?? $datasets['pelayanan'] ?? null;
            if (!is_array($rowsPelayanan) || $rowsPelayanan === []) {
                throw new \RuntimeException('Hasil Python tidak berisi dataset Pelayanan atau tidak memiliki baris data.');
            }

            $persistenceService = new ImportPersistenceService();
            $ringkasan = $persistenceService->persist($batchId, $hasilPython);

            $diterima = (int) ($ringkasan['jumlah_diterima'] ?? 0);
            $review = (int) ($ringkasan['jumlah_review'] ?? 0);
            $duplikat = (int) ($ringkasan['jumlah_duplikat'] ?? 0);

            return redirect()->to('/admin/datalayanan')->with(
                'success',
                "Pengolahan dan import Pelayanan selesai. Baris diproses: "
                . (int) ($ringkasan['jumlah_baris'] ?? count($rowsPelayanan))
                . ", diterima: {$diterima}, ditolak {$review}, duplikat: {$duplikat}."
            );
        } catch (\Throwable $e) {
            if ($batchBaru && $batchId !== null) {
                $db->table('skm_import_batches')
                    ->where('id', $batchId)
                    ->update([
                        'status' => 'failed',
                        'ringkasan_error' => mb_substr($e->getMessage(), 0, 60000),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }

            log_message('error', 'Import Python Data Pelayanan gagal: ' . $e->getMessage());
            return redirect()->back()->with(
                'error',
                'Import Data Pelayanan gagal: ' . $e->getMessage()
            );
        }
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();

        $sheets = [
            'Raw_Penerima' => [
                'Periode',
                'Kategori Penerima Manfaat',
                'Jumlah Penerima',
            ],
            'Raw_Pelayanan' => [
                'Periode',
                'Nama Layanan',
                'Kecamatan',
                'Bidang',
                'Jumlah Permohonan',
                'Jumlah Selesai',
                'Jumlah Dalam Proses',
            ],
            'Raw_SKM' => [
                'ID Responden',
                'Tanggal Survei',
                'Bulan',
                'Tahun',
                'Nama Layanan',
                'Bidang',
                'Jenis Kelamin',
                'Pendidikan',
                'U1 Persyaratan',
                'U2 Prosedur',
                'U3 Waktu Pelayanan',
                'U4 Biaya/Tarif',
                'U5 Produk Pelayanan',
                'U6 Kompetensi Pelaksana',
                'U7 Perilaku Pelaksana',
                'U8 Penanganan Pengaduan',
                'U9 Sarana Prasarana',
            ],
        ];

        $sheetIndex = 0;
        foreach ($sheets as $sheetName => $headers) {
            $sheet = $sheetIndex === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();
            $sheet->setTitle($sheetName);

            foreach ($headers as $columnIndex => $header) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1);

                $sheet->setCellValue($columnLetter . '1', $header);
            }

            $sheet->getStyle('1:1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            $sheetIndex++;
        }

        $spreadsheet->setActiveSheetIndex(1);
        $filename = 'template_workbook_data_dinsos.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        exit;
    }

}