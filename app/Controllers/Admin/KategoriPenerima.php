<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KategoriPenerimaModel;

class KategoriPenerima extends BaseController
{
    protected $kategoriModel;

    public function __construct()
    {
        $this->kategoriModel = new KategoriPenerimaModel();

        helper(['form', 'url']);
    }

    // =====================================================
    // INDEX
    // =====================================================

    
public function index()
{
    $keyword = trim(
        $this->request->getGet('keyword') ?? ''
    );

    $builder = $this->kategoriModel;

    if ($keyword !== '') {
        $builder = $builder->like(
            'nama_kategori',
            $keyword
        );
    }

    $data = [
        'title' => 'Data Kategori Penerima Manfaat',

        'kategori' => $builder
            ->orderBy('nama_kategori', 'ASC')
            ->paginate(10),

        'pager' => $this->kategoriModel->pager,

        'keyword' => $keyword,
    ];

    return view(
        'admin/kategori_penerima/index',
        $data
    );
}


    // =====================================================
    // CREATE
    // =====================================================

    public function create()
    {
        return view(
            'admin/kategori_penerima/create',
            [
                'title' => 'Tambah Data Kategori Penerima',
            ]
        );
    }

    // =====================================================
    // STORE
    // =====================================================

    public function store()
    {
        $namaKategori = trim(
            $this->request->getPost('nama_kategori') ?? ''
        );

        $status = $this->request->getPost('status');

        // Validasi nama kategori
        if ($namaKategori === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori wajib diisi.');
        }

        if (mb_strlen($namaKategori) > 150) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori maksimal 150 karakter.');
        }

        // Validasi status
        if (!in_array($status, ['aktif', 'tidak_aktif'], true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Status kategori tidak valid.');
        }

        // Cek nama kategori duplikat
        $duplikat = $this->kategoriModel
            ->where('nama_kategori', $namaKategori)
            ->first();

        if ($duplikat) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori sudah tersedia.');
        }

        $this->kategoriModel->insert([
            'nama_kategori' => $namaKategori,
            'status' => $status,
        ]);

        return redirect()
            ->to(base_url('admin/kategori-penerima'))
            ->with('success', 'Kategori penerima berhasil ditambahkan.');
    }

    // =====================================================
    // EDIT
    // =====================================================

    public function edit($id)
    {
        $kategori = $this->kategoriModel->find($id);

        if (!$kategori) {
            return redirect()
                ->to(base_url('admin/kategori-penerima'))
                ->with('error', 'Data kategori tidak ditemukan.');
        }

        return view(
            'admin/kategori_penerima/edit',
            [
                'title' => 'Edit Data Kategori Penerima',
                'kategori' => $kategori,
            ]
        );
    }

    // =====================================================
    // UPDATE
    // =====================================================

    public function update($id)
    {
        $kategori = $this->kategoriModel->find($id);

        if (!$kategori) {
            return redirect()
                ->to(base_url('admin/kategori-penerima'))
                ->with('error', 'Data kategori tidak ditemukan.');
        }

        $namaKategori = trim(
            $this->request->getPost('nama_kategori') ?? ''
        );

        $status = $this->request->getPost('status');

        if ($namaKategori === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori wajib diisi.');
        }

        if (mb_strlen($namaKategori) > 150) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori maksimal 150 karakter.');
        }

        if (!in_array($status, ['aktif', 'tidak_aktif'], true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Status kategori tidak valid.');
        }

        // Cek duplikasi selain data yang sedang diedit
        $duplikat = $this->kategoriModel
            ->where('nama_kategori', $namaKategori)
            ->where('id !=', $id)
            ->first();

        if ($duplikat) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nama kategori sudah digunakan.');
        }

        $this->kategoriModel->update($id, [
            'nama_kategori' => $namaKategori,
            'status' => $status,
        ]);

        return redirect()
            ->to(base_url('admin/kategori-penerima'))
            ->with('success', 'Kategori penerima berhasil diperbarui.');
    }

    // =====================================================
// UPDATE STATUS
// =====================================================

public function updateStatus($id)
{
    $kategori = $this->kategoriModel->find($id);

    if (!$kategori) {
        return redirect()
            ->to(base_url('admin/kategori-penerima'))
            ->with('error', 'Data kategori tidak ditemukan.');
    }

    $status = $this->request->getPost('status');

    if (!in_array($status, ['aktif', 'tidak_aktif'], true)) {
        return redirect()
            ->to(base_url('admin/kategori-penerima'))
            ->with('error', 'Status kategori tidak valid.');
    }

    $this->kategoriModel->update($id, [
        'status' => $status,
    ]);

    return redirect()
        ->to(base_url('admin/kategori-penerima'))
        ->with('success', 'Status kategori berhasil diperbarui.');
}


public function delete($id)
{
    $kategori = $this->kategoriModel->find($id);

    if (!$kategori) {
        return redirect()
            ->to(base_url('admin/kategori-penerima'))
            ->with('error', 'Data kategori tidak ditemukan.');
    }

    $this->kategoriModel->delete($id);

    return redirect()
        ->to(base_url('admin/kategori-penerima'))
        ->with('success', 'Kategori penerima berhasil dihapus.');
}
}