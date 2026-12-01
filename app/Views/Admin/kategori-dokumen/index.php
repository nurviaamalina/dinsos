<?= $this->include('Admin/layout/header'); ?>

<link rel="stylesheet" href="<?= base_url('assets/css/admin/dokumen.css'); ?>">

<div class="d-flex">

    <!-- SIDEBAR -->
    <?= $this->include('Admin/layout/sidebar'); ?>

    <div class="content flex-grow-1 p-4 bg-light">

        <!-- HEADER -->
        <div class="page-header">
            <div class="header-title">
                <h1>Kategori Dokumen</h1>
                <p>Kelola kategori pengelompokan dokumen resmi</p>
            </div>

            <div class="header-buttons">
                <!-- TAMBAH KATEGORI -->
                <a href="<?= base_url('admin/kategori-dokumen/create'); ?>" class="btn-add">
                    <i class="fas fa-plus-circle"></i>
                    Tambah Kategori
                </a>

                <!-- KEMBALI KE DOKUMEN -->
                <a href="<?= base_url('admin/dokumen'); ?>" class="btn-add btn-category">
                    <i class="fas fa-arrow-left"></i>
                    Kembali ke Dokumen
                </a>
            </div>
        </div>

        <!-- FLASH MESSAGE ALERT -->
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= esc(session()->getFlashdata('success')); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= esc(session()->getFlashdata('error')); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- TABLE -->
        <div class="table-container mt-4">
            <table>
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">No</th>
                        <th>Nama Kategori</th>
                        <th>Slug</th>
                        <th>Deskripsi</th>
                        <th style="width: 140px; text-align: center;">Total Dokumen</th>
                        <th style="width: 120px; text-align: center;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (!empty($kategori)): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($kategori as $item): ?>
                        <?php
                        $nama = strtolower($item['nama_kategori'] ?? '');
                        $class = 'kategori-default';

                        if (str_contains($nama, 'laporan')) {
                            $class = 'kategori-laporan';
                        } elseif (str_contains($nama, 'perencanaan')) {
                            $class = 'kategori-perencanaan';
                        } elseif (str_contains($nama, 'keputusan')) {
                            $class = 'kategori-keputusan';
                        } elseif (str_contains($nama, 'regulasi')) {
                            $class = 'kategori-regulasi';
                        } elseif (str_contains($nama, 'standar')) {
                            $class = 'kategori-standar';
                        } elseif (str_contains($nama, 'pedoman')) {
                            $class = 'kategori-pedoman';
                        }
                        ?>

                        <tr>
                            <!-- NO -->
                            <td style="text-align: center;"><?= $no++; ?></td>

                            <!-- NAMA KATEGORI -->
                            <td>
                                <span class="category-badge <?= $class; ?>">
                                    <?= esc($item['nama_kategori']); ?>
                                </span>
                            </td>

                            <!-- SLUG -->
                            <td>
                                <code class="text-secondary"><?= esc($item['slug']); ?></code>
                            </td>

                            <!-- DESKRIPSI -->
                            <td>
                                <span class="text-muted small">
                                    <?= esc(!empty($item['deskripsi']) ? $item['deskripsi'] : '-'); ?>
                                </span>
                            </td>

                            <!-- TOTAL DOKUMEN -->
                            <td style="text-align: center;">
                                <a href="<?= base_url('admin/dokumen?search=' . urlencode($item['nama_kategori'])); ?>" class="badge bg-light text-primary border text-decoration-none px-2 py-1" title="Lihat dokumen dalam kategori ini">
                                    <i class="fas fa-file-alt me-1"></i>
                                    <?= number_format($item['total_dokumen'] ?? 0); ?>
                                </a>
                            </td>

                            <!-- AKSI -->
                            <td style="text-align: center;">
                                <div class="action-buttons justify-content-center">
                                    <!-- EDIT -->
                                    <a
                                        href="<?= base_url('admin/kategori-dokumen/edit/' . $item['id']); ?>"
                                        class="action-btn edit"
                                        title="Edit Kategori"
                                    >
                                        <i class="fas fa-pen"></i>
                                    </a>

                                    <!-- DELETE -->
                                    <a
                                        href="<?= base_url('admin/kategori-dokumen/delete/' . $item['id']); ?>"
                                        class="action-btn delete"
                                        title="Hapus Kategori"
                                        onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini? Pastikan tidak ada dokumen yang menggunakan kategori ini.');"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-data text-center py-5">
                            <i class="fas fa-folder-open text-muted mb-3" style="font-size: 40px;"></i>
                            <p class="text-muted fw-semibold">
                                Belum ada kategori dokumen yang tersedia.
                            </p>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</div>

<!-- FOOTER -->
<?= $this->include('Admin/layout/footer'); ?>
