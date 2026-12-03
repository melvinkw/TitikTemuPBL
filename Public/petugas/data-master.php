<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/config/database.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/master_queries.php';

$currentUser = auth_require_role(['petugas']);

$pageTitle = 'Lihat Data Master';

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/petugas/navbar.php';

$masterData = [
    'kategori' => [],
    'lokasi' => [],
    'pos' => [],
];

$masterError = null;

/** Menyeragamkan baris database menjadi bentuk yang dipakai data-master.js. */
$toMasterRow = static function (string $nama, ?string $deskripsi, mixed $isActive): array {
    $status = in_array($isActive, [true, 1, '1', 't', 'true'], true)
        ? 'Aktif'
        : 'Nonaktif';

    return [
        'nama' => $nama,
        'deskripsi' => $deskripsi !== null && trim($deskripsi) !== ''
            ? trim($deskripsi)
            : '—',
        'status' => $status,
    ];
};

try {
    $pdo = db();

    foreach (get_all_kategori($pdo) as $baris) {
        $masterData['kategori'][] = $toMasterRow(
            (string) $baris['nama_kategori'],
            $baris['deskripsi'] !== null ? (string) $baris['deskripsi'] : null,
            $baris['is_active']
        );
    }

    foreach (get_all_lokasi($pdo) as $baris) {
        $masterData['lokasi'][] = $toMasterRow(
            (string) $baris['nama_lokasi'],
            $baris['deskripsi'] !== null ? (string) $baris['deskripsi'] : null,
            $baris['is_active']
        );
    }

    foreach (get_all_pos($pdo) as $baris) {
        $detail = trim((string) ($baris['detail_lokasi'] ?? ''));
        $deskripsi = $baris['nama_lokasi']
            . ($detail !== '' ? ' — ' . $detail : '');

        $masterData['pos'][] = $toMasterRow(
            (string) $baris['nama_pos'],
            $deskripsi,
            $baris['is_active']
        );
    }
} catch (Throwable $error) {
    $masterError = safe_error_message(
        'Data master',
        log_internal_error('Gagal memuat data master petugas', $error)
    );
}

$tabData = [
    'kategori' => 'Kategori',
    'lokasi' => 'Lokasi Master',
    'pos' => 'Pos penyerahan',
];

?>

<body class="min-h-screen bg-tt-primary font-body text-tt-navy antialiased">

    <main class="mx-auto flex w-full max-w-[1440px] flex-col gap-8 px-5 py-7 sm:px-8 lg:px-20 lg:py-9">

        <section class="space-y-5">

            <div class="space-y-2 px-4">

                <p class="text-sm font-semibold tracking-wide">
                    RUANG KERJA PETUGAS
                </p>

                <h1 class="font-display text-[32px] font-extrabold leading-tight">
                    Lihat Data Master
                </h1>

                <p class="text-xs leading-relaxed text-tt-navy/80">
                    Kategori, lokasi, dan pos penyerahan yang dipakai sebagai pilihan saat mahasiswa membuat laporan.
                </p>

            </div>

            <!-- nav tab -->
            <div class="flex flex-wrap gap-2 px-4">

                <?php foreach ($tabData as $key => $label): ?>

                    <button
                        type="button"
                        data-tab="<?= h($key) ?>"
                        class="master-tab rounded-full border px-4 py-2.5 text-sm font-semibold transition <?= $key === 'kategori'
                            ? 'border-tt-orange bg-tt-orange text-tt-navy'
                            : 'border-tt-outline bg-white text-tt-navy hover:bg-white/70' ?>">

                        <?= h($label) ?>

                    </button>

                <?php endforeach; ?>

            </div>

            <!-- informasi -->
            <div class="mx-4 rounded-xl border-l-4 border-amber-300 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-tt-navy">

                Petugas hanya untuk melihat data master. Perubahan data hanya dapat dilakukan admin.

            </div>

            <?php if ($masterError !== null): ?>

                <div class="mx-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700" role="alert">

                    <?= h($masterError) ?>

                </div>

            <?php endif; ?>

        </section>

        <section class="space-y-3">

            <div class="flex flex-wrap items-center justify-between gap-4 px-4">

                <h2
                    id="table-title"
                    class="font-display text-xl font-semibold">

                    Kategori Barang

                </h2>

                <!-- nav pagination -->
                <div
                    id="pagination"
                    class="flex items-center gap-1 rounded-full bg-white px-3 py-2 shadow-sm">

                    <button
                        type="button"
                        id="prev-page"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-2xl font-semibold leading-none transition hover:bg-tt-tablehead disabled:cursor-not-allowed disabled:opacity-40"
                        aria-label="Halaman sebelumnya">

                        ‹

                    </button>

                    <div
                        id="page-numbers"
                        class="flex items-center gap-1">

                    </div>

                    <button
                        type="button"
                        id="next-page"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-2xl font-semibold leading-none transition hover:bg-tt-tablehead disabled:cursor-not-allowed disabled:opacity-40"
                        aria-label="Halaman berikutnya">

                        ›

                    </button>

                </div>

            </div>

            <!-- tabel  -->
            <div class="overflow-hidden rounded-2xl border border-tt-outline bg-white">

                <div class="overflow-x-auto">

                    <table class="w-full min-w-[850px] border-collapse text-left">

                        <thead class="bg-tt-tablehead">

                            <tr class="font-display text-lg font-semibold">

                                <th class="px-5 py-5">
                                    Nama
                                </th>

                                <th class="px-5 py-5">
                                    Deskripsi
                                </th>

                                <th class="px-5 py-5">
                                    Status
                                </th>

                            </tr>

                        </thead>

                        <!-- isi tabel (js) -->
                        <tbody
                            id="master-table-body"
                            class="divide-y divide-tt-outline text-sm">

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </main>

     <?php require APP_ROOT . '/App/views/components/footer-bar.php'; ?>

    <script>
        window.masterData = <?= json_encode(
            $masterData,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
        ) ?>;

        window.masterTabs = <?= json_encode(
            $tabData,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
        ) ?>;
    </script>

    <script src="<?= h(base_url('assets/js/data-master.js')) ?>"></script>

</body>

</html>
