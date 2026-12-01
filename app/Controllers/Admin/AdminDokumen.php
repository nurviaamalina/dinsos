<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\DokumenModel;
use App\Models\KategoriDokumenModel;

class AdminDokumen extends BaseController
{
    protected $dokumen;
    protected $kategori;


    public function __construct()
    {
        $this->dokumen = new DokumenModel();

        $this->kategori = new KategoriDokumenModel();
    }


    // =====================================================
    // INDEX
    // =====================================================
    public function index()
    {
        $search = $this->request->getGet('search');
        $status = strtolower((string) $this->request->getGet('status'));

        // Hitung total statistik dokumen
        $totalSemua = $this->dokumen->countAllResults();
        $totalPublikasi = (new DokumenModel())->where('status', 'PUBLISHED')->countAllResults();
        $totalDraft = (new DokumenModel())->where('status', 'DRAFT')->countAllResults();

        // Query data dokumen
        $builder = $this->dokumen
            ->select('dokumen.*, kategori_dokumen.nama_kategori, kategori_dokumen.slug')
            ->join('kategori_dokumen', 'kategori_dokumen.id = dokumen.kategori_id', 'left');

        // Filter berdasarkan status tab
        if ($status === 'dipublikasikan') {
            $builder->where('dokumen.status', 'PUBLISHED');
        } elseif ($status === 'draft') {
            $builder->where('dokumen.status', 'DRAFT');
        }

        // Filter pencarian (judul, tahun, atau kategori)
        if (!empty($search)) {
            $cleanSearch = trim($search);
            $builder->groupStart()
                ->like('dokumen.judul', $cleanSearch)
                ->orLike('dokumen.tahun', $cleanSearch)
                ->orLike('kategori_dokumen.nama_kategori', $cleanSearch)
                ->groupEnd();
        }

        $data = [
            'title'          => 'Dokumen',
            'dokumen'        => $builder->orderBy('dokumen.id', 'DESC')->paginate(10),
            'pager'          => $this->dokumen->pager,
            'kategori'       => $this->kategori->orderBy('nama_kategori', 'ASC')->findAll(),
            'totalSemua'     => $totalSemua,
            'totalPublikasi' => $totalPublikasi,
            'totalDraft'     => $totalDraft,
            'status'         => $status,
            'search'         => $search,
        ];

        return view('Admin/dokumen/index', $data);
    }

    // =====================================================
    // CREATE
    // =====================================================
    public function create()
    {
        $data = [
            'title'    => 'Tambah Dokumen',
            'kategori' => $this->kategori->orderBy('nama_kategori', 'ASC')->findAll(),
        ];

        return view('Admin/dokumen/create', $data);
    }

    // =====================================================
    // STORE
    // =====================================================
    public function store()
    {
        $rules = [
            'kategori_id' => [
                'label'  => 'Kategori',
                'rules'  => 'required|numeric|is_not_unique[kategori_dokumen.id]',
                'errors' => [
                    'required'      => 'Kategori wajib dipilih.',
                    'numeric'       => 'Kategori tidak valid.',
                    'is_not_unique' => 'Kategori yang dipilih tidak terdaftar di sistem.',
                ],
            ],
            'judul' => [
                'label'  => 'Judul Dokumen',
                'rules'  => 'required|min_length[3]|max_length[255]',
                'errors' => [
                    'required'   => 'Judul dokumen wajib diisi.',
                    'min_length' => 'Judul minimal 3 karakter.',
                    'max_length' => 'Judul maksimal 255 karakter.',
                ],
            ],
            'tahun' => [
                'label'  => 'Tahun',
                'rules'  => 'required|numeric|exact_length[4]',
                'errors' => [
                    'required'     => 'Tahun wajib diisi.',
                    'numeric'      => 'Tahun harus berupa angka.',
                    'exact_length' => 'Tahun harus terdiri dari 4 digit angka.',
                ],
            ],
            'status' => [
                'label'  => 'Status',
                'rules'  => 'required|in_list[DRAFT,PUBLISHED]',
                'errors' => [
                    'required' => 'Status wajib dipilih.',
                    'in_list'  => 'Status tidak valid.',
                ],
            ],
            'file' => [
                'label'  => 'File Dokumen',
                'rules'  => 'uploaded[file]|max_size[file,10240]|ext_in[file,pdf,doc,docx,xls,xlsx]',
                'errors' => [
                    'uploaded' => 'File dokumen wajib dipilih.',
                    'max_size' => 'Ukuran file dokumen maksimal 10 MB.',
                    'ext_in'   => 'Format file hanya diperbolehkan PDF, DOC, DOCX, XLS, atau XLSX.',
                ],
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'File dokumen tidak valid.');
        }

        $uploadPath = FCPATH . 'uploads/dokumen';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        // Generate nama file yang aman dan unik
        $ext = $file->getClientExtension();
        $clientName = pathinfo($file->getClientName(), PATHINFO_FILENAME);
        $cleanName = url_title($clientName, '-', true);
        if (empty($cleanName)) {
            $cleanName = 'dokumen';
        }
        $namaFile = time() . '_' . substr($cleanName, 0, 50) . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

        $file->move($uploadPath, $namaFile);

        $this->dokumen->insert([
            'kategori_id' => $this->request->getPost('kategori_id'),
            'judul'       => trim((string) $this->request->getPost('judul')),
            'file'        => $namaFile,
            'tahun'       => $this->request->getPost('tahun'),
            'status'      => $this->request->getPost('status'),
            'dilihat'     => 0,
        ]);

        return redirect()
            ->to(base_url('admin/dokumen'))
            ->with('success', 'Dokumen berhasil ditambahkan.');
    }

    // =====================================================
    // EDIT
    // =====================================================
    public function edit($id)
    {
        $dokumen = $this->dokumen->find($id);

        if (!$dokumen) {
            return redirect()
                ->to(base_url('admin/dokumen'))
                ->with('error', 'Dokumen tidak ditemukan.');
        }

        $data = [
            'title'    => 'Edit Dokumen',
            'dokumen'  => $dokumen,
            'kategori' => $this->kategori->orderBy('nama_kategori', 'ASC')->findAll(),
        ];

        return view('Admin/dokumen/edit', $data);
    }

    // =====================================================
    // UPDATE
    // =====================================================
    public function update($id)
    {
        $dokumen = $this->dokumen->find($id);

        if (!$dokumen) {
            return redirect()
                ->to(base_url('admin/dokumen'))
                ->with('error', 'Dokumen tidak ditemukan.');
        }

        $rules = [
            'kategori_id' => [
                'label'  => 'Kategori',
                'rules'  => 'required|numeric|is_not_unique[kategori_dokumen.id]',
                'errors' => [
                    'required'      => 'Kategori wajib dipilih.',
                    'numeric'       => 'Kategori tidak valid.',
                    'is_not_unique' => 'Kategori yang dipilih tidak terdaftar di sistem.',
                ],
            ],
            'judul' => [
                'label'  => 'Judul Dokumen',
                'rules'  => 'required|min_length[3]|max_length[255]',
                'errors' => [
                    'required'   => 'Judul dokumen wajib diisi.',
                    'min_length' => 'Judul minimal 3 karakter.',
                    'max_length' => 'Judul maksimal 255 karakter.',
                ],
            ],
            'tahun' => [
                'label'  => 'Tahun',
                'rules'  => 'required|numeric|exact_length[4]',
                'errors' => [
                    'required'     => 'Tahun wajib diisi.',
                    'numeric'      => 'Tahun harus berupa angka.',
                    'exact_length' => 'Tahun harus terdiri dari 4 digit angka.',
                ],
            ],
            'status' => [
                'label'  => 'Status',
                'rules'  => 'required|in_list[DRAFT,PUBLISHED]',
                'errors' => [
                    'required' => 'Status wajib dipilih.',
                    'in_list'  => 'Status tidak valid.',
                ],
            ],
        ];

        // Validasi file jika ada upload file baru
        $file = $this->request->getFile('file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $rules['file'] = [
                'label'  => 'File Dokumen',
                'rules'  => 'max_size[file,10240]|ext_in[file,pdf,doc,docx,xls,xlsx]',
                'errors' => [
                    'max_size' => 'Ukuran file dokumen maksimal 10 MB.',
                    'ext_in'   => 'Format file hanya diperbolehkan PDF, DOC, DOCX, XLS, atau XLSX.',
                ],
            ];
        }

        if (!$this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $data = [
            'kategori_id' => $this->request->getPost('kategori_id'),
            'judul'       => trim((string) $this->request->getPost('judul')),
            'tahun'       => $this->request->getPost('tahun'),
            'status'      => $this->request->getPost('status'),
        ];

        // Proses pergantian file fisik jika diunggah file baru
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $uploadPath = FCPATH . 'uploads/dokumen';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            $ext = $file->getClientExtension();
            $clientName = pathinfo($file->getClientName(), PATHINFO_FILENAME);
            $cleanName = url_title($clientName, '-', true);
            if (empty($cleanName)) {
                $cleanName = 'dokumen';
            }
            $namaFile = time() . '_' . substr($cleanName, 0, 50) . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

            // Hapus file lama jika ada
            if (!empty($dokumen['file'])) {
                $fileLama = $uploadPath . DIRECTORY_SEPARATOR . $dokumen['file'];
                if (file_exists($fileLama) && is_file($fileLama)) {
                    unlink($fileLama);
                }
            }

            $file->move($uploadPath, $namaFile);
            $data['file'] = $namaFile;
        }

        $this->dokumen->update($id, $data);

        return redirect()
            ->to(base_url('admin/dokumen'))
            ->with('success', 'Dokumen berhasil diperbarui.');
    }

    // =====================================================
    // DELETE
    // =====================================================
    public function delete($id)
    {
        $dokumen = $this->dokumen->find($id);

        if (!$dokumen) {
            return redirect()
                ->to(base_url('admin/dokumen'))
                ->with('error', 'Dokumen tidak ditemukan.');
        }

        // Hapus file fisik jika ada
        if (!empty($dokumen['file'])) {
            $filePath = FCPATH . 'uploads/dokumen/' . $dokumen['file'];
            if (file_exists($filePath) && is_file($filePath)) {
                unlink($filePath);
            }
        }

        if ($this->dokumen->delete($id)) {
            return redirect()
                ->to(base_url('admin/dokumen'))
                ->with('success', 'Dokumen berhasil dihapus.');
        }

        return redirect()
            ->to(base_url('admin/dokumen'))
            ->with('error', 'Dokumen gagal dihapus.');
    }

    // =====================================================
    // DOWNLOAD
    // =====================================================
    public function download($id)
    {
        $dokumen = $this->dokumen->find($id);

        if (!$dokumen) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Dokumen tidak ditemukan.');
        }

        if (empty($dokumen['file'])) {
            return redirect()
                ->back()
                ->with('error', 'Dokumen tidak memiliki file.');
        }

        $filePath = FCPATH . 'uploads/dokumen/' . $dokumen['file'];

        if (!file_exists($filePath) || !is_file($filePath)) {
            return redirect()
                ->back()
                ->with('error', 'File dokumen tidak ditemukan pada server.');
        }

        // Buat nama download yang rapi
        $ext = pathinfo($dokumen['file'], PATHINFO_EXTENSION);
        $downloadName = url_title($dokumen['judul'], '-', true) . '.' . $ext;

        return $this->response->download($filePath, null)->setFileName($downloadName);
    }
}