<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow"><?= esc($event['event_name']) ?></div>
        <h1 class="mb-1">Petugas Acara</h1>
        <p class="text-muted-strong mb-0">Petugas yang ditugaskan dapat memindai tiket acara ini.</p>
    </div>
    <a href="<?= base_url('admin/events/' . $event['id'] . '/edit') ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali ke acara</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-check me-1"></i> Petugas Ditugaskan</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Nama</th><th>Email</th><th>Ditugaskan</th><th class="text-end"></th></tr></thead>
                    <tbody>
                    <?php if ($officers === []): ?>
                        <tr><td colspan="4" class="text-center text-muted-strong py-4 small">Belum ada petugas ditugaskan pada acara ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($officers as $officer): ?>
                        <tr>
                            <td class="small fw-semibold"><?= esc($officer['name']) ?></td>
                            <td class="small text-muted-strong"><?= esc($officer['email']) ?></td>
                            <td class="small text-muted-strong"><?= tanggal_waktu_id($officer['assigned_at']) ?></td>
                            <td class="text-end">
                                <form action="<?= base_url('admin/events/' . $event['id'] . '/officers/' . $officer['id']) ?>" method="post" onsubmit="return confirm('Hapus penugasan petugas ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button class="btn btn-sm btn-soft text-danger" aria-label="Hapus penugasan <?= esc($officer['name'], 'attr') ?>"><i class="bi bi-x-lg"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-plus me-1"></i> Tugaskan Petugas</div>
            <div class="card-body">
                <form action="<?= base_url('admin/events/' . $event['id'] . '/officers') ?>" method="post">
                    <?= csrf_field() ?>
                    <label class="form-label">Pilih petugas</label>
                    <select class="form-select mb-3" name="officer_id" required>
                        <option value="">Pilih petugas</option>
                        <?php foreach ($allOfficers as $officer): ?>
                            <option value="<?= $officer['id'] ?>"><?= esc($officer['name']) ?> &mdash; <?= esc($officer['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary w-100">Tugaskan</button>
                </form>
                <div class="form-text mt-2">Hanya pengguna dengan role Ticket Officer yang dapat ditugaskan.</div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
