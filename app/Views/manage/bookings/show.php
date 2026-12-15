<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Detail Booking</div>
        <h1 class="mb-1"><?= esc($booking['booking_code']) ?></h1>
        <p class="text-muted-strong mb-0"><?= esc($booking['event_name']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/bookings') ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
        <?php if (in_array($booking['status'], ['paid', 'refunded'], true)): ?>
            <a href="<?= base_url('admin/bookings/' . $booking['booking_code'] . '/receipt') ?>" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-arrow-down me-1"></i>Bukti transaksi</a>
        <?php endif; ?>
        <?= status_badge($booking['status']) ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-person me-1"></i> Data Pemesan</div>
            <div class="card-body">
                <div class="row g-2 small">
                    <div class="col-sm-6"><span class="text-muted-strong">Nama:</span> <span class="fw-semibold"><?= esc($booking['customer_name']) ?></span></div>
                    <div class="col-sm-6"><span class="text-muted-strong">Email:</span> <?= esc($booking['customer_email']) ?></div>
                    <div class="col-sm-6"><span class="text-muted-strong">Tanggal booking:</span> <?= tanggal_waktu_id($booking['booking_date']) ?></div>
                    <div class="col-sm-6"><span class="text-muted-strong">Batas bayar:</span> <?= tanggal_waktu_id($booking['expired_at']) ?></div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-ticket-perforated me-1"></i> Rincian Tiket</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Kategori</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($booking['items'] as $item): ?>
                        <tr>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($item['ticket_name']) ?></div>
                                <?php $people = json_decode((string) ($item['attendees'] ?? ''), true); ?>
                                <?php if (is_array($people) && $people !== []): ?>
                                    <div class="text-muted-strong"><?= esc(implode(', ', array_map(static fn ($p) => $p['name'] ?? '-', $people))) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-end text-nowrap"><?= rupiah($item['unit_price']) ?></td>
                            <td class="small text-center"><?= (int) $item['quantity'] ?></td>
                            <td class="small text-end fw-semibold text-nowrap"><?= rupiah($item['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-end small text-muted-strong">Subtotal</td><td class="text-end small text-nowrap"><?= rupiah($booking['subtotal']) ?></td></tr>
                        <tr><td colspan="3" class="text-end small text-muted-strong">Biaya admin</td><td class="text-end small text-nowrap"><?= rupiah($booking['admin_fee']) ?></td></tr>
                        <tr class="table-light"><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold text-primary text-nowrap"><?= rupiah($booking['total_amount']) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($tickets !== []): ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-qr-code me-1"></i> E-Ticket Diterbitkan</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Kode Tiket</th><th>Peserta</th><th>Status</th><th>Diterbitkan</th></tr></thead>
                        <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td class="mono small"><?= esc($ticket['ticket_code']) ?></td>
                                <td class="small">
                                    <div><?= esc($ticket['attendee_name']) ?></div>
                                    <div class="text-muted-strong"><?= esc($ticket['attendee_email'] ?? '-') ?></div>
                                </td>
                                <td><?= status_badge($ticket['status']) ?></td>
                                <td class="small text-muted-strong"><?= tanggal_waktu_id($ticket['issued_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php
        $usedCount = count(array_filter($tickets, static fn ($t) => $t['status'] === 'used'));
        ?>
        <?php if ($booking['status'] === 'paid'): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-arrow-counterclockwise me-1"></i> Refund</div>
                <div class="card-body">
                    <?php if ($usedCount > 0): ?>
                        <p class="small text-muted-strong mb-0"><?= $usedCount ?> tiket pada booking ini sudah dipakai check-in, jadi refund tidak bisa diproses.</p>
                    <?php else: ?>
                        <p class="small text-muted-strong">Refund membatalkan semua e-ticket, mengembalikan kuota tiket, dan mengubah status pembayaran menjadi Refunded. Pengembalian dana ke pelanggan diproses di luar sistem.</p>
                        <form action="<?= base_url('admin/bookings/' . $booking['booking_code'] . '/refund') ?>" method="post" onsubmit="return confirm('Proses refund booking ini? Semua e-ticket akan dibatalkan.')">
                            <?= csrf_field() ?>
                            <button class="btn btn-soft text-danger w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Proses refund</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><i class="bi bi-credit-card me-1"></i> Pembayaran</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if ($payments === []): ?>
                        <div class="p-4 small text-muted-strong text-center">Belum ada pembayaran.</div>
                    <?php endif; ?>
                    <?php foreach ($payments as $payment): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <span class="mono small fw-semibold"><?= esc($payment['payment_reference']) ?></span>
                                <?= status_badge($payment['payment_status']) ?>
                            </div>
                            <div class="small text-muted-strong mb-1"><?= payment_method_label($payment['payment_method']) ?> &middot; <?= rupiah($payment['amount']) ?></div>
                            <?php if ($payment['paid_at']): ?>
                                <div class="small text-muted-strong">Dibayar <?= tanggal_waktu_id($payment['paid_at']) ?></div>
                            <?php endif; ?>
                            <?php if ($payment['payment_status'] === 'pending' && $booking['status'] === 'pending'): ?>
                                <form action="<?= base_url('admin/payments/' . $payment['id'] . '/verify') ?>" method="post" class="mt-2" onsubmit="return confirm('Verifikasi pembayaran ini secara manual?')">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-primary w-100"><i class="bi bi-check2-circle me-1"></i>Verifikasi manual</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
