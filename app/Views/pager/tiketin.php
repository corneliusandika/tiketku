<?php

/**
 * Navigasi halaman TIKETIN: tombol sebelumnya/berikutnya yang jelas, nomor halaman,
 * dan keterangan posisi data. Di layar kecil hanya tombol dan keterangan yang tampil.
 *
 * @var \CodeIgniter\Pager\PagerRenderer $pager
 */
$pager->setSurroundCount(2);

if ($pager->getPageCount() <= 1) {
    return;
}

$links = $pager->links();
$first = (int) ($links[0]['title'] ?? 1);
$last  = (int) ($links[count($links) - 1]['title'] ?? $pager->getPageCount());
$count = $pager->getPageCount();
?>
<nav class="tk-pager" aria-label="Navigasi halaman">
    <p class="tk-pager-info">
        Menampilkan <strong><?= $pager->getPerPageStart() ?>&ndash;<?= $pager->getPerPageEnd() ?></strong>
        dari <strong><?= $pager->getTotal() ?></strong>
        <span class="tk-pager-page">&middot; halaman <?= $pager->getCurrentPageNumber() ?> dari <?= $count ?></span>
    </p>

    <div class="tk-pager-row">
        <?php if ($pager->hasPreviousPage()): ?>
            <a class="btn btn-soft tk-pager-step" href="<?= $pager->getPreviousPage() ?>" rel="prev">
                <i class="bi bi-arrow-left"></i> Sebelumnya
            </a>
        <?php else: ?>
            <span class="btn btn-soft tk-pager-step disabled" aria-disabled="true">
                <i class="bi bi-arrow-left"></i> Sebelumnya
            </span>
        <?php endif; ?>

        <ul class="tk-pager-nums">
            <?php if ($first > 1): ?>
                <li><a class="tk-pager-num" href="<?= $pager->getFirst() ?>" aria-label="Halaman 1">1</a></li>
                <?php if ($first > 2): ?><li class="tk-pager-gap" aria-hidden="true">&hellip;</li><?php endif; ?>
            <?php endif; ?>

            <?php foreach ($links as $link): ?>
                <li>
                    <a class="tk-pager-num<?= $link['active'] ? ' active' : '' ?>" href="<?= $link['uri'] ?>"
                       aria-label="Halaman <?= $link['title'] ?>"<?= $link['active'] ? ' aria-current="page"' : '' ?>><?= $link['title'] ?></a>
                </li>
            <?php endforeach; ?>

            <?php if ($last < $count): ?>
                <?php if ($last < $count - 1): ?><li class="tk-pager-gap" aria-hidden="true">&hellip;</li><?php endif; ?>
                <li><a class="tk-pager-num" href="<?= $pager->getLast() ?>" aria-label="Halaman <?= $count ?>"><?= $count ?></a></li>
            <?php endif; ?>
        </ul>

        <?php if ($pager->hasNextPage()): ?>
            <a class="btn btn-primary tk-pager-step" href="<?= $pager->getNextPage() ?>" rel="next">
                Berikutnya <i class="bi bi-arrow-right"></i>
            </a>
        <?php else: ?>
            <span class="btn btn-primary tk-pager-step disabled" aria-disabled="true">
                Berikutnya <i class="bi bi-arrow-right"></i>
            </span>
        <?php endif; ?>
    </div>
</nav>
