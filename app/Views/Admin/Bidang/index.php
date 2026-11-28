<?= $this->include('admin/layout/header') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/admin/bidang.css') ?>">

<div class="d-flex">

    <?= $this->include('admin/layout/sidebar') ?>

    <div class="content flex-grow-1 p-4 bg-light">

        <!-- HEADER -->
        <div class="bidang-page-header">
            <div>
                <h2>Data Bidang</h2>
                <p>Kelola data master bidang Dinas Sosial.</p>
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

        <!-- VALIDATION ERROR -->
        <?php if (session()->getFlashdata('errors')): ?>
            <div class="bidang-alert-error">
                <strong>Periksa kembali data yang dimasukkan.</strong>
                <ul>
                    <?php foreach (session()->getFlashdata('errors') as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="bidang-layout-index">

            <!-- ==========================================
                 TABEL DATA BIDANG
            =========================================== -->
            <div class="bidang-card">

                <!-- SEARCH -->
                <div class="bidang-card-header">
                    <form
                        action="<?= base_url('admin/bidang') ?>"
                        method="get"
                    >
                        <div class="bidang-search">
                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                name="keyword"
                                value="<?= esc($keyword ?? '') ?>"
                                placeholder="Cari nama bidang..."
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
                                <th>Nama Bidang</th>
                                <th width="155">Status</th>
                                <th width="130">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($bidang)): ?>

                                <?php
                                $no = 1 + (
                                    ($pager->getCurrentPage() - 1) * 10
                                );
                                ?>

                                <?php foreach ($bidang as $item): ?>

                                    <tr>

                                        <td><?= $no++ ?></td>

                                        <td>
                                            <div class="nama-bidang">
                                                <?= esc($item['nama_bidang']) ?>
                                            </div>
                                        </td>

                                        <!-- DROPDOWN STATUS -->
                                        <td>
                                            <form
                                                action="<?= base_url('admin/bidang/status/' . $item['id']) ?>"
                                                method="post"
                                                class="bidang-status-form"
                                            >
                                                <?= csrf_field() ?>

                                                <select
                                                    name="status"
                                                    class="form-select bidang-status-select <?= $item['status'] === 'aktif' ? 'status-aktif' : 'status-nonaktif' ?>"
                                                    onchange="this.form.submit()"
                                                    aria-label="Ubah status bidang"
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

                                                <a
                                                    href="<?= base_url('admin/bidang/edit/' . $item['id']) ?>"
                                                    class="aksi-edit"
                                                    title="Edit"
                                                >
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>

                                                <a
                                                    href="<?= base_url('admin/bidang/delete/' . $item['id']) ?>"
                                                    class="aksi-delete"
                                                    title="Hapus"
                                                    onclick="return confirm('Yakin ingin menghapus data bidang ini?')"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </a>

                                                <a
                                                    href="<?= base_url('admin/bidang/detail/' . $item['id']) ?>"
                                                    class="aksi-detail"
                                                    title="Detail"
                                                >
                                                    <i class="bi bi-eye"></i>
                                                </a>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="4" class="bidang-empty">
                                        <i class="bi bi-folder2-open"></i>

                                        <p>
                                            <?= !empty($keyword)
                                                ? 'Data bidang tidak ditemukan.'
                                                : 'Belum ada data bidang.' ?>
                                        </p>
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->
                <?php if (!empty($bidang) && isset($pager)): ?>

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

                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <a
                                    class="pagination-item"
                                    href="<?= $currentPage > 1
                                        ? base_url('admin/bidang?page=' . ($currentPage - 1) . $keywordQuery)
                                        : '#' ?>"
                                >
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>

                            <?php for ($page = $start; $page <= $end; $page++): ?>

                                <li class="page-item <?= $page === $currentPage ? 'active' : '' ?>">
                                    <a
                                        class="pagination-item <?= $page === $currentPage ? 'active' : '' ?>"
                                        href="<?= base_url('admin/bidang?page=' . $page . $keywordQuery) ?>"
                                    >
                                        <?= $page ?>
                                    </a>
                                </li>

                            <?php endfor; ?>

                            <li class="page-item <?= $currentPage >= $lastPage ? 'disabled' : '' ?>">
                                <a
                                    class="pagination-item"
                                    href="<?= $currentPage < $lastPage
                                        ? base_url('admin/bidang?page=' . ($currentPage + 1) . $keywordQuery)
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
                 FORM TAMBAH BIDANG
            =========================================== -->
            <div class="bidang-create-panel">

                <div class="bidang-create-header">
                    <h4>
                        <i class="bi bi-plus-circle me-2"></i>
                        Tambah Bidang
                    </h4>

                    <p>
                        Tambahkan data bidang baru.
                    </p>
                </div>

                <form
                    action="<?= base_url('admin/bidang/store') ?>"
                    method="post"
                >

                    <?= csrf_field() ?>

                    <div class="bidang-create-group">

                        <label for="nama_bidang">
                            Nama Bidang <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="nama_bidang"
                            name="nama_bidang"
                            class="form-control"
                            value="<?= esc(old('nama_bidang')) ?>"
                            placeholder="Masukkan nama bidang"
                            minlength="3"
                            required
                        >

                    </div>

                    <div class="bidang-create-group">

                        <label for="status_bidang">
                            Status <span>*</span>
                        </label>

                        <select
                            name="status"
                            id="status_bidang"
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

                    <div class="bidang-create-actions">

                        <button
                            type="submit"
                            class="btn-bidang-tambah"
                        >
                            <i class="bi bi-save"></i>
                            Simpan Bidang
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<?= $this->include('admin/layout/footer') ?>