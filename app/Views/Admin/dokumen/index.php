<?= $this->include('Admin/layout/header'); ?>

<link rel="stylesheet" href="<?= base_url('assets/css/admin/dokumen.css'); ?>">

<div class="d-flex">

    <!-- SIDEBAR -->
    <?= $this->include('Admin/layout/sidebar'); ?>

    <div class="content flex-grow-1 p-4 bg-light">

        <!-- HEADER -->
        <div class="page-header">
            <div class="header-title">
                <h1>Dokumen</h1>
                <p>Kelola seluruh dokumen resmi dan regulasi</p>
            </div>

            <div class="header-buttons">
                <!-- TAMBAH DOKUMEN -->
                <a href="<?= base_url('admin/dokumen/create'); ?>" class="btn-add">
                    <i class="fas fa-plus-circle"></i>
                    Tambah Dokumen
                </a>

                <!-- KELOLA KATEGORI -->
                <a href="<?= base_url('admin/kategori-dokumen'); ?>" class="btn-add btn-category">
                    <i class="fas fa-folder"></i>
                    Kelola Kategori
                </a>

                <!-- TAMBAH KATEGORI -->
                <a href="<?= base_url('admin/kategori-dokumen/create'); ?>" class="btn-add btn-category">
                    <i class="fas fa-folder-plus"></i>
                    Tambah Kategori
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

        <!-- SEARCH -->
        <div class="search-container mt-3">
            <form action="<?= base_url('admin/dokumen'); ?>" method="get">
                <?php if (!empty($status)): ?>
                    <input type="hidden" name="status" value="<?= esc($status); ?>">
                <?php endif; ?>
                <div class="search-box">
                    <input
                        type="text"
                        name="search"
                        value="<?= esc($search ?? ''); ?>"
                        placeholder="Cari judul, tahun, atau kategori..."
                    >
                    <button type="submit" title="Cari">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="<?= base_url('admin/dokumen' . (!empty($status) ? '?status=' . urlencode($status) : '')); ?>" class="search-clear-btn" title="Hapus Pencarian" style="display:inline-flex;align-items:center;padding:0 10px;color:#999;text-decoration:none;">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- TAB STATUS -->
        <div class="document-tabs">
            <a
                href="<?= base_url('admin/dokumen' . (!empty($search) ? '?search=' . urlencode($search) : '')); ?>"
                class="<?= empty($status) ? 'active' : ''; ?>"
            >
                Semua (<?= $totalSemua ?? 0; ?>)
            </a>

            <a
                href="<?= base_url('admin/dokumen?status=dipublikasikan' . (!empty($search) ? '&search=' . urlencode($search) : '')); ?>"
                class="<?= ($status ?? '') === 'dipublikasikan' ? 'active' : ''; ?>"
            >
                Dipublikasikan (<?= $totalPublikasi ?? 0; ?>)
            </a>

            <a
                href="<?= base_url('admin/dokumen?status=draft' . (!empty($search) ? '&search=' . urlencode($search) : '')); ?>"
                class="<?= ($status ?? '') === 'draft' ? 'active' : ''; ?>"
            >
                Draf (<?= $totalDraft ?? 0; ?>)
            </a>
        </div>

        <!-- TABLE -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Dokumen</th>
                        <th>Kategori</th>
                        <th>Tahun</th>
                        <th>Tanggal</th>
                        <th>Dilihat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (!empty($dokumen)): ?>
                    <?php
                    $no = 1;
                    if (isset($pager)) {
                        $no = 1 + (($pager->getCurrentPage() - 1) * 10);
                    }
                    ?>
                    <?php foreach ($dokumen as $item): ?>
                        <?php
                        $file = $item['file'] ?? '';
                        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                        if ($extension === 'pdf') {
                            $fileIcon = 'fa-file-pdf';
                            $fileType = 'pdf';
                        } elseif ($extension === 'doc' || $extension === 'docx') {
                            $fileIcon = 'fa-file-word';
                            $fileType = 'doc';
                        } elseif ($extension === 'xls' || $extension === 'xlsx') {
                            $fileIcon = 'fa-file-excel';
                            $fileType = 'doc';
                        } else {
                            $fileIcon = 'fa-file';
                            $fileType = 'file';
                        }

                        // KATEGORI
                        $namaKategori = $item['nama_kategori'] ?? '-';
                        $kategoriSlug = strtolower($namaKategori);
                        $kategoriClass = 'kategori-default';

                        if (str_contains($kategoriSlug, 'laporan')) {
                            $kategoriClass = 'kategori-laporan';
                        } elseif (str_contains($kategoriSlug, 'perencanaan')) {
                            $kategoriClass = 'kategori-perencanaan';
                        } elseif (str_contains($kategoriSlug, 'keputusan')) {
                            $kategoriClass = 'kategori-keputusan';
                        } elseif (str_contains($kategoriSlug, 'regulasi')) {
                            $kategoriClass = 'kategori-regulasi';
                        } elseif (str_contains($kategoriSlug, 'standar')) {
                            $kategoriClass = 'kategori-standar';
                        } elseif (str_contains($kategoriSlug, 'pedoman')) {
                            $kategoriClass = 'kategori-pedoman';
                        }

                        // STATUS
                        $rawStatus = strtoupper($item['status'] ?? 'DRAFT');
                        $isPublished = ($rawStatus === 'PUBLISHED' || $rawStatus === 'DIPUBLIKASIKAN');
                        $statusClass = $isPublished ? 'status-published' : 'status-draft';
                        $statusText  = $isPublished ? 'Dipublikasikan' : 'Draf';
                        ?>

                        <tr>
                            <!-- NO -->
                            <td><?= $no++; ?></td>

                            <!-- NAMA DOKUMEN -->
                            <td>
                                <div class="document-name">
                                    <div class="file-icon <?= $fileType; ?>">
                                        <i class="fas <?= $fileIcon; ?>"></i>
                                    </div>
                                    <div>
                                        <span class="d-block fw-semibold text-dark">
                                            <?= esc($item['judul'] ?? 'Tanpa Judul'); ?>
                                        </span>
                                        <?php if (!empty($file)): ?>
                                            <small class="text-muted" style="font-size:11px;">
                                                <i class="fas fa-paperclip me-1"></i><?= esc($file); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>

                            <!-- KATEGORI -->
                            <td>
                                <span class="category-badge <?= $kategoriClass; ?>">
                                    <?= esc($namaKategori); ?>
                                </span>
                            </td>

                            <!-- TAHUN -->
                            <td>
                                <span class="badge bg-light text-secondary border">
                                    <?= esc($item['tahun'] ?? '-'); ?>
                                </span>
                            </td>

                            <!-- TANGGAL -->
                            <td>
                                <?php if (!empty($item['created_at'])): ?>
                                    <?= date('d M Y', strtotime($item['created_at'])); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>

                            <!-- DILIHAT -->
                            <td>
                                <span title="Jumlah Dilihat">
                                    <i class="fas fa-eye text-muted me-1"></i>
                                    <?= number_format($item['dilihat'] ?? 0); ?>
                                </span>
                            </td>

                            <!-- STATUS -->
                            <td>
                                <span class="status-badge <?= $statusClass; ?>">
                                    <?= $statusText; ?>
                                </span>
                            </td>

                            <!-- AKSI -->
                            <td>
                                <div class="action-buttons">
                                    <!-- LIHAT -->
                                    <?php if (!empty($file)): ?>
                                        <a
                                            href="<?= base_url('uploads/dokumen/' . $file); ?>"
                                            target="_blank"
                                            class="action-btn view"
                                            title="Lihat / Buka File"
                                            style="background: #17a2b8;"
                                        >
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- DOWNLOAD -->
                                    <?php if (!empty($file)): ?>
                                        <a
                                            href="<?= base_url('admin/dokumen/download/' . $item['id']); ?>"
                                            class="action-btn download"
                                            title="Unduh Dokumen"
                                        >
                                            <i class="fas fa-download"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- EDIT -->
                                    <a
                                        href="<?= base_url('admin/dokumen/edit/' . $item['id']); ?>"
                                        class="action-btn edit"
                                        title="Edit Dokumen"
                                    >
                                        <i class="fas fa-pen"></i>
                                    </a>

                                    <!-- DELETE -->
                                    <a
                                        href="<?= base_url('admin/dokumen/delete/' . $item['id']); ?>"
                                        class="action-btn delete"
                                        title="Hapus Dokumen"
                                        onclick="return confirm('Apakah Anda yakin ingin menghapus dokumen ini? File fisik dokumen juga akan dihapus.');"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty-data text-center py-5">
                            <i class="fas fa-folder-open text-muted mb-3" style="font-size: 40px;"></i>
                            <p class="text-muted fw-semibold">
                                <?php if (!empty($search)): ?>
                                    Tidak ada dokumen yang sesuai dengan pencarian "<?= esc($search); ?>".
                                <?php else: ?>
                                    Belum ada dokumen yang tersedia.
                                <?php endif; ?>
                            </p>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PAGINATION -->
        <?php if (isset($pager) && !empty($dokumen)): ?>
            <div class="pagination mt-3">
                <?= $pager->links(); ?>
            </div>
        <?php endif; ?>

        <!-- KATEGORI DOKUMEN -->
        <div class="category-section mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="m-0" style="color: var(--primary-color); font-weight: 700;">
                    <i class="fas fa-folder-open me-2"></i>Kategori Dokumen
                </h3>
                <div>
                    <a href="<?= base_url('admin/kategori-dokumen'); ?>" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="fas fa-list me-1"></i> Kelola Kategori
                    </a>
                    <a href="<?= base_url('admin/kategori-dokumen/create'); ?>" class="btn btn-sm" style="background: var(--primary-color); color: #fff;">
                        <i class="fas fa-plus me-1"></i> Tambah Kategori
                    </a>
                </div>
            </div>

            <div class="category-grid">
                <?php if (!empty($kategori)): ?>
                    <?php foreach ($kategori as $kat): ?>
                        <?php
                        $nama = strtolower($kat['nama_kategori'] ?? '');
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

                        <div class="category-item border p-3 rounded bg-white shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="category-badge <?= $class; ?>">
                                    <?= esc($kat['nama_kategori'] ?? ''); ?>
                                </span>
                                <a href="<?= base_url('admin/dokumen?search=' . urlencode($kat['nama_kategori'])); ?>" class="text-muted" title="Filter dokumen kategori ini" style="font-size:12px;">
                                    <i class="fas fa-filter"></i>
                                </a>
                            </div>

                            <p class="text-muted small mb-0">
                                <?= esc($kat['deskripsi'] ?? 'Dokumen ' . ($kat['nama_kategori'] ?? '')); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">Belum ada kategori dokumen.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<!-- FOOTER -->
<?= $this->include('Admin/layout/footer'); ?>