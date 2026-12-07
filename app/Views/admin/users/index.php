<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<div class="page-head mb-4">
    <div>
        <div class="eyebrow">Sistem</div>
        <h1 class="mb-1">Manajemen Pengguna</h1>
        <p class="text-muted-strong mb-0">Kelola akun, role, dan status pengguna TIKETIN.</p>
    </div>
    <a href="<?= base_url('admin/users/new') ?>" class="btn btn-accent btn-sm"><i class="bi bi-person-plus me-1"></i>Tambah pengguna</a>
</div>

<form class="card mb-3" method="get">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-lg-5">
                <label class="form-label">Cari</label>
                <input type="search" name="q" class="form-control" value="<?= esc($search) ?>" placeholder="Nama atau email">
            </div>
            <div class="col-lg-4">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="">Semua role</option>
                    <?php foreach ($roles as $roleOption): ?>
                        <option value="<?= esc($roleOption['role_name']) ?>" <?= $roleOption['role_name'] === $role ? 'selected' : '' ?>><?= esc(role_label($roleOption['role_name'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 d-grid">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Role</th><th>Status</th><th>Terdaftar</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td class="small fw-semibold"><?= esc($user['name']) ?></td>
                    <td class="small text-muted-strong"><?= esc($user['email']) ?></td>
                    <td class="small text-muted-strong"><?= esc($user['phone'] ?? '-') ?></td>
                    <td><span class="badge text-bg-light border"><?= esc(role_label($user['role_name'])) ?></span></td>
                    <td><?= status_badge($user['status']) ?></td>
                    <td class="small text-muted-strong"><?= tanggal_id(substr((string) $user['created_at'], 0, 10), false) ?></td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            <a href="<?= base_url('admin/users/' . $user['id'] . '/edit') ?>" class="btn btn-sm btn-soft"><i class="bi bi-pencil"></i></a>
                            <form action="<?= base_url('admin/users/' . $user['id'] . '/toggle') ?>" method="post">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-soft" title="Aktif/nonaktif">
                                    <i class="bi bi-<?= $user['status'] === 'active' ? 'pause' : 'play' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= base_url('admin/users/' . $user['id']) ?>" method="post" onsubmit="return confirm('Hapus pengguna ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_method" value="DELETE">
                                <button class="btn btn-sm btn-soft text-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
