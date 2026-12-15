<?php

declare(strict_types=1);
/**
 * Public/mahasiswa/dashboard.php
 * Halaman Dashboard mahasiswa (Figma: Mahasiswa-Beranda).
 *
 * Modal Buat Laporan bisa dilihat lewat URL:
 *   dashboard.php?modal=hilang   atau   dashboard.php?modal=temuan
 */
require_once __DIR__ . '/../../App/config/bootstrap.php';
require_once APP_ROOT . '/App/queries/master_queries.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/mahasiswa_queries.php';
require_once APP_ROOT . '/App/services/supabase_storage.php';


$currentUser = auth_require_role(['mahasiswa']);

$idPengguna = (int) $currentUser['id_pengguna'];

$kategoriAktif = get_kategori_aktif();
$posAktif = get_pos_aktif();
$lokasiAktif = get_lokasi_aktif();
$pesan = flash();
$popupSetelahLapor = null;

if (is_array($pesan) && !empty($pesan['after_submit'])) {
    $popupSetelahLapor = $pesan;
    $pesan = null;
}

$pageTitle = 'Dashboard';
$menuAktif = 'dashboard';
$namaUser = $currentUser['nama'];

$statistik = get_mahasiswa_dashboard_stats($idPengguna);

$barangTemuan = get_mahasiswa_recent_public_reports($idPengguna, 'temuan', 4);

$barangHilang = get_mahasiswa_recent_public_reports($idPengguna, 'hilang', 4);

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/mahasiswa/navbar.php';
?>

<main class="w-full px-4 py-8 md:px-20">
    <?php require APP_ROOT . '/App/views/components/alert.php'; ?>


    <!-- Sapaan -->
    <h1 class="font-display text-2xl font-bold">Halo, <?= h($namaUser) ?>! 👋</h1>
    <p class="mt-2 text-xs">Pantau laporanmu dan cari barang yang hilang atau ditemukan di sekitar kampus.</p>

    <!-- Banner -->
    <div class="mt-6 rounded-2xl border border-tt-outline bg-white p-6">
        <div class="flex md:flex-row flex-col items-center gap-6 ">
            <div class="flex-1">
                <p class="text-xs font-semibold">LOST &amp; FOUND POLINEMA</p>
                <h2 class="mt-2 font-display text-4xl font-extrabold leading-tight md:text-5xl">
                    Barang Hilang?<br>
                    Temukan di<br>
                    <span class="text-tt-orange">TitikTemu.</span>
                </h2>
                <p class="mt-4 text-xs text-gray-500">Platform lost &amp; found untuk membantu warga Polinema melaporkan, mencari, dan menemukan kembali barang yang hilang.</p>
            </div>
            <div class="flex-1 w-full">
                <img src="<?= base_url('assets/images/ilustrasi-hero.png') ?>" alt="Ilustrasi TitikTemu">
            </div>
        </div>

        <div class="mt-6 flex gap-2">
            <a href="?modal=hilang" class="rounded-lg bg-tt-navy px-3 py-3 text-xs font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">+ Buat Laporan</a>
            <a href="<?= base_url('mahasiswa/daftar-barang.php') ?>" class="rounded-lg border border-tt-navy px-3 py-3 text-xs font-semibold hover:bg-tt-primary">Cari Barang &gt;&gt;</a>
        </div>
    </div>

    <!-- Kotak angka -->
    <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-2xl border border-tt-outline bg-white p-4">
            <p class="text-xl font-bold"><?= number_format($statistik['laporan_hilang']) ?></p>
            <p class="mt-1 text-sm">Laporan Kehilangan Saya</p>
        </div>
        <div class="rounded-2xl border border-tt-outline bg-white p-4">
            <p class="text-xl font-bold"><?= number_format($statistik['laporan_temuan']) ?></p>
            <p class="mt-1 text-sm">Laporan Temuan Saya</p>
        </div>
        <div class="rounded-2xl border border-tt-outline bg-white p-4">
            <p class="text-xl font-bold"><?= number_format($statistik['menunggu_pemeriksaan']) ?></p>
            <p class="mt-1 text-sm">Laporan Menunggu Pemeriksaan</p>
        </div>
        <div class="rounded-2xl border border-tt-outline bg-white p-4">
            <p class="text-xl font-bold"><?= number_format($statistik['laporan_selesai']) ?></p>
            <p class="mt-1 text-sm">Laporan Selesai</p>
        </div>
    </div>

    <!-- Barang temuan terbaru -->

    <!-- Barang temuan terbaru -->
    <div class="mt-12 flex items-end justify-between gap-4">
        <div>
            <h2 class="font-display text-xl font-semibold">
                Barang Temuan Terbaru
            </h2>
            <p class="mt-2 text-xs">
                Barang temuan yang telah disetujui dan tersedia.
            </p>
        </div>

        <a
            href="<?= h(base_url('mahasiswa/daftar-barang.php?jenis=temuan')) ?>"
            class="shrink-0 whitespace-nowrap text-xs font-semibold hover:text-tt-orange">
            Lihat Semua &gt;&gt;
        </a>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:px-6">

        <?php if ($barangTemuan === []): ?>

            <div class="col-span-full rounded-2xl border border-tt-outline bg-white p-8 text-center">
                <h3 class="font-display text-lg font-semibold">
                    Belum Ada Barang Temuan
                </h3>
                <p class="mt-2 text-sm text-gray-500">
                    Barang temuan yang telah disetujui akan muncul di sini.
                </p>
            </div>

        <?php else: ?>

            <?php foreach ($barangTemuan as $barang): ?>

                <?php
                $idBarang = (int) $barang['id_pengumuman'];
                $fotoUrl = null;

if (
    !empty($barang['foto_bucket'])
    && !empty($barang['foto_path'])
) {
    try {
        $fotoUrl = supabase_storage_create_signed_url(
            $barang['foto_bucket'],
            $barang['foto_path']
        );
    } catch (Throwable $error) {
        error_log(
            '[TitikTemu] Gagal menampilkan foto dashboard: '
            . $error->getMessage()
        );
    }
}

                $detailUrl = $barang['milik_saya']
                    ? base_url('mahasiswa/laporan/detail.php?id=' . $idBarang)
                    : base_url('mahasiswa/klaim/detail.php?id=' . $idBarang);
                ?>

                <div class="rounded-2xl border border-tt-outline bg-white p-4">

                    <!-- Foto akan dihubungkan melalui signed URL Storage. -->
                    <?php if ($fotoUrl !== null): ?>

    <img
        src="<?= h($fotoUrl) ?>"
        alt="<?= h($barang['judul']) ?>"
        loading="lazy"
        class="h-48 w-full rounded-lg object-cover"
    >

<?php else: ?>

    <div class="flex h-48 w-full items-center justify-center rounded-lg bg-slate-100 text-sm text-slate-500">
        Foto belum tersedia
    </div>

<?php endif; ?>

                    <h3 class="mt-4 font-display text-lg font-semibold">
                        <?= h($barang['judul']) ?>
                    </h3>

                    <p class="text-sm">
                        <?= h($barang['deskripsi']) ?>
                    </p>

                    <p class="mt-3 text-sm">
                        <?= h($barang['nama_kategori']) ?>
                    </p>

                    <p class="mt-2 text-sm">
                        <?= h($barang['lokasi_kejadian']) ?>
                    </p>

                    <p class="mt-2 text-xs text-gray-500">
                        <?= h(format_date_time($barang['tanggal_waktu_kejadian'])) ?>
                    </p>

                    <a
                        href="<?= h($detailUrl) ?>"
                        class="mt-6 inline-block text-sm font-semibold hover:text-tt-orange">
                        Lihat Detail &rarr;
                    </a>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>


    <!-- Barang kehilangan terbaru -->

    <!-- Barang kehilangan terbaru -->
    <div class="mt-12 flex items-end justify-between gap-4">
        <div>
            <h2 class="font-display text-xl font-semibold">
                Barang Kehilangan Terbaru
            </h2>
            <p class="mt-2 text-xs">
                Daftar laporan kehilangan yang telah disetujui.
            </p>
        </div>

        <a
            href="<?= h(base_url('mahasiswa/daftar-barang.php?jenis=hilang')) ?>"
            class="shrink-0 whitespace-nowrap text-xs font-semibold hover:text-tt-orange">
            Lihat Semua &gt;&gt;
        </a>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-tt-outline bg-white">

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

            <tbody>

                <?php if ($barangHilang === []): ?>

                    <tr>
                        <td colspan="6" class="px-6 py-10 text-left text-gray-500 md:text-center">
                            Belum ada laporan kehilangan yang tersedia.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($barangHilang as $barang): ?>

                        <?php
                        $idBarang = (int) $barang['id_pengumuman'];

                        $detailUrl = $barang['milik_saya']
                            ? base_url('mahasiswa/laporan/detail.php?id=' . $idBarang)
                            : base_url('Detail-Kehilangan.php?id=' . $idBarang);

                        $metaStatus = status_laporan_meta((string) $barang['status']);
                        ?>

                        <tr class="border-t border-tt-outline">

                            <td class="px-6 py-4">
                                <?= h($barang['judul']) ?>
                            </td>

                            <td class="px-6 py-4">
                                <span class="rounded-full bg-purple-100 px-2 py-1 text-xs font-semibold text-purple-600">
                                    <?= h($barang['nama_kategori']) ?>
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <?= h($barang['lokasi_kejadian']) ?>
                            </td>

                            <td class="px-6 py-4">
                                <?= h(format_date_time($barang['tanggal_waktu_kejadian'])) ?>
                            </td>

                            <td class="px-6 py-4">
                                <span class="tt-badge <?= h($metaStatus['badge']) ?>">
                                    <?= h($metaStatus['label']) ?>
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <a
                                    href="<?= h($detailUrl) ?>"
                                    class="font-semibold hover:text-tt-orange">
                                    Lihat Detail &rarr;
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>

    </div>


    <!-- Cara menggunakan -->
    <div class="mt-12 text-center">
        <p class="text-xs font-semibold">MUDAH DAN TERARAH</p>
        <h2 class="mt-2 font-display text-3xl font-bold">Bagaimana cara menggunakan TitikTemu?</h2>
        <p class="mt-2 text-xs">Tiga langkah sederhana dari melapor sampai barangmu kembali.</p>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-tt-outline bg-white p-8">
            <div class="flex h-14 w-14 items-center justify-center rounded-lg bg-tt-navy text-white">
                <!-- Ikon centang dalam lingkaran -->
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M8.5 12.5l2.5 2.5 4.5-5"></path>
                </svg>
            </div>
            <h3 class="mt-3 font-display text-lg font-semibold">1. Laporkan</h3>
            <p class="mt-2 text-xs">Laporkan barang yang hilang atau yang kamu temukan, lengkap dengan foto, lokasi, dan waktu kejadian.</p>
        </div>
        <div class="rounded-2xl border border-tt-outline bg-white p-8">
            <div class="flex h-14 w-14 items-center justify-center rounded-lg bg-tt-navy text-white">
                <!-- Ikon centang dalam lingkaran -->
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M8.5 12.5l2.5 2.5 4.5-5"></path>
                </svg>
            </div>
            <h3 class="mt-3 font-display text-lg font-semibold">2. Diperiksa</h3>
            <p class="mt-2 text-xs">Petugas memeriksa laporanmu. Laporan yang disetujui akan tampil di daftar barang.</p>
        </div>
        <div class="rounded-2xl border border-tt-outline bg-white p-8">
            <div class="flex h-14 w-14 items-center justify-center rounded-lg bg-tt-navy text-white">
                <!-- Ikon centang dalam lingkaran -->
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M8.5 12.5l2.5 2.5 4.5-5"></path>
                </svg>
            </div>
            <h3 class="mt-3 font-display text-lg font-semibold">3. Verifikasi</h3>
            <p class="mt-2 text-xs">Ajukan klaim dengan bukti kepemilikan. Setelah diverifikasi petugas, ambil barangmu di pos penyerahan.</p>
        </div>
    </div>

    <!-- Ajakan buat laporan -->
    <div class="mt-6 flex flex-col items-start justify-between gap-4 rounded-2xl border border-tt-outline bg-white p-6 md:flex-row md:items-center">
        <div>
            <p class="text-xs font-semibold">MULAI SEKARANG</p>
            <h2 class="mt-2 font-display text-3xl font-bold">Barangmu bisa ditemukan kembali.</h2>
            <p class="mt-2 text-xs">Buat laporan sekarang supaya petugas bisa segera memeriksanya.</p>
        </div>
        <a href="?modal=hilang" class="rounded-lg bg-tt-navy px-3 py-3 text-xs font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">+ Buat Laporan</a>
    </div>

    <!-- Layanan bantuan & chat-->
    <div class="mt-6 flex flex-col items-start justify-between gap-6 rounded-2xl border border-tt-outline bg-white p-6 lg:flex-row lg:items-center">
        <div class="max-w-xl">
            <p class="text-xs font-semibold">LAYANAN BANTUAN &amp; KONFIRMASI</p>
            <h2 class="mt-2 font-display text-2xl font-bold">Butuh bantuan atau info pemberitahuan cepat?</h2>
            <p class="mt-2 text-xs text-tt-navy/80">
                Pilih salah satu kontak layanan berikut untuk konfirmasi pemberitahuan laporan atau klaim barang.
            </p>
        </div>

        <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
            <div class="flex items-center justify-between gap-4 rounded-xl border border-tt-outline bg-tt-primary/40 px-4 py-3">
                <div>
                    <p class="text-xs font-semibold text-tt-navy">CP 1 — Admin Layanan</p>
                    <p class="mt-0.5 text-xs text-tt-navy/80">0853-8525-8437</p>
                </div>
                <a
                    href="https://wa.me/6285385258437"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-lg bg-tt-navy px-3 py-2 text-xs font-semibold text-white transition hover:bg-tt-orange hover:text-tt-navy">
                    Chat
                </a>
            </div>

            <div class="flex items-center justify-between gap-4 rounded-xl border border-tt-outline bg-tt-primary/40 px-4 py-3">
                <div>
                    <p class="text-xs font-semibold text-tt-navy">CP 2 — Admin Layanan</p>
                    <p class="mt-0.5 text-xs text-tt-navy/80">0812-5970-2172</p>
                </div>
                <a
                    href="https://wa.me/6281259702172"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-lg bg-tt-navy px-3 py-2 text-xs font-semibold text-white transition hover:bg-tt-orange hover:text-tt-navy">
                    Chat
                </a>
            </div>
        </div>
    </div>

    <?php if ($popupSetelahLapor !== null): ?>
        <?php
        $jenisSetelahLapor = (string) ($popupSetelahLapor['jenis'] ?? 'hilang');
        $posNama = trim((string) ($popupSetelahLapor['pos_nama'] ?? ''));
        $posLokasi = trim((string) ($popupSetelahLapor['pos_lokasi'] ?? ''));
        $posDetail = trim((string) ($popupSetelahLapor['pos_detail'] ?? ''));
        $emailKontak = trim((string) ($popupSetelahLapor['email_kontak'] ?? ''));
        ?>
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true" aria-labelledby="judul-popup-lapor">
            <a href="<?= h(base_url('mahasiswa/dashboard.php')) ?>" class="absolute inset-0 bg-tt-navy/50" aria-label="Tutup pemberitahuan"></a>
            <div class="relative z-10 w-full max-w-lg rounded-2xl border border-tt-outline bg-white p-6 shadow-xl">
                <?php if ($jenisSetelahLapor === 'temuan'): ?>
                    <h2 id="judul-popup-lapor" class="font-display text-xl font-bold">Laporan barang temuan terkirim</h2>
                    <p class="mt-3 text-sm leading-6">
                        Bawa barang yang kamu temukan ke
                        <strong><?= h($posNama !== '' ? $posNama : 'pos satpam yang kamu pilih') ?></strong>
                        <?php if ($posLokasi !== ''): ?>
                            di <strong><?= h($posLokasi) ?></strong>
                        <?php endif; ?>
                        <?php if ($posDetail !== ''): ?>
                            (<?= h($posDetail) ?>)
                        <?php endif; ?>
                        agar petugas dapat menyimpannya dan laporan dapat diverifikasi.
                    </p>
                    <p class="mt-2 text-xs text-tt-navy/70">
                        Laporan masih menunggu verifikasi petugas sebelum tampil di daftar barang publik.
                    </p>
                <?php else: ?>
                    <h2 id="judul-popup-lapor" class="font-display text-xl font-bold">Laporan kehilangan terkirim</h2>
                    <p class="mt-3 text-sm leading-6">
                        Laporanmu sedang menunggu verifikasi petugas. Terus pantau email
                        <strong><?= h($emailKontak !== '' ? $emailKontak : 'yang kamu daftarkan') ?></strong>
                        dan halaman Daftar Barang untuk melihat jika barangmu sudah ditemukan.
                    </p>
                    <p class="mt-2 text-xs text-tt-navy/70">
                        Jika ada barang temuan yang cocok, admin akan mengirim pemberitahuan ke email tersebut.
                    </p>
                <?php endif; ?>
                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="<?= h(base_url('mahasiswa/dashboard.php')) ?>" class="tt-btn">Mengerti</a>
                    <?php if ($jenisSetelahLapor === 'hilang'): ?>
                        <a href="<?= h(base_url('mahasiswa/daftar-barang.php')) ?>" class="tt-btn-outline">Lihat Daftar Barang</a>
                    <?php else: ?>
                        <a href="<?= h(base_url('mahasiswa/riwayat.php')) ?>" class="tt-btn-outline">Lihat Riwayat Laporan</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

</main>


<?php
// Tampilkan modal kalau ada ?modal=hilang/?modal=temuan atau kembali dari
// simpan.php yang gagal (?laporan=1&jenis=...).
$jenisDariUrl = $_GET['modal'] ?? $_GET['jenis'] ?? null;

if (isset($_GET['modal']) || isset($_GET['laporan'])) {
    $jenisLaporan = in_array($jenisDariUrl, ['hilang', 'temuan'], true)
        ? $jenisDariUrl
        : 'hilang';
    $linkTutup = base_url('mahasiswa/dashboard.php');
    require_once APP_ROOT . '/App/views/components/mahasiswa/modal/modal-laporan.php';
}

require_once APP_ROOT . '/App/views/components/footer.php';
?>