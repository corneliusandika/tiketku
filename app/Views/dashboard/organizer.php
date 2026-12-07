<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Ringkasan Acara</div>
        <h1 class="mb-1">Dashboard Organizer</h1>
        <p class="text-muted-strong mb-0">Statistik penjualan dan kehadiran untuk acara yang Anda kelola.</p>
    </div>
    <a href="<?= base_url('admin/events/new') ?>" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Buat acara</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Pendapatan</div>
                    <div class="stat-value"><?= rupiah($stats['total_revenue']) ?></div>
                    <div class="small text-muted-strong">Dari transaksi lunas</div>
                </div>
                <div class="stat-icon"><i class="bi bi-cash-coin"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card is-accent">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Tiket Terjual</div>
                    <div class="stat-value"><?= number_format((int) $stats['tickets_sold'], 0, ',', '.') ?></div>
                    <div class="small text-muted-strong"><?= (int) $stats['tickets_available'] ?> masih tersedia</div>
                </div>
                <div class="stat-icon"><i class="bi bi-ticket-perforated"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Acara Dikelola</div>
                    <div class="stat-value"><?= (int) $stats['total_events'] ?></div>
                    <div class="small text-muted-strong">Total kuota <?= (int) $stats['total_quota'] ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-calendar-event"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Kehadiran</div>
                    <div class="stat-value"><?= (int) $stats['attendance_rate'] ?>%</div>
                    <div class="small text-muted-strong"><?= (int) $stats['total_checkins'] ?> dari <?= (int) $stats['total_participants'] ?> peserta sudah check-in</div>
                </div>
                <div class="stat-icon"><i class="bi bi-person-check"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-graph-up-arrow me-1"></i> Penjualan 14 Hari Terakhir</div>
            <div class="card-body">
                <canvas id="salesChart" height="140"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-receipt me-1"></i> Transaksi Terbaru</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if ($recentBookings === []): ?>
                        <div class="p-4 text-center text-muted-strong small">Belum ada transaksi.</div>
                    <?php endif; ?>
                    <?php foreach ($recentBookings as $row): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <div class="min-w-0">
                                <div class="small fw-semibold text-truncate"><?= esc($row['event_name'] ?? '-') ?></div>
                                <div class="small text-muted-strong"><?= esc($row['customer_name'] ?? '-') ?> &middot; <?= esc($row['booking_code']) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="small fw-semibold"><?= rupiah($row['total_amount']) ?></div>
                                <?= status_badge($row['status']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-event me-1"></i> Acara Saya</span>
        <a href="<?= base_url('admin/events') ?>" class="small">Kelola acara</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Acara</th><th>Tanggal</th><th class="text-end">Kuota</th><th class="text-end">Terjual</th><th class="text-end">Tersedia</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if ($myEvents === []): ?>
                <tr><td colspan="7" class="text-center text-muted-strong py-4">Anda belum membuat acara. <a href="<?= base_url('admin/events/new') ?>">Buat sekarang</a>.</td></tr>
            <?php endif; ?>
            <?php foreach ($myEvents as $event): ?>
                <tr>
                    <td class="small">
                        <div class="fw-semibold"><?= esc($event['event_name']) ?></div>
                        <div class="text-muted-strong"><?= esc($event['venue']) ?></div>
                    </td>
                    <td class="small text-muted-strong text-nowrap"><?= tanggal_id($event['event_date'], false) ?></td>
                    <td class="small text-end"><?= (int) $event['total_quota'] ?></td>
                    <td class="small text-end fw-semibold text-primary"><?= (int) $event['total_sold'] ?></td>
                    <td class="small text-end"><?= max(0, (int) $event['total_quota'] - (int) $event['total_sold'] - (int) $event['total_reserved']) ?></td>
                    <td><?= status_badge($event['status']) ?></td>
                    <td class="text-end">
                        <a href="<?= base_url('admin/events/' . $event['id'] . '/edit') ?>" class="btn btn-sm btn-soft">Kelola</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chart.umd.min.js') ?>"></script>
<script>
new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart['labels']) ?>,
        datasets: [{
            label: 'Pendapatan',
            data: <?= json_encode($chart['data']) ?>,
            backgroundColor: 'rgba(37, 99, 235, .78)',
            borderRadius: 6,
            maxBarThickness: 26
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#eef3fa' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
<?= $this->endSection() ?>
