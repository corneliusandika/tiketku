<?php
$user = current_user();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'TIKETIN') ?> &middot; TIKETIN</title>
    <link rel="icon" href="<?= base_url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-tiketin sticky-top py-2">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand" href="<?= base_url('/') ?>">
            <span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>
            TIKETIN
        </a>
        <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navApp">
            <i class="bi bi-list fs-3"></i>
        </button>
        <div class="collapse navbar-collapse" id="navApp">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <li class="nav-item"><a class="nav-link" href="<?= base_url('events') ?>"><i class="bi bi-compass me-1"></i>Jelajah Acara</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">
                        <i class="bi bi-person-circle me-1"></i><?= esc($user['name'] ?? 'Pengguna') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><span class="dropdown-item-text small text-muted-strong"><?= esc(role_label($user['role_name'] ?? 'customer')) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= base_url('dashboard') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                        <li><a class="dropdown-item" href="<?= base_url('profile') ?>"><i class="bi bi-person-gear me-2"></i>Profil</a></li>
                        <li>
                            <form action="<?= base_url('logout') ?>" method="post">
                                <?= csrf_field() ?>
                                <button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-lg-4 py-3 py-lg-4">
    <div class="app-shell">
        <?= $this->include('partials/sidebar') ?>
        <div class="app-main">
            <?= $this->include('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/vendor/bootstrap.bundle.min.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
