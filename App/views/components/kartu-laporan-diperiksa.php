<?php
/**
 * App/views/components/kartu-laporan-diperiksa.php
 * Kartu "Laporan yang Perlu Diperiksa" di dashboard admin dan petugas.
 * Tampilan kartunya sama dengan menu Laporan Masuk (foto, badge jenis, judul, deskripsi).
 *
 * Variabel yang disiapkan halaman:
 *   $laporanDiperiksa  daftar laporan dari get_petugas_dashboard_data()['reports']
 *   $alamatDetail      halaman periksa, contoh 'admin/laporan/detail.php'
 *                      atau 'petugas/laporan/Detail-Laporan.php' (id ditambahkan otomatis)
 */
$laporanDiperiksa = $laporanDiperiksa ?? [];
$alamatDetail = $alamatDetail ?? 'petugas/laporan/Detail-Laporan.php';

$labelJenisKartu = [
    'temuan' => 'Barang Temuan',
    'hilang' => 'Kehilangan Barang',
];

$badgeJenisKartu = [
    'temuan' => 'bg-sky-100 text-sky-600',
    'hilang' => 'bg-orange-100 text-tt-orange',
];
?>
<?php if ($laporanDiperiksa === []): ?>

    <div class="rounded-2xl border border-tt-outline bg-white p-10 text-center text-sm text-slate-500">
        Tidak ada laporan yang menunggu pemeriksaan.
    </div>

<?php else: ?>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        <?php foreach ($laporanDiperiksa as $laporan): ?>

            <?php
            $jenis = (string) ($laporan['jenis_kode'] ?? '');
            $jenisLabel = $labelJenisKartu[$jenis] ?? (string) ($laporan['jenis'] ?? '-');
            $badgeClass = $badgeJenisKartu[$jenis] ?? 'bg-slate-100 text-slate-600';
            $fotoUrl = $laporan['foto_url'] ?? null;
            $detailUrl = base_url($alamatDetail . '?id=' . (int) $laporan['id_pengumuman']);
            ?>

            <article class="flex h-full flex-col rounded-2xl border border-tt-outline bg-white p-4">

                <!-- Foto barang + badge jenis -->
                <div class="relative">
                    <?php if ($fotoUrl !== null): ?>
                        <img
                            src="<?= h($fotoUrl) ?>"
                            alt="<?= h($laporan['judul'] ?? 'Foto barang') ?>"
                            loading="lazy"
                            class="h-48 w-full rounded-lg object-cover">
                    <?php else: ?>
                        <div class="flex h-48 w-full items-center justify-center rounded-lg bg-slate-100 text-sm text-slate-500">
                            Foto belum tersedia
                        </div>
                    <?php endif; ?>

                    <span class="absolute left-2 top-2 rounded-full px-2 py-1 text-xs font-semibold <?= h($badgeClass) ?>">
                        <?= h($jenisLabel) ?>
                    </span>
                </div>

                <!-- Informasi barang -->
                <h3 class="mt-4 font-display text-lg font-semibold">
                    <?= h($laporan['judul'] ?? '-') ?>
                </h3>

                <p class="mt-1 line-clamp-2 text-sm text-gray-600">
                    <?= h($laporan['deskripsi'] ?? '-') ?>
                </p>

                <div class="mt-3 space-y-2 text-sm">
                    <p>
                        <span class="font-semibold">Pelapor:</span>
                        <?= h($laporan['pelapor'] ?? '-') ?>
                    </p>
                    <p>
                        <span class="font-semibold">Kategori:</span>
                        <?= h($laporan['nama_kategori'] ?? '-') ?>
                    </p>
                    <p>
                        <span class="font-semibold">Lokasi:</span>
                        <?= h($laporan['lokasi'] ?? '-') ?>
                    </p>
                    <p class="text-xs text-gray-500">
                        Dilaporkan <?= h(format_date_time($laporan['created_at'] ?? null)) ?>
                    </p>
                </div>

                <div class="mt-auto pt-6">
                    <a href="<?= h($detailUrl) ?>" class="tt-btn w-full">Periksa</a>
                </div>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>
