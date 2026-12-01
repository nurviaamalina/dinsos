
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
                <h2>Data Kategori Penerima Manfaat</h2>
                <p>
                    Kelola kategori penerima manfaat untuk kebutuhan
                    pencatatan dan dashboard statistik.
                </p>
            </div>
        </div>

        <!-- FLASH SUCCESS -->
        <?php if (session()->getFlashdata('success')): ?>
            <div class="bidang-alert-success">
                <i class="bi bi-check-circle"></i>
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>

        <!-- FLASH ERROR -->
        <?php if (session()->getFlashdata('error')): ?>
            <div class="bidang-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>


        <!-- CONTENT GRID -->
        <div class="kategori-layout-index">

            <!-- ==========================================
                 TABEL DATA KATEGORI
            =========================================== -->
            <div class="bidang-card">

                <!-- SEARCH -->
                <div class="bidang-card-header">

                    <form
                        action="<?= base_url('admin/kategori-penerima') ?>"
                        method="get"
                    >
                        <div class="bidang-search">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                name="keyword"
                                value="<?= esc($keyword ?? '') ?>"
                                placeholder="Cari kategori penerima..."
                            >

                        </div>
                    </form>

                </div>


                <!-- TABLE -->
                <div class="table-responsive">

                    <table class="bidang-table">

                        <thead>
                            <tr>
                                <th width="60">No</th>
                                <th>Nama Kategori</th>
                                <th width="150">Status</th>
                                <th width="100">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($kategori)): ?>

                                <?php
                                $no = 1 + (
                                    ($pager->getCurrentPage() - 1) * 10
                                );
                                ?>

                                <?php foreach ($kategori as $item): ?>

                                    <tr>

                                        <!-- NOMOR -->
                                        <td>
                                            <?= $no++ ?>
                                        </td>


                                        <!-- NAMA KATEGORI -->
                                        <td>
                                            <div class="nama-bidang">
                                                <?= esc($item['nama_kategori']) ?>
                                            </div>
                                        </td>


                                        <!-- DROPDOWN STATUS -->
                                        <td>

                                            <form
                                                action="<?= base_url('admin/kategori-penerima/status/' . $item['id']) ?>"
                                                method="post"
                                                class="kategori-status-form"
                                            >

                                                <?= csrf_field() ?>

                                                <select
                                                    name="status"
                                                    class="kategori-status-select <?= $item['status'] === 'aktif' ? 'is-aktif' : 'is-nonaktif' ?>"
                                                    onchange="this.form.submit()"
                                                    aria-label="Ubah status kategori penerima"
                                                >

                                                    <option
                                                        value="aktif"
                                                        <?= $item['status'] === 'aktif' ? 'selected' : '' ?>
                                                    >
                                                        Aktif
                                                    </option>

                                                    <option
                                                        value="tidak_aktif"
                                                        <?= $item['status'] === 'tidak_aktif' ? 'selected' : '' ?>
                                                    >
                                                        Tidak Aktif
                                                    </option>

                                                </select>

                                            </form>

                                        </td>


                                        <!-- AKSI -->
                                        <td>

                                            <div class="bidang-aksi">

                                                <!-- EDIT -->
                                                <a
                                                    href="<?= base_url('admin/kategori-penerima/edit/' . $item['id']) ?>"
                                                    class="aksi-edit"
                                                    title="Edit"
                                                >
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>


                                                <!-- DELETE -->
                                                <a
                                                    href="<?= base_url('admin/kategori-penerima/delete/' . $item['id']) ?>"
                                                    class="aksi-delete"
                                                    title="Hapus"
                                                    onclick="return confirm('Yakin ingin menghapus kategori penerima ini?')"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>


                            <?php else: ?>

                                <!-- DATA KOSONG -->
                                <tr>

                                    <td colspan="4" class="bidang-empty">

                                        <i class="bi bi-folder2-open"></i>

                                        <p>
                                            <?= !empty($keyword)
                                                ? 'Data kategori penerima tidak ditemukan.'
                                                : 'Belum ada data kategori penerima.' ?>
                                        </p>

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- PAGINATION -->
                <?php if (!empty($kategori) && isset($pager)): ?>

                    <div class="bidang-pagination">

                        <?php
                        $currentPage = $pager->getCurrentPage();
                        $lastPage = $pager->getLastPage();

                        $keywordQuery = !empty($keyword)
                            ? '&' . http_build_query(['keyword' => $keyword])
                            : '';

                        $start = max(1, $currentPage - 2);
                        $end = min($lastPage, $currentPage + 2);
                        ?>

                        <ul class="pagination">

                            <!-- PREVIOUS -->
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">

                                <a
                                    class="pagination-item"
                                    href="<?= $currentPage > 1
                                        ? base_url(
                                            'admin/kategori-penerima?page=' .
                                            ($currentPage - 1) .
                                            $keywordQuery
                                        )
                                        : '#' ?>"
                                >
                                    <i class="bi bi-chevron-left"></i>
                                </a>

                            </li>


                            <!-- PAGE NUMBER -->
                            <?php for ($page = $start; $page <= $end; $page++): ?>

                                <li class="page-item <?= $page === $currentPage ? 'active' : '' ?>">

                                    <a
                                        class="pagination-item <?= $page === $currentPage ? 'active' : '' ?>"
                                        href="<?= base_url(
                                            'admin/kategori-penerima?page=' .
                                            $page .
                                            $keywordQuery
                                        ) ?>"
                                    >
                                        <?= $page ?>
                                    </a>

                                </li>

                            <?php endfor; ?>


                            <!-- NEXT -->
                            <li class="page-item <?= $currentPage >= $lastPage ? 'disabled' : '' ?>">

                                <a
                                    class="pagination-item"
                                    href="<?= $currentPage < $lastPage
                                        ? base_url(
                                            'admin/kategori-penerima?page=' .
                                            ($currentPage + 1) .
                                            $keywordQuery
                                        )
                                        : '#' ?>"
                                >
                                    <i class="bi bi-chevron-right"></i>
                                </a>

                            </li>

                        </ul>

                    </div>

                <?php endif; ?>

            </div>


            <!-- ==========================================
                 FORM TAMBAH KATEGORI
            =========================================== -->
            <div class="kategori-create-panel">

                <!-- FORM HEADER -->
                <div class="kategori-create-header">

                    <h4>
                        <i class="bi bi-plus-circle me-2"></i>
                        Tambah Kategori
                    </h4>

                    <p>
                        Tambahkan kategori penerima manfaat baru.
                    </p>

                </div>


                <!-- FORM -->
                <form
                    action="<?= base_url('admin/kategori-penerima/store') ?>"
                    method="post"
                >

                    <?= csrf_field() ?>


                    <!-- NAMA KATEGORI -->
                    <div class="kategori-create-group">

                        <label for="nama_kategori">
                            Nama Kategori <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="nama_kategori"
                            name="nama_kategori"
                            class="form-control"
                            value="<?= esc(old('nama_kategori') ?? '') ?>"
                            placeholder="Masukkan nama kategori"
                            maxlength="150"
                            required
                        >

                        <small>
                            Masukkan nama kategori penerima manfaat.
                        </small>

                    </div>


                    <!-- STATUS -->
                    <div class="kategori-create-group">

                        <label for="status_kategori">
                            Status <span>*</span>
                        </label>

                        <select
                            name="status"
                            id="status_kategori"
                            class="form-select"
                            required
                        >

                            <option
                                value="aktif"
                                <?= old('status', 'aktif') === 'aktif' ? 'selected' : '' ?>
                            >
                                Aktif
                            </option>

                            <option
                                value="tidak_aktif"
                                <?= old('status') === 'tidak_aktif' ? 'selected' : '' ?>
                            >
                                Tidak Aktif
                            </option>

                        </select>

                    </div>


                    <!-- BUTTON SIMPAN -->
                    <div class="kategori-create-actions">

                        <button
                            type="submit"
                            class="btn-kategori-simpan"
                        >
                            <i class="bi bi-save"></i>
                            Simpan Kategori
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<?= $this->include('admin/layout/footer') ?>
