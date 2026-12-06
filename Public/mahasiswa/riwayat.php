<?php

declare(strict_types=1);

require_once __DIR__ . '/../../App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/klaim_queries.php';

$currentUser = auth_require_role(['mahasiswa']);
$riwayat = get_mahasiswa_claim_history(db(), (int) $currentUser['id_pengguna']);
$pesan = flash();

$pageTitle = 'Riwayat Laporan';
$menuAktif = 'riwayat';

$statusLabel = static function (string $status): string {
    return match ($status) {
        'menunggu' => 'Menunggu Verifikasi',
        'tersedia' => 'Tersedia',
        'diproses' => 'Diproses',
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'ditutup' => 'Ditutup',
        'siap_diambil' => 'Barang Siap Diambil',
        'diterima' => 'Barang Sudah Diterima',
        'dibatalkan' => 'Dibatalkan',
        default => $status,
    };
};

$riwayatPayload = [
    'temuan' => [],
    'hilang' => [],
    'klaim' => [],
];

foreach (['temuan', 'hilang'] as $jenis) {
    foreach (($riwayat[$jenis] ?? []) as $laporan) {
        $riwayatPayload[$jenis][] = [
            'judul' => (string) ($laporan['judul'] ?? ''),
            'kategori' => (string) ($laporan['nama_kategori'] ?? ''),
            'lokasi' => (string) ($laporan['lokasi_kejadian'] ?? ''),
            'tanggal' => format_date_time((string) ($laporan['tanggal_waktu_kejadian'] ?? '')),
            'status' => $statusLabel((string) ($laporan['status'] ?? '')),
            'detail_url' => base_url('mahasiswa/laporan/detail.php?id=' . (int) ($laporan['id_pengumuman'] ?? 0)),
        ];
    }
}

foreach (($riwayat['klaim'] ?? []) as $klaim) {
    $statusVerifikasi = (string) ($klaim['status_verifikasi'] ?? '');
    $catatanRaw = trim((string) ($klaim['catatan_verifikasi'] ?? ''));

    $riwayatPayload['klaim'][] = [
        'judul' => (string) ($klaim['judul'] ?? ''),
        'lokasi' => (string) ($klaim['lokasi_kejadian'] ?? ''),
        'tanggal_pengajuan' => format_date_time((string) ($klaim['tanggal_pengajuan'] ?? '')),
        'status' => $statusLabel($statusVerifikasi),
        'status_raw' => $statusVerifikasi,
        'catatan' => $catatanRaw !== '' ? $catatanRaw : 'Belum ada catatan',
        'nama_pos' => (string) ($klaim['nama_pos'] ?? 'pos penyerahan'),
        'konfirmasi_url' => base_url('mahasiswa/klaim/konfirmasi.php?id=' . (int) ($klaim['id_klaim'] ?? 0)),
        'tanggal_diterima' => !empty($klaim['tanggal_diterima'])
            ? format_date_time((string) $klaim['tanggal_diterima'])
            : '',
        'rating' => $klaim['rating_feedback'] !== null && $klaim['rating_feedback'] !== ''
            ? (string) $klaim['rating_feedback']
            : '-',
        'komentar' => (string) ($klaim['komentar_feedback'] ?? ''),
    ];
}

$tabData = [
    'temuan' => 'Laporan Temuan',
    'hilang' => 'Laporan Kehilangan',
    'klaim' => 'Riwayat Klaim',
];

$jsonFlags = JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT;

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/mahasiswa/navbar.php';
?>

<main class="mx-auto flex w-full max-w-[1440px] flex-col gap-8 px-5 py-7 sm:px-8 lg:px-20 lg:py-9">
    <?php require APP_ROOT . '/App/views/components/alert.php'; ?>

    <section class="space-y-5">
        <div class="space-y-2 px-4">
            <p class="text-sm font-semibold tracking-wide">
                LOST &amp; FOUND POLINEMA
            </p>
            <h1 class="font-display text-[32px] font-extrabold leading-tight">
                Riwayat Laporan Saya
            </h1>
            <p class="text-xs leading-relaxed text-tt-navy/80">
                Daftar laporan kehilangan, barang temuan, dan klaim yang pernah kamu ajukan.
            </p>
        </div>

        <!-- nav tab -->
        <div class="flex flex-wrap gap-2 px-4">
            <?php foreach ($tabData as $key => $label): ?>
                <button
                    type="button"
                    data-tab="<?= h($key) ?>"
                    class="riwayat-tab rounded-full border px-4 py-2.5 text-sm font-semibold transition <?= $key === 'temuan'
                        ? 'border-tt-orange bg-tt-orange text-tt-navy'
                        : 'border-tt-outline bg-white text-tt-navy hover:bg-white/70' ?>">
                    <?= h($label) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-4 px-4">
            <div>
                <h2 id="table-title" class="font-display text-xl font-semibold">
                    Laporan Temuan Barang
                </h2>
                <p id="table-description" class="mt-1 text-xs text-tt-navy/80">
                    Daftar barang temuan yang pernah kamu laporkan.
                </p>
            </div>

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

                <div id="page-numbers" class="flex items-center gap-1"></div>

                <button
                    type="button"
                    id="next-page"
                    class="flex h-8 w-8 items-center justify-center rounded-full text-2xl font-semibold leading-none transition hover:bg-tt-tablehead disabled:cursor-not-allowed disabled:opacity-40"
                    aria-label="Halaman berikutnya">
                    ›
                </button>
            </div>
        </div>

        <!-- tabel -->
        <div class="overflow-hidden rounded-2xl border border-tt-outline bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] border-collapse text-left">
                    <thead id="riwayat-table-head" class="bg-tt-tablehead">
                        <tr class="font-display text-base font-semibold">
                            <th class="px-6 py-5 whitespace-nowrap">Nama Barang</th>
                            <th class="px-6 py-5 whitespace-nowrap">Kategori</th>
                            <th class="px-6 py-5 whitespace-nowrap">Lokasi</th>
                            <th class="px-6 py-5 whitespace-nowrap">Tanggal &amp; Waktu</th>
                            <th class="px-6 py-5 whitespace-nowrap">Status</th>
                            <th class="px-6 py-5 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="riwayat-table-body" class="divide-y divide-tt-outline text-sm">
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-slate-500">
                                Memuat data...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<script>
    window.riwayatData = <?= json_encode($riwayatPayload, $jsonFlags) ?>;
    window.riwayatTabs = <?= json_encode($tabData, $jsonFlags) ?>;
</script>
<script src="<?= h(base_url('assets/js/mhs-riwayat.js')) ?>"></script>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>