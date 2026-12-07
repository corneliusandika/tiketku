<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="auth-card">
    <div class="text-center mb-4">
        <a href="<?= base_url('/') ?>" class="brand mb-3">
            <span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span> TIKETIN
        </a>
        <h2 class="mb-1">Reset password</h2>
        <p class="text-muted-strong small mb-0">Buat password baru untuk akun Anda.</p>
    </div>

    <?= $this->include('partials/flash') ?>

    <form action="<?= base_url('auth/reset-password') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= esc($token) ?>">
        <div class="mb-3">
            <label class="form-label" for="password">Password baru</label>
            <input type="password" class="form-control" id="password" name="password" required placeholder="Minimal 8 karakter">
            <div class="form-text">Gunakan huruf besar, huruf kecil, angka, dan simbol.</div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="confirm">Ulangi password</label>
            <input type="password" class="form-control" id="confirm" name="confirm" required placeholder="Ketik ulang password">
        </div>
        <button class="btn btn-primary w-100 py-2">Simpan password baru</button>
    </form>
</div>
<?= $this->endSection() ?>
