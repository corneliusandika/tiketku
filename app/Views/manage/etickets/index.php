<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Transaksi</div>
        <h1 class="mb-1">Data E-Ticket</h1>
        <p class="text-muted-strong mb-0">Tiket elektronik yang sudah terbit beserta status validasinya.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php foreach (['valid' => ['Valid', 'bi-ticket-perforated'], 'used' => ['Sudah dipakai', 'bi-person-check'], 'cancelled' => ['Dibatalkan', 'bi-x-octagon']] as $key => [$label, $icon]): ?>
        <div class="col-sm-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="stat-label"><?= $label ?></div>
                        <div class="stat-value"><?= number_format((int) $counts[$key], 0, ',', '.') ?></div>
                    </div>
                    <div class="stat-icon"><i class="bi <?= $icon ?>"></i></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<form class="card mb-3" method="get">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-lg-4">
                <label class="form-label" for="q">Cari</label>
                <input type="search" id="q" name="q" class="form-control" value="<?= esc($search) ?>" placeholder="Kode tiket, kode booking, nama, atau email">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="event_id">Acara</label>
                <select id="event_id" name="event_id" class="form-select">
                    <option value="">Semua acara</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= (int) $event['id'] ?>" <?= $eventId === (int) $event['id'] ? 'selected' : '' ?>><?= esc($event['event_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Semua status</option>
                    <?php foreach (['valid' => 'Valid', 'used' => 'Terpakai', 'cancelled' => 'Dibatalkan'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 d-grid">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Kode Tiket</th><th>Peserta</th><th>Acara</th><th>Kategori</th><th>Booking</th><th>Status</th><th>Check-in</th></tr></thead>
            <tbody>
            <?php if ($tickets === []): ?>
                <tr><td colspan="7" class="text-center text-muted-strong py-4">Belum ada e-ticket yang sesuai filter.</td></tr>
            <?php endif; ?>
            <?php foreach ($tickets as $ticket): ?>
                <tr>
                    <td class="mono small fw-semibold"><?= esc($ticket['ticket_code']) ?></td>
                    <td class="small">
                        <div><?= esc($ticket['attendee_name']) ?></div>
                        <div class="text-muted-strong"><?= esc($ticket['attendee_email'] ?? '-') ?></div>
                    </td>
                    <td class="small"><?= esc($ticket['event_name']) ?></td>
                    <td class="small"><?= esc($ticket['ticket_name']) ?></td>
                    <td class="small"><a class="mono" href="<?= base_url('admin/bookings/' . $ticket['booking_code']) ?>"><?= esc($ticket['booking_code']) ?></a></td>
                    <td><?= status_badge($ticket['status']) ?></td>
                    <td class="small text-muted-strong text-nowrap"><?= $ticket['checkin_time'] ? tanggal_waktu_id($ticket['checkin_time']) : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
