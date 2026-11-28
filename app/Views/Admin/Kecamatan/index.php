<?= $this->include('admin/layout/header') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/admin/kecamatan.css') ?>">

<div class="d-flex">

    <?= $this->include('admin/layout/sidebar') ?>

    <div class="content flex-grow-1 p-4 bg-light">

        <!-- HEADER -->
        <div class="kecamatan-header">
            <div>
                <h2>Data Kecamatan</h2>
                <p>
                    Kelola data kecamatan yang digunakan dalam layanan
                    dan dashboard statistik
                </p>
            </div>
        </div>

        <!-- FLASH SUCCESS -->
        <?php if (session()->getFlashdata('success')): ?>
            <div class="kecamatan-alert-success">
                <i class="bi bi-check-circle"></i>
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>

        <!-- FLASH ERROR -->
        <?php if (session()->getFlashdata('error')): ?>
            <div class="kecamatan-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <!-- VALIDATION ERROR -->
        <?php if (session()->getFlashdata('errors')): ?>
            <div class="kecamatan-alert-error">
                <strong>Periksa kembali data yang dimasukkan.</strong>
                <ul>
                    <?php foreach (session()->getFlashdata('errors') as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>


        <!-- CONTENT GRID -->
        <div class="kecamatan-content">

            <!-- ==========================================
                 DATA TABLE
            =========================================== -->
            <div class="kecamatan-table-card">

                <!-- SEARCH -->
                <div class="kecamatan-search-wrapper">

                    <form
                        action="<?= base_url('admin/kecamatan') ?>"
                        method="get"
                    >

                        <div class="kecamatan-search">

                            <input
                                type="text"
                                name="keyword"
                                value="<?= esc($keyword ?? '') ?>"
                                placeholder="Cari kecamatan..."
                            >

                            <button type="submit">
                                <i class="bi bi-search"></i>
                            </button>

                        </div>

                    </form>

                </div>


                <!-- TABLE -->
                <div class="table-responsive">

                    <table class="kecamatan-table">

                        <thead>
                            <tr>
                                <th width="55">No</th>
                                <th>Nama Kecamatan</th>
                                <th width="155">Status</th>
                                <th width="90">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($kecamatan)): ?>

                                <?php
                                $no = 1 + (
                                    ($pager->getCurrentPage() - 1) * 10
                                );
                                ?>

                                <?php foreach ($kecamatan as $item): ?>

                                    <tr>

                                        <!-- NO -->
                                        <td>
                                            <?= $no++ ?>
                                        </td>

                                        <!-- NAMA -->
                                        <td>
                                            <span class="nama-kecamatan">
                                                <?= esc($item['nama_kecamatan']) ?>
                                            </span>
                                        </td>

                                        <!-- STATUS DROPDOWN -->
                                        <td>

                                            <form
                                                action="<?= base_url('admin/kecamatan/status/' . $item['id']) ?>"
                                                method="post"
                                                class="kecamatan-status-form"
                                            >

                                                <?= csrf_field() ?>

                                            <select
                                                name="status"
                                                class="form-select kecamatan-status-select <?= $item['status'] === 'aktif' ? 'is-aktif' : 'is-nonaktif' ?>"
                                                onchange="this.form.submit()"
                                                aria-label="Ubah status kecamatan"
                                            >
                                                <option value="aktif"
                                                    <?= $item['status'] === 'aktif' ? 'selected' : '' ?>>
                                                    Aktif
                                                </option>

                                                <option value="tidak_aktif"
                                                    <?= $item['status'] === 'tidak_aktif' ? 'selected' : '' ?>>
                                                    Tidak Aktif
                                                </option>
                                            </select>

                                            </form>

                                        </td>

                                        <!-- AKSI -->
                                        <td>

                                            <div class="kecamatan-actions">

                                                <!-- EDIT -->
                                                <a
                                                    href="<?= base_url('admin/kecamatan/edit/' . $item['id']) ?>"
                                                    class="btn-edit-kecamatan"
                                                    title="Edit"
                                                >
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>

                                                <!-- DELETE -->
                                                <a
                                                    href="<?= base_url('admin/kecamatan/delete/' . $item['id']) ?>"
                                                    class="btn-delete-kecamatan"
                                                    title="Hapus"
                                                    onclick="return confirm('Yakin ingin menghapus data kecamatan ini?')"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="4" class="kecamatan-empty">

                                        <i class="bi bi-geo-alt"></i>

                                        <p>
                                            <?= !empty($keyword)
                                                ? 'Data kecamatan tidak ditemukan.'
                                                : 'Belum ada data kecamatan.' ?>
                                        </p>

                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- PAGINATION -->
                <?php if (!empty($kecamatan) && isset($pager)): ?>

                    <div class="kecamatan-pagination">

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
                                        ? base_url('admin/kecamatan?page=' . ($currentPage - 1) . $keywordQuery)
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
                                        href="<?= base_url('admin/kecamatan?page=' . $page . $keywordQuery) ?>"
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
                                        ? base_url('admin/kecamatan?page=' . ($currentPage + 1) . $keywordQuery)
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
                 FORM TAMBAH KECAMATAN
            =========================================== -->
            <div class="kecamatan-form-card">

                <div class="kecamatan-form-header">

                    <h3>
                        <i class="bi bi-plus-circle me-2"></i>
                        Tambah Data Kecamatan
                    </h3>

                    <p>
                        Tambahkan data kecamatan baru.
                    </p>

                </div>

                <form
                    action="<?= base_url('admin/kecamatan/store') ?>"
                    method="post"
                >

                    <?= csrf_field() ?>

                    <!-- NAMA KECAMATAN -->
                    <div class="kecamatan-form-group">

                        <label for="nama_kecamatan">
                            Nama Kecamatan <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="nama_kecamatan"
                            name="nama_kecamatan"
                            class="form-control"
                            value="<?= esc(old('nama_kecamatan')) ?>"
                            placeholder="Masukkan nama kecamatan"
                            minlength="3"
                            required
                        >

                    </div>


                    <!-- STATUS -->
                    <div class="kecamatan-form-group">

                        <label for="status_kecamatan">
                            Status <span>*</span>
                        </label>

                        <select
                            name="status"
                            id="status_kecamatan"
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


                    <!-- BUTTON -->
                    <div class="kecamatan-form-actions">

                        <button
                            type="reset"
                            class="btn-batal-kecamatan"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="btn-simpan-kecamatan"
                        >
                            <i class="bi bi-save"></i>
                            Simpan
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<?= $this->include('admin/layout/footer') ?>