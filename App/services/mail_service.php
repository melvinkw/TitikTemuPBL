<?php

declare(strict_types=1);

/**
 * App/services/mail_service.php
 * Pengiriman email notifikasi lewat SMTP memakai PHPMailer.
 *
 * Konfigurasi dibaca dari .env (pola yang sama dengan App/config/database.php):
 *   MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD,
 *   MAIL_ENCRYPTION (tls|ssl|none), MAIL_FROM_ADDRESS, MAIL_FROM_NAME, MAIL_TIMEOUT
 *
 * Hasil setiap percobaan ditulis ke tabel notifikasi_email supaya admin bisa
 * mencoba ulang dari halaman Log Email tanpa kehilangan keputusan kecocokan.
 */

/** Membaca konfigurasi SMTP dari .env beserta tanda kelengkapannya. */
function konfigurasi_mail(): array
{
    // Sama dengan database.php: phpdotenv mengisi $_SERVER lebih dulu (atau
    // getenv di CLI), $_ENV bisa kosong.
    $env = static function (string $key, string $default = ''): string {
        $value = $_SERVER[$key] ?? getenv($key);

        if (!is_string($value) || trim($value) === '') {
            $value = $_ENV[$key] ?? null;
        }

        return is_string($value) ? trim($value) : $default;
    };

    $config = [
        'host' => $env('MAIL_HOST'),
        'port' => (int) ($env('MAIL_PORT') ?: '587'),
        'username' => $env('MAIL_USERNAME'),
        'password' => $env('MAIL_PASSWORD'),
        'encryption' => strtolower($env('MAIL_ENCRYPTION') ?: 'tls'),
        'from_address' => $env('MAIL_FROM_ADDRESS'),
        'from_name' => $env('MAIL_FROM_NAME') ?: 'TitikTemu Polinema',
        'timeout' => max(5, (int) ($env('MAIL_TIMEOUT') ?: '15')),
    ];

    $config['lengkap'] = $config['host'] !== ''
        && $config['username'] !== ''
        && $config['password'] !== ''
        && $config['from_address'] !== '';

    return $config;
}

/**
 * Memastikan email kontak layak dikirimi.
 * Domain contoh (.test, .example, .invalid) dan localhost ditolak karena
 * hanya dipakai data demo; mengirim ke sana selalu gagal.
 */
function email_kontak_dapat_dikirim(?string $email): bool
{
    $email = trim((string) $email);

    if ($email === '' || strlen($email) > 254) {
        return false;
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $domain = strtolower((string) substr((string) strrchr($email, '@'), 1));

    if ($domain === '' || $domain === 'localhost') {
        return false;
    }

    return preg_match('/\.(invalid|test|example)$/i', $domain) !== 1;
}

/**
 * Mengirim satu baris notifikasi_email.
 *
 * @return array{ok:bool,message:string}
 */
function send_notification_email(PDO $pdo, int $idNotifikasi): array
{
    if ($idNotifikasi < 1) {
        return ['ok' => false, 'message' => 'Notifikasi email tidak valid.'];
    }

    $cari = $pdo->prepare(
        'SELECT id_notifikasi, email_tujuan, subjek, isi_email, status_kirim,
                jumlah_percobaan
         FROM notifikasi_email
         WHERE id_notifikasi = :id'
    );
    $cari->execute(['id' => $idNotifikasi]);
    $notifikasi = $cari->fetch(PDO::FETCH_ASSOC);

    if ($notifikasi === false) {
        return ['ok' => false, 'message' => 'Notifikasi email tidak ditemukan.'];
    }

    if ($notifikasi['status_kirim'] === 'terkirim') {
        return ['ok' => true, 'message' => 'Email sudah pernah terkirim.'];
    }

    // Batas yang sama dengan antrean CLI dan hitungan "perlu dikirim".
    if ((int) $notifikasi['jumlah_percobaan'] >= 5) {
        return [
            'ok' => false,
            'message' => 'Email ini sudah gagal 5 kali. Periksa konfigurasi SMTP '
                . 'lalu jalankan scripts/send_pending_emails.php.',
        ];
    }

    $catatGagal = static function (string $pesan) use ($pdo, $idNotifikasi): void {
        $update = $pdo->prepare(
            "UPDATE notifikasi_email
             SET status_kirim = 'gagal',
                 jumlah_percobaan = jumlah_percobaan + 1,
                 error_terakhir = :error
             WHERE id_notifikasi = :id"
        );
        $update->execute([
            'error' => substr($pesan, 0, 1500),
            'id' => $idNotifikasi,
        ]);
    };

    if (!email_kontak_dapat_dikirim($notifikasi['email_tujuan'])) {
        $pesan = 'Alamat email kosong, tidak valid, atau masih placeholder. '
            . 'Perbarui email kontak laporan sebelum mengirim.';
        $catatGagal($pesan);

        return ['ok' => false, 'message' => $pesan];
    }

    try {
        $autoload = APP_ROOT . '/vendor/autoload.php';

        if (!is_file($autoload)) {
            throw new RuntimeException(
                'PHPMailer belum dipasang. Jalankan composer install terlebih dahulu.'
            );
        }

        require_once $autoload;

        if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            throw new RuntimeException(
                'Class PHPMailer tidak tersedia. Periksa hasil composer install.'
            );
        }

        $config = konfigurasi_mail();

        if (!$config['lengkap']) {
            throw new RuntimeException(
                'Konfigurasi SMTP belum lengkap pada .env (MAIL_HOST, MAIL_USERNAME, '
                . 'MAIL_PASSWORD, MAIL_FROM_ADDRESS).'
            );
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->Port = $config['port'];
        $mail->Timeout = $config['timeout'];

        if ($config['encryption'] === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($config['encryption'] === 'tls') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['from_address'], $config['from_name']);
        $mail->addAddress($notifikasi['email_tujuan']);
        $mail->Subject = $notifikasi['subjek'];
        $mail->Body = $notifikasi['isi_email'];
        $mail->isHTML(false);
        $mail->send();

        $update = $pdo->prepare(
            "UPDATE notifikasi_email
             SET status_kirim = 'terkirim',
                 jumlah_percobaan = jumlah_percobaan + 1,
                 error_terakhir = NULL,
                 terkirim_pada = NOW()
             WHERE id_notifikasi = :id"
        );
        $update->execute(['id' => $idNotifikasi]);

        return [
            'ok' => true,
            'message' => 'Email berhasil dikirim ke ' . $notifikasi['email_tujuan'] . '.',
        ];
    } catch (Throwable $error) {
        error_log(
            '[TitikTemu] Email notifikasi #' . $idNotifikasi . ' gagal: '
                . $error->getMessage()
        );

        $catatGagal($error->getMessage());

        return [
            'ok' => false,
            'message' => 'Kecocokan tersimpan, tetapi email gagal dikirim. '
                . 'Periksa konfigurasi SMTP lalu coba lagi dari halaman Log Email.',
        ];
    }
}
