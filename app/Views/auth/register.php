<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="auth-card">
    <div class="text-center mb-4">
        <a href="<?= base_url('/') ?>" class="brand mb-3">
            <span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span> TIKETIN
        </a>
        <h2 class="mb-1">Buat akun baru</h2>
        <p class="text-muted-strong small mb-0">Daftar gratis untuk mulai memesan tiket acara.</p>
    </div>

    <?= $this->include('partials/flash') ?>

    <form action="<?= base_url('auth/register') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="name">Nama lengkap</label>
            <input type="text" class="form-control" id="name" name="name" value="<?= esc(old('name')) ?>" required placeholder="Nama sesuai identitas">
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email')) ?>" required placeholder="nama@email.com">
        </div>
        <div class="mb-3">
            <label class="form-label" for="phone">Nomor telepon <span class="text-muted-strong fw-normal">(opsional)</span></label>
            <input type="tel" class="form-control" id="phone" name="phone" value="<?= esc(old('phone')) ?>" placeholder="08xxxxxxxxxx">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" required placeholder="Minimal 8 karakter">
            <div class="form-text">Gunakan huruf besar, huruf kecil, angka, dan simbol. Contoh: <span class="mono">Tiketin2026!</span></div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="confirm">Ulangi password</label>
            <input type="password" class="form-control" id="confirm" name="confirm" required placeholder="Ketik ulang password">
        </div>
        <button class="btn btn-primary w-100 py-2">Daftar Akun</button>
    </form>

    <hr class="my-4">
    <p class="text-center small mb-0 text-muted-strong">Sudah punya akun? <a href="<?= base_url('login') ?>" class="fw-semibold">Masuk di sini</a></p>
</div>
<?= $this->endSection() ?>
