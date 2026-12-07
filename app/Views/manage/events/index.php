<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Pengelolaan</div>
        <h1 class="mb-1">Kelola Acara</h1>
        <p class="text-muted-strong mb-0">Buat, terbitkan, dan pantau acara Anda.</p>
    </div>
    <a href="<?= base_url('admin/events/new') ?>" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Tambah acara</a>
</div>

<form class="card mb-3" method="get">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-lg-4">
                <label class="form-label">Cari acara</label>
                <input type="search" name="q" class="form-control" value="<?= esc($search) ?>" placeholder="Nama acara">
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
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <?php foreach (['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 d-grid">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr><th>Acara</th><th>Kategori</th><th>Jadwal</th><th>Lokasi</th><th>Tiket</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php if ($events === []): ?>
                <tr><td colspan="7"><div class="empty-state py-5">
                    <i class="bi bi-calendar-plus"></i>
                    <h4>Belum ada acara</h4>
                    <p class="mb-0">Mulai dengan membuat acara pertama Anda.</p>
                </div></td></tr>
            <?php endif; ?>
            <?php foreach ($events as $event): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= poster_url($event['poster']) ?>" alt="" width="44" height="34" class="rounded-2" style="object-fit:cover">
                            <div class="min-w-0">
                                <div class="fw-semibold small text-truncate" style="max-width:220px"><?= esc($event['event_name']) ?></div>
                                <div class="small text-muted-strong"><?= esc($event['organizer_name'] ?? '-') ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="small text-muted-strong"><?= esc($event['category_name'] ?? '-') ?></td>
                    <td class="small text-muted-strong">
                        <?= tanggal_id($event['event_date'], false) ?>
                        <div><?= waktu_id($event['start_time']) ?>-<?= waktu_id($event['end_time']) ?> WIB</div>
                    </td>
                    <td class="small text-muted-strong"><?= esc($event['venue']) ?></td>
                    <td class="small"><span class="badge text-bg-light border"><?= (int) $event['tickets_count'] ?> kategori</span></td>
                    <td><?= status_badge($event['status']) ?></td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-soft" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li><a class="dropdown-item small" href="<?= base_url('admin/events/' . $event['id'] . '/edit') ?>"><i class="bi bi-pencil-square me-2"></i>Edit acara</a></li>
                                <li><a class="dropdown-item small" href="<?= base_url('admin/events/' . $event['id'] . '/tickets') ?>"><i class="bi bi-ticket-perforated me-2"></i>Kategori tiket</a></li>
                                <li><a class="dropdown-item small" href="<?= base_url('admin/events/' . $event['id'] . '/officers') ?>"><i class="bi bi-person-badge me-2"></i>Petugas</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <?php foreach (['published' => 'Terbitkan', 'draft' => 'Jadikan draf', 'archived' => 'Arsipkan'] as $key => $label): ?>
                                    <?php if ($event['status'] !== $key): ?>
                                        <li>
                                            <form action="<?= base_url('admin/events/' . $event['id'] . '/status') ?>" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="<?= $key ?>">
                                                <button class="dropdown-item small"><?= $label ?></button>
                                            </form>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <li>
                                    <form action="<?= base_url('admin/events/' . $event['id']) ?>" method="post" onsubmit="return confirm('Hapus acara ini? Data transaksi tetap tersimpan.')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button class="dropdown-item small text-danger"><i class="bi bi-trash me-2"></i>Hapus</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
