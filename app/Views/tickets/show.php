<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">E-Ticket</div>
        <h1 class="mb-1"><?= esc($ticket['ticket_code']) ?></h1>
        <p class="text-muted-strong mb-0">Tunjukkan QR Code ini di pintu masuk acara.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('customer/tickets') ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
        <?php if ($emailEnabled && $ticket['status'] !== 'cancelled'): ?>
            <form action="<?= base_url('customer/tickets/' . $ticket['ticket_code'] . '/email') ?>" method="post" class="m-0">
                <?= csrf_field() ?>
                <button class="btn btn-soft btn-sm"><i class="bi bi-envelope me-1"></i>Kirim ke email</button>
            </form>
        <?php endif; ?>
        <a href="<?= base_url('customer/tickets/' . $ticket['ticket_code'] . '/pdf') ?>" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <div class="ticket-stub">
            <div class="ticket-head d-flex justify-content-between align-items-start gap-3">
                <div>
                    <div class="small text-uppercase" style="letter-spacing:.12em;color:rgba(255,255,255,.7)">E-Ticket &middot; TIKETIN</div>
                    <h2 class="text-white mb-1 mt-1"><?= esc($ticket['event_name']) ?></h2>
                    <div class="small" style="color:rgba(255,255,255,.82)">
                        <i class="bi bi-calendar3 me-1"></i><?= tanggal_id($ticket['event_date']) ?>
                        &nbsp; <i class="bi bi-clock ms-2 me-1"></i><?= waktu_id($ticket['start_time']) ?> &ndash; <?= waktu_id($ticket['end_time']) ?> WIB
                    </div>
                    <div class="small" style="color:rgba(255,255,255,.82)"><i class="bi bi-geo-alt me-1"></i><?= esc($ticket['venue']) ?></div>
                </div>
                <div class="text-end"><?= status_badge($ticket['status']) ?></div>
            </div>

            <div class="ticket-body">
                <div class="row g-4 align-items-center">
                    <div class="col-sm-6 text-center text-sm-start">
                        <div class="small text-muted-strong mb-1">Peserta</div>
                        <div class="fw-bold fs-5 mb-3"><?= esc($ticket['attendee_name']) ?></div>
                        <div class="small text-muted-strong mb-1">Kategori Tiket</div>
                        <div class="fw-semibold mb-3"><?= esc($ticket['ticket_name']) ?></div>
                        <div class="small text-muted-strong mb-1">Kode Booking</div>
                        <div class="mono mb-3"><?= esc($ticket['booking_code']) ?></div>
                        <div class="small text-muted-strong mb-1">Kode Tiket</div>
                        <div class="mono"><?= esc($ticket['ticket_code']) ?></div>
                    </div>
                    <div class="col-sm-6 text-center">
                        <div class="qr-frame">
                            <img src="<?= $qr ?>" alt="QR Code <?= esc($ticket['ticket_code']) ?>">
                        </div>
                        <div class="small text-muted-strong mt-2">Satu tiket untuk satu peserta, satu kali check-in.</div>
                    </div>
                </div>

                <div class="ticket-divider"></div>

                <div class="row g-2 small text-muted-strong">
                    <div class="col-sm-6"><i class="bi bi-shield-check me-1"></i>Token QR diverifikasi langsung oleh server.</div>
                    <div class="col-sm-6"><i class="bi bi-clock-history me-1"></i>Diterbitkan <?= tanggal_waktu_id($ticket['issued_at']) ?> WIB.</div>
                </div>
            </div>
        </div>

        <?php if ($ticket['status'] === 'used'): ?>
            <div class="alert alert-secondary mt-3 mb-0"><i class="bi bi-check2-circle me-1"></i>Tiket ini sudah digunakan untuk check-in.</div>
        <?php elseif ($ticket['status'] === 'valid'): ?>
            <div class="alert alert-success mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Tiket aktif. Jangan bagikan QR Code ini kepada orang lain.</div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
