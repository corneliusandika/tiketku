<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= base_url('events') ?>">Acara</a></li>
        <li class="breadcrumb-item"><a href="<?= base_url('events/' . $event['slug']) ?>"><?= esc($event['event_name']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page">Checkout</li>
    </ol>
</nav>

<ol class="checkout-steps mb-4" aria-label="Langkah pemesanan">
    <li class="is-done"><span>1</span> Pilih tiket</li>
    <li class="is-active" aria-current="step"><span>2</span> Data peserta</li>
    <li><span>3</span> Pembayaran</li>
</ol>

<?php if ($checkoutError): ?>
    <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div><?= esc($checkoutError) ?></div>
    </div>
<?php endif; ?>

<form action="<?= base_url('customer/bookings') ?>" method="post" id="checkoutForm" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
    <?php foreach ($lines as $line): ?>
        <input type="hidden" name="quantity[<?= (int) $line['ticket']['id'] ?>]" value="<?= (int) $line['quantity'] ?>">
    <?php endforeach; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person-vcard me-1"></i> Data Pemesan</div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-sm-4">
                            <div class="text-muted-strong">Nama</div>
                            <div class="fw-semibold"><?= esc($user['name']) ?></div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted-strong">Email</div>
                            <div class="fw-semibold text-break"><?= esc($user['email']) ?></div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted-strong">Telepon</div>
                            <div class="fw-semibold"><?= esc($user['phone'] ?: '-') ?></div>
                        </div>
                    </div>
                    <div class="form-text mt-2">E-ticket dan bukti transaksi dikirim ke email pemesan. Ubah data di <a href="<?= base_url('profile') ?>">profil</a>.</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-people me-1"></i> Data Peserta</span>
                    <button type="button" class="btn btn-sm btn-soft" id="fillWithBooker">Isi semua dengan data saya</button>
                </div>
                <div class="card-body">
                    <p class="small text-muted-strong mb-3">Satu tiket berlaku untuk satu peserta. Nama peserta tercetak di e-ticket dan dicocokkan petugas saat check-in. Kosongkan untuk memakai data pemesan.</p>

                    <?php $number = 0; ?>
                    <?php foreach ($lines as $line): ?>
                        <?php $ticketId = (int) $line['ticket']['id']; ?>
                        <?php for ($i = 0; $i < $line['quantity']; $i++): ?>
                            <?php $number++; ?>
                            <fieldset class="attendee-row border rounded-3 p-3 mb-3">
                                <legend class="float-none w-auto px-2 mb-0 small fw-semibold">
                                    Peserta <?= $number ?> &middot; <?= esc($line['ticket']['ticket_name']) ?>
                                </legend>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small" for="att-<?= $ticketId ?>-<?= $i ?>-name">Nama peserta</label>
                                        <input type="text" class="form-control attendee-name" maxlength="120"
                                               id="att-<?= $ticketId ?>-<?= $i ?>-name"
                                               name="attendees[<?= $ticketId ?>][<?= $i ?>][name]"
                                               value="<?= esc($attendees[$ticketId][$i]['name'] ?? '') ?>"
                                               placeholder="<?= esc($user['name']) ?>" autocomplete="name">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small" for="att-<?= $ticketId ?>-<?= $i ?>-email">Email peserta</label>
                                        <input type="email" class="form-control attendee-email" maxlength="150"
                                               id="att-<?= $ticketId ?>-<?= $i ?>-email"
                                               name="attendees[<?= $ticketId ?>][<?= $i ?>][email]"
                                               value="<?= esc($attendees[$ticketId][$i]['email'] ?? '') ?>"
                                               placeholder="<?= esc($user['email']) ?>" autocomplete="email">
                                    </div>
                                </div>
                            </fieldset>
                        <?php endfor; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card position-sticky" style="top:90px">
                <div class="card-header"><i class="bi bi-receipt me-1"></i> Ringkasan Pesanan</div>
                <div class="card-body">
                    <div class="fw-semibold"><?= esc($event['event_name']) ?></div>
                    <div class="small text-muted-strong mb-3">
                        <?= tanggal_id($event['event_date']) ?>, <?= waktu_id($event['start_time']) ?> WIB<br>
                        <?= esc($event['venue']) ?>
                    </div>

                    <?php foreach ($lines as $line): ?>
                        <div class="d-flex justify-content-between small mb-1 gap-2">
                            <span><?= esc($line['ticket']['ticket_name']) ?> &times; <?= (int) $line['quantity'] ?></span>
                            <span><?= rupiah((float) $line['ticket']['price'] * $line['quantity']) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <hr class="my-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted-strong">Subtotal</span>
                        <span><?= rupiah($totals['subtotal']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted-strong">Biaya admin</span>
                        <span><?= rupiah($totals['admin_fee']) ?></span>
                    </div>
                    <?php if ($totals['discount'] > 0): ?>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted-strong">Diskon</span>
                            <span class="text-success">- <?= rupiah($totals['discount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold mb-3">
                        <span>Total</span>
                        <span class="text-primary"><?= rupiah($totals['total']) ?></span>
                    </div>

                    <div class="form-check small mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="agree" name="agree" required>
                        <label class="form-check-label" for="agree">
                            Data sudah benar. Saya paham tiket dikunci <?= (int) $expiryMinutes ?> menit dan booking otomatis batal jika belum dibayar.
                        </label>
                    </div>

                    <button class="btn btn-accent w-100" id="confirmButton">
                        <i class="bi bi-lock me-1"></i> Konfirmasi &amp; kunci tiket
                    </button>
                    <a href="<?= base_url('events/' . $event['slug']) ?>" class="btn btn-link w-100 btn-sm mt-1">Ubah pilihan tiket</a>
                </div>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const booker = { name: <?= json_encode($user['name']) ?>, email: <?= json_encode($user['email']) ?> };
    const form = document.getElementById('checkoutForm');
    const agree = document.getElementById('agree');
    const button = document.getElementById('confirmButton');

    document.getElementById('fillWithBooker').addEventListener('click', function () {
        form.querySelectorAll('.attendee-name').forEach(function (input) { input.value = booker.name; });
        form.querySelectorAll('.attendee-email').forEach(function (input) { input.value = booker.email; });
    });

    form.addEventListener('submit', function (event) {
        const invalidEmail = Array.from(form.querySelectorAll('.attendee-email')).find(function (input) {
            return input.value !== '' && !input.checkValidity();
        });

        if (invalidEmail) {
            event.preventDefault();
            invalidEmail.classList.add('is-invalid');
            invalidEmail.focus();
            return;
        }

        if (!agree.checked) {
            event.preventDefault();
            agree.classList.add('is-invalid');
            agree.focus();
            return;
        }

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Memproses...';
    });

    form.querySelectorAll('input').forEach(function (input) {
        input.addEventListener('input', function () { input.classList.remove('is-invalid'); });
    });
    agree.addEventListener('change', function () { agree.classList.remove('is-invalid'); });
})();
</script>
<?= $this->endSection() ?>
