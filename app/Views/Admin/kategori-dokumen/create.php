<?= $this->include('Admin/layout/header'); ?>

<!-- Menggunakan CSS yang sama agar tampilan presisi seragam -->
<link
    rel="stylesheet"
    href="<?= base_url('assets/css/admin/edit-dokumen.css'); ?>"
>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <?= $this->include('Admin/layout/sidebar'); ?>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="edit-document-page">

            <!-- HEADER PAGE -->
            <div class="edit-header">
                <div>
                    <h1>Tambah Kategori</h1>
                    <p>Tambahkan kategori baru ke dalam sistem dokumen.</p>
                </div>

                <div class="d-flex gap-2">
                    <a
                        href="<?= base_url('admin/kategori-dokumen'); ?>"
                        class="btn-back"
                    >
                        <i class="bi bi-arrow-left"></i>
                        Daftar Kategori
                    </a>
                </div>
            </div>

            <!-- ALERT VALIDATION -->
            <?php if (session()->getFlashdata('errors')): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle"></i>
                    <div>
                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                            <div><?= esc($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ALERT ERROR -->
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle"></i>
                    <div>
                        <?= esc(session()->getFlashdata('error')); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- FORM CARD -->
            <div class="edit-document-card">

                <form
                    action="<?= base_url('admin/kategori-dokumen/store'); ?>"
                    method="post"
                >
                    <?= csrf_field(); ?>

                    <!-- NAMA KATEGORI -->
                    <div class="form-group">
                        <label for="nama_kategori">
                            Nama Kategori
                            <span class="required" style="color: #dc3545;">*</span>
                        </label>

                        <input
                            type="text"
                            id="nama_kategori"
                            name="nama_kategori"
                            class="form-control"
                            value="<?= esc(old('nama_kategori', '')); ?>"
                            placeholder="Masukkan nama kategori"
                            required
                        >

                        <small>
                            Masukkan nama kategori baru (misal: Laporan, Regulasi, Standar Operasional).
                        </small>
                    </div>

                    <!-- SLUG KATEGORI -->
                    <div class="form-group">
                        <label for="slug">
                            Slug Kategori
                        </label>

                        <input
                            type="text"
                            id="slug"
                            name="slug"
                            class="form-control"
                            value="<?= esc(old('slug', '')); ?>"
                            placeholder="contoh: keputusan-kepala-dinas (otomatis jika dikosongkan)"
                        >

                        <small>
                            Dapat dikosongkan untuk pembuatan slug otomatis dari nama kategori.
                        </small>
                    </div>

                    <!-- DESKRIPSI KATEGORI -->
                    <div class="form-group">
                        <label for="deskripsi">
                            Deskripsi Kategori
                        </label>

                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            class="form-control"
                            placeholder="Masukkan deskripsi singkat kategori (opsional)"
                            rows="4"
                        ><?= esc(old('deskripsi', '')); ?></textarea>

                        <small>
                            Penjelasan singkat mengenai fungsi kategori ini.
                        </small>
                    </div>

                    <!-- ACTION BUTTONS -->
                    <div class="form-actions">
                        <a
                            href="<?= base_url('admin/kategori-dokumen'); ?>"
                            class="btn-cancel"
                        >
                            <i class="bi bi-x-lg"></i>
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="btn-save"
                        >
                            <i class="bi bi-save"></i>
                            Simpan Kategori
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

<?= $this->include('Admin/layout/footer'); ?>