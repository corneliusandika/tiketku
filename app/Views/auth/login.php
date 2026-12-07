<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="auth-card">
    <div class="text-center mb-4">
        <a href="<?= base_url('/') ?>" class="brand mb-3">
            <span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span> TIKETIN
        </a>
        <h2 class="mb-1">Masuk ke akun</h2>
        <p class="text-muted-strong small mb-0">Kelola tiket dan pesanan Anda di satu tempat.</p>
    </div>

    <?= $this->include('partials/flash') ?>

    <form action="<?= base_url('auth/login') ?>" method="post">
        <?= csrf_field() ?>
        <?php if (! empty($next)): ?><input type="hidden" name="next" value="<?= esc($next, 'attr') ?>"><?php endif; ?>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email')) ?>" required autofocus placeholder="nama@email.com">
        </div>
        <div class="mb-2">
            <label class="form-label" for="password">Password</label>
            <div class="input-group">
                <input type="password" class="form-control" id="password" name="password" required placeholder="Masukkan password">
                <button class="btn btn-soft" type="button" id="togglePassword" tabindex="-1"><i class="bi bi-eye"></i></button>
            </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="<?= base_url('forgot-password') ?>" class="small">Lupa password?</a>
        </div>
        <button class="btn btn-primary w-100 py-2">Masuk</button>
    </form>

    <hr class="my-4">
    <p class="text-center small mb-0 text-muted-strong">Belum punya akun? <a href="<?= base_url('register') ?>" class="fw-semibold">Daftar sekarang</a></p>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const field = document.getElementById('password');
    const icon = this.querySelector('i');
    field.type = field.type === 'password' ? 'text' : 'password';
    icon.className = field.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
});
</script>
<?= $this->endSection() ?>
