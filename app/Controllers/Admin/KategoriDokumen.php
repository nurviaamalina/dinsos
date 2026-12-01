<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KategoriDokumenModel;
use App\Models\DokumenModel;

class KategoriDokumen extends BaseController
{
    protected $kategoriModel;
    protected $dokumenModel;

    public function __construct()
    {
        $this->kategoriModel = new KategoriDokumenModel();
        $this->dokumenModel  = new DokumenModel();
    }

    // ==========================================
    // INDEX
    // ==========================================
    public function index()
    {
        $kategori = $this->kategoriModel
            ->select('kategori_dokumen.*, COUNT(dokumen.id) AS total_dokumen')
            ->join('dokumen', 'dokumen.kategori_id = kategori_dokumen.id', 'left')
            ->groupBy('kategori_dokumen.id')
            ->orderBy('kategori_dokumen.id', 'DESC')
            ->findAll();

        $data = [
            'title'    => 'Kategori Dokumen',
            'kategori' => $kategori,
        ];

        return view('Admin/kategori-dokumen/index', $data);
    }

    // ==========================================
    // CREATE
    // ==========================================
    public function create()
    {
        $data = [
            'title' => 'Tambah Kategori Dokumen',
        ];

        return view('Admin/kategori-dokumen/create', $data);
    }

    // ==========================================
    // STORE
    // ==========================================
    public function store()
    {
        $rules = [
            'nama_kategori' => [
                'label'  => 'Nama Kategori',
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required'   => 'Nama kategori wajib diisi.',
                    'min_length' => 'Nama kategori minimal 3 karakter.',
                    'max_length' => 'Nama kategori maksimal 100 karakter.',
                ],
            ],
            'slug' => [
                'label'  => 'Slug',
                'rules'  => 'permit_empty|alpha_dash|max_length[100]',
                'errors' => [
                    'alpha_dash' => 'Slug hanya boleh menggunakan huruf, angka, tanda - dan _.',
                    'max_length' => 'Slug maksimal 100 karakter.',
                ],
            ],
            'deskripsi' => [
                'label'  => 'Deskripsi',
                'rules'  => 'permit_empty|max_length[1000]',
                'errors' => [
                    'max_length' => 'Deskripsi maksimal 1000 karakter.',
                ],
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $namaKategori = trim((string) $this->request->getPost('nama_kategori'));
        $slug = trim((string) $this->request->getPost('slug'));

        // Jika slug kosong, buat otomatis dari nama kategori
        if (empty($slug)) {
            $slug = url_title($namaKategori, '-', true);
            if (empty($slug)) {
                $slug = 'kategori-' . time();
            }
        }

        // Cek duplikasi slug
        $cekSlug = $this->kategoriModel->where('slug', $slug)->first();
        if ($cekSlug) {
            $slug .= '-' . time();
        }

        $this->kategoriModel->insert([
            'nama_kategori' => $namaKategori,
            'slug'          => $slug,
            'deskripsi'     => trim((string) $this->request->getPost('deskripsi')),
        ]);

        return redirect()
            ->to(base_url('admin/kategori-dokumen'))
            ->with('success', 'Kategori dokumen berhasil ditambahkan.');
    }

    // ==========================================
    // EDIT
    // ==========================================
    public function edit($id)
    {
        $kategori = $this->kategoriModel->find($id);

        if (!$kategori) {
            return redirect()
                ->to(base_url('admin/kategori-dokumen'))
                ->with('error', 'Kategori tidak ditemukan.');
        }

        $data = [
            'title'    => 'Edit Kategori Dokumen',
            'kategori' => $kategori,
        ];

        return view('Admin/kategori-dokumen/edit', $data);
    }

    // ==========================================
    // UPDATE
    // ==========================================
    public function update($id)
    {
        $kategori = $this->kategoriModel->find($id);

        if (!$kategori) {
            return redirect()
                ->to(base_url('admin/kategori-dokumen'))
                ->with('error', 'Kategori tidak ditemukan.');
        }

        $rules = [
            'nama_kategori' => [
                'label'  => 'Nama Kategori',
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required'   => 'Nama kategori wajib diisi.',
                    'min_length' => 'Nama kategori minimal 3 karakter.',
                    'max_length' => 'Nama kategori maksimal 100 karakter.',
                ],
            ],
            'slug' => [
                'label'  => 'Slug',
                'rules'  => 'permit_empty|alpha_dash|max_length[100]',
                'errors' => [
                    'alpha_dash' => 'Slug hanya boleh menggunakan huruf, angka, tanda - dan _.',
                    'max_length' => 'Slug maksimal 100 karakter.',
                ],
            ],
            'deskripsi' => [
                'label'  => 'Deskripsi',
                'rules'  => 'permit_empty|max_length[1000]',
                'errors' => [
                    'max_length' => 'Deskripsi maksimal 1000 karakter.',
                ],
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $namaKategori = trim((string) $this->request->getPost('nama_kategori'));
        $slug = trim((string) $this->request->getPost('slug'));

        if (empty($slug)) {
            $slug = url_title($namaKategori, '-', true);
            if (empty($slug)) {
                $slug = 'kategori-' . time();
            }
        }

        $cekSlug = $this->kategoriModel
            ->where('slug', $slug)
            ->where('id !=', $id)
            ->first();

        if ($cekSlug) {
            $slug .= '-' . time();
        }

        $this->kategoriModel->update($id, [
            'nama_kategori' => $namaKategori,
            'slug'          => $slug,
            'deskripsi'     => trim((string) $this->request->getPost('deskripsi')),
        ]);

        return redirect()
            ->to(base_url('admin/kategori-dokumen'))
            ->with('success', 'Kategori dokumen berhasil diperbarui.');
    }

    // ==========================================
    // DELETE
    // ==========================================
    public function delete($id)
    {
        $kategori = $this->kategoriModel->find($id);

        if (!$kategori) {
            return redirect()
                ->to(base_url('admin/kategori-dokumen'))
                ->with('error', 'Kategori tidak ditemukan.');
        }

        // Cegah penghapusan jika kategori masih digunakan oleh dokumen
        $totalDokumen = $this->dokumenModel->where('kategori_id', $id)->countAllResults();
        if ($totalDokumen > 0) {
            return redirect()
                ->to(base_url('admin/kategori-dokumen'))
                ->with('error', 'Kategori "' . esc($kategori['nama_kategori']) . '" tidak dapat dihapus karena masih digunakan oleh ' . $totalDokumen . ' dokumen.');
        }

        $this->kategoriModel->delete($id);

        return redirect()
            ->to(base_url('admin/kategori-dokumen'))
            ->with('success', 'Kategori berhasil dihapus.');
    }
}