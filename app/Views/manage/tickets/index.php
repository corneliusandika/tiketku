<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow"><?= esc($event['event_name']) ?></div>
        <h1 class="mb-1">Kategori Tiket</h1>
        <p class="text-muted-strong mb-0">Atur harga, kuota, batas pembelian, dan periode penjualan.</p>
    </div>
    <a href="<?= base_url('admin/events/' . $event['id'] . '/edit') ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali ke acara</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-check me-1"></i> Daftar Kategori</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Nama</th><th class="text-end">Harga</th><th class="text-center">Kuota</th><th class="text-center">Terjual</th><th class="text-center">Sisa</th><th>Periode</th><th>Status</th><th class="text-end"></th></tr>
                    </thead>
                    <tbody>
                    <?php if ($tickets === []): ?>
                        <tr><td colspan="8" class="text-center text-muted-strong py-4 small">Belum ada kategori tiket.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td>
                                <div class="small fw-semibold"><?= esc($ticket['ticket_name']) ?></div>
                                <div class="small text-muted-strong">Maks <?= (int) $ticket['max_per_order'] ?> per transaksi</div>
                            </td>
                            <td class="small text-end fw-semibold text-nowrap"><?= rupiah($ticket['price']) ?></td>
                            <td class="small text-center"><?= (int) $ticket['quota'] ?></td>
                            <td class="small text-center"><?= (int) $ticket['sold_qty'] ?></td>
                            <td class="small text-center">
                                <span class="badge text-bg-<?= available_stock($ticket) > 0 ? 'light border' : 'secondary' ?>"><?= available_stock($ticket) ?></span>
                            </td>
                            <td class="small text-muted-strong">
                                <?= $ticket['sale_start'] ? tanggal_waktu_id($ticket['sale_start']) : 'Tanpa batas' ?>
                                <div>s/d <?= $ticket['sale_end'] ? tanggal_waktu_id($ticket['sale_end']) : 'Tanpa batas' ?></div>
                            </td>
                            <td><?= status_badge($ticket['status']) ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-soft" data-bs-toggle="modal" data-bs-target="#editTicket<?= $ticket['id'] ?>"><i class="bi bi-pencil"></i></button>
                                <form action="<?= base_url('admin/tickets/' . $ticket['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori tiket ini?')">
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

        <?php foreach ($tickets as $ticket): ?>
            <div class="modal fade" id="editTicket<?= $ticket['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="<?= base_url('admin/tickets/' . $ticket['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_method" value="PUT">
                            <div class="modal-header">
                                <h4 class="modal-title">Edit <?= esc($ticket['ticket_name']) ?></h4>
                                <button class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Nama kategori</label>
                                        <input type="text" class="form-control" name="ticket_name" value="<?= esc($ticket['ticket_name']) ?>" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Harga (Rp)</label>
                                        <input type="number" class="form-control" name="price" value="<?= (float) $ticket['price'] ?>" min="0" step="500" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Kuota</label>
                                        <input type="number" class="form-control" name="quota" value="<?= (int) $ticket['quota'] ?>" min="<?= (int) $ticket['sold_qty'] + (int) $ticket['reserved_qty'] ?>" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Maks per transaksi</label>
                                        <input type="number" class="form-control" name="max_per_order" value="<?= (int) $ticket['max_per_order'] ?>" min="1" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status">
                                            <option value="active" <?= $ticket['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                                            <option value="inactive" <?= $ticket['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Mulai penjualan</label>
                                        <input type="datetime-local" class="form-control" name="sale_start" value="<?= $ticket['sale_start'] ? date('Y-m-d\TH:i', strtotime($ticket['sale_start'])) : '' ?>">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Akhir penjualan</label>
                                        <input type="datetime-local" class="form-control" name="sale_end" value="<?= $ticket['sale_end'] ? date('Y-m-d\TH:i', strtotime($ticket['sale_end'])) : '' ?>">
                                    </div>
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

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-1"></i> Tambah Kategori</div>
            <div class="card-body">
                <form action="<?= base_url('admin/events/' . $event['id'] . '/tickets') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Nama kategori</label>
                        <input type="text" class="form-control" name="ticket_name" required placeholder="Early Bird / Regular / VIP">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Harga (Rp)</label>
                            <input type="number" class="form-control" name="price" min="0" step="500" required placeholder="150000">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Kuota</label>
                            <input type="number" class="form-control" name="quota" min="1" required placeholder="100">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Maks pembelian per transaksi</label>
                        <input type="number" class="form-control" name="max_per_order" min="1" value="5">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mulai penjualan</label>
                        <input type="datetime-local" class="form-control" name="sale_start">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Akhir penjualan</label>
                        <input type="datetime-local" class="form-control" name="sale_end">
                    </div>
                    <button class="btn btn-primary w-100">Tambah kategori</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
