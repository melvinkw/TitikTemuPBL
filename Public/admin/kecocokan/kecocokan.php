<?php
/**
 * Public/admin/kecocokan/kecocokan.php
 * Halaman Kecocokan Laporan (Figma: Admin-Kecocokan).
 *
 * Sistem hanya menyusun kandidat pasangan laporan kehilangan + temuan
 * (App/queries/kecocokan_queries.php, sumbernya view v_kandidat_kecocokan).
 * Admin yang memutuskan lewat tombol di halaman ini; keputusan dan email
 * kecocokan dicatat oleh App/actions/kecocokan_actions.php.
 *
 * Tombol "Tandai Cocok & Kirim Email" tetap menyimpan keputusan walau SMTP
 * belum dikonfigurasi; email masuk antrean dan bisa dikirim ulang dari
 * halaman Log Email.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/kecocokan_queries.php';
require_once APP_ROOT . '/App/actions/kecocokan_actions.php';
require_once APP_ROOT . '/App/services/mail_service.php';
require_once APP_ROOT . '/App/services/supabase_storage.php';

$currentUser = auth_require_role(['admin']);
$idAdmin = (int) $currentUser['id_pengguna'];

$halamanIni = 'admin/kecocokan/kecocokan.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post();
    verify_csrf();

    $keputusan = is_string($_POST['keputusan'] ?? null) ? $_POST['keputusan'] : '';
    $idHilang = (int) ($_POST['id_pengumuman_hilang'] ?? 0);
    $idTemuan = (int) ($_POST['id_pengumuman_temuan'] ?? 0);
    $catatan = is_string($_POST['catatan'] ?? null) ? $_POST['catatan'] : null;

    try {
        $hasil = simpan_keputusan_kecocokan(
            db(),
            $idAdmin,
            $idHilang,
            $idTemuan,
            $keputusan,
            $catatan
        );

        if ($hasil['id_notifikasi'] === null) {
            flash([
                'type' => 'success',
                'message' => 'Pasangan laporan dicatat sebagai tidak cocok.',
            ]);
        } elseif ($hasil['sudah_terkirim']) {
            flash([
                'type' => 'success',
                'message' => 'Pasangan disimpan sebagai kemungkinan cocok. '
                    . 'Email untuk pasangan ini sudah terkirim sebelumnya.',
            ]);
        } else {
            $pengiriman = send_notification_email(db(), $hasil['id_notifikasi']);

            flash([
                'type' => $pengiriman['ok'] ? 'success' : 'error',
                'message' => $pengiriman['message'],
            ]);
        }
    } catch (UserVisibleException $error) {
        flash([
            'type' => 'error',
            'message' => $error->getMessage(),
        ]);
    } catch (Throwable $error) {
        error_log(
            '[TitikTemu] Keputusan kecocokan gagal: '
                . get_class($error)
                . ' - '
                . $error->getMessage()
        );

        flash([
            'type' => 'error',
            'message' => 'Keputusan kecocokan belum dapat disimpan. Silakan coba lagi.',
        ]);
    }

    redirect('/' . $halamanIni);
}

$pesan = flash();

$pageTitle = 'Kecocokan Laporan';
$menuAktif = 'kecocokan';
$judulHalaman = 'Kecocokan Laporan';
$deskripsiHalaman = 'Tinjau pasangan laporan kehilangan dan temuan yang mungkin cocok, lalu kirim email ke pelapor bila sesuai.';

$kandidatList = [];
$sudahDitinjau = [];
$daftarNotifikasi = [];
$emailPerluKirim = 0;
$muatError = null;

try {
    $pdo = db();

    $kandidatList = get_kandidat_kecocokan($pdo, 50);
    $sudahDitinjau = get_kecocokan_ditinjau($pdo, 100);
    $daftarNotifikasi = get_notifikasi_email_terbaru($pdo, 50);
    $emailPerluKirim = hitung_notifikasi_perlu_kirim($pdo);

    // Signed URL foto kandidat dibuat sekaligus; satu foto gagal tidak
    // menggagalkan seluruh halaman.
    foreach ($kandidatList as &$kandidat) {
        foreach (['hilang', 'temuan'] as $sisi) {
            $kandidat['foto_' . $sisi] = null;

            $bucket = (string) ($kandidat['foto_' . $sisi . '_bucket'] ?? '');
            $path = (string) ($kandidat['foto_' . $sisi . '_path'] ?? '');

            if ($bucket === '' || $path === '') {
                continue;
            }

            try {
                $kandidat['foto_' . $sisi] = supabase_storage_create_signed_url(
                    $bucket,
                    $path,
                    300
                );
            } catch (Throwable $fotoError) {
                error_log(
                    '[TitikTemu] Gagal membuat signed URL foto kandidat kecocokan: '
                        . $fotoError->getMessage()
                );
            }
        }
    }
    unset($kandidat);
} catch (Throwable $error) {
    error_log(
        '[TitikTemu] Gagal memuat halaman kecocokan: ' . $error->getMessage()
    );

    $muatError = 'Data kecocokan belum dapat dimuat. Periksa koneksi database.';
}

require_once APP_ROOT . '/App/views/components/header.php';
require_once APP_ROOT . '/App/views/components/admin/navbar.php';
?>

<main class="flex w-full flex-col gap-6.5 px-4 pt-2.5 pb-10 md:px-20">

    <div class="flex flex-col gap-4">
        <?php require APP_ROOT . '/App/views/components/judul-halaman.php'; ?>

        <?php require APP_ROOT . '/App/views/components/alert.php'; ?>

        <?php if ($muatError !== null): ?>
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <?= h($muatError) ?>
            </div>
        <?php endif; ?>

        <!-- Kotak informasi -->
        <div class="flex bg-[#FFF4EE]">
            <div class="w-1.5 shrink-0 bg-[#E48F31]"></div>
            <p class="flex-1 p-4 text-xs text-[#E48F31]">
                Email dikirim hanya ketika admin memilih “Tandai Cocok &amp; Kirim Email”. Isi email menyatakan kemungkinan kecocokan, bukan kepastian kepemilikan. Kalau SMTP belum dikonfigurasi, keputusan tetap tersimpan dan email masuk antrean
                <a href="<?= h(base_url('admin/email/log-email.php')) ?>" class="font-semibold underline">Log Email</a>.
            </p>
        </div>
    </div>

    <!-- Kandidat baru -->
    <section class="mt-2.5 flex flex-col gap-2.5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div class="flex max-w-232.5 flex-col gap-2 p-4">
                <h2 class="font-display text-xl font-semibold">Kandidat Baru</h2>
                <p class="text-xs">
                    Kandidat muncul bila kategori sama, selisih tanggal kejadian maksimal 30 hari, pelapornya berbeda, dan kedua laporan sudah disetujui.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-4 p-4">
                <span class="text-sm font-semibold"><?= count($kandidatList) ?> kandidat</span>
                <!-- Satu kandidat per halaman (sesuai Figma); nomor halaman diisi pagination.js -->
                <div data-pagination-for="daftar-kandidat"></div>
            </div>
        </div>

        <?php if ($kandidatList === []): ?>
            <div class="tt-card p-6 text-sm">
                Belum ada kandidat yang menunggu ditinjau.
            </div>
        <?php endif; ?>

        <div id="daftar-kandidat" class="flex flex-col gap-2.5" data-paginate="1">
        <?php foreach ($kandidatList as $kandidat): ?>
            <?php
            $idHilang = (int) $kandidat['id_pengumuman_hilang'];
            $idTemuan = (int) $kandidat['id_pengumuman_temuan'];
            $pasanganKandidat = [
                'judul_laporan_hilang' => $kandidat['judul_laporan_hilang'],
                'judul_laporan_temuan' => $kandidat['judul_laporan_temuan'],
                'judul_sama' => $kandidat['judul_sama'],
                'lokasi_sama' => $kandidat['lokasi_sama'],
                'selisih_hari' => $kandidat['selisih_hari'],
            ];
            ?>
            <div class="tt-card flex flex-col gap-4 p-4.5 lg:flex-row">
                <!-- Kiri: dua laporan yang dibandingkan -->
                <div class="flex flex-wrap justify-center gap-1.25 lg:justify-start">
                    <?php
                    $sisi = [
                        [
                            'label' => 'Laporan Kehilangan',
                            'badge' => 'bg-orange-100 text-orange-600',
                            'judul' => $kandidat['judul_laporan_hilang'],
                            'deskripsi' => $kandidat['deskripsi_hilang'],
                            'lokasi' => $kandidat['lokasi_hilang'],
                            'waktu' => $kandidat['waktu_hilang'],
                            'pelapor' => $kandidat['nama_pelapor_hilang'],
                            'foto' => $kandidat['foto_hilang'],
                        ],
                        [
                            'label' => 'Barang Temuan',
                            'badge' => 'bg-sky-100 text-sky-600',
                            'judul' => $kandidat['judul_laporan_temuan'],
                            'deskripsi' => $kandidat['deskripsi_temuan'],
                            'lokasi' => $kandidat['lokasi_temuan'],
                            'waktu' => $kandidat['waktu_temuan'],
                            'pelapor' => $kandidat['nama_pelapor_temuan'],
                            'foto' => $kandidat['foto_temuan'],
                        ],
                    ];
                    ?>

                    <?php foreach ($sisi as $laporan): ?>
                        <div class="tt-card flex w-74 max-w-full flex-col gap-4.5 p-4">
                            <span class="tt-badge <?= h($laporan['badge']) ?>"><?= h($laporan['label']) ?></span>

                            <?php if ($laporan['foto'] !== null): ?>
                                <img
                                    src="<?= h($laporan['foto']) ?>"
                                    alt="Foto <?= h($laporan['judul']) ?>"
                                    class="h-49 w-full rounded-2xl object-cover">
                            <?php else: ?>
                                <div class="flex h-49 w-full items-center justify-center rounded-2xl border border-tt-outline text-xs">
                                    Tanpa foto
                                </div>
                            <?php endif; ?>

                            <div class="flex flex-col gap-1.5 px-2.75">
                                <p class="font-display text-xl font-semibold"><?= h($laporan['judul']) ?></p>
                                <p class="text-sm"><?= h($laporan['deskripsi']) ?></p>
                            </div>
                            <p class="px-2.75 text-sm"><?= h($laporan['lokasi']) ?></p>
                            <p class="px-2.75 text-sm"><?= h(format_date_time($laporan['waktu'])) ?></p>
                            <p class="px-2.75 text-sm font-semibold">Pelapor: <?= h($laporan['pelapor']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Kanan: poin kecocokan dan keputusan admin -->
                <form method="post" action="<?= h(base_url($halamanIni)) ?>" class="flex flex-1 flex-col gap-4 p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pengumuman_hilang" value="<?= $idHilang ?>">
                    <input type="hidden" name="id_pengumuman_temuan" value="<?= $idTemuan ?>">

                    <div>
                        <p class="tt-label">Poin Kecocokan</p>
                        <div class="flex flex-wrap gap-2.5">
                            <span class="tt-badge border border-tt-navy px-3"><?= h($kandidat['nama_kategori']) ?></span>
                            <?php foreach (poin_kecocokan($pasanganKandidat) as $poin): ?>
                                <span class="tt-badge border border-tt-navy px-3"><?= h($poin) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <p class="tt-label">Skor Petunjuk</p>
                        <span class="tt-badge border border-tt-navy px-3"><?= (int) $kandidat['skor_kandidat'] ?> / 100</span>
                        <p class="mt-2 text-xs">Skor hanya mengurutkan kandidat; bukan peluang dan bukan keputusan otomatis.</p>
                    </div>

                    <label>
                        <span class="tt-label">Catatan Admin (opsional)</span>
                        <textarea name="catatan" rows="4" maxlength="2000" class="tt-input h-27 resize-none"></textarea>
                    </label>

                    <div class="flex flex-wrap gap-2.5 p-2.5">
                        <button type="submit" name="keputusan" value="cocok" class="tt-btn">
                            Tandai Cocok &amp; Kirim Email
                        </button>
                        <button type="submit" name="keputusan" value="tidak-cocok" class="tt-btn-outline">
                            Tidak Cocok
                        </button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
        </div>
    </section>

    <!-- Pasangan yang sudah ditinjau -->
    <section class="mt-2.5 flex flex-col gap-2.5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="p-4 font-display text-xl font-semibold">Pasangan yang Sudah Ditinjau</h2>
            <!-- Nomor halaman diisi pagination.js -->
            <div data-pagination-for="tabel-sudah-ditinjau"></div>
        </div>

        <div class="tt-table-wrap">
            <table class="tt-table min-w-250">
                <thead>
                    <tr>
                        <th class="w-1/6">Kehilangan</th>
                        <th class="w-1/6">Temuan</th>
                        <th class="w-1/6">Status</th>
                        <th class="w-1/6">Ditinjau Oleh</th>
                        <th class="w-1/6">Waktu</th>
                        <th class="w-1/6">Catatan</th>
                    </tr>
                </thead>
                <tbody id="tabel-sudah-ditinjau" data-paginate>
                    <?php if ($sudahDitinjau === []): ?>
                        <tr>
                            <td colspan="6" class="text-center">Belum ada pasangan yang ditinjau.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($sudahDitinjau as $pasangan): ?>
                        <?php
                        $statusPasangan = (string) $pasangan['status_kecocokan'];
                        $kelasStatus = match ($statusPasangan) {
                            'kemungkinan_cocok' => 'bg-green-100 text-green-800',
                            'tidak_cocok' => 'bg-red-100 text-red-700',
                            default => 'bg-tt-tablehead text-tt-navy',
                        };
                        ?>
                        <tr>
                            <td><?= h($pasangan['judul_laporan_hilang']) ?></td>
                            <td><?= h($pasangan['judul_laporan_temuan']) ?></td>
                            <td>
                                <span class="tt-badge <?= h($kelasStatus) ?>"><?= h(label_status_kecocokan($statusPasangan)) ?></span>
                            </td>
                            <td><?= h($pasangan['nama_peninjau'] ?? '—') ?></td>
                            <td class="whitespace-nowrap"><?= h(format_date_time($pasangan['ditinjau_pada'] ?? null)) ?></td>
                            <td><?= h($pasangan['catatan_admin'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Log email -->
    <section class="mt-2.5 flex flex-col gap-2.5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div class="flex max-w-232.5 flex-col gap-2 p-4">
                <h2 class="font-display text-xl font-semibold">Log Email</h2>
                <p class="text-xs">
                    <?= $emailPerluKirim ?> email menunggu atau gagal dan masih bisa dikirim ulang.
                </p>
            </div>
            <!-- Nomor halaman diisi pagination.js -->
            <div class="flex flex-wrap items-center gap-4">
                <div data-pagination-for="tabel-log-email"></div>
                <a href="<?= h(base_url('admin/email/log-email.php')) ?>" class="px-2.75 py-3 text-sm font-semibold whitespace-nowrap hover:text-tt-orange">
                    Buka Log Email &gt;&gt;
                </a>
            </div>
        </div>

        <?php require APP_ROOT . '/App/views/components/tabel-log-email.php'; ?>
    </section>

</main>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>
