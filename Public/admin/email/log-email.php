<?php
/**
 * Public/admin/email/log-email.php
 * Halaman Log Email (antrean notifikasi kecocokan).
 *
 * Email disiapkan otomatis saat admin menandai kandidat cocok di halaman
 * Kecocokan. Halaman ini untuk memeriksa status dan mengirim ulang email
 * yang gagal setelah konfigurasi SMTP diperbaiki.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/queries/kecocokan_queries.php';
require_once APP_ROOT . '/App/services/mail_service.php';

auth_require_role(['admin']);

$halamanIni = 'admin/email/log-email.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post();
    verify_csrf();

    $idNotifikasi = filter_var($_POST['id_notifikasi'] ?? null, FILTER_VALIDATE_INT);

    if ($idNotifikasi === false || $idNotifikasi < 1) {
        flash([
            'type' => 'error',
            'message' => 'ID notifikasi tidak valid.',
        ]);
        redirect('/' . $halamanIni);
    }

    try {
        $pengiriman = send_notification_email(db(), $idNotifikasi);

        flash([
            'type' => $pengiriman['ok'] ? 'success' : 'error',
            'message' => $pengiriman['message'],
        ]);
    } catch (Throwable $error) {
        error_log(
            '[TitikTemu] Kirim ulang email gagal: ' . $error->getMessage()
        );

        flash([
            'type' => 'error',
            'message' => 'Email belum dapat diproses. Periksa konfigurasi SMTP dan log PHP.',
        ]);
    }

    redirect('/' . $halamanIni);
}

$pesan = flash();

$pageTitle = 'Log Email';
$menuAktif = 'log-email';
$judulHalaman = 'Log Pengiriman Email';
$deskripsiHalaman = 'Periksa status email kecocokan dan kirim ulang yang gagal setelah konfigurasi SMTP diperbaiki.';

$daftarNotifikasi = [];
$emailPerluKirim = 0;
$muatError = null;

try {
    $pdo = db();

    $daftarNotifikasi = get_notifikasi_email_terbaru($pdo, 200);
    $emailPerluKirim = hitung_notifikasi_perlu_kirim($pdo);
} catch (Throwable $error) {
    error_log(
        '[TitikTemu] Gagal memuat log email: ' . $error->getMessage()
    );

    $muatError = 'Log email belum dapat dimuat. Periksa koneksi database.';
}

$configMail = konfigurasi_mail();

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

        <!-- Status konfigurasi SMTP -->
        <div class="flex bg-[#FFF4EE]">
            <div class="w-1.5 shrink-0 bg-[#E48F31]"></div>
            <div class="flex-1 p-4 text-xs text-[#E48F31]">
                <?php if ($configMail['lengkap']): ?>
                    SMTP terkonfigurasi: <?= h($configMail['host']) ?>:<?= (int) $configMail['port'] ?> (<?= h($configMail['encryption']) ?>) dari <?= h($configMail['from_address']) ?>.
                <?php else: ?>
                    SMTP belum lengkap di <code>.env</code>. Isi <code>MAIL_HOST</code>, <code>MAIL_PORT</code>, <code>MAIL_USERNAME</code>,
                    <code>MAIL_PASSWORD</code>, <code>MAIL_FROM_ADDRESS</code>, lalu jalankan <code>composer install</code>. Tanpa itu, email tetap tersimpan di antrean dengan status gagal.
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section class="mt-2.5 flex flex-col gap-2.5">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div class="flex max-w-232.5 flex-col gap-2 p-4">
                <h2 class="font-display text-xl font-semibold">Antrean Email</h2>
                <p class="text-xs">
                    <?= $emailPerluKirim ?> email menunggu atau gagal (kurang dari 5 percobaan).
                    Kirim ulang hanya mengubah status email, bukan keputusan kecocokan.
                </p>
            </div>
            <!-- Nomor halaman diisi pagination.js -->
            <div class="flex flex-wrap items-center gap-4">
                <div data-pagination-for="tabel-log-email"></div>
                <a href="<?= h(base_url('admin/kecocokan/kecocokan.php')) ?>" class="px-2.75 py-3 text-sm font-semibold whitespace-nowrap hover:text-tt-orange">
                    Kembali ke Kecocokan &gt;&gt;
                </a>
            </div>
        </div>

        <?php
        $bolehKirimUlang = true;
        $halamanKirimUlang = $halamanIni;
        require APP_ROOT . '/App/views/components/tabel-log-email.php';
        ?>
    </section>

</main>

<?php require_once APP_ROOT . '/App/views/components/footer.php'; ?>
