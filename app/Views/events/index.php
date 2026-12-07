<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Jelajah</div>
        <h1 class="mb-1">Daftar Acara</h1>
        <p class="text-muted-strong mb-0"><?= count($events) ?> acara ditemukan<?= $search !== '' ? ' untuk "' . esc($search) . '"' : '' ?>.</p>
    </div>
</div>

<form class="card mb-4" method="get" action="<?= base_url('events') ?>">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-lg-4">
                <label class="form-label">Cari acara</label>
                <input type="search" name="q" class="form-control" placeholder="Nama acara, lokasi, atau alamat" value="<?= esc($search) ?>">
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label">Kategori</label>
                <select name="category" class="form-select">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category === (int) $cat['id'] ? 'selected' : '' ?>><?= esc($cat['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label">Urutkan</label>
                <select name="sort" class="form-select">
                    <option value="date" <?= $sort === 'date' ? 'selected' : '' ?>>Tanggal terdekat</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                    <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>Harga terendah</option>
                </select>
            </div>
            <div class="col-lg-2 d-grid">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
            </div>
        </div>
    </div>
</form>

<?php if ($events === []): ?>
    <div class="card"><div class="empty-state">
        <i class="bi bi-search"></i>
        <h4>Tidak ada acara ditemukan</h4>
        <p class="mb-0">Coba kata kunci lain atau reset filter.</p>
    </div></div>
<?php else: ?>
    <div class="row g-3 g-lg-4">
        <?php foreach ($events as $event): ?>
            <?= view('partials/event_card', ['event' => $event]) ?>
        <?php endforeach; ?>
    </div>

    <div class="mt-4">
        <?= $pager->links() ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
