<?php
/**
 * App/views/components/pagination.php
 * Navigasi pagination bergaya pil (mengikuti Public/petugas/data-master.php).
 *
 * Cara pakai di halaman (di sebelah judul section/tabel):
 *   $paginationId      = 'riwayat-temuan';
 *   $paginationTarget  = '#tbody-riwayat-temuan';
 *   $paginationPerPage = 8;      // opsional, bawaan 8
 *   $paginationBorder  = false;  // opsional, true bila diletakkan di atas kartu putih
 *   $paginationScroll  = '';     // opsional, 'nearest' untuk panel tinggi (mis. sidecard)
 *   require APP_ROOT . '/App/views/components/pagination.php';
 */
$paginationId = $paginationId ?? 'list';
$paginationTarget = $paginationTarget ?? '';
$paginationPerPage = max(1, (int) ($paginationPerPage ?? 8));
$paginationBorder = (bool) ($paginationBorder ?? false);
$paginationScroll = $paginationScroll ?? '';
?>
<div
    data-pagination="<?= h($paginationId) ?>"
    data-pagination-target="<?= h($paginationTarget) ?>"
    data-pagination-per-page="<?= $paginationPerPage ?>"
    <?php if ($paginationScroll !== ''): ?>
        data-pagination-scroll="<?= h($paginationScroll) ?>"
    <?php endif; ?>
    class="flex items-center gap-1 rounded-full bg-white px-3 py-2 shadow-sm<?= $paginationBorder ? ' border border-tt-outline' : '' ?>"
    role="navigation"
    aria-label="Navigasi halaman <?= h($paginationId) ?>">

    <button
        type="button"
        data-pagination-prev
        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-2xl font-semibold leading-none transition hover:bg-tt-tablehead disabled:cursor-not-allowed disabled:opacity-40"
        aria-label="Halaman sebelumnya">

        ‹

    </button>

    <div
        data-pagination-pages
        class="flex items-center gap-1">

    </div>

    <button
        type="button"
        data-pagination-next
        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-2xl font-semibold leading-none transition hover:bg-tt-tablehead disabled:cursor-not-allowed disabled:opacity-40"
        aria-label="Halaman berikutnya">

        ›

    </button>

</div>
<?php
unset(
    $paginationId,
    $paginationTarget,
    $paginationPerPage,
    $paginationBorder,
    $paginationScroll
);
