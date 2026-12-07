<?php
$user    = current_user();
$role    = $user['role_name'] ?? 'customer';
$current = uri_string();

$isActive = static function (string $prefix) use ($current): string {
    return $current === $prefix || str_starts_with($current, $prefix . '/') ? 'active' : '';
};

$link = static function (string $path, string $icon, string $label) use ($isActive): string {
    $active = $isActive($path);

    return '<a class="nav-link ' . $active . '" href="' . base_url($path) . '"' . ($active ? ' aria-current="page"' : '') . '>'
        . '<i class="bi ' . $icon . '"></i> ' . esc($label) . '</a>';
};
?>
<aside class="app-sidebar" aria-label="Menu utama">
    <div class="d-flex align-items-center gap-2 px-2 py-2 mb-1">
        <div class="stat-icon" style="width:36px;height:36px;font-size:.95rem;">
            <i class="bi bi-person-badge"></i>
        </div>
        <div class="min-w-0">
            <div class="fw-semibold text-truncate" style="font-size:.88rem;"><?= esc($user['name'] ?? '') ?></div>
            <div class="text-muted-strong" style="font-size:.74rem;"><?= esc(role_label($role)) ?></div>
        </div>
    </div>

    <nav class="sidebar-body">
        <?php if ($role === 'customer'): ?>
            <div class="sidebar-section">Menu Saya</div>
            <?= $link('customer/dashboard', 'bi-speedometer2', 'Dashboard') ?>
            <?= $link('customer/bookings', 'bi-receipt', 'Pemesanan') ?>
            <?= $link('customer/tickets', 'bi-ticket-perforated', 'Tiket Saya') ?>
            <div class="sidebar-section">Jelajah</div>
            <?= $link('events', 'bi-compass', 'Cari Acara') ?>

        <?php elseif ($role === 'officer'): ?>
            <div class="sidebar-section">Operasional</div>
            <?= $link('officer/scan', 'bi-qr-code-scan', 'Scan Tiket') ?>
            <?= $link('officer/history', 'bi-clock-history', 'Riwayat Check-in') ?>

        <?php elseif ($role === 'organizer'): ?>
            <div class="sidebar-section">Utama</div>
            <?= $link('admin/dashboard', 'bi-speedometer2', 'Dashboard') ?>
            <div class="sidebar-section">Pengelolaan</div>
            <?= $link('admin/events', 'bi-calendar-event', 'Acara Saya') ?>
            <?= $link('admin/bookings', 'bi-receipt', 'Pemesanan') ?>
            <?= $link('admin/payments', 'bi-credit-card', 'Pembayaran') ?>
            <?= $link('admin/e-tickets', 'bi-ticket-perforated', 'E-Ticket') ?>
            <?= $link('admin/reports', 'bi-graph-up', 'Laporan') ?>
            <div class="sidebar-section">Operasional</div>
            <?= $link('officer/scan', 'bi-qr-code-scan', 'Validasi Tiket') ?>
            <?= $link('officer/history', 'bi-clock-history', 'Riwayat Check-in') ?>

        <?php else: ?>
            <div class="sidebar-section">Utama</div>
            <?= $link('admin/dashboard', 'bi-speedometer2', 'Dashboard') ?>
            <div class="sidebar-section">Master Data</div>
            <?= $link('admin/users', 'bi-people', 'Pengguna') ?>
            <?= $link('admin/categories', 'bi-tags', 'Kategori Acara') ?>
            <?= $link('admin/events', 'bi-calendar-event', 'Acara') ?>
            <div class="sidebar-section">Transaksi</div>
            <?= $link('admin/bookings', 'bi-receipt', 'Pemesanan') ?>
            <?= $link('admin/payments', 'bi-credit-card', 'Pembayaran') ?>
            <?= $link('admin/e-tickets', 'bi-ticket-perforated', 'E-Ticket') ?>
            <?= $link('admin/reports', 'bi-graph-up', 'Laporan') ?>
            <div class="sidebar-section">Operasional</div>
            <?= $link('officer/scan', 'bi-qr-code-scan', 'Validasi Tiket') ?>
            <?= $link('officer/history', 'bi-clock-history', 'Riwayat Check-in') ?>
            <div class="sidebar-section">Sistem</div>
            <?= $link('admin/activity', 'bi-activity', 'Log Aktivitas') ?>
            <?= $link('admin/settings', 'bi-sliders', 'Pengaturan') ?>
        <?php endif; ?>

        <div class="sidebar-section">Akun</div>
        <?= $link('profile', 'bi-person-gear', 'Profil') ?>
    </nav>
</aside>
