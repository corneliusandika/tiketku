<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Transaksi</div>
        <h1 class="mb-1">Data Pemesanan</h1>
        <p class="text-muted-strong mb-0">Seluruh booking tiket pada acara yang Anda kelola.</p>
    </div>
</div>

<form class="card mb-3" method="get">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-lg-5">
                <label class="form-label">Cari</label>
                <input type="search" name="q" class="form-control" value="<?= esc($search) ?>" placeholder="Kode booking, nama acara, atau pemesan">
            </div>
            <div class="col-lg-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <?php foreach (['pending' => 'Menunggu', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'refunded' => 'Refund'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 d-grid">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Kode</th><th>Acara</th><th>Pemesan</th><th>Total</th><th>Status</th><th>Tanggal</th><th class="text-end"></th></tr></thead>
            <tbody>
            <?php if ($bookings === []): ?>
                <tr><td colspan="7" class="text-center text-muted-strong py-4">Belum ada data booking.</td></tr>
            <?php endif; ?>
            <?php foreach ($bookings as $row): ?>
                <tr>
                    <td class="mono small fw-semibold"><?= esc($row['booking_code']) ?></td>
                    <td class="small"><?= esc($row['event_name']) ?></td>
                    <td class="small">
                        <div><?= esc($row['customer_name']) ?></div>
                        <div class="text-muted-strong"><?= esc($row['customer_email']) ?></div>
                    </td>
                    <td class="small fw-semibold text-nowrap"><?= rupiah($row['total_amount']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td class="small text-muted-strong"><?= tanggal_waktu_id($row['booking_date']) ?></td>
                    <td class="text-end"><a href="<?= base_url('admin/bookings/' . $row['booking_code']) ?>" class="btn btn-sm btn-soft">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
