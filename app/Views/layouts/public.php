<?php
$user       = current_user();
$fullScreen = $fullScreen ?? false;
?>
<!doctype html>
<html lang="id">
<head>
    <script>document.documentElement.classList.add('js');</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'TIKETIN') ?> &middot; TIKETIN</title>
    <link rel="icon" href="<?= base_url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">
</head>
<body class="<?= $fullScreen ? 'is-fullscreen' : '' ?>">
<nav class="navbar navbar-expand-lg navbar-tiketin sticky-top py-2">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('/') ?>">
            <span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>
            TIKETIN
        </a>
        <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navPublic">
            <i class="bi bi-list fs-3"></i>
        </button>
        <div class="collapse navbar-collapse" id="navPublic">
            <ul class="navbar-nav me-auto ms-lg-3 gap-1">
                <li class="nav-item"><a class="nav-link" href="<?= base_url('/') ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= base_url('events') ?>">Acara</a></li>
            </ul>
            <div class="d-flex gap-2 align-items-center flex-wrap py-2 py-lg-0">
                <?php if ($user !== null): ?>
                    <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-accent">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                    <form action="<?= base_url('logout') ?>" method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-account">Keluar</button>
                    </form>
                <?php else: ?>
                    <a href="<?= base_url('login') ?>" class="btn btn-sm btn-account">Masuk</a>
                    <a href="<?= base_url('register') ?>" class="btn btn-sm btn-accent">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if ($fullScreen): ?>
<main class="fullscreen-main">
    <?= $this->renderSection('content') ?>
</main>
<?php else: ?>
<main class="container py-4 py-lg-5">
    <?= $this->include('partials/flash') ?>
    <?= $this->renderSection('content') ?>
</main>

<footer class="footer-tiketin">
    <div class="container d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span><i class="bi bi-ticket-perforated me-1"></i> TIKETIN &middot; Pemesanan tiket online</span>
        <span class="d-flex gap-3">
            <a href="<?= base_url('events') ?>" class="link-secondary">Acara</a>
            <a href="<?= base_url('login') ?>" class="link-secondary">Masuk</a>
        </span>
    </div>
</footer>
<?php endif; ?>

<script src="<?= base_url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
