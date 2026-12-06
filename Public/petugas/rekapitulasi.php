<?php
/**
 * Public/petugas/rekapitulasi.php
 * Halaman Rekapitulasi Barang untuk petugas (Figma: user-Petugas, frame "Data Master"
 * yang isinya rekapitulasi). Isinya memakai komponen bersama
 * App/views/components/rekapitulasi.php (sama dengan rekap admin).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/petugas_rekapitulasi_queries.php';

$currentUser = auth_require_role(['petugas']);

$pageTitle = 'Rekapitulasi Barang';
$menuAktif = 'rekapitulasi';
$labelRuangKerja = 'RUANG KERJA PETUGAS';

// Rentang tanggal dari URL; jatuh ke bulan berjalan kalau tidak valid.
$timezone = new DateTimeZone('Asia/Jakarta');
$sekarang = new DateTimeImmutable('now', $timezone);

$defaultMulai = $sekarang->modify('first day of this month')->format('Y-m-d');
$defaultAkhir = $sekarang->format('Y-m-d');

$tanggalMulaiInput = $_GET['tanggal_mulai'] ?? $defaultMulai;
$tanggalAkhirInput = $_GET['tanggal_akhir'] ?? $defaultAkhir;

$rekapError = null;
$rekapGagal = false;

/** Membaca tanggal Y-m-d dari URL; null bila tidak valid. */
$bacaTanggal = static function (mixed $nilai) use ($timezone): ?DateTimeImmutable {
    if (!is_string($nilai) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) !== 1) {
        return null;
    }

    $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai, $timezone);

    return $tanggal !== false && $tanggal->format('Y-m-d') === $nilai
        ? $tanggal
        : null;
};

$tanggalMulai = $bacaTanggal($tanggalMulaiInput);
$tanggalAkhir = $bacaTanggal($tanggalAkhirInput);

if ($tanggalMulai === null) {
    $tanggalMulai = new DateTimeImmutable($defaultMulai, $timezone);
    $tanggalMulaiInput = $defaultMulai;
}

if ($tanggalAkhir === null) {
    $tanggalAkhir = new DateTimeImmutable($defaultAkhir, $timezone);
    $tanggalAkhirInput = $defaultAkhir;
}

if ($tanggalMulai > $tanggalAkhir) {
    [$tanggalMulai, $tanggalAkhir] = [$tanggalAkhir, $tanggalMulai];
    [$tanggalMulaiInput, $tanggalAkhirInput] = [$tanggalAkhirInput, $tanggalMulaiInput];
}

// Rentang dibatasi satu tahun supaya query tetap wajar.
if ($tanggalMulai->modify('+1 year') < $tanggalAkhir) {
    $tanggalAkhir = $tanggalMulai->modify('+1 year');
    $tanggalAkhirInput = $tanggalAkhir->format('Y-m-d');
    $rekapError = 'Rentang rekap dibatasi maksimal satu tahun.';
}

try {
    $rekap = get_petugas_rekapitulasi(
        db(),
        $tanggalMulai->format('Y-m-d 00:00:00P'),
        $tanggalAkhir->modify('+1 day')->format('Y-m-d 00:00:00P')
    );

    $statistik = [
        ['angka' => $rekap['stats']['total_laporan'], 'label' => 'Total Laporan Pada Rentang Terpilih'],
        ['angka' => $rekap['stats']['laporan_selesai'], 'label' => 'Laporan Berstatus Selesai'],
        ['angka' => $rekap['stats']['total_kategori'], 'label' => 'Kategori Dengan Laporan'],
        ['angka' => $rekap['stats']['total_lokasi'], 'label' => 'Lokasi Kejadian Unik'],
    ];

    // Terjemahkan nilai database supaya tabel tidak menampilkan kode mentah.
    $labelJenis = [
        'hilang' => 'Kehilangan',
        'temuan' => 'Temuan',
    ];

    $labelStatus = [
        'menunggu' => 'Menunggu Pemeriksaan',
        'aktif' => 'Aktif',
        'tersedia' => 'Barang Tersedia',
        'diproses' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'ditutup' => 'Ditutup',
    ];

    $perJenisStatus = array_map(
        static fn (array $baris): array => [
            'jenis' => $labelJenis[$baris['jenis']] ?? $baris['jenis'],
            'status' => $labelStatus[$baris['status']] ?? $baris['status'],
            'jumlah' => $baris['jumlah'],
        ],
        $rekap['per_jenis_status']
    );

    $perKategori = $rekap['per_kategori'];
    $perLokasi = $rekap['per_lokasi'];
} catch (Throwable $error) {
    error_log(
        '[TitikTemu] Gagal memuat rekapitulasi: '
        . $error->getMessage()
    );

    $rekapError = 'Data rekapitulasi gagal dimuat. Silakan coba kembali.';
    $rekapGagal = true;
}

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/petugas/navbar.php';
?>

<main class="flex w-full flex-col gap-6.5 px-4 pt-2.5 pb-10 md:px-20">
    <?php require APP_ROOT . '/App/views/components/rekapitulasi.php'; ?>
</main>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>
