<?php
$date = (int) date('j', strtotime($event['event_date']));
$month = bulan_singkat($event['event_date']);
?>
<div class="col-sm-6 col-lg-4 d-flex">
    <a class="event-card text-decoration-none w-100" href="<?= base_url('events/' . $event['slug']) ?>">
        <div class="poster-wrap">
            <img src="<?= poster_url($event['poster'] ?? null) ?>" alt="Poster <?= esc($event['event_name']) ?>" class="poster">
            <div class="poster-date"><?= esc($month) ?><strong><?= $date ?></strong></div>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <span class="badge text-bg-light border"><?= esc($event['category_name'] ?? 'Acara') ?></span>
                <?php if (($event['available'] ?? 0) <= 0): ?>
                    <span class="badge text-bg-secondary">Habis</span>
                <?php elseif (($event['available'] ?? 0) <= 20): ?>
                    <span class="badge text-bg-warning">Sisa <?= (int) $event['available'] ?></span>
                <?php endif; ?>
            </div>
            <h4 class="mb-1 mt-1 event-title"><?= esc($event['event_name']) ?></h4>
            <div class="meta"><i class="bi bi-geo-alt me-1"></i><?= esc($event['venue']) ?></div>
            <div class="meta"><i class="bi bi-clock me-1"></i><?= waktu_id($event['start_time']) ?> WIB &middot; <?= tanggal_id($event['event_date'], false) ?></div>
            <div class="d-flex justify-content-between align-items-center border-top event-price-row">
                <span class="meta">Mulai dari</span>
                <span class="price"><?= $event['min_price'] === null ? 'Gratis' : rupiah($event['min_price']) ?></span>
            </div>
        </div>
    </a>
</div>
