<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php $isEdit = $user !== null; ?>

<div class="page-head mb-4">
    <div>
        <div class="eyebrow"><?= $isEdit ? 'Edit Pengguna' : 'Pengguna Baru' ?></div>
        <h1 class="mb-1"><?= $isEdit ? esc($user['name']) : 'Tambah Pengguna' ?></h1>
        <p class="text-muted-strong mb-0">Tetapkan role dan status akun pengguna.</p>
    </div>
    <a href="<?= base_url('admin/users') ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form action="<?= $isEdit ? base_url('admin/users/' . $user['id']) : base_url('admin/users') ?>" method="post">
                    <?= csrf_field() ?>
                    <?php if ($isEdit): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Nama lengkap</label>
                            <input type="text" class="form-control" id="name" name="name" required value="<?= esc(old('name', $user['name'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required value="<?= esc(old('email', $user['email'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Telepon</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="role_id">Role</label>
                            <select class="form-select" id="role_id" name="role_id" required>
                                <?php foreach ($roles as $roleOption): ?>
                                    <option value="<?= $roleOption['id'] ?>" <?= (int) old('role_id', $user['role_id'] ?? 0) === (int) $roleOption['id'] ? 'selected' : '' ?>>
                                        <?= esc(role_label($roleOption['role_name'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?= old('status', $user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                                <option value="inactive" <?= old('status', $user['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password <?= $isEdit ? '<span class="text-muted-strong fw-normal">(kosongkan jika tidak diubah)</span>' : '' ?></label>
                            <input type="password" class="form-control" id="password" name="password" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
                            <div class="form-text">Minimal 8 karakter dengan huruf besar, kecil, angka, dan simbol.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-primary"><?= $isEdit ? 'Simpan perubahan' : 'Simpan pengguna' ?></button>
                        <a href="<?= base_url('admin/users') ?>" class="btn btn-soft">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
