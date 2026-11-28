<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

use App\Models\PenerimaManfaatModel;

use PhpOffice\PhpSpreadsheet\IOFactory;

use PhpOffice\PhpSpreadsheet\Shared\Date;

use App\Models\KategoriPenerimaModel;

use App\Services\DataProcessing\PythonProcessingService;

use App\Services\ImportPersistenceService;
class PenerimaManfaat extends BaseController

{

    protected $penerimaModel;

    protected $kategoriPenerimaModel;

    // =====================================================

    // CONSTRUCTOR

    // =====================================================

    public function __construct()

    {

        $this->penerimaModel = new PenerimaManfaatModel();

        $this->kategoriPenerimaModel = new KategoriPenerimaModel();

    }

    // =====================================================

    // INDEX

    // =====================================================

    public function index()

    {

        // =================================================

        // SEARCH

        // =================================================

        $keyword = trim(

            $this->request->getGet('keyword') ?? ''

        );

        // =================================================

        // TOTAL SELURUH PENERIMA

        // =================================================

        $totalQuery = $this->penerimaModel

            ->selectSum('jumlah');

        if ($keyword !== '') {

            $totalQuery->groupStart()

                ->like('kategori', $keyword)

                ->orLike('periode_tahun', $keyword)

                ->groupEnd();

        }

        $total = $totalQuery->first();

        $totalPenerima = (int) (

            $total['jumlah'] ?? 0

        );

        // =================================================

        // TOTAL PER KATEGORI

        // =================================================

// =================================================

// TOTAL PER KATEGORI

// =================================================

// Ambil seluruh kategori dari master

$daftarKategori = $this->kategoriPenerimaModel

    ->where('status', 'aktif')

    ->orderBy('nama_kategori', 'ASC')

    ->findAll();

// Ambil total jumlah berdasarkan kategori

$kategoriQuery = $this->penerimaModel

    ->select('kategori')

    ->selectSum('jumlah')

    ->groupBy('kategori');

if ($keyword !== '') {

    $kategoriQuery

        ->groupStart()

            ->like('kategori', $keyword)

            ->orLike('periode_tahun', $keyword)

        ->groupEnd();

}

$kategoriData = $kategoriQuery->findAll();

// Siapkan statistik kategori

$kategori = [];

foreach ($daftarKategori as $item) {

    $kategori[$item['nama_kategori']] = 0;

}

// Masukkan hasil penjumlahan ke kategori

foreach ($kategoriData as $item) {

    $namaKategori = trim($item['kategori'] ?? '');

    if (array_key_exists($namaKategori, $kategori)) {

        $kategori[$namaKategori] += (int) $item['jumlah'];

    }

}

        // =================================================

        // DATA TABEL

        // =================================================

        $penerimaQuery = $this->penerimaModel

            ->orderBy('periode_tahun', 'DESC')

            ->orderBy('periode_bulan', 'DESC')

            ->orderBy('id', 'DESC');

        // SEARCH TABEL

        if ($keyword !== '') {

            $penerimaQuery

                ->groupStart()

                ->like('kategori', $keyword)

                ->orLike('periode_tahun', $keyword)

                ->groupEnd();

        }

        $penerima =

            $penerimaQuery->paginate(10);

        // =================================================

        // DATA VIEW

        // =================================================

        $data = [

            'title' =>

                'Data Penerima Manfaat',

            'penerima' =>

                $penerima,

            'pager' =>

                $this->penerimaModel->pager,

            'totalPenerima' =>

                $totalPenerima,

            'kategori' =>

                $kategori,

            'keyword' =>

                $keyword,

        ];

        return view(

            'admin/PenerimaManfaat/index',

            $data

        );

    }

    // =====================================================

    // CREATE

    // =====================================================

    public function create()

{

    $kategori = $this->kategoriPenerimaModel

        ->where('status', 'aktif')

        ->orderBy('nama_kategori', 'ASC')

        ->findAll();

    return view(

        'admin/PenerimaManfaat/create',

        [

            'title' => 'Tambah Data Penerima Manfaat',

            'kategori' => $kategori,

        ]

    );

}

    // =====================================================

    // STORE

    // =====================================================

    public function store()

    {

        $periodeBulan =

            $this->request->getPost('periode_bulan');

        $periodeTahun =

            $this->request->getPost('periode_tahun');

        $kategori =

            trim(

                $this->request->getPost('kategori') ?? ''

            );

        $jumlah =

            $this->request->getPost('jumlah');

        // =================================================

        // VALIDASI BULAN

        // =================================================

        if (

            $periodeBulan === null ||

            $periodeBulan === ''

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Bulan wajib dipilih.'

                );

        }

        if (

            !is_numeric($periodeBulan) ||

            (int) $periodeBulan < 1 ||

            (int) $periodeBulan > 12

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Bulan tidak valid.'

                );

        }

        // =================================================

        // VALIDASI TAHUN

        // =================================================

        if (

            $periodeTahun === null ||

            $periodeTahun === ''

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Tahun wajib diisi.'

                );

        }

        if (

            !is_numeric($periodeTahun) ||

            (int) $periodeTahun < 2000 ||

            (int) $periodeTahun > 2100

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Tahun tidak valid.'

                );

        }

        // =================================================

        // VALIDASI KATEGORI

        // =================================================

       $kategoriValid = $this->kategoriPenerimaModel

    ->where('nama_kategori', $kategori)

    ->where('status', 'aktif')

    ->first();

if (!$kategoriValid) {

    return redirect()

        ->back()

        ->withInput()

        ->with('error', 'Kategori tidak valid atau sudah tidak aktif.');

}

        // =================================================

        // VALIDASI JUMLAH

        // =================================================

        if (

            $jumlah === null ||

            $jumlah === '' ||

            !is_numeric($jumlah)

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Jumlah wajib diisi dengan angka.'

                );

        }

        if ((int) $jumlah < 0) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Jumlah tidak boleh kurang dari 0.'

                );

        }

                // SIMPAN / UPDATE DATA BERDASARKAN PERIODE DAN KATEGORI

                $dataLama = $this->penerimaModel

                    ->where('periode_bulan', (int) $periodeBulan)

                    ->where('periode_tahun', (int) $periodeTahun)

                    ->where('kategori', $kategori)

                    ->first();

                $dataBaru = [

                    'periode_bulan' => (int) $periodeBulan,

                    'periode_tahun' => (int) $periodeTahun,

                    'kategori'      => $kategori,

                    'jumlah'        => (int) $jumlah,

                ];

                if ($dataLama) {

                    $this->penerimaModel->update($dataLama['id'], $dataBaru);

                    $pesan = 'Data penerima manfaat berhasil diperbarui karena periode dan kategori sudah tersedia.';

                } else {

                    $this->penerimaModel->insert($dataBaru);

                    $pesan = 'Data penerima manfaat berhasil ditambahkan.';

                }

                return redirect()

    ->to(base_url('admin/penerima-manfaat'))

    ->with('success', $pesan);

    }

    // =====================================================

    // EDIT

    // =====================================================

    public function edit($id)

{

    $penerima = $this->penerimaModel->find($id);

    if (!$penerima) {

        return redirect()

            ->to(base_url('admin/penerima-manfaat'))

            ->with('error', 'Data penerima manfaat tidak ditemukan.');

    }

    $kategori = $this->kategoriPenerimaModel

        ->groupStart()

            ->where('status', 'aktif')

            ->orWhere('nama_kategori', $penerima['kategori'])

        ->groupEnd()

        ->orderBy('nama_kategori', 'ASC')

        ->findAll();

    return view(

        'admin/PenerimaManfaat/edit',

        [

            'title' => 'Perbarui Data Penerima Manfaat',

            'penerima' => $penerima,

            'kategori' => $kategori,

        ]

    );

}

    // =====================================================

    // UPDATE

    // =====================================================

    public function update($id)

    {

        $penerima =

            $this->penerimaModel->find($id);

        if (!$penerima) {

            return redirect()

                ->to(

                    base_url(

                        'admin/penerima-manfaat'

                    )

                )

                ->with(

                    'error',

                    'Data penerima manfaat tidak ditemukan.'

                );

        }

        $periodeBulan =

            $this->request->getPost('periode_bulan');

        $periodeTahun =

            $this->request->getPost('periode_tahun');

        $kategori =

            trim(

                $this->request->getPost('kategori') ?? ''

            );

        $jumlah =

            $this->request->getPost('jumlah');

        // =================================================

        // VALIDASI BULAN

        // =================================================

        if (

            $periodeBulan === null ||

            $periodeBulan === '' ||

            !is_numeric($periodeBulan) ||

            (int) $periodeBulan < 1 ||

            (int) $periodeBulan > 12

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Bulan tidak valid.'

                );

        }

        // =================================================

        // VALIDASI TAHUN

        // =================================================

        if (

            $periodeTahun === null ||

            $periodeTahun === '' ||

            !is_numeric($periodeTahun) ||

            (int) $periodeTahun < 2000 ||

            (int) $periodeTahun > 2100

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Tahun tidak valid.'

                );

        }

        // =================================================

        // VALIDASI KATEGORI

        // =================================================

        $kategoriValid = $this->kategoriPenerimaModel

    ->where('nama_kategori', $kategori)

    ->first();

if (

    !$kategoriValid ||

    (

        $kategoriValid['status'] !== 'aktif' &&

        $kategori !== $penerima['kategori']

    )

) {

    return redirect()

        ->back()

        ->withInput()

        ->with('error', 'Kategori tidak valid atau tidak tersedia.');

}

        // =================================================

        // VALIDASI JUMLAH

        // =================================================

        if (

            $jumlah === null ||

            $jumlah === '' ||

            !is_numeric($jumlah)

        ) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Jumlah wajib berupa angka.'

                );

        }

        if ((int) $jumlah < 0) {

            return redirect()

                ->back()

                ->withInput()

                ->with(

                    'error',

                    'Jumlah tidak boleh kurang dari 0.'

                );

        }

        // =================================================

        // UPDATE

        // =================================================

// CEK APAKAH KOMBINASI PERIODE DAN KATEGORI SUDAH DIMILIKI DATA LAIN

$dataDuplikat = $this->penerimaModel

    ->where('periode_bulan', (int) $periodeBulan)

    ->where('periode_tahun', (int) $periodeTahun)

    ->where('kategori', $kategori)

    ->where('id !=', $id)

    ->first();

if ($dataDuplikat) {

    return redirect()

        ->back()

        ->withInput()

        ->with(

            'error',

            'Data dengan periode dan kategori tersebut sudah tersedia. Silakan perbarui data yang sudah ada.'

        );

}

// UPDATE DATA

$this->penerimaModel->update($id, [
    'periode_bulan' => (int) $periodeBulan,
    'periode_tahun' => (int) $periodeTahun,
    'kategori'      => $kategori,
    'jumlah'        => (int) $jumlah,
]);

return redirect()
    ->to(base_url('admin/penerima-manfaat'))
    ->with('success', 'Data penerima manfaat berhasil diperbarui.');

}

    // =====================================================

    // DELETE

    // =====================================================

    public function delete($id)

    {

        $penerima =

            $this->penerimaModel->find($id);

        if (!$penerima) {

            return redirect()

                ->to(

                    base_url(

                        'admin/penerima-manfaat'

                    )

                )

                ->with(

                    'error',

                    'Data penerima manfaat tidak ditemukan.'

                );

        }

        $this->penerimaModel->delete($id);

        return redirect()

            ->to(

                base_url(

                    'admin/penerima-manfaat'

                )

            )

            ->with(

                'success',

                'Data penerima manfaat berhasil dihapus.'

            );

    }

    // =====================================================

    // IMPORT PAGE

    // =====================================================

    public function import()

    {

        return view(

            'admin/PenerimaManfaat/import',

            [

                'title' =>

                    'Import Data Penerima Manfaat'

            ]

        );

    }

    // =====================================================

    // IMPORT PROCESS

    // =====================================================


public function importProcess()
{
    // Ambil file dari form
    $file = $this->request->getFile('file_excel');

    if (!$file || !$file->isValid()) {
        return redirect()->back()
            ->with('error', 'Silakan pilih file Excel terlebih dahulu.');
    }

    // Validasi ukuran file
    if ($file->getSize() > 50 * 1024 * 1024) {
        return redirect()->back()
            ->with('error', 'Ukuran file maksimal 50 MB.');
    }

    // Validasi format file sesuai dukungan runner Python
    $extension = strtolower($file->getClientExtension());

    if (!in_array($extension, ['xlsx', 'xlsm'], true)) {
        return redirect()->back()
            ->with('error', 'Format file harus .xlsx atau .xlsm.');
    }

    $db = \Config\Database::connect();
    $batchId = null;
    $batchBaru = false;
    $pythonInputPath = null;

    try {
        $temporaryPath = $file->getTempName();
        $fileHash = hash_file('sha256', $temporaryPath);

        if ($fileHash === false) {
            throw new \RuntimeException(
                'File unggahan tidak dapat dihitung hash-nya.'
            );
        }

        // Gunakan batch yang sama untuk workbook yang sama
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

        // Siapkan direktori sementara Python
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

        // Salin file dengan ekstensi Excel asli
        $pythonInputPath = $pythonInputDir
            . DIRECTORY_SEPARATOR
            . bin2hex(random_bytes(8))
            . '.' . $extension;

        if (!copy($temporaryPath, $pythonInputPath)) {
            throw new \RuntimeException(
                'File Excel gagal disiapkan untuk proses Python.'
            );
        }

        // Jalankan notebook untuk modul Penerima Manfaat
        try {
            $pythonService = new PythonProcessingService();

            $hasilPython = $pythonService->processWorkbook(
                $pythonInputPath,
                'penerima'
            );

            log_message(
                'error',
                'HASIL DATASET PYTHON PENERIMA: '
                . json_encode(
                    array_keys($hasilPython['datasets'] ?? []),
                    JSON_UNESCAPED_UNICODE
                )
            );

        } finally {
            if (is_file($pythonInputPath)) {
                @unlink($pythonInputPath);
            }
        }

        // Pastikan dataset Penerima Manfaat tersedia
        $datasets = $hasilPython['datasets'] ?? [];

        $rowsPenerima =
            $datasets['Penerima Manfaat']
            ?? $datasets['penerima']
            ?? $datasets['penerima manfaat']
            ?? null;

        if (!is_array($rowsPenerima) || $rowsPenerima === []) {
            throw new \RuntimeException(
                'Hasil Python tidak berisi dataset Penerima Manfaat atau tidak memiliki baris data.'
            );
        }

        // Simpan hasil pengolahan ke database
        $persistenceService = new ImportPersistenceService();

        $ringkasan = $persistenceService->persist(
            $batchId,
            $hasilPython
        );

        $diterima = (int) ($ringkasan['jumlah_diterima'] ?? 0);
        $ditolak = (int) ($ringkasan['jumlah_review'] ?? 0);
        $duplikat = (int) ($ringkasan['jumlah_duplikat'] ?? 0);

        return redirect()
            ->to(base_url('admin/penerima-manfaat'))
            ->with(
                'success',
                'Pengolahan dan import Penerima Manfaat selesai. '
                . 'Baris diproses: '
                . (int) ($ringkasan['jumlah_baris'] ?? count($rowsPenerima))
                . ", diterima: {$diterima}, ditolak: {$ditolak}, "
                . "duplikat: {$duplikat}."
            );

    } catch (\Throwable $e) {

        if ($batchBaru && $batchId !== null) {
            $db->table('skm_import_batches')
                ->where('id', $batchId)
                ->update([
                    'status' => 'failed',
                    'ringkasan_error' => mb_substr(
                        $e->getMessage(),
                        0,
                        60000
                    ),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        }

        log_message(
            'error',
            'Import Python Penerima Manfaat gagal: '
            . $e->getMessage()
        );

        return redirect()->back()
            ->with(
                'error',
                'Import Penerima Manfaat gagal: '
                . $e->getMessage()
            );

    } finally {
        if ($pythonInputPath && is_file($pythonInputPath)) {
            @unlink($pythonInputPath);
        }
    }
}


}
