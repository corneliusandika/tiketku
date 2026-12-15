<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php $isEdit = $event !== null; ?>

<div class="page-head mb-4">
    <div>
        <div class="eyebrow"><?= $isEdit ? 'Edit Acara' : 'Acara Baru' ?></div>
        <h1 class="mb-1"><?= $isEdit ? esc($event['event_name']) : 'Tambah Acara' ?></h1>
        <p class="text-muted-strong mb-0">Lengkapi informasi acara, lalu tambahkan kategori tiket.</p>
    </div>
    <a href="<?= base_url('admin/events') ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-calendar-event me-1"></i> Informasi Acara</div>
            <div class="card-body">
                <form action="<?= $isEdit ? base_url('admin/events/' . $event['id']) : base_url('admin/events') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <?php if ($isEdit): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="event_name">Nama acara</label>
                            <input type="text" class="form-control" id="event_name" name="event_name" required
                                   value="<?= esc(old('event_name', $event['event_name'] ?? '')) ?>" placeholder="Contoh: Seminar Teknologi 2026">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Kategori</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int) old('category_id', $event['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= esc($cat['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="status">Status publikasi</label>
                            <select class="form-select" id="status" name="status">
                                <?php foreach (['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'] as $key => $label): ?>
                                    <option value="<?= $key ?>" <?= old('status', $event['status'] ?? 'draft') === $key ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if (! empty($organizers)): ?>
                            <div class="col-md-6">
                                <label class="form-label" for="organizer_id">Organizer</label>
                                <select class="form-select" id="organizer_id" name="organizer_id">
                                    <?php foreach ($organizers as $org): ?>
                                        <option value="<?= $org['id'] ?>" <?= (int) old('organizer_id', $event['organizer_id'] ?? 0) === (int) $org['id'] ? 'selected' : '' ?>><?= esc($org['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-4">
                            <label class="form-label" for="event_date">Tanggal</label>
                            <input type="date" class="form-control" id="event_date" name="event_date" required
                                   value="<?= esc(old('event_date', $event['event_date'] ?? date('Y-m-d'))) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="start_time">Mulai</label>
                            <input type="time" class="form-control" id="start_time" name="start_time" required
                                   value="<?= esc(old('start_time', isset($event['start_time']) ? substr($event['start_time'], 0, 5) : '09:00')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="end_time">Selesai</label>
                            <input type="time" class="form-control" id="end_time" name="end_time" required
                                   value="<?= esc(old('end_time', isset($event['end_time']) ? substr($event['end_time'], 0, 5) : '12:00')) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="venue">Nama lokasi</label>
                            <input type="text" class="form-control" id="venue" name="venue" required
                                   value="<?= esc(old('venue', $event['venue'] ?? '')) ?>" placeholder="Contoh: Auditorium Kampus">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="poster">Poster <span class="text-muted-strong fw-normal">(opsional)</span></label>
                            <input type="file" class="form-control" id="poster" name="poster" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG/PNG/WEBP, maksimal 2 MB.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="address">Alamat lengkap</label>
                            <textarea class="form-control" id="address" name="address" rows="2" placeholder="Alamat lokasi acara"><?= esc(old('address', $event['address'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="description">Deskripsi acara</label>
                            <textarea class="form-control" id="description" name="description" rows="6" placeholder="Ceritakan mengenai acara ini"><?= esc(old('description', $event['description'] ?? '')) ?></textarea>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-primary"><?= $isEdit ? 'Simpan perubahan' : 'Simpan acara' ?></button>
                        <a href="<?= base_url('admin/events') ?>" class="btn btn-soft">Batal</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($isEdit): ?>
            <div class="card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-ticket-perforated me-1"></i> Kategori Tiket</span>
                    <a href="<?= base_url('admin/events/' . $event['id'] . '/tickets') ?>" class="small">Kelola tiket</a>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Kategori</th><th class="text-end">Harga</th><th class="text-center">Kuota</th><th class="text-center">Terjual</th><th class="text-center">Reservasi</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr><td colspan="6" class="text-center text-muted-strong py-4 small">Belum ada kategori tiket. <a href="<?= base_url('admin/events/' . $event['id'] . '/tickets') ?>">Tambahkan sekarang</a>.</td></tr>
                        <?php endif; ?>
                        <?php foreach (($tickets ?? []) as $ticket): ?>
                            <tr>
                                <td class="small fw-semibold"><?= esc($ticket['ticket_name']) ?></td>
                                <td class="small text-end text-nowrap"><?= rupiah($ticket['price']) ?></td>
                                <td class="small text-center"><?= (int) $ticket['quota'] ?></td>
                                <td class="small text-center"><?= (int) $ticket['sold_qty'] ?></td>
                                <td class="small text-center"><?= (int) $ticket['reserved_qty'] ?></td>
                                <td><?= status_badge($ticket['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php if ($isEdit): ?>
            <?php if (! empty($event['poster'])): ?>
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-image me-1"></i> Poster Saat Ini</div>
                    <div class="card-body">
                        <img src="<?= poster_url($event['poster']) ?>" alt="Poster" class="w-100 rounded-3">
                    </div>
                </div>
            <?php endif; ?>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-globe me-1"></i> Publikasi</div>
                <div class="card-body">
                    <p class="small text-muted-strong">Acara hanya tampil di halaman publik setelah status <strong>Terbit</strong> dan memiliki minimal satu kategori tiket.</p>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach (['published' => ['Terbitkan acara', 'btn-primary'], 'archived' => ['Arsipkan acara', 'btn-soft'], 'draft' => ['Jadikan draf', 'btn-soft']] as $key => [$label, $class]): ?>
                            <?php if ($event['status'] !== $key): ?>
                                <form action="<?= base_url('admin/events/' . $event['id'] . '/status') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="<?= $key ?>">
                                    <button class="btn <?= $class ?> btn-sm w-100"><?= $label ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-person-badge me-1"></i> Petugas</span>
                    <a href="<?= base_url('admin/events/' . $event['id'] . '/officers') ?>" class="small">Atur</a>
                </div>
                <div class="card-body">
                    <?php if (empty($officers)): ?>
                        <p class="small text-muted-strong mb-0">Belum ada petugas ditugaskan.</p>
                    <?php else: ?>
                        <ul class="list-unstyled small mb-0">
                            <?php foreach ($officers as $officer): ?>
                                <li class="d-flex justify-content-between py-1"><span><?= esc($officer['name']) ?></span><span class="text-muted-strong"><?= esc($officer['email']) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header"><i class="bi bi-lightbulb me-1"></i> Tips</div>
                <div class="card-body small text-muted-strong">
                    <p class="mb-2">Simpan acara sebagai <strong>draf</strong> terlebih dahulu, lalu tambahkan kategori tiket (Early Bird, Regular, VIP) sebelum menerbitkan.</p>
                    <p class="mb-0">Gunakan poster berukuran landscape agar tampil rapi di halaman daftar acara.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
