<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= base_url('/') ?>">Beranda</a></li>
        <li class="breadcrumb-item"><a href="<?= base_url('events') ?>">Acara</a></li>
        <li class="breadcrumb-item active"><?= esc($event['event_name']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card overflow-hidden mb-4">
            <img src="<?= poster_url($event['poster']) ?>" alt="Poster <?= esc($event['event_name']) ?>" class="w-100" style="max-height:400px;object-fit:cover">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge text-bg-light border"><?= esc($event['category_name']) ?></span>
                    <?= status_badge($event['status']) ?>
                </div>
                <h1 class="mb-3"><?= esc($event['event_name']) ?></h1>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <div class="d-flex gap-2">
                            <i class="bi bi-calendar-event text-primary fs-5"></i>
                            <div>
                                <div class="fw-semibold"><?= tanggal_id($event['event_date']) ?></div>
                                <div class="small text-muted-strong"><?= waktu_id($event['start_time']) ?> &ndash; <?= waktu_id($event['end_time']) ?> WIB</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex gap-2">
                            <i class="bi bi-geo-alt text-primary fs-5"></i>
                            <div>
                                <div class="fw-semibold"><?= esc($event['venue']) ?></div>
                                <div class="small text-muted-strong"><?= esc($event['address'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <h3 class="mb-2">Tentang acara</h3>
                <div class="text-muted-strong" style="white-space:pre-line"><?= esc($event['description'] ?? 'Belum ada deskripsi.') ?></div>
            </div>
        </div>

        <?php if ($related !== []): ?>
            <h3 class="mb-3">Acara serupa</h3>
            <div class="row g-3">
                <?php foreach ($related as $item): ?>
                    <div class="col-md-4">
                        <a class="event-card text-decoration-none" href="<?= base_url('events/' . $item['slug']) ?>">
                            <img src="<?= poster_url($item['poster']) ?>" class="poster" alt="<?= esc($item['event_name']) ?>">
                            <div class="card-body">
                                <h4 class="mb-1" style="font-size:.98rem"><?= esc($item['event_name']) ?></h4>
                                <div class="meta"><i class="bi bi-calendar3 me-1"></i><?= tanggal_id($item['event_date'], false) ?></div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card position-sticky" style="top:90px">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-ticket-perforated me-1"></i> Pilih Tiket</span>
                <span class="small text-muted-strong"><?= count($tickets) ?> kategori</span>
            </div>
            <div class="card-body">
                <?php if ($tickets === []): ?>
                    <div class="alert alert-warning mb-0">Tiket belum tersedia untuk acara ini.</div>
                <?php else: ?>
                    <form action="<?= base_url('customer/checkout') ?>" method="post" id="bookingForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">

                        <?php foreach ($tickets as $ticket): ?>
                            <?php
                            $stock = available_stock($ticket);
                            $sale  = (new \App\Models\TicketCategoryModel())->isOnSale($ticket);
                            ?>
                            <div class="border rounded-3 p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold"><?= esc($ticket['ticket_name']) ?></div>
                                        <div class="small text-muted-strong">
                                            <span class="text-nowrap"><?= $stock > 0 ? 'Tersisa ' . $stock . ' tiket' : 'Stok habis' ?></span>
                                            &middot; <span class="text-nowrap">maks <?= (int) $ticket['max_per_order'] ?>/transaksi</span>
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <div class="fw-bold text-primary text-nowrap"><?= rupiah($ticket['price']) ?></div>
                                    </div>
                                </div>

                                <?php if ($sale): ?>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <label class="form-label mb-0 small" for="qty-<?= $ticket['id'] ?>">Jumlah</label>
                                        <input type="number" class="form-control form-control-sm ticket-qty"
                                               id="qty-<?= $ticket['id'] ?>"
                                               name="quantity[<?= $ticket['id'] ?>]"
                                               min="0" max="<?= min($stock, (int) $ticket['max_per_order']) ?>"
                                               value="0"
                                               data-price="<?= (float) $ticket['price'] ?>">
                                    </div>
                                <?php else: ?>
                                    <div class="small text-danger mt-2"><i class="bi bi-x-circle me-1"></i>Penjualan tidak tersedia</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted-strong">Subtotal</span>
                            <span id="subtotalText">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted-strong">Biaya admin</span>
                            <span><?= rupiah(tiketin_config()->adminFee) ?></span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold mb-3">
                            <span>Total</span>
                            <span id="totalText" class="text-primary">Rp 0</span>
                        </div>

                        <?php if (has_role('customer')): ?>
                            <button class="btn btn-accent w-100" id="orderButton" disabled>
                                <i class="bi bi-bag-check me-1"></i> Lanjut ke Checkout
                            </button>
                        <?php elseif (is_logged_in()): ?>
                            <div class="alert alert-secondary small mb-0">Pemesanan tiket hanya untuk akun customer. Anda masuk sebagai <?= esc(role_label(current_user()['role_name'])) ?>.</div>
                        <?php else: ?>
                            <a href="<?= base_url('login?next=' . rawurlencode('events/' . $event['slug'])) ?>" class="btn btn-accent w-100">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk untuk memesan
                            </a>
                        <?php endif; ?>
                        <div class="form-text text-center mt-2">Tiket dikunci <?= (int) tiketin_config()->bookingExpiryMinutes ?> menit setelah booking dibuat.</div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const adminFee = <?= (float) tiketin_config()->adminFee ?>;
    const inputs = document.querySelectorAll('.ticket-qty');
    const subtotalText = document.getElementById('subtotalText');
    const totalText = document.getElementById('totalText');
    const orderButton = document.getElementById('orderButton');
    const formatter = new Intl.NumberFormat('id-ID');

    function recalc() {
        let subtotal = 0;
        let count = 0;

        inputs.forEach(function (input) {
            const qty = parseInt(input.value, 10) || 0;
            subtotal += qty * parseFloat(input.dataset.price || '0');
            count += qty;
        });

        if (subtotalText) subtotalText.textContent = 'Rp ' + formatter.format(subtotal);
        if (totalText) totalText.textContent = 'Rp ' + formatter.format(count > 0 ? subtotal + adminFee : 0);
        if (orderButton) orderButton.disabled = count === 0;
    }

    inputs.forEach(function (input) {
        input.addEventListener('input', recalc);
    });

    recalc();
})();
</script>
<?= $this->endSection() ?>
