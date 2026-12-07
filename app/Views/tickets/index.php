<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Tiket Digital</div>
        <h1 class="mb-1">Tiket Saya</h1>
        <p class="text-muted-strong mb-0">Tunjukkan QR Code ke petugas saat memasuki acara.</p>
    </div>
    <a href="<?= base_url('events') ?>" class="btn btn-accent btn-sm"><i class="bi bi-compass me-1"></i>Cari acara</a>
</div>

<?php if ($tickets === []): ?>
    <div class="card"><div class="empty-state">
        <i class="bi bi-ticket-perforated"></i>
        <h4>Belum ada tiket</h4>
        <p class="mb-0">E-ticket akan muncul otomatis setelah pembayaran terverifikasi.</p>
    </div></div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($tickets as $ticket): ?>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge text-bg-light border"><?= esc($ticket['ticket_name']) ?></span>
                            <?= status_badge($ticket['status']) ?>
                        </div>
                        <h4 class="mb-1"><?= esc($ticket['event_name']) ?></h4>
                        <div class="small text-muted-strong mb-1"><i class="bi bi-calendar3 me-1"></i><?= tanggal_id($ticket['event_date']) ?> &middot; <?= waktu_id($ticket['start_time']) ?> WIB</div>
                        <div class="small text-muted-strong mb-3"><i class="bi bi-geo-alt me-1"></i><?= esc($ticket['venue']) ?></div>
                        <div class="small mb-1"><span class="text-muted-strong">Peserta:</span> <span class="fw-semibold"><?= esc($ticket['attendee_name']) ?></span></div>
                        <div class="small mb-3"><span class="text-muted-strong">Kode:</span> <span class="mono"><?= esc($ticket['ticket_code']) ?></span></div>
                        <div class="d-flex gap-2">
                            <a href="<?= base_url('customer/tickets/' . $ticket['ticket_code']) ?>" class="btn btn-primary btn-sm flex-grow-1">Lihat QR</a>
                            <a href="<?= base_url('customer/tickets/' . $ticket['ticket_code'] . '/pdf') ?>" class="btn btn-soft btn-sm"><i class="bi bi-download"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
