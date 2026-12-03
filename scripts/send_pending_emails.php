<?php

declare(strict_types=1);

/**
 * scripts/send_pending_emails.php
 * Mengirim email kecocokan yang masih menunggu atau gagal (kurang dari 5 percobaan).
 *
 * Jalankan dari root project:
 *   php scripts/send_pending_emails.php
 *
 * Berguna untuk antrean yang gagal saat SMTP belum dikonfigurasi: perbaiki
 * MAIL_* di .env, lalu jalankan skrip ini tanpa membuka halaman admin.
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
    "SELECT id_notifikasi
     FROM notifikasi_email
     WHERE status_kirim = 'menunggu'
        OR (status_kirim = 'gagal' AND jumlah_percobaan < 5)
     ORDER BY dibuat_pada ASC
     LIMIT 100"
)->fetchAll(PDO::FETCH_ASSOC);

if ($antrean === []) {
    echo "Tidak ada email yang perlu diproses.\n";
    exit(0);
}

$terkirim = 0;
$gagal = 0;

foreach ($antrean as $baris) {
    $idNotifikasi = (int) $baris['id_notifikasi'];
    $hasil = send_notification_email($pdo, $idNotifikasi);

    if ($hasil['ok']) {
        $terkirim++;
    } else {
        $gagal++;
    }

    echo '#' . $idNotifikasi . ' '
        . ($hasil['ok'] ? 'TERKIRIM' : 'GAGAL')
        . ' - '
        . $hasil['message']
        . PHP_EOL;
}

echo "\nSelesai: {$terkirim} terkirim, {$gagal} gagal dari "
    . count($antrean) . " email.\n";

exit($gagal === 0 ? 0 : 1);
