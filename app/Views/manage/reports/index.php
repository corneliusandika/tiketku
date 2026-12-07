<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Analitik</div>
        <h1 class="mb-1">Laporan</h1>
        <p class="text-muted-strong mb-0">Unduh laporan penjualan, pembayaran, peserta, dan kehadiran.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($types as $key => $label): ?>
        <a class="chip <?= $type === $key ? 'is-active' : '' ?>" href="<?= base_url('admin/reports/' . $key) ?>"><?= esc($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" action="<?= base_url('admin/reports/' . $type) ?>">
            <div class="row g-2 align-items-end">
                <div class="col-sm-4 col-lg-3">
                    <label class="form-label">Dari tanggal</label>
                    <input type="date" class="form-control" name="date_from" value="<?= esc($filters['date_from']) ?>">
                </div>
                <div class="col-sm-4 col-lg-3">
                    <label class="form-label">Sampai tanggal</label>
                    <input type="date" class="form-control" name="date_to" value="<?= esc($filters['date_to']) ?>">
                </div>
                <div class="col-sm-4 col-lg-3">
                    <label class="form-label">Acara</label>
                    <select class="form-select" name="event_id">
                        <option value="">Semua acara</option>
                        <?php foreach ($events as $event): ?>
                            <option value="<?= $event['id'] ?>" <?= $filters['event_id'] === (int) $event['id'] ? 'selected' : '' ?>><?= esc($event['event_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (! empty($summary)): ?>
    <div class="row g-3 mb-3">
        <?php foreach ($summary as $label => $value): ?>
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card h-100">
                    <div class="card-body py-3">
                        <div class="small text-muted-strong"><?= esc($label) ?></div>
                        <div class="fs-5 fw-bold text-primary"><?= esc($value) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span><i class="bi bi-table me-1"></i> <?= esc($types[$type]) ?> <span class="text-muted-strong fw-normal">(<?= count($reports) ?> baris)</span></span>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-soft"
               href="<?= base_url('admin/reports/' . $type . '/pdf?' . http_build_query($filters)) ?>">
                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
            </a>
            <a class="btn btn-sm btn-soft"
               href="<?= base_url('admin/reports/' . $type . '/excel?' . http_build_query($filters)) ?>">
                <i class="bi bi-file-earmark-excel me-1"></i>Excel
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle report-table">
            <thead>
                <tr><?php foreach ($headers as $i => $header): ?><th class="<?= ($aligns[$i] ?? 'left') === 'right' ? 'text-end' : '' ?>"><?= esc($header) ?></th><?php endforeach; ?></tr>
            </thead>
            <tbody>
            <?php if ($reports === []): ?>
                <tr><td colspan="<?= count($headers) ?>"><div class="empty-state py-5">
                    <i class="bi bi-inbox"></i>
                    <h4>Tidak ada data</h4>
                    <p class="mb-0">Coba ubah rentang tanggal atau pilih acara lain.</p>
                </div></td></tr>
            <?php endif; ?>
            <?php foreach ($reports as $row): ?>
                <tr>
                    <?php foreach ($row as $i => $cell): ?>
                        <td class="<?= ($aligns[$i] ?? 'left') === 'right' ? 'text-end text-nowrap' : '' ?>"><?= esc((string) $cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
