<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Sistem</div>
        <h1 class="mb-1">Pengaturan</h1>
        <p class="text-muted-strong mb-0">Konfigurasi transaksi yang berlaku untuk seluruh acara.</p>
    </div>
</div>

<?php $enabled = old('enabled_payment_methods', $config->enabledPaymentMethods); ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-sliders me-1"></i> Transaksi</div>
            <div class="card-body">
                <form action="<?= base_url('admin/settings') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="admin_fee">Biaya admin per booking (Rp)</label>
                            <input type="number" class="form-control" id="admin_fee" name="admin_fee" min="0" max="1000000" step="500"
                                   value="<?= esc(old('admin_fee', (string) (int) $config->adminFee)) ?>" required>
                            <div class="form-text">Ditambahkan ke setiap booking baru.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="booking_expiry_minutes">Batas waktu pembayaran (menit)</label>
                            <input type="number" class="form-control" id="booking_expiry_minutes" name="booking_expiry_minutes" min="5" max="1440"
                                   value="<?= esc(old('booking_expiry_minutes', (string) $config->bookingExpiryMinutes)) ?>" required>
                            <div class="form-text">Lewat batas ini booking otomatis kedaluwarsa dan stok dilepas.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="support_email">Email kontak</label>
                            <input type="email" class="form-control" id="support_email" name="support_email"
                                   value="<?= esc(old('support_email', $config->supportEmail)) ?>" required>
                            <div class="form-text">Ditampilkan di e-ticket dan bukti transaksi.</div>
                        </div>
                        <div class="col-12">
                            <span class="form-label d-block">Metode pembayaran aktif</span>
                            <div class="row g-2">
                                <?php foreach ($config->paymentMethods as $key => $label): ?>
                                    <div class="col-sm-6">
                                        <div class="form-check border rounded-3 p-2 ps-5">
                                            <input class="form-check-input" type="checkbox" name="enabled_payment_methods[]"
                                                   id="pm-<?= esc($key) ?>" value="<?= esc($key) ?>" <?= in_array($key, (array) $enabled, true) ? 'checked' : '' ?>>
                                            <label class="form-check-label small fw-semibold" for="pm-<?= esc($key) ?>"><?= esc($label) ?></label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-primary mt-4"><i class="bi bi-save me-1"></i>Simpan pengaturan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-hdd-network me-1"></i> Status Sistem</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between gap-2">
                    <span class="text-muted-strong">Environment</span>
                    <span class="mono"><?= esc($system['environment']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between gap-2">
                    <span class="text-muted-strong">Paksa HTTPS</span>
                    <?= $system['https'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-warning">Nonaktif</span>' ?>
                </li>
                <li class="list-group-item d-flex justify-content-between gap-2">
                    <span class="text-muted-strong">Pengiriman email</span>
                    <?= $system['emailConfigured'] ? '<span class="badge text-bg-success">SMTP siap</span>' : '<span class="badge text-bg-warning">Belum diatur</span>' ?>
                </li>
                <li class="list-group-item d-flex justify-content-between gap-2">
                    <span class="text-muted-strong">Secret webhook</span>
                    <?= $system['defaultSecret'] ? '<span class="badge text-bg-danger">Masih default</span>' : '<span class="badge text-bg-success">Sudah diganti</span>' ?>
                </li>
                <li class="list-group-item">
                    <div class="text-muted-strong mb-1">URL webhook pembayaran</div>
                    <code class="small"><?= esc($system['webhookUrl']) ?></code>
                </li>
            </ul>
        </div>

        <div class="card">
            <div class="card-body small text-muted-strong">
                HTTPS, SMTP, dan secret webhook diatur lewat file <code>.env</code> server
                (<code>app.forceGlobalSecureRequests</code>, <code>email.*</code>, <code>tiketin.webhookSecret</code>)
                supaya rahasia tidak tersimpan di database.
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
