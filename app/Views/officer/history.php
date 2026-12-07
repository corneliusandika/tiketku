<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Validasi</div>
        <h1 class="mb-1">Riwayat Check-in</h1>
        <p class="text-muted-strong mb-0">Semua percobaan validasi tiket, termasuk yang ditolak.</p>
    </div>
    <a href="<?= base_url('officer/scan') ?>" class="btn btn-accent btn-sm"><i class="bi bi-qr-code-scan me-1"></i>Scan tiket</a>
</div>

<form class="card mb-3" method="get">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-lg-6">
                <label class="form-label">Pilih acara</label>
                <select class="form-select" name="event" onchange="this.form.submit()">
                    <option value="">Semua acara saya</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= $event['id'] ?>" <?= $eventId === (int) $event['id'] ? 'selected' : '' ?>>
                            <?= esc($event['event_name']) ?> &middot; <?= tanggal_id($event['event_date'], false) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3">
                <?php $okCount = count(array_filter($history, static fn ($r) => $r['status'] === 'success')); ?>
                <div class="small text-muted-strong">
                    Check-in berhasil: <strong><?= $okCount ?></strong>
                    &middot; Ditolak: <strong><?= count($history) - $okCount ?></strong>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Waktu</th><th>Acara</th><th>Peserta</th><th>Kode Tiket</th><th>Petugas</th><th>Status</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php if ($history === []): ?>
                <tr><td colspan="7"><div class="empty-state py-5">
                    <i class="bi bi-clock-history"></i>
                    <h4>Belum ada check-in</h4>
                    <p class="mb-0">Check-in akan muncul setelah tiket dipindai.</p>
                </div></td></tr>
            <?php endif; ?>
            <?php foreach ($history as $row): ?>
                <tr>
                    <td class="small text-muted-strong"><?= tanggal_waktu_id($row['checkin_time']) ?></td>
                    <td class="small text-muted-strong"><?= esc($row['event_name'] ?? '-') ?></td>
                    <td class="small fw-semibold"><?= esc($row['attendee_name']) ?></td>
                    <td class="mono small"><?= esc($row['ticket_code']) ?></td>
                    <td class="small text-muted-strong"><?= esc($row['officer_name'] ?? '-') ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                    <td class="small text-muted-strong"><?= esc($row['note'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
