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
 * belum dikonfigurasi. Status email tiap pasangan tampil di tabel Pasangan
 * yang Sudah Ditinjau; tombol Detail membuka popup berisi status kirim dan
 * tombol kirim ulang.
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

    $aksi = is_string($_POST['aksi'] ?? null) ? $_POST['aksi'] : '';

    // Kirim ulang dari popup Detail. Keputusan tidak disentuh.
    if ($aksi === 'kirim-ulang') {
        $idKecocokan = (int) ($_POST['id_kecocokan'] ?? 0);

        if ($idKecocokan < 1) {
            flash([
                'type' => 'error',
                'message' => 'Pasangan kecocokan tidak valid.',
            ]);
        } else {
            try {
                $pengiriman = send_notification_email(db(), $idKecocokan);

                flash([
                    'type' => $pengiriman['ok'] ? 'success' : 'error',
                    'message' => $pengiriman['message'],
                ]);
            } catch (Throwable $error) {
                error_log(
                    '[TitikTemu] Kirim ulang email kecocokan gagal: '
                        . get_class($error)
                        . ' - '
                        . $error->getMessage()
                );

                flash([
                    'type' => 'error',
                    'message' => 'Email belum dapat dikirim. Silakan coba lagi.',
                ]);
            }
        }

        redirect('/' . $halamanIni);
    }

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

        if (!$hasil['perlu_email']) {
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
            $pengiriman = send_notification_email(db(), $hasil['id_kecocokan']);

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
$muatError = null;

try {
    $pdo = db();

    $kandidatList = get_kandidat_kecocokan($pdo, 50);
    $sudahDitinjau = get_kecocokan_ditinjau($pdo, 100);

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
                Email dikirim hanya ketika admin memilih “Tandai Cocok &amp; Kirim Email”. Isi email menyatakan kemungkinan kecocokan, bukan kepastian kepemilikan. Kalau pengiriman gagal, keputusan tetap tersimpan; status email tampil di tabel Pasangan yang Sudah Ditinjau dan bisa dicoba ulang lewat tombol Detail.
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
                        <th class="w-1/6">Email</th>
                        <th class="w-1/6">Ditinjau Oleh</th>
                        <th class="w-1/6">Waktu</th>
                        <th class="w-1/6">Catatan</th>
                        <th class="w-1/6">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tabel-sudah-ditinjau" data-paginate>
                    <?php if ($sudahDitinjau === []): ?>
                        <tr>
                            <td colspan="8" class="text-center">Belum ada pasangan yang ditinjau.</td>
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

                        $statusEmail = $pasangan['status_kirim'] !== null
                            ? (string) $pasangan['status_kirim']
                            : null;
                        $labelEmail = match ($statusEmail) {
                            'menunggu' => ['Menunggu', 'bg-orange-100 text-tt-orange'],
                            'terkirim' => ['Terkirim', 'bg-green-100 text-green-800'],
                            'gagal' => ['Gagal', 'bg-red-100 text-red-700'],
                            default => null,
                        };
                        $percobaanEmail = (int) $pasangan['jumlah_percobaan'];
                        // Tidak ada batas percobaan: admin memutuskan sendiri
                        // kapan berhenti mencoba. Setiap percobaan tetap dicatat.
                        $bolehKirimUlang = $statusEmail !== null;
                        ?>
                        <tr>
                            <td><?= h($pasangan['judul_laporan_hilang']) ?></td>
                            <td><?= h($pasangan['judul_laporan_temuan']) ?></td>
                            <td>
                                <span class="tt-badge <?= h($kelasStatus) ?>"><?= h(label_status_kecocokan($statusPasangan)) ?></span>
                            </td>
                            <td>
                                <?php if ($labelEmail !== null): ?>
                                    <span class="tt-badge <?= h($labelEmail[1]) ?>"><?= h($labelEmail[0]) ?></span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= h($pasangan['nama_peninjau'] ?? '—') ?></td>
                            <td class="whitespace-nowrap"><?= h(format_date_time($pasangan['ditinjau_pada'] ?? null)) ?></td>
                            <td><?= h($pasangan['catatan_admin'] ?: '—') ?></td>
                            <td>
                                <?php if ($labelEmail !== null): ?>
                                    <button
                                        type="button"
                                        class="tt-btn-outline"
                                        data-detail-email
                                        data-id="<?= (int) $pasangan['id_kecocokan'] ?>"
                                        data-penerima="<?= h(trim(($pasangan['nama_penerima'] ?? '—') . ' (' . ($pasangan['email_tujuan'] ?? '—') . ')')) ?>"
                                        data-status="<?= h($statusEmail) ?>"
                                        data-status-label="<?= h($labelEmail[0]) ?>"
                                        data-percobaan="<?= $percobaanEmail ?> kali"
                                        data-error="<?= h((string) ($pasangan['error_terakhir'] ?? '')) ?>"
                                        data-terkirim="<?= h(format_date_time($pasangan['terkirim_pada'] ?? null)) ?>"
                                        data-boleh-kirim-ulang="<?= $bolehKirimUlang ? '1' : '0' ?>"
                                    >Detail</button>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Popup detail email: satu kotak dipakai semua baris, isinya diisi JS
         dari atribut data-* tombol Detail supaya tidak ada query per baris. -->
    <div id="detail-email" class="hidden fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-black/40"
         role="dialog" aria-modal="true" aria-labelledby="judul-detail-email">
        <div class="flex min-h-full items-start justify-center p-3 sm:items-center sm:p-6">
            <div class="w-full max-w-[560px] min-w-0 rounded-2xl bg-white p-4 sm:p-[18px]">
                <h2 id="judul-detail-email" class="font-display text-xl font-semibold">Detail Email</h2>

                <dl class="mt-4 grid grid-cols-1 gap-2 text-sm">
                    <div>
                        <dt class="text-xs font-semibold">Penerima</dt>
                        <dd id="detail-penerima" class="break-all">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold">Status</dt>
                        <dd id="detail-status">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold">Percobaan</dt>
                        <dd id="detail-percobaan">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold">Error terakhir</dt>
                        <dd id="detail-error" class="break-all whitespace-pre-line">—</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold">Terkirim pada</dt>
                        <dd id="detail-terkirim">—</dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap items-center justify-end gap-2.5">
                    <form id="form-kirim-ulang-email" method="post" action="<?= h(base_url($halamanIni)) ?>" class="hidden">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="kirim-ulang">
                        <input type="hidden" name="id_kecocokan" id="id-kecocokan-kirim-ulang" value="">
                        <button type="submit" class="tt-btn">Kirim Ulang</button>
                    </form>
                    <button type="button" class="tt-btn-outline" data-tutup-detail>Tutup</button>
                </div>
            </div>
        </div>
    </div>

</main>

<script>
    (() => {
        const kotak = document.getElementById('detail-email');
        if (!kotak) {
            return;
        }

        const isi = (id, teks) => {
            const el = document.getElementById(id);
            if (el) {
                el.textContent = teks;
            }
        };
        const form = document.getElementById('form-kirim-ulang-email');
        const inputId = document.getElementById('id-kecocokan-kirim-ulang');
        const tutup = () => kotak.classList.add('hidden');

        document.querySelectorAll('[data-detail-email]').forEach((tombol) => {
            tombol.addEventListener('click', () => {
                const data = tombol.dataset;

                isi('detail-penerima', data.penerima);
                isi('detail-status', data.statusLabel);
                isi('detail-percobaan', data.percobaan);
                isi('detail-error', data.error === '' ? '—' : data.error);
                isi('detail-terkirim', data.terkirim);

                inputId.value = data.id;
                form.classList.toggle('hidden', data.bolehKirimUlang !== '1');
                kotak.classList.remove('hidden');
            });
        });

        kotak.querySelectorAll('[data-tutup-detail]').forEach((el) => {
            el.addEventListener('click', tutup);
        });

        kotak.addEventListener('click', (event) => {
            if (event.target === kotak) {
                tutup();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !kotak.classList.contains('hidden')) {
                tutup();
            }
        });
    })();
</script>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>
