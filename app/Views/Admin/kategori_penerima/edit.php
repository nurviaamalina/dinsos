
<?= $this->include('admin/layout/header') ?>

<link
    rel="stylesheet"
    href="<?= base_url('assets/css/admin/kategori-penerima.css') ?>"
>

<div class="d-flex">

    <?= $this->include('admin/layout/sidebar') ?>

    <div class="content flex-grow-1 p-4 bg-light kategori-penerima-admin">
        <!-- HEADER -->
        <div class="bidang-page-header">
            <div>
                <h2>Edit Data Kategori Penerima</h2>
                <p>
                    Perbarui informasi data master kategori penerima.
                </p>
            </div>
        </div>

        <!-- ERROR -->
        <?php if (session()->getFlashdata('error')): ?>

            <div class="bidang-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <?= esc(session()->getFlashdata('error')) ?>
            </div>

        <?php endif; ?>

        <!-- FORM -->
        <div class="bidang-form-card">

            <form
                action="<?= base_url(
                    'admin/kategori-penerima/update/' .
                    $kategori['id']
                ) ?>"
                method="post"
            >

                <?= csrf_field() ?>

                <!-- NAMA KATEGORI -->
                <div class="bidang-form-group">

                    <label>
                        Nama Kategori
                        <span>*</span>
                    </label>

                    <input
                        type="text"
                        name="nama_kategori"
                        value="<?= old(
                            'nama_kategori',
                            $kategori['nama_kategori']
                        ) ?>"
                        placeholder="Masukkan nama kategori"
                        maxlength="150"
                        required
                    >

                    <small>
                        Perbarui nama kategori sesuai kebutuhan.
                    </small>

                </div>

                <!-- STATUS -->
                <div class="bidang-form-group">

                    <label>
                        Status
                        <span>*</span>
                    </label>

                    <div class="bidang-radio-group">

                        <label>
                            <input
                                type="radio"
                                name="status"
                                value="aktif"
                                <?= old(
                                    'status',
                                    $kategori['status']
                                ) === 'aktif'
                                    ? 'checked'
                                    : '' ?>
                                required
                            >
                            <span>Aktif</span>
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="status"
                                value="tidak_aktif"
                                <?= old(
                                    'status',
                                    $kategori['status']
                                ) === 'tidak_aktif'
                                    ? 'checked'
                                    : '' ?>
                            >
                            <span>Tidak Aktif</span>
                        </label>

                    </div>

                    <small>
                        Kategori tidak aktif tidak akan tersedia
                        untuk input data penerima manfaat baru.
                    </small>

                </div>

                <!-- ACTION -->
                <div class="bidang-form-actions">

                    <a
                        href="<?= base_url('admin/kategori-penerima') ?>"
                        class="btn-bidang-batal"
                    >
                        <i class="bi bi-arrow-left"></i>
                        Batal
                    </a>

                    <button
                        type="submit"
                        class="btn-bidang-simpan"
                    >
                        <i class="bi bi-save"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<?= $this->include('admin/layout/footer') ?>
