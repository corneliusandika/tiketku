<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Akun</div>
        <h1 class="mb-1">Profil Saya</h1>
        <p class="text-muted-strong mb-0">Perbarui data kontak dan keamanan akun.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-person me-1"></i> Data Akun</div>
            <div class="card-body">
                <form action="<?= base_url('profile') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Nama lengkap</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= esc(old('name', $user['name'])) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Nomor telepon</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email', $user['email'])) ?>" required>
                        </div>
                    </div>
                    <button class="btn btn-primary mt-3">Simpan perubahan</button>
                </form>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i> Riwayat Aktivitas</div>
            <?php if ($activities === []): ?>
                <div class="card-body small text-muted-strong">Belum ada aktivitas tercatat.</div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($activities as $log): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="small fw-semibold"><?= esc(activity_label($log['activity'])) ?></div>
                                <div class="small text-muted-strong"><?= esc($log['description'] ?? '') ?></div>
                            </div>
                            <div class="small text-muted-strong text-nowrap"><?= tanggal_waktu_id($log['created_at']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-shield-lock me-1"></i> Ubah Password</div>
            <div class="card-body">
                <form action="<?= base_url('profile/password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Password saat ini</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password baru</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">Minimal 8 karakter dengan huruf besar, kecil, angka, dan simbol.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm">Ulangi password baru</label>
                        <input type="password" class="form-control" id="confirm" name="confirm" required>
                    </div>
                    <button class="btn btn-primary">Perbarui password</button>
                </form>
            </div>
        </div>

    </div>
</div>
<?= $this->endSection() ?>
