<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Keuangan</div>
        <h1 class="mb-1">Data Pembayaran</h1>
        <p class="text-muted-strong mb-0">Percobaan pembayaran dari seluruh transaksi.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach (['' => 'Semua', 'pending' => 'Menunggu', 'paid' => 'Lunas', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa', 'refunded' => 'Refund'] as $key => $label): ?>
        <a class="chip <?= $status === $key ? 'is-active' : '' ?>" href="<?= base_url('admin/payments' . ($key !== '' ? '?status=' . $key : '')) ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Referensi</th><th>Booking</th><th>Acara</th><th>Pemesan</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th>Dibayar</th></tr></thead>
            <tbody>
            <?php if ($payments === []): ?>
                <tr><td colspan="8" class="text-center text-muted-strong py-4">Belum ada data pembayaran.</td></tr>
            <?php endif; ?>
            <?php foreach ($payments as $row): ?>
                <tr>
                    <td class="mono small"><?= esc($row['payment_reference']) ?></td>
                    <td class="mono small"><a href="<?= base_url('admin/bookings/' . $row['booking_code']) ?>"><?= esc($row['booking_code']) ?></a></td>
                    <td class="small"><?= esc($row['event_name'] ?? '-') ?></td>
                    <td class="small"><?= esc($row['customer_name'] ?? '-') ?></td>
                    <td class="small"><?= payment_method_label($row['payment_method']) ?></td>
                    <td class="small text-end fw-semibold text-nowrap"><?= rupiah($row['amount']) ?></td>
                    <td><?= status_badge($row['payment_status']) ?></td>
                    <td class="small text-muted-strong"><?= $row['paid_at'] ? tanggal_waktu_id($row['paid_at']) : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
