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

// Tabel kategori & lokasi bentuknya sama: judul => [judul kolom pertama, data]
// judul => [judul kolom pertama, data, id tabel untuk pagination]
$tabelRingkasan = [
    'Jumlah Berdasarkan Kategori' => ['Kategori', $perKategori, 'rekap-kategori'],
    'Jumlah Berdasarkan Lokasi'   => ['Lokasi',   $perLokasi,   'rekap-lokasi'],
];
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
    <?php endif; ?>
</div>

<?php if (!$rekapGagal): ?>

<!-- Jumlah berdasarkan jenis dan status -->
<section class="mt-2.5 flex flex-col gap-2.5">
    <h2 class="p-4 font-display text-xl font-semibold">Jumlah Berdasarkan Jenis dan Status</h2>

    <div class="tt-table-wrap">
        <table class="tt-table min-w-150">
            <thead>
                <tr>
                    <th class="w-1/3">Jenis</th>
                    <th class="w-1/3">Status</th>
                    <th class="w-1/3">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($perJenisStatus === []): ?>
                    <tr>
                        <td colspan="3" class="py-6 text-center text-sm text-gray-600">
                            Belum ada laporan pada rentang tanggal ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($perJenisStatus as $baris): ?>
                        <tr>
                            <td><?= h($baris['jenis']) ?></td>
                            <td><?= h($baris['status']) ?></td>
                            <td><?= h($baris['jumlah']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Jumlah berdasarkan kategori & lokasi -->
<?php foreach ($tabelRingkasan as $judulTabel => [$kolomPertama, $daftarBaris, $idTabel]): ?>
    <section class="mt-2.5 flex flex-col gap-2.5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="p-4 font-display text-xl font-semibold"><?= h($judulTabel) ?></h2>
            <!-- Nomor halaman diisi pagination.js -->
            <div data-pagination-for="<?= h($idTabel) ?>"></div>
        </div>

        <div class="tt-table-wrap">
            <table class="tt-table min-w-150">
                <thead>
                    <tr>
                        <th class="w-1/3"><?= h($kolomPertama) ?></th>
                        <th class="w-1/3">Total Laporan</th>
                        <th class="w-1/3">Selesai</th>
                    </tr>
                </thead>
                <tbody id="<?= h($idTabel) ?>" data-paginate>
                    <?php if ($daftarBaris === []): ?>
                        <tr>
                            <td colspan="3" class="py-6 text-center text-sm text-gray-600">
                                Belum ada laporan pada rentang tanggal ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarBaris as $baris): ?>
                            <tr>
                                <td><?= h($baris['nama']) ?></td>
                                <td><?= h($baris['total']) ?></td>
                                <td><?= h($baris['selesai']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>

<?php endif; ?>
