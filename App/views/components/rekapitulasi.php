<?php
/**
 * App/views/components/rekapitulasi.php
 * Isi halaman Rekapitulasi Barang (Figma: Admin-Rekapitulasi).
 * Dipakai bersama oleh:
 *   Public/admin/rekap/rekapitulasi.php   (admin)
 *   Public/petugas/rekapitulasi.php       (petugas)
 * Bedanya hanya label ruang kerja, navbar, dan role yang boleh membuka.
 *
 * Cara pakai di halaman (di dalam <main>):
 *   $labelRuangKerja = 'RUANG KERJA PETUGAS';   // opsional
 *   require APP_ROOT . '/App/views/components/rekapitulasi.php';
 *
 * Halaman wajib mengisi $statistik, $perJenisStatus, $perKategori, dan
 * $perLokasi dari database sebelum require. Tidak ada angka contoh di sini:
 * kalau data gagal dimuat, halaman menandai $rekapGagal = true dan komponen
 * hanya menampilkan pesan, bukan angka palsu.
 */
$judulHalaman = 'Rekapitulasi Barang';
$deskripsiHalaman = 'Lihat jumlah laporan pada rentang tanggal tertentu berdasarkan jenis, status, kategori, dan lokasi kejadian.';

$statistik = $statistik ?? [];
$perJenisStatus = $perJenisStatus ?? [];
$perKategori = $perKategori ?? [];
$perLokasi = $perLokasi ?? [];
$rekapGagal = $rekapGagal ?? false;

// Halaman mengisi $tanggalMulaiInput & $tanggalAkhirInput (Y-m-d) dan $rekapError.
$tanggalMulaiInput = $tanggalMulaiInput ?? date('Y-m-01');
$tanggalAkhirInput = $tanggalAkhirInput ?? date('Y-m-d');
$rekapError = $rekapError ?? null;

// Label manusiawi untuk nilai enum di database.
$labelJenis = ['hilang' => 'Barang Hilang', 'temuan' => 'Barang Temuan'];
$labelStatus = [
    'menunggu' => 'Menunggu Pemeriksaan',
    'aktif' => 'Aktif',
    'tersedia' => 'Tersedia',
    'diproses' => 'Siap Diambil',
    'selesai' => 'Selesai',
    'ditolak' => 'Ditolak',
    'ditutup' => 'Ditutup',
];
$warnaStatus = [
    'menunggu' => 'bg-amber-400',
    'aktif' => 'bg-sky-500',
    'tersedia' => 'bg-emerald-500',
    'diproses' => 'bg-indigo-500',
    'selesai' => 'bg-green-600',
    'ditolak' => 'bg-red-500',
    'ditutup' => 'bg-slate-400',
];

// Kelompokkan baris (jenis, status, jumlah) per jenis untuk grafik batang.
$jenisKelompok = [];
$jumlahMaksJenis = 1;

foreach ($perJenisStatus as $baris) {
    $jenis = (string) $baris['jenis'];
    $jumlah = (int) $baris['jumlah'];

    $jenisKelompok[$jenis][] = [
        'status' => (string) $baris['status'],
        'jumlah' => $jumlah,
    ];

    $jumlahMaksJenis = max($jumlahMaksJenis, $jumlah);
}

$totalLaporan = array_sum(array_map(
    static fn (array $baris): int => (int) $baris['jumlah'],
    $perJenisStatus
));

$jumlahMaksRingkasan = 1;

foreach (array_merge($perKategori, $perLokasi) as $baris) {
    $jumlahMaksRingkasan = max($jumlahMaksRingkasan, (int) $baris['total']);
}

/**
 * Baris grafik batang untuk kategori/lokasi: total laporan dengan bagian
 * gelap sepanjang jumlah yang sudah selesai/ditutup.
 */
$renderRingkasan = static function (array $daftarBaris, int $maks): void {
    if ($daftarBaris === []) {
        echo '<p class="px-5 pb-5 text-sm text-gray-600">Belum ada laporan pada rentang tanggal ini.</p>';
        return;
    }
    ?>
    <ul class="flex flex-col gap-3 px-5 pb-5">
        <?php foreach ($daftarBaris as $baris): ?>
            <?php
            $total = (int) $baris['total'];
            $selesai = (int) $baris['selesai'];
            $lebarTotal = max(2, (int) round($total / $maks * 100));
            $lebarSelesai = $total > 0 ? (int) round($selesai / $total * 100) : 0;
            ?>
            <li class="min-w-0">
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="truncate font-semibold"><?= h($baris['nama']) ?></span>
                    <span class="shrink-0 text-xs text-gray-600">
                        <?= $total ?> laporan · <?= $selesai ?> selesai
                    </span>
                </div>
                <div class="mt-1 h-3 w-full overflow-hidden rounded-full bg-slate-100"
                     role="img"
                     aria-label="<?= h($baris['nama'] . ': ' . $total . ' laporan, ' . $selesai . ' selesai') ?>">
                    <div class="flex h-full" style="width: <?= $lebarTotal ?>%">
                        <div class="h-full bg-green-600" style="width: <?= $lebarSelesai ?>%"></div>
                        <div class="h-full flex-1 bg-sky-300"></div>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
};
?>
<div class="flex flex-col gap-4">
    <?php require APP_ROOT . '/App/views/components/judul-halaman.php'; ?>

    <!-- Filter rentang tanggal -->
    <form method="get" class="tt-card flex flex-col gap-4 p-4.5 md:flex-row">
        <label class="flex-1">
            <span class="tt-label">Dari tanggal</span>
            <span class="relative block">
                <input type="date" name="tanggal_mulai" value="<?= h($tanggalMulaiInput) ?>"
                       max="<?= h($tanggalAkhirInput) ?>" required
                       class="tt-input h-12 pr-11 [&::-webkit-calendar-picker-indicator]:opacity-0">
                <img src="<?= h(base_url('assets/images/icon-kalender.svg')) ?>" alt=""
                     class="pointer-events-none absolute top-3.25 right-3 h-5.75 w-6">
            </span>
        </label>

        <label class="flex-1">
            <span class="tt-label">Sampai tanggal</span>
            <span class="relative block">
                <input type="date" name="tanggal_akhir" value="<?= h($tanggalAkhirInput) ?>"
                       min="<?= h($tanggalMulaiInput) ?>" required
                       class="tt-input h-12 pr-11 [&::-webkit-calendar-picker-indicator]:opacity-0">
                <img src="<?= h(base_url('assets/images/icon-kalender.svg')) ?>" alt=""
                     class="pointer-events-none absolute top-3.25 right-3 h-5.75 w-6">
            </span>
        </label>

        <div class="flex flex-1 items-end md:px-2.5">
            <button type="submit" class="tt-btn w-full">Tampilkan Rekap</button>
        </div>
    </form>

    <?php if ($rekapError !== null): ?>
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <?= h($rekapError) ?>
        </div>
    <?php endif; ?>

    <?php if ($rekapGagal): ?>
        <div class="tt-card p-10 text-center">
            <h2 class="font-display text-lg font-semibold">Data rekapitulasi tidak tersedia</h2>
            <p class="mt-2 text-sm text-gray-600">
                Angka tidak ditampilkan karena data gagal dimuat dari database.
            </p>
            <a href="<?= h($_SERVER['REQUEST_URI'] ?? base_url('')) ?>"
               class="mt-4 inline-block text-sm font-semibold text-tt-orange">
                Muat Ulang
            </a>
        </div>
    <?php else: ?>
        <?php require APP_ROOT . '/App/views/components/kartu-statistik.php'; ?>

        <!--
            Tiap poin rekap dibungkus <details>: tertutup saat halaman dibuka
            supaya ringkas, dan dibuka saat diklik. Isinya grafik batang, bukan
            tabel, karena rekap dibaca untuk melihat perbandingan sekilas.
        -->
        <details class="tt-card overflow-hidden">
            <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 p-5 font-display text-xl font-semibold">
                <span>Jenis dan Status</span>
                <span class="text-sm font-body font-normal text-gray-600">
                    <?= $totalLaporan ?> laporan · klik untuk lihat rincian
                </span>
            </summary>

            <div class="border-t border-tt-outline px-5 py-5">
                <?php if ($jenisKelompok === []): ?>
                    <p class="text-sm text-gray-600">Belum ada laporan pada rentang tanggal ini.</p>
                <?php else: ?>
                    <div class="flex flex-col gap-6">
                        <?php foreach ($jenisKelompok as $jenis => $daftarStatus): ?>
                            <div>
                                <h3 class="font-display text-base font-semibold">
                                    <?= h($labelJenis[$jenis] ?? ucfirst($jenis)) ?>
                                </h3>

                                <ul class="mt-3 flex flex-col gap-2.5">
                                    <?php foreach ($daftarStatus as $baris): ?>
                                        <?php
                                        $jumlah = (int) $baris['jumlah'];
                                        $lebar = max(2, (int) round($jumlah / $jumlahMaksJenis * 100));
                                        $warna = $warnaStatus[$baris['status']] ?? 'bg-slate-400';
                                        ?>
                                        <li class="flex items-center gap-3 text-sm">
                                            <span class="w-36 shrink-0 truncate">
                                                <?= h($labelStatus[$baris['status']] ?? ucfirst($baris['status'])) ?>
                                            </span>
                                            <span class="h-4 flex-1 overflow-hidden rounded-full bg-slate-100">
                                                <span class="block h-full rounded-full <?= h($warna) ?>"
                                                      style="width: <?= $lebar ?>%"></span>
                                            </span>
                                            <span class="w-8 shrink-0 text-right font-semibold"><?= $jumlah ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </details>

        <details class="tt-card overflow-hidden">
            <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 p-5 font-display text-xl font-semibold">
                <span>Kategori</span>
                <span class="text-sm font-body font-normal text-gray-600">
                    <?= count($perKategori) ?> kategori · klik untuk lihat rincian
                </span>
            </summary>
            <div class="border-t border-tt-outline pt-5">
                <?php $renderRingkasan($perKategori, $jumlahMaksRingkasan); ?>
            </div>
        </details>

        <details class="tt-card overflow-hidden">
            <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 p-5 font-display text-xl font-semibold">
                <span>Lokasi Kejadian</span>
                <span class="text-sm font-body font-normal text-gray-600">
                    <?= count($perLokasi) ?> lokasi · klik untuk lihat rincian
                </span>
            </summary>
            <div class="border-t border-tt-outline pt-5">
                <?php $renderRingkasan($perLokasi, $jumlahMaksRingkasan); ?>
            </div>
        </details>

        <p class="text-xs text-gray-600">
            Batang hijau tua = laporan selesai atau ditutup; biru muda = masih berjalan.
        </p>
    <?php endif; ?>
</div>
