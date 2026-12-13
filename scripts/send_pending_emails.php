<?php

declare(strict_types=1);

/**
 * scripts/send_pending_emails.php
 * Mengirim email kecocokan yang masih menunggu atau gagal.
 *
 * Jalankan dari root project:
 * php scripts/send_pending_emails.php
 *
 * Skrip ini manual (tidak ada cron), jadi tidak ada batas jumlah percobaan:
 * setiap eksekusi mencoba semua baris yang belum terkirim. Baris yang tetap
 * gagal tidak hilang; status dan error terakhirnya tetap tersimpan di tabel
 * kecocokan dan bisa dicoba lagi dari popup Detail di halaman Kecocokan.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip hanya untuk CLI.\n");
}

require_once dirname(__DIR__) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/config/database.php';
require_once APP_ROOT . '/App/services/mail_service.php';

$config = konfigurasi_mail();

if (!$config['lengkap']) {
    echo "Konfigurasi SMTP belum lengkap di .env "
        . "(MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS).\n";
    exit(1);
}

$pdo = db();

$antrean = $pdo->query(
    "SELECT id_kecocokan
     FROM kecocokan
     WHERE status_kirim IN ('menunggu', 'gagal')
     ORDER BY ditinjau_pada ASC
     LIMIT 100"
)->fetchAll(PDO::FETCH_ASSOC);

if ($antrean === []) {
    echo "Tidak ada email yang perlu diproses.\n";
    exit(0);
}

$terkirim = 0;
$gagal = 0;

foreach ($antrean as $baris) {
    $idKecocokan = (int) $baris['id_kecocokan'];
    $hasil = send_notification_email($pdo, $idKecocokan);

    if ($hasil['ok']) {
        $terkirim++;
    } else {
        $gagal++;
    }

    echo '#' . $idKecocokan . ' '
        . ($hasil['ok'] ? 'TERKIRIM' : 'GAGAL')
        . ' - '
        . $hasil['message']
        . PHP_EOL;
}

echo "\nSelesai: {$terkirim} terkirim, {$gagal} gagal dari "
    . count($antrean) . " email.\n";

exit($gagal === 0 ? 0 : 1);
