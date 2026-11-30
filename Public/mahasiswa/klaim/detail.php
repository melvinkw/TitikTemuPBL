<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/klaim_queries.php';
require_once APP_ROOT . '/App/queries/mahasiswa_queries.php';
require_once APP_ROOT . '/App/services/supabase_storage.php';

$currentUser = auth_require_role(['mahasiswa']);

$idPengumuman = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idPengumuman || $idPengumuman < 1) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}

$pdo = db();
$barang = get_mahasiswa_claimable_report(
    $pdo,
    (int) $idPengumuman,
    (int) $currentUser['id_pengguna']
);

$fotoBarang = get_mahasiswa_public_report_photos(
    $pdo,
    (int) $idPengumuman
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
            '[TitikTemu] Gagal membuat URL foto detail klaim: '
            . $error->getMessage()
        );
    }
}
unset($foto);

if ($barang === null) {
    http_response_code(404);
    exit('Barang tidak tersedia atau tidak dapat diklaim.');
}

$klaimAktif = find_mahasiswa_active_claim(
    $pdo,
    (int) $idPengumuman,
    (int) $currentUser['id_pengguna']
);

$pesan = flash();
$pageTitle = 'Detail Klaim';
$menuAktif = '';

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/mahasiswa/navbar.php';
?>

<main class="w-full px-4 py-8 md:px-20">
    <?php require APP_ROOT . '/App/views/components/alert.php'; ?>

    <a href="<?= h(base_url('mahasiswa/daftar-barang.php')) ?>"
       class="text-sm font-semibold hover:text-tt-orange">&lt;&lt; Kembali ke daftar</a>

    <div class="mt-8 grid grid-cols-1 items-start gap-8 lg:grid-cols-2">
        <section class="rounded-2xl border border-tt-outline bg-white p-8">
            <span class="rounded-full bg-purple-100 px-2 py-1 text-xs font-semibold text-purple-600">
                <?= h($barang['nama_kategori']) ?>
            </span>
            <h1 class="mt-3 font-display text-2xl font-bold"><?= h($barang['judul']) ?></h1>
            <dl class="mt-6 space-y-3 text-sm">
            <div>
                <dt class="text-xs text-gray-500">Lokasi kejadian</dt>
                <dd><?= h($barang['lokasi_kejadian']) ?></dd>
            </div>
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

        <div class="col-span-full flex h-48 items-center justify-center rounded-lg bg-slate-100 text-sm text-slate-500">
            Foto belum tersedia
        </div>

    <?php else: ?>

        <?php foreach ($fotoBarang as $foto): ?>

            <?php if ($foto['url'] !== null): ?>

                <img
                    src="<?= h($foto['url']) ?>"
                    alt="<?= h($foto['nama_file'] ?? $barang['judul']) ?>"
                    loading="lazy"
                    class="h-48 w-full rounded-lg object-cover"
                >

            <?php endif; ?>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

            <h2 class="mt-6 font-display text-xl font-bold">Deskripsi barang</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-6"><?= h($barang['deskripsi']) ?></p>
        </section>

        <section class="rounded-2xl border border-tt-outline bg-white p-8">
            <h2 class="font-display text-2xl font-bold">Status Laporan</h2>
            <span class="mt-3 inline-block rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">
                Tersedia untuk diklaim
            </span>
            <p class="mt-3 text-xs">
                Laporan dibuat pada <?= h(format_date_time((string) $barang['created_at'])) ?>.
            </p>

            <h2 class="mt-10 font-display text-2xl font-bold">Merasa ini barangmu?</h2>
            <p class="mt-3 text-sm">
                Jelaskan ciri khusus yang dapat membantu petugas memverifikasi kepemilikan.
                Jangan hanya menuliskan informasi yang sudah terlihat pada halaman ini.
            </p>

            <?php if ($klaimAktif !== null): ?>
                <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <?php if ($klaimAktif['status_verifikasi'] === 'siap_diambil'): ?>
                        Klaim kamu sudah disetujui dan barang siap diambil.
                        Ambil barang di pos penyerahan, lalu konfirmasi lewat halaman riwayat.
                        <a href="<?= h(base_url('mahasiswa/klaim/konfirmasi.php?id=' . (int) $klaimAktif['id_klaim'])) ?>"
                           class="mt-3 inline-block rounded-lg bg-tt-navy px-3 py-2 text-xs font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">
                            Konfirmasi Barang Diterima
                        </a>
                    <?php else: ?>
                        Kamu sudah memiliki klaim dengan status
                        <strong>Menunggu Verifikasi</strong>
                        untuk barang ini. Pengajuan baru tidak dapat dibuat selama klaim tersebut aktif.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <form action="<?= h(base_url('mahasiswa/klaim/simpan.php')) ?>"
                      method="POST"
                      enctype="multipart/form-data"
                      class="mt-6">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pengumuman" value="<?= (int) $barang['id_pengumuman'] ?>">

                    <label for="deskripsi_bukti" class="block font-display text-base font-semibold">
                        Bukti / ciri kepemilikan *
                    </label>
                    <textarea id="deskripsi_bukti"
                              name="deskripsi_bukti"
                              rows="5"
                              maxlength="3000"
                              required
                              class="mt-2 w-full rounded-[10px] border border-tt-outline p-3 text-sm"
                              placeholder="Contoh: ciri khusus, isi, tanda, atau detail yang hanya diketahui pemilik."></textarea>

                    <label for="bukti" class="mt-5 block font-display text-base font-semibold">
                        Foto bukti kepemilikan *
                    </label>
                    <input id="bukti"
                           type="file"
                           name="bukti"
                           accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                           required
                           data-maks-mb="5"
                           aria-describedby="bukti-bantuan bukti-error"
                           class="mt-2 block w-full min-w-0 rounded-[10px] border border-tt-outline p-3 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-tt-primary file:px-3 file:py-1.5 file:font-semibold file:text-tt-navy">
                    <p id="bukti-bantuan" class="mt-2 text-xs text-gray-600">1 file. Format JPG, PNG, WebP, atau PDF, maks. 5 MB.</p>
                    <p id="bukti-error" class="mt-1 hidden text-xs font-semibold text-red-700" aria-live="polite"></p>

                    <button type="submit"
                            class="mt-6 w-full rounded-lg bg-tt-navy py-3 text-sm font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">
                        Ajukan Klaim
                    </button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</main>

<script>
    // Cek ukuran & format bukti di browser supaya kesalahan langsung terlihat sebelum dikirim.
    (function() {
        const input = document.getElementById('bukti');
        const error = document.getElementById('bukti-error');

        if (!input || !error) {
            return;
        }

        const tombol = input.form ? input.form.querySelector('button[type="submit"]') : null;

        input.addEventListener('change', function() {
            const file = input.files && input.files[0];
            let pesan = '';

            if (file) {
                const ekstensi = file.name.split('.').pop().toLowerCase();

                if (!['jpg', 'jpeg', 'png', 'webp', 'pdf'].includes(ekstensi)) {
                    pesan = '"' + file.name + '" bukan JPG, PNG, WebP, atau PDF.';
                } else if (file.size > Number(input.dataset.maksMb) * 1024 * 1024) {
                    pesan = '"' + file.name + '" lebih dari 5 MB. Kecilkan ukurannya atau pilih file lain.';
                }
            }

            input.setCustomValidity(pesan);
            error.textContent = pesan;
            error.classList.toggle('hidden', pesan === '');
        });

        // Cegah klaim terkirim dobel karena tombol ditekan berkali-kali.
        if (input.form && tombol) {
            input.form.addEventListener('submit', function() {
                tombol.disabled = true;
                tombol.textContent = 'Mengirim…';
            });
            window.addEventListener('pageshow', function() {
                tombol.disabled = false;
                tombol.textContent = 'Ajukan Klaim';
            });
        }
    })();
</script>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>
