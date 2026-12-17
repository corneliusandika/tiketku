<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php $stack = array_slice($events, 0, 3); ?>
<section class="home-stage" data-home>
    <div class="home-bg" aria-hidden="true">
        <span class="home-glow g1"></span>
        <span class="home-glow g2"></span>
        <span class="home-glow g3"></span>
        <span class="home-grid"></span>
    </div>

    <div class="container home-inner">
        <div class="home-flash"><?= $this->include('partials/flash') ?></div>

        <div class="home-copy">
            <h1 class="home-title">
                <span class="home-line"><span>Pilih acaranya,</span></span>
                <span class="home-line"><span>tiketnya <em>langsung jadi.</em></span></span>
            </h1>
            <p class="home-sub">Pesan, bayar, lalu masuk cukup dengan QR.</p>

            <form action="<?= base_url('events') ?>" method="get" class="home-search" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="q" class="form-control" placeholder="Cari acara atau lokasi" aria-label="Cari acara atau lokasi">
                <button class="btn btn-accent" aria-label="Cari acara"><span class="d-none d-sm-inline">Cari</span><i class="bi bi-arrow-right d-sm-none"></i></button>
            </form>

            <nav class="home-cats" aria-label="Kategori acara">
                <a class="chip" href="<?= base_url('events') ?>">Semua</a>
                <?php foreach ($categories as $cat): ?>
                    <a class="chip" href="<?= base_url('events?category=' . $cat['id']) ?>"><?= esc($cat['category_name']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="home-stack-wrap">
            <div class="home-stack" data-stack aria-label="Acara terdekat">
                <?php foreach ($stack as $i => $event): ?>
                    <a class="ticket-card" data-slot="<?= $i ?>" style="--enter: <?= $i ?>" href="<?= base_url('events/' . $event['slug']) ?>">
                        <img src="<?= poster_url($event['poster'] ?? null) ?>" alt="Poster <?= esc($event['event_name']) ?>" class="tc-poster" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
                        <span class="tc-body">
                            <span class="tc-date"><?= (int) date('j', strtotime($event['event_date'])) ?> <?= esc(bulan_singkat($event['event_date'])) ?></span>
                            <span class="tc-title"><?= esc($event['event_name']) ?></span>
                            <span class="tc-meta"><i class="bi bi-geo-alt"></i> <?= esc($event['venue']) ?></span>
                            <span class="tc-foot">
                                <span class="tc-price"><?= $event['min_price'] === null ? 'Gratis' : rupiah($event['min_price']) ?></span>
                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </span>
                        </span>
                    </a>
                <?php endforeach; ?>

                <?php if ($stack === []): ?>
                    <div class="ticket-card is-empty" data-slot="0" style="--enter: 0">
                        <span class="tc-body">
                            <span class="tc-title">Acara baru segera hadir</span>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <a href="<?= base_url('events') ?>" class="home-all">Semua acara <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= asset_url('assets/js/home.js') ?>" defer></script>
<?= $this->endSection() ?>
