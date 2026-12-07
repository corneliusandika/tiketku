<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="auth-card">
    <div class="text-center mb-4">
        <a href="<?= base_url('/') ?>" class="brand mb-3">
            <span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span> TIKETIN
        </a>
        <h2 class="mb-1">Lupa password</h2>
        <p class="text-muted-strong small mb-0">Masukkan email akun Anda untuk menerima tautan reset.</p>
    </div>

    <?= $this->include('partials/flash') ?>

    <?php if (session()->getFlashdata('devResetLink')): ?>
        <div class="alert alert-info small" role="status">
            <div class="fw-semibold mb-1"><i class="bi bi-tools me-1"></i>Mode development</div>
            SMTP belum diatur, jadi email tidak terkirim. Gunakan tautan ini untuk menguji:
            <a class="d-block text-break mt-1" href="<?= esc(session()->getFlashdata('devResetLink'), 'attr') ?>"><?= esc(session()->getFlashdata('devResetLink')) ?></a>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('auth/forgot-password') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="email">Email terdaftar</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email')) ?>" required placeholder="nama@email.com">
        </div>
        <button class="btn btn-primary w-100 py-2">Kirim tautan reset</button>
    </form>

    <hr class="my-4">
    <p class="text-center small mb-0 text-muted-strong"><a href="<?= base_url('login') ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke halaman masuk</a></p>
</div>
<?= $this->endSection() ?>
