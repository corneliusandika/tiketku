<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Pembayaran</div>
        <h1 class="mb-1"><?= esc($payment['payment_reference']) ?></h1>
        <p class="text-muted-strong mb-0"><?= esc($event['event_name'] ?? 'Acara') ?> &middot; <?= esc($booking['booking_code']) ?></p>
    </div>
    <?= status_badge($payment['payment_status']) ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-receipt me-1"></i> Ringkasan Tagihan</div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-1 small"><span class="text-muted-strong">Nominal tagihan</span><span class="fw-bold text-primary"><?= rupiah($payment['amount']) ?></span></div>
                <div class="d-flex justify-content-between py-1 small"><span class="text-muted-strong">Metode</span><span><?= payment_method_label($payment['payment_method']) ?></span></div>
                <div class="d-flex justify-content-between py-1 small"><span class="text-muted-strong">Dibuat</span><span><?= tanggal_waktu_id($payment['created_at']) ?></span></div>
                <div class="d-flex justify-content-between py-1 small"><span class="text-muted-strong">Batas bayar</span><span><?= tanggal_waktu_id($booking['expired_at']) ?></span></div>
            </div>
        </div>

        <?php if ($payment['payment_status'] === 'pending'): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-info-circle me-1"></i> Instruksi Pembayaran</div>
                <div class="card-body">
                    <?php if ($payment['payment_method'] === 'virtual_account'): ?>
                        <p class="small mb-2">Transfer ke Virtual Account berikut:</p>
                        <div class="p-3 rounded-3 bg-light mono fw-bold fs-5">8808 <?= str_pad((string) $payment['id'], 12, '0', STR_PAD_LEFT) ?></div>
                    <?php elseif ($payment['payment_method'] === 'qris'): ?>
                        <p class="small mb-2">Pindai kode QRIS menggunakan aplikasi bank atau e-wallet Anda.</p>
                        <div class="p-4 rounded-3 bg-light text-center">
                            <i class="bi bi-qr-code display-3 text-primary"></i>
                            <div class="small text-muted-strong mt-1">QRIS &middot; <?= rupiah($payment['amount']) ?></div>
                        </div>
                    <?php elseif ($payment['payment_method'] === 'ewallet'): ?>
                        <p class="small mb-2">Kirim pembayaran ke akun e-wallet berikut:</p>
                        <div class="p-3 rounded-3 bg-light mono fw-bold fs-5">0812-0000-<?= str_pad((string) $payment['id'], 4, '0', STR_PAD_LEFT) ?></div>
                    <?php else: ?>
                        <p class="small mb-2">Transfer bank manual ke:</p>
                        <div class="p-3 rounded-3 bg-light small">
                            <div class="d-flex justify-content-between py-1"><span class="text-muted-strong">Bank</span><span class="fw-semibold">Bank Nusantara</span></div>
                            <div class="d-flex justify-content-between py-1"><span class="text-muted-strong">No. Rekening</span><span class="mono">123-00-<?= str_pad((string) $payment['id'], 6, '0', STR_PAD_LEFT) ?></span></div>
                            <div class="d-flex justify-content-between py-1"><span class="text-muted-strong">Atas Nama</span><span class="fw-semibold">PT Tiketin Digital</span></div>
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-light border small mt-3 mb-0">
                        <i class="bi bi-shield-check me-1 text-success"></i>
                        Pembayaran diverifikasi otomatis melalui callback gateway. E-ticket diterbitkan segera setelah status berubah menjadi lunas.
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($payment['payment_status'] === 'paid'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill me-1"></i>
                Pembayaran sudah lunas pada <?= tanggal_waktu_id($payment['paid_at']) ?> WIB. E-ticket Anda sudah diterbitkan.
            </div>
            <a href="<?= base_url('customer/bookings/' . $booking['booking_code']) ?>" class="btn btn-primary">Lihat e-ticket</a>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if ($isSimulation && $payment['payment_status'] === 'pending'): ?>
            <div class="card border-warning-subtle mb-3">
                <div class="card-header text-warning-emphasis"><i class="bi bi-bezier2 me-1"></i> Simulasi Gateway</div>
                <div class="card-body">
                    <p class="small text-muted-strong">Lingkungan pengembangan: kirim callback pembayaran berhasil tanpa gateway sungguhan.</p>
                    <form action="<?= base_url('customer/payments/' . $payment['payment_reference'] . '/simulate') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-accent w-100"><i class="bi bi-lightning-charge me-1"></i>Simulasikan pembayaran lunas</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><i class="bi bi-terminal me-1"></i> Integrasi Webhook</div>
            <div class="card-body">
                <p class="small text-muted-strong">Endpoint callback untuk payment gateway:</p>
                <div class="p-2 rounded-2 bg-light mono small mb-2">POST <?= base_url('webhooks/payment') ?></div>
                <p class="small mb-1">Header signature:</p>
                <div class="p-2 rounded-2 bg-light mono small mb-2">X-Payment-Signature: HMAC-SHA256</div>
                <p class="small text-muted-strong mb-0">
                    Payload: <span class="mono">reference</span>, <span class="mono">status</span>, <span class="mono">amount</span>, <span class="mono">event_id</span>.
                    Signature dihitung dari <span class="mono">reference|status|amount</span>.
                </p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
