<?php

declare(strict_types=1);

require_once __DIR__ . '/../../App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/klaim_queries.php';

$currentUser = auth_require_role(['mahasiswa']);
$riwayat = get_mahasiswa_claim_history(db(), (int) $currentUser['id_pengguna']);
$pesan = flash();

// Tab yang dibuka: dari ?tab=..., supaya kembali dari halaman detail tetap di tab yang sama.
// kunci => label tombol tab
$tabRiwayat = [
    'temuan' => 'Laporan Temuan',
    'hilang' => 'Laporan Kehilangan',
    'klaim'  => 'Riwayat Klaim',
];
$tabAktif = is_string($_GET['tab'] ?? null) && isset($tabRiwayat[$_GET['tab']])
    ? $_GET['tab']
    : 'temuan';

$pageTitle = 'Riwayat Laporan';
$menuAktif = 'riwayat';

/**
 * Lama menunggu dalam hari sejak tanggal tertentu (0 kalau tidak valid).
 * Dipakai penanda "lewat tenggat" pada klaim yang siap diambil.
 */
$hariSejak = static function ($tanggal): int {
    if ($tanggal === null || (string) $tanggal === '') {
        return 0;
    }

    $waktu = strtotime((string) $tanggal);

    if ($waktu === false) {
        return 0;
    }

    return max(0, (int) floor((time() - $waktu) / 86400));
};

// Sama dengan batas di halaman Penerimaan Barang petugas.
$batasHariPengambilan = 14;

$statusLabel = static function (string $status): string {
    return match ($status) {
        'siap_diambil', 'diterima', 'dibatalkan' => status_klaim_meta($status)['label'],
        default => status_laporan_meta($status)['label'],
    };
};

$statusBadge = static function (string $status): string {
    return match ($status) {
        'siap_diambil', 'diterima', 'dibatalkan' => status_klaim_meta($status)['badge'],
        default => status_laporan_meta($status)['badge'],
    };
};

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/mahasiswa/navbar.php';
?>

<main class="w-full px-4 py-8 md:px-20">
    <?php require APP_ROOT . '/App/views/components/alert.php'; ?>

    <p class="text-xs font-semibold">LOST &amp; FOUND POLINEMA</p>
    <h1 class="mt-2 font-display text-2xl font-bold">Riwayat Laporan Saya</h1>
    <p class="mt-2 text-sm">Daftar laporan kehilangan, barang temuan, dan klaim yang pernah kamu ajukan.</p>

    <!-- Tab riwayat (gaya sama dengan tab Data Master petugas). Diatur riwayat-tab.js -->
    <div class="mt-6 flex flex-wrap gap-2" role="tablist">
        <?php foreach ($tabRiwayat as $kunci => $label): ?>
            <button
                type="button"
                role="tab"
                data-tab-riwayat="<?= h($kunci) ?>"
                aria-selected="<?= $kunci === $tabAktif ? 'true' : 'false' ?>"
                class="rounded-full border px-4 py-2.5 text-sm font-semibold transition <?= $kunci === $tabAktif
                    ? 'border-tt-orange bg-tt-orange text-tt-navy'
                    : 'border-tt-outline bg-white text-tt-navy hover:bg-white/70' ?>">
                <?= h($label) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <?php foreach ([
        'temuan' => ['title' => 'Laporan Temuan Barang', 'description' => 'Daftar barang temuan yang pernah kamu laporkan.'],
        'hilang' => ['title' => 'Laporan Kehilangan Barang', 'description' => 'Daftar barang hilang yang pernah kamu laporkan.'],
    ] as $jenis => $section): ?>
        <section data-panel-riwayat="<?= h($jenis) ?>" <?= $jenis === $tabAktif ? '' : 'hidden' ?>>
        <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-display text-lg font-semibold"><?= h($section['title']) ?></h2>
                <p class="mt-2 text-xs"><?= h($section['description']) ?></p>
            </div>
            <!-- Nomor halaman diisi pagination.js -->
            <div data-pagination-for="riwayat-<?= h($jenis) ?>"></div>
        </div>

        <div class="mt-6 overflow-x-auto rounded-2xl border border-tt-outline bg-white">
            <table class="w-full min-w-180 text-left text-sm">
                <thead class="bg-tt-tablehead font-display text-base">
                    <tr>
                        <th class="px-6 py-5 font-semibold whitespace-nowrap">Nama Barang</th>
                        <th class="px-6 py-5 font-semibold whitespace-nowrap">Kategori</th>
                        <th class="px-6 py-5 font-semibold whitespace-nowrap">Lokasi</th>
                        <th class="px-6 py-5 font-semibold whitespace-nowrap">Tanggal &amp; Waktu</th>
                        <th class="px-6 py-5 font-semibold whitespace-nowrap">Status</th>
                        <th class="px-6 py-5 font-semibold whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody id="riwayat-<?= h($jenis) ?>" data-paginate>
                    <?php if ($riwayat[$jenis] === []): ?>
                        <tr data-paginate-skip><td colspan="6" class="px-6 py-6 text-left text-gray-500 md:text-center">Belum ada laporan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($riwayat[$jenis] as $laporan): ?>
                            <tr class="border-t border-tt-outline">
                                <td class="px-6 py-4"><?= h($laporan['judul']) ?></td>
                                <td class="px-6 py-4"><?= h($laporan['nama_kategori']) ?></td>
                                <td class="px-6 py-4"><?= h($laporan['lokasi_kejadian']) ?></td>
                                <td class="px-6 py-4"><?= h(format_date_time((string) $laporan['tanggal_waktu_kejadian'])) ?></td>
                                <td class="px-6 py-4">
                                    <span class="tt-badge <?= h($statusBadge((string) $laporan['status'])) ?>">
                                        <?= h($statusLabel((string) $laporan['status'])) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="<?= h(base_url('mahasiswa/laporan/detail.php?id=' . (int) $laporan['id_pengumuman'])) ?>"
                                       class="font-semibold hover:text-tt-orange">Lihat Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        </section>
    <?php endforeach; ?>

    <section data-panel-riwayat="klaim" <?= $tabAktif === 'klaim' ? '' : 'hidden' ?>>
    <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="font-display text-lg font-semibold">Riwayat Klaim Barang</h2>
            <p class="mt-2 text-xs">Daftar klaim barang yang pernah kamu ajukan.</p>
        </div>
        <!-- Nomor halaman diisi pagination.js -->
        <div data-pagination-for="riwayat-klaim"></div>
    </div>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-tt-outline bg-white">
        <table class="w-full min-w-180 text-left text-sm">
            <thead class="bg-tt-tablehead font-display text-base">
                <tr>
                    <th class="px-6 py-5 font-semibold whitespace-nowrap">Nama Barang</th>
                    <th class="px-6 py-5 font-semibold whitespace-nowrap">Tanggal Pengajuan</th>
                    <th class="px-6 py-5 font-semibold whitespace-nowrap">Status</th>
                    <th class="px-6 py-5 font-semibold whitespace-nowrap">Catatan Petugas</th>
                    <th class="px-6 py-5 font-semibold whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody id="riwayat-klaim" data-paginate>
                <?php if ($riwayat['klaim'] === []): ?>
                    <tr data-paginate-skip><td colspan="5" class="px-6 py-6 text-left text-gray-500 md:text-center">Belum ada klaim.</td></tr>
                <?php else: ?>
                    <?php foreach ($riwayat['klaim'] as $klaim): ?>
                        <tr class="border-t border-tt-outline">
                            <td class="px-6 py-4">
                                <p class="font-semibold"><?= h($klaim['judul']) ?></p>
                                <p class="text-xs"><?= h($klaim['lokasi_kejadian']) ?></p>
                            </td>
                            <td class="px-6 py-4"><?= h(format_date_time((string) $klaim['tanggal_pengajuan'])) ?></td>
                            <td class="px-6 py-4">
                                <span class="tt-badge <?= h(status_klaim_meta((string) $klaim['status_verifikasi'])['badge']) ?>">
                                    <?= h($statusLabel((string) $klaim['status_verifikasi'])) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4"><?= h($klaim['catatan_verifikasi'] ?: 'Belum ada catatan') ?></td>
                            <td class="px-6 py-4">
                                <?php if ($klaim['status_verifikasi'] === 'siap_diambil'): ?>
                                    <?php $hariMenunggu = $hariSejak($klaim['tanggal_verifikasi']); ?>
                                    <p class="text-xs">
                                        Ambil di <strong><?= h($klaim['nama_pos'] ?? 'pos penyerahan') ?></strong>
                                    </p>
                                    <p class="mt-1 text-xs <?= $hariMenunggu > $batasHariPengambilan ? 'font-semibold text-red-600' : 'text-gray-600' ?>">
                                        Sudah <?= $hariMenunggu ?> hari menunggu diambil<?= $hariMenunggu > $batasHariPengambilan ? ' (lewat tenggat)' : '' ?>.
                                    </p>
                                    <a href="<?= h(base_url('mahasiswa/klaim/konfirmasi.php?id=' . (int) $klaim['id_klaim'])) ?>"
                                       class="mt-2 inline-block rounded-lg bg-tt-navy px-3 py-2 text-xs font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">
                                        Konfirmasi Terima
                                    </a>
                                <?php elseif ($klaim['status_verifikasi'] === 'diterima'): ?>
                                    <p class="text-xs font-semibold">
                                        Diterima <?= h(format_date_time($klaim['tanggal_diterima'])) ?>
                                    </p>
                                    <p class="mt-1 text-xs">
                                        Rating: <?= h($klaim['rating_feedback'] ?? '-') ?>/5
                                    </p>
                                    <?php if (!empty($klaim['komentar_feedback'])): ?>
                                        <p class="mt-1 text-xs text-gray-600">
                                            <?= h($klaim['komentar_feedback']) ?>
                                        </p>
                                    <?php endif; ?>
                                <?php elseif ($klaim['status_verifikasi'] === 'menunggu'): ?>
                                    <form
                                        method="post"
                                        action="<?= h(base_url('mahasiswa/klaim/batalkan.php')) ?>"
                                        data-konfirmasi="Batalkan klaim ini? Kamu bisa mengajukan klaim lain untuk barang yang sama."
                                    >
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_klaim" value="<?= (int) $klaim['id_klaim'] ?>">
                                        <button type="submit" class="tt-btn-outline px-3 py-2 text-xs">
                                            Batalkan Klaim
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs text-gray-500">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    </section>
</main>

<script src="<?= h(base_url('assets/js/riwayat-tab.js')) ?>" defer></script>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>
