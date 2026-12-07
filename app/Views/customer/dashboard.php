<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Akun Saya</div>
        <h1 class="mb-1">Halo, <?= esc(explode(' ', $currentUser['name'])[0]) ?></h1>
        <p class="text-muted-strong mb-0">Ringkasan pesanan dan tiket aktif Anda.</p>
    </div>
    <a href="<?= base_url('events') ?>" class="btn btn-accent btn-sm"><i class="bi bi-compass me-1"></i>Cari acara</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Total Pengeluaran</div>
                    <div class="stat-value"><?= rupiah($totalSpent) ?></div>
                    <div class="small text-muted-strong">Pembayaran lunas</div>
                </div>
                <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="stat-card is-accent">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Tiket Aktif</div>
                    <div class="stat-value"><?= (int) $totalPaid ?></div>
                    <div class="small text-muted-strong">Siap digunakan check-in</div>
                </div>
                <div class="stat-icon"><i class="bi bi-qr-code"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Total Tiket</div>
                    <div class="stat-value"><?= (int) $totalTicket ?></div>
                    <div class="small text-muted-strong">Termasuk yang sudah terpakai</div>
                </div>
                <div class="stat-icon"><i class="bi bi-ticket-perforated"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-receipt me-1"></i> Pemesanan Terakhir</span>
                <a href="<?= base_url('customer/bookings') ?>" class="small">Lihat semua</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if ($bookings === []): ?>
                        <div class="p-4 text-center text-muted-strong small">Belum ada pemesanan. <a href="<?= base_url('events') ?>">Cari acara</a>.</div>
                    <?php endif; ?>
                    <?php foreach ($bookings as $row): ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3" href="<?= base_url('customer/bookings/' . $row['booking_code']) ?>">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate small"><?= esc($row['event_name']) ?></div>
                                <div class="small text-muted-strong"><?= esc($row['booking_code']) ?> &middot; <?= tanggal_id($row['event_date'], false) ?></div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="small fw-semibold text-nowrap"><?= rupiah($row['total_amount']) ?></div>
                                <?= status_badge($row['status']) ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-qr-code me-1"></i> E-Ticket</span>
                <a href="<?= base_url('customer/tickets') ?>" class="small">Lihat semua</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if ($tickets === []): ?>
                        <div class="p-4 text-center text-muted-strong small">Tiket akan muncul setelah pembayaran terverifikasi.</div>
                    <?php endif; ?>
                    <?php foreach ($tickets as $ticket): ?>
                        <a class="list-group-item list-group-item-action" href="<?= base_url('customer/tickets/' . $ticket['ticket_code']) ?>">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate small"><?= esc($ticket['event_name']) ?></div>
                                    <div class="small text-muted-strong"><?= esc($ticket['ticket_name']) ?> &middot; <?= esc($ticket['attendee_name']) ?></div>
                                </div>
                                <?= status_badge($ticket['status']) ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
