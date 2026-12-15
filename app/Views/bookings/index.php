<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Transaksi</div>
        <h1 class="mb-1">Riwayat Pemesanan</h1>
        <p class="text-muted-strong mb-0">Semua booking tiket Anda beserta statusnya.</p>
    </div>
    <a href="<?= base_url('events') ?>" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Pesan tiket baru</a>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php
    $tabs = [
        ''          => 'Semua',
        'pending'   => 'Menunggu',
        'paid'      => 'Lunas',
        'expired'   => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
    ];
    ?>
    <?php foreach ($tabs as $key => $label): ?>
        <a class="chip <?= $status === $key ? 'is-active' : '' ?>"
           href="<?= base_url('customer/bookings' . ($key !== '' ? '?status=' . $key : '')) ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr><th>Kode Booking</th><th>Acara</th><th>Tanggal Acara</th><th>Total</th><th>Status</th><th>Batas Bayar</th><th></th></tr>
            </thead>
            <tbody>
            <?php if ($bookings === []): ?>
                <tr><td colspan="7"><div class="empty-state py-5">
                    <i class="bi bi-receipt"></i>
                    <h4>Belum ada pemesanan</h4>
                    <p class="mb-0">Yuk cari acara dan pesan tiket pertamamu.</p>
                </div></td></tr>
            <?php endif; ?>
            <?php foreach ($bookings as $row): ?>
                <tr>
                    <td><span class="mono small fw-semibold"><?= esc($row['booking_code']) ?></span></td>
                    <td class="small">
                        <div class="fw-semibold"><?= esc($row['event_name']) ?></div>
                        <div class="text-muted-strong"><?= esc($row['venue']) ?></div>
                    </td>
                    <td class="small text-muted-strong"><?= tanggal_id($row['event_date'], false) ?></td>
                    <td class="small fw-semibold text-nowrap"><?= rupiah($row['total_amount']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td class="small text-muted-strong"><?= $row['status'] === 'pending' ? tanggal_waktu_id($row['expired_at']) : '-' ?></td>
                    <td class="text-end">
                        <a href="<?= base_url('customer/bookings/' . $row['booking_code']) ?>" class="btn btn-sm btn-soft">Detail</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
