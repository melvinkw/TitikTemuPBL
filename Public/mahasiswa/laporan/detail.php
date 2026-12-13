<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/mahasiswa_queries.php';
require_once APP_ROOT . '/App/services/supabase_storage.php';

$currentUser = auth_require_role(['mahasiswa']);

$idPengumuman = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$idPengumuman || $idPengumuman < 1) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}

$pdo = db();
$idPengguna = (int) $currentUser['id_pengguna'];

$barang = get_mahasiswa_own_report_detail(
    $pdo,
    (int) $idPengumuman,
    $idPengguna
);

if ($barang === null) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}

$fotoBarang = get_mahasiswa_own_report_photos(
    $pdo,
    (int) $idPengumuman,
    $idPengguna
);

foreach ($fotoBarang as &$foto) {
    $foto['url'] = null;

    try {
        $foto['url'] = supabase_storage_create_signed_url(
            $foto['bucket_name'],
            $foto['file_path']
        );
    } catch (Throwable $error) {
        error_log(
            '[TitikTemu] Gagal membuat URL foto laporan pribadi: '
            . $error->getMessage()
        );
    }
}
unset($foto);

$riwayatStatus = get_mahasiswa_own_report_history(
    $pdo,
    (int) $idPengumuman,
    $idPengguna
);

$statusLabels = [
    'menunggu' => 'Menunggu Pemeriksaan',
    'aktif' => 'Aktif',
    'tersedia' => 'Barang Tersedia',
    'diproses' => 'Siap Diambil',
    'selesai' => 'Selesai',
    'ditolak' => 'Ditolak',
    'ditutup' => 'Ditutup',
];

$formatStatus = static fn (?string $status): string
    => $statusLabels[$status ?? ''] ?? ucfirst((string) $status);

$pageTitle = 'Detail Barang';
$menuAktif = '';

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/mahasiswa/navbar.php';
?>

<main class="w-full px-4 py-6 md:px-20">

    <!-- Kembali ke halaman sebelumnya -->
    <a href="javascript:history.back()" class="text-sm font-semibold hover:text-tt-orange">&lt;&lt; Kembali ke daftar</a>

    <div class="mt-8 grid grid-cols-1 items-start gap-8 lg:grid-cols-2">

    <!-- Informasi barang -->
    <div class="rounded-xl border border-tt-outline bg-white p-8">

        <span class="rounded-full bg-purple-100 px-2 py-1 text-xs font-semibold text-purple-600">
            <?= h($barang['nama_kategori']) ?>
        </span>

        <h1 class="mt-3 font-display text-2xl font-bold">
            <?= h($barang['judul']) ?>
        </h1>

        <dl class="mt-6 space-y-3 text-sm">
            <div>
                <dt class="text-xs text-gray-500">Lokasi kejadian</dt>
                <dd><?= h($barang['lokasi_kejadian']) ?></dd>
            </div>
            <?php if (!empty($barang['detail_lokasi'])): ?>
                <div>
                    <dt class="text-xs text-gray-500">Detail lokasi</dt>
                    <dd><?= h($barang['detail_lokasi']) ?></dd>
                </div>
            <?php endif; ?>
            <div>
                <dt class="text-xs text-gray-500">Waktu kejadian</dt>
                <dd><?= h(format_date_time((string) $barang['tanggal_waktu_kejadian'])) ?></dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Pelapor</dt>
                <dd><?= h($barang['nama_pelapor']) ?></dd>
            </div>
        </dl>

<h2 class="mt-6 font-display text-xl font-bold">
    Foto barang
</h2>

<div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">

    <?php if ($fotoBarang === []): ?>

        <div class="col-span-full flex h-48 items-center justify-center rounded-xl bg-slate-100 text-sm text-slate-500">
            Belum ada foto untuk laporan ini.
        </div>

    <?php else: ?>

        <?php foreach ($fotoBarang as $foto): ?>

            <?php if ($foto['url'] !== null): ?>

                <img
                    src="<?= h($foto['url']) ?>"
                    alt="<?= h($foto['nama_file'] ?? $barang['judul']) ?>"
                    loading="lazy"
                    class="h-48 w-full rounded-xl object-cover"
                >

            <?php endif; ?>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

        <h2 class="mt-6 font-display text-xl font-bold">Deskripsi barang</h2>
        <p class="mt-2 whitespace-pre-line text-sm leading-6"><?= h($barang['deskripsi']) ?></p>

    </div>

    <!-- Informasi status -->
    <div class="rounded-xl border border-tt-outline bg-white p-8">

        <h2 class="font-display text-2xl font-bold">
            Status Laporan
        </h2>

        <span class="mt-3 inline-block rounded-full bg-tt-primary px-3 py-1 text-xs font-semibold text-tt-navy">
            <?= h($formatStatus($barang['status'])) ?>
        </span>

        <p class="mt-4 text-sm">
            Laporan dibuat pada
            <?= h(format_date_time($barang['created_at'])) ?>.
        </p>

        <?php if (!empty($barang['catatan_verifikasi'])): ?>

            <div class="mt-6 rounded-lg border border-tt-outline bg-tt-primary p-4">

                <h3 class="font-semibold text-sm">
                    Catatan Verifikasi
                </h3>

                <p class="mt-2 whitespace-pre-line text-sm"><?= h($barang['catatan_verifikasi']) ?></p>

            </div>

        <?php endif; ?>

        <!-- Email kontak: alamat yang dipakai notifikasi kecocokan. Bisa
             diperbaiki sendiri tanpa membuat laporan baru. -->
        <form method="post" action="<?= h(base_url('mahasiswa/laporan/email-kontak.php')) ?>" class="mt-6 border-t border-tt-outline pt-5">
            <?= csrf_field() ?>
            <input type="hidden" name="id_pengumuman" value="<?= (int) $barang['id_pengumuman'] ?>">

            <label for="email-kontak" class="block text-sm font-semibold">
                Email kontak
            </label>
            <p class="mt-1 text-xs text-gray-500">
                Dipakai untuk mengirim pemberitahuan jika ada barang temuan yang mungkin cocok.
            </p>

            <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                <input
                    id="email-kontak"
                    type="email"
                    name="email_kontak"
                    required
                    maxlength="254"
                    value="<?= h($barang['email_kontak']) ?>"
                    class="w-full rounded-lg border border-tt-outline px-3 py-2 text-sm"
                >
                <button type="submit" class="tt-btn-outline whitespace-nowrap">Simpan Email</button>
            </div>
        </form>

        <?php if ($barang['jenis'] === 'hilang' && $barang['status'] === 'aktif'): ?>
            <form
                method="post"
                action="<?= h(base_url('mahasiswa/laporan/tutup.php')) ?>"
                class="mt-5 border-t border-tt-outline pt-5"
                data-konfirmasi="Tandai laporan ini sudah ditemukan? Laporan tidak akan tampil lagi sebagai barang hilang."
            >
                <?= csrf_field() ?>
                <input type="hidden" name="id_pengumuman" value="<?= (int) $barang['id_pengumuman'] ?>">

                <h3 class="text-sm font-semibold">Barang sudah ditemukan?</h3>
                <p class="mt-1 text-xs text-gray-500">
                    Tutup laporan supaya tidak lagi dicocokkan dengan barang temuan.
                </p>

                <button type="submit" class="tt-btn mt-3">Tandai Sudah Ditemukan</button>
            </form>
        <?php endif; ?>

        <?php if ($barang['status'] === 'ditolak'): ?>
            <form
                method="post"
                action="<?= h(base_url('mahasiswa/laporan/ajukan-ulang.php')) ?>"
                class="mt-5 border-t border-tt-outline pt-5"
                data-konfirmasi="Ajukan ulang laporan ini untuk diverifikasi petugas?"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="id_pengumuman" value="<?= (int) $barang['id_pengumuman'] ?>">

                <h3 class="text-sm font-semibold">Laporan ditolak</h3>
                <p class="mt-1 text-xs text-gray-500">
                    Perbaiki data yang diminta petugas, lalu ajukan ulang. Laporan kembali ke antrean verifikasi.
                </p>

                <button type="submit" class="tt-btn mt-3">Ajukan Ulang</button>
            </form>
        <?php endif; ?>

    </div>

</div>

    <!-- Riwayat status -->
    <h2 class="mt-12 font-display text-lg font-semibold">
    Riwayat Status Laporan
</h2>

<div class="mt-6 overflow-x-auto rounded-xl border border-tt-outline bg-white">

    <table class="w-full min-w-160 text-left text-sm">

        <thead class="bg-tt-tablehead font-display text-base">
            <tr>
                <th class="px-6 py-5 font-semibold whitespace-nowrap">
                    Waktu
                </th>

                <th class="px-6 py-5 font-semibold whitespace-nowrap">
                    Perubahan Status
                </th>

                <th class="px-6 py-5 font-semibold whitespace-nowrap">
                    Diubah Oleh
                </th>

                <th class="px-6 py-5 font-semibold whitespace-nowrap">
                    Catatan
                </th>
            </tr>
        </thead>

        <tbody>

            <?php if ($riwayatStatus === []): ?>

                <tr>
                    <td colspan="4" class="px-6 py-8 text-left text-gray-500 md:text-center">
                        Belum ada riwayat perubahan status.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($riwayatStatus as $riwayat): ?>

                    <tr class="border-t border-tt-outline">

                        <td class="px-6 py-4 whitespace-nowrap">
                            <?= h(format_date_time($riwayat['created_at'])) ?>
                        </td>

                        <td class="px-6 py-4">

                            <?= h($formatStatus($riwayat['status_sebelumnya'])) ?>

                            <span class="mx-1">→</span>

                            <strong>
                                <?= h($formatStatus($riwayat['status_baru'])) ?>
                            </strong>

                        </td>

                        <td class="px-6 py-4">
                            <?= h($riwayat['nama_pengubah'] ?? 'Sistem') ?>
                        </td>

                        <td class="px-6 py-4">
                            <?= h($riwayat['catatan'] ?? '-') ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>

    </table>

</div>

</main>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>
