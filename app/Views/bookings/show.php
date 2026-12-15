<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Detail Transaksi</div>
        <h1 class="mb-1"><?= esc($booking['booking_code']) ?></h1>
        <p class="text-muted-strong mb-0">Dibuat <?= tanggal_waktu_id($booking['booking_date']) ?> WIB</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('customer/bookings') ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
        <?php if (in_array($booking['status'], ['paid', 'refunded'], true)): ?>
            <a href="<?= base_url('customer/bookings/' . $booking['booking_code'] . '/receipt') ?>" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-arrow-down me-1"></i>Bukti transaksi</a>
        <?php endif; ?>
        <?= status_badge($booking['status']) ?>
    </div>
</div>

<?php if ($booking['status'] === 'pending'): ?>
    <div class="alert alert-warning d-flex gap-2 align-items-start">
        <i class="bi bi-hourglass-split mt-1"></i>
        <div>
            Selesaikan pembayaran sebelum <strong><?= tanggal_waktu_id($booking['expired_at']) ?> WIB</strong>.
            Booking otomatis dibatalkan dan stok dilepas jika melewati batas waktu.
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-calendar-event me-1"></i> Informasi Acara</div>
            <div class="card-body">
                <h3 class="mb-2"><?= esc($booking['event_name']) ?></h3>
                <div class="row g-2 small text-muted-strong">
                    <div class="col-sm-6"><i class="bi bi-calendar3 me-1"></i><?= tanggal_id($booking['event_date']) ?></div>
                    <div class="col-sm-6"><i class="bi bi-clock me-1"></i><?= waktu_id($booking['start_time']) ?> WIB</div>
                    <div class="col-12"><i class="bi bi-geo-alt me-1"></i><?= esc($booking['venue']) ?></div>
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
                                    <div class="text-muted-strong">
                                        <?= esc(implode(', ', array_map(static fn ($p) => $p['name'] ?? '-', $people))) ?>
                                    </div>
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
                        <?php if ((float) $booking['discount'] > 0): ?>
                            <tr><td colspan="3" class="text-end small text-muted-strong">Diskon</td><td class="text-end small text-success text-nowrap">- <?= rupiah($booking['discount']) ?></td></tr>
                        <?php endif; ?>
                        <tr class="table-light"><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold text-primary text-nowrap"><?= rupiah($booking['total_amount']) ?></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($eTickets !== []): ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-qr-code me-1"></i> E-Ticket Terbit</div>
                <div class="list-group list-group-flush">
                    <?php foreach ($eTickets as $ticket): ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2"
                           href="<?= base_url('customer/tickets/' . $ticket['ticket_code']) ?>">
                            <div>
                                <div class="small fw-semibold"><?= esc($ticket['attendee_name']) ?></div>
                                <div class="small text-muted-strong mono"><?= esc($ticket['ticket_code']) ?></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <?= status_badge($ticket['status']) ?>
                                <i class="bi bi-chevron-right text-muted-strong"></i>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if ($booking['status'] === 'pending'): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-credit-card me-1"></i> Pilih Pembayaran</div>
                <div class="card-body">
                    <?php $hasPending = false; foreach ($payments as $payment) { if ($payment['payment_status'] === 'pending') { $hasPending = true; } } ?>

                    <?php if ($hasPending): ?>
                        <?php foreach ($payments as $payment): ?>
                            <?php if ($payment['payment_status'] !== 'pending') { continue; } ?>
                            <div class="border rounded-3 p-3 mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted-strong">Referensi</span>
                                    <span class="mono"><?= esc($payment['payment_reference']) ?></span>
                                </div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted-strong">Metode</span>
                                    <span><?= payment_method_label($payment['payment_method']) ?></span>
                                </div>
                                <div class="d-flex justify-content-between small fw-semibold">
                                    <span>Nominal</span>
                                    <span class="text-primary"><?= rupiah($payment['amount']) ?></span>
                                </div>
                                <a href="<?= base_url('customer/payments/' . $payment['payment_reference']) ?>" class="btn btn-primary btn-sm w-100 mt-2">Lihat instruksi</a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <form action="<?= base_url('customer/payments') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_code" value="<?= esc($booking['booking_code']) ?>">
                            <label class="form-label">Metode pembayaran</label>
                            <?php foreach ($paymentMethods as $key => $label): ?>
                                <div class="form-check border rounded-3 p-2 mb-2 ps-5">
                                    <input class="form-check-input" type="radio" name="payment_method" id="method-<?= $key ?>" value="<?= $key ?>" required>
                                    <label class="form-check-label small fw-semibold" for="method-<?= $key ?>"><?= esc($label) ?></label>
                                </div>
                            <?php endforeach; ?>
                            <button class="btn btn-accent w-100 mt-2"><i class="bi bi-credit-card me-1"></i>Buat tagihan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <form action="<?= base_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" method="post"
                          onsubmit="return confirm('Batalkan booking ini? Stok tiket akan dilepas.')">
                        <?= csrf_field() ?>
                        <button class="btn btn-soft w-100 text-danger"><i class="bi bi-x-circle me-1"></i>Batalkan booking</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i> Histori Pembayaran</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if ($payments === []): ?>
                        <div class="p-4 small text-muted-strong text-center">Belum ada percobaan pembayaran.</div>
                    <?php endif; ?>
                    <?php foreach ($payments as $payment): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="small fw-semibold mono"><?= esc($payment['payment_reference']) ?></div>
                                <div class="small text-muted-strong"><?= payment_method_label($payment['payment_method']) ?> &middot; <?= rupiah($payment['amount']) ?></div>
                            </div>
                            <?= status_badge($payment['payment_status']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
