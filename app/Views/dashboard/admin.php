<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Ringkasan Sistem</div>
        <h1 class="mb-1">Dashboard Admin</h1>
        <p class="text-muted-strong mb-0">Pantau seluruh aktivitas penjualan tiket TIKETIN.</p>
    </div>
    <a href="<?= base_url('admin/reports') ?>" class="btn btn-soft btn-sm"><i class="bi bi-graph-up me-1"></i>Buka laporan</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Pendapatan</div>
                    <div class="stat-value"><?= rupiah($stats['total_revenue']) ?></div>
                    <div class="small text-muted-strong"><?= (int) $stats['paid_bookings'] ?> transaksi lunas</div>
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
                    <div class="small text-muted-strong"><?= (int) $stats['total_checkins'] ?> check-in tercatat</div>
                </div>
                <div class="stat-icon"><i class="bi bi-ticket-perforated"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Acara</div>
                    <div class="stat-value"><?= (int) $stats['total_events'] ?></div>
                    <div class="small text-muted-strong"><?= (int) $stats['published_events'] ?> terbit &middot; <?= (int) $stats['upcoming_events'] ?> akan datang</div>
                </div>
                <div class="stat-icon"><i class="bi bi-calendar-event"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stat-label">Pengguna</div>
                    <div class="stat-value"><?= (int) $stats['total_users'] ?></div>
                    <div class="small text-muted-strong"><?= (int) $stats['pending_bookings'] ?> booking menunggu</div>
                </div>
                <div class="stat-icon"><i class="bi bi-people"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up-arrow me-1"></i> Penjualan 14 Hari Terakhir</span>
                <span class="small text-muted-strong">Total transaksi lunas</span>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="90"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-fire me-1"></i> Acara Populer</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th style="width:56px">#</th><th>Acara</th><th>Jadwal</th><th class="text-end">Terjual</th></tr></thead>
                    <tbody>
                    <?php if ($popularEvents === []): ?>
                        <tr><td colspan="4" class="text-center text-muted-strong py-4 small">Belum ada data penjualan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($popularEvents as $index => $popular): ?>
                        <tr>
                            <td><span class="badge text-bg-light border"><?= $index + 1 ?></span></td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($popular['event_name']) ?></div>
                                <div class="text-muted-strong"><?= esc($popular['venue']) ?></div>
                            </td>
                            <td class="small text-muted-strong text-nowrap"><?= tanggal_id($popular['event_date'], false) ?></td>
                            <td class="small text-end text-nowrap"><span class="fw-semibold text-primary"><?= (int) $popular['sold'] ?></span><span class="text-muted-strong"> / <?= (int) $popular['quota'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-person-check me-1"></i> Rekap Check-in</span>
                <a href="<?= base_url('admin/reports/attendance') ?>" class="small">Laporan</a>
            </div>
            <div class="card-body">
                <?php if ($attendance === []): ?>
                    <div class="text-center text-muted-strong small py-3">Belum ada tiket terbit.</div>
                <?php endif; ?>
                <?php foreach ($attendance as $row): ?>
                    <?php $rate = (int) $row['issued'] > 0 ? (int) round($row['checked_in'] / $row['issued'] * 100) : 0; ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1 gap-2">
                            <span class="fw-semibold text-truncate"><?= esc($row['event_name']) ?></span>
                            <span class="text-muted-strong text-nowrap"><?= (int) $row['checked_in'] ?> / <?= (int) $row['issued'] ?> hadir</span>
                        </div>
                        <div class="progress" role="progressbar" aria-label="Kehadiran <?= esc($row['event_name']) ?>" aria-valuenow="<?= $rate ?>" aria-valuemin="0" aria-valuemax="100" style="height:8px">
                            <div class="progress-bar" style="width: <?= $rate ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-receipt me-1"></i> Transaksi Terbaru</span>
        <a href="<?= base_url('admin/bookings') ?>" class="small">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr><th>Kode</th><th>Acara</th><th>Pemesan</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
            </thead>
            <tbody>
            <?php if ($recentBookings === []): ?>
                <tr><td colspan="6" class="text-center text-muted-strong py-4">Belum ada transaksi.</td></tr>
            <?php endif; ?>
            <?php foreach ($recentBookings as $row): ?>
                <tr>
                    <td><a href="<?= base_url('admin/bookings/' . $row['booking_code']) ?>" class="mono small fw-semibold"><?= esc($row['booking_code']) ?></a></td>
                    <td class="small"><?= esc($row['event_name'] ?? '-') ?></td>
                    <td class="small"><?= esc($row['customer_name'] ?? '-') ?></td>
                    <td class="small fw-semibold text-nowrap"><?= rupiah($row['total_amount']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td class="small text-muted-strong"><?= tanggal_waktu_id($row['booking_date']) ?></td>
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
    type: 'line',
    data: {
        labels: <?= json_encode($chart['labels']) ?>,
        datasets: [{
            label: 'Pendapatan',
            data: <?= json_encode($chart['data']) ?>,
            borderColor: '#123B72',
            backgroundColor: 'rgba(37, 99, 235, .12)',
            fill: true,
            tension: .35,
            pointRadius: 3,
            pointBackgroundColor: '#F59E0B',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: '#eef3fa' },
                ticks: { callback: v => 'Rp ' + new Intl.NumberFormat('id-ID').format(v) }
            },
            x: { grid: { display: false } }
        }
    }
});
</script>
<?= $this->endSection() ?>
