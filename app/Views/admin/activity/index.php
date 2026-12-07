<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Audit</div>
        <h1 class="mb-1">Log Aktivitas</h1>
        <p class="text-muted-strong mb-0">Rekam jejak aktivitas penting pengguna dan transaksi.</p>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Deskripsi</th><th>IP</th></tr></thead>
            <tbody>
            <?php if ($activity === []): ?>
                <tr><td colspan="5" class="text-center text-muted-strong py-4">Belum ada aktivitas tercatat.</td></tr>
            <?php endif; ?>
            <?php foreach ($activity as $row): ?>
                <tr>
                    <td class="small text-muted-strong"><?= tanggal_waktu_id($row['created_at']) ?></td>
                    <td class="small fw-semibold"><?= esc($row['user_name'] ?? 'Sistem') ?></td>
                    <td><span class="badge text-bg-light border mono"><?= esc($row['activity']) ?></span></td>
                    <td class="small text-muted-strong"><?= esc($row['description'] ?? '-') ?></td>
                    <td class="small mono text-muted-strong"><?= esc($row['ip_address'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
