<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Master Data</div>
        <h1 class="mb-1">Kategori Acara</h1>
        <p class="text-muted-strong mb-0">Kategori yang digunakan saat membuat acara.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Kategori</th><th>Deskripsi</th><th class="text-end"></th></tr></thead>
                    <tbody>
                    <?php if ($categories === []): ?>
                        <tr><td colspan="3" class="text-center text-muted-strong py-4">Belum ada kategori.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td class="small fw-semibold"><?= esc($category['category_name']) ?></td>
                            <td class="small text-muted-strong"><?= esc($category['description'] ?? '-') ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-soft" data-bs-toggle="modal" data-bs-target="#editCategory<?= $category['id'] ?>"><i class="bi bi-pencil"></i></button>
                                <form action="<?= base_url('admin/categories/' . $category['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button class="btn btn-sm btn-soft text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php foreach ($categories as $category): ?>
            <div class="modal fade" id="editCategory<?= $category['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="<?= base_url('admin/categories/' . $category['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_method" value="PUT">
                            <div class="modal-header">
                                <h4 class="modal-title">Edit Kategori</h4>
                                <button class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Nama kategori</label>
                                    <input type="text" class="form-control" name="category_name" value="<?= esc($category['category_name']) ?>" required>
                                </div>
                                <div>
                                    <label class="form-label">Deskripsi</label>
                                    <textarea class="form-control" name="description" rows="3"><?= esc($category['description'] ?? '') ?></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                                <button class="btn btn-primary">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-1"></i> Tambah Kategori</div>
            <div class="card-body">
                <form action="<?= base_url('admin/categories') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Nama kategori</label>
                        <input type="text" class="form-control" name="category_name" required placeholder="Contoh: Seminar & Workshop">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Deskripsi singkat kategori"></textarea>
                    </div>
                    <button class="btn btn-primary w-100">Tambah kategori</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
