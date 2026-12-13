<?php

declare(strict_types=1);

/**
 * App/services/mail_service.php
 * Pengiriman email notifikasi kecocokan lewat SMTP memakai PHPMailer.
 *
 * Konfigurasi dibaca dari .env (pola yang sama dengan App/config/database.php):
 *   MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD,
 *   MAIL_ENCRYPTION (tls|ssl|none), MAIL_FROM_ADDRESS, MAIL_FROM_NAME, MAIL_TIMEOUT
 *
 * Status setiap percobaan ditulis pada baris kecocokan (migration 008):
 * satu keputusan admin = satu email ke pemilik laporan kehilangan. Subjek dan
 * isi email tidak disimpan; keduanya dibangun ulang dari judul kedua laporan
 * setiap kali dikirim, jadi kirim ulang selalu memakai judul terbaru.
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
 * Subjek dan isi email pemberitahuan kecocokan.
 * Email menyebut kemungkinan, bukan kepastian kepemilikan.
 *
 * @return array{subjek:string,isi:string}
 */
function susun_notifikasi_kecocokan(array $pasangan): array
{
    $judulHilang = trim((string) ($pasangan['judul_laporan_hilang'] ?? ''));
    $judulTemuan = trim((string) ($pasangan['judul_laporan_temuan'] ?? ''));

    $subjek = 'TitikTemu: ada barang temuan yang mungkin sesuai dengan laporan Anda';

    $isi = "Halo,\n\n"
        . "Admin TitikTemu menemukan laporan barang temuan yang mungkin sesuai "
        . "dengan laporan kehilangan Anda.\n\n"
        . "Laporan kehilangan: {$judulHilang}\n"
        . "Laporan barang temuan: {$judulTemuan}\n\n"
        . "Ini baru kemungkinan kecocokan, bukan konfirmasi bahwa barang tersebut "
        . "pasti milik Anda. Silakan login ke TitikTemu dan ikuti proses verifikasi "
        . "oleh petugas. Jangan membagikan password atau kode rahasia melalui email.\n\n"
        . "Salam,\nTim TitikTemu Polinema";

    return ['subjek' => $subjek, 'isi' => $isi];
}

/**
 * Mengirim email untuk satu baris kecocokan.
 *
 * @return array{ok:bool,message:string}
 */
function send_notification_email(PDO $pdo, int $idKecocokan): array
{
    if ($idKecocokan < 1) {
        return ['ok' => false, 'message' => 'Pasangan kecocokan tidak valid.'];
    }

    $cari = $pdo->prepare(
        'SELECT k.id_kecocokan, k.email_tujuan, k.status_kirim, k.jumlah_percobaan,
                h.email_kontak AS email_kontak_terbaru,
                h.judul AS judul_laporan_hilang,
                t.judul AS judul_laporan_temuan
         FROM kecocokan AS k
         INNER JOIN pengumuman AS h
             ON h.id_pengumuman = k.id_pengumuman_hilang
         INNER JOIN pengumuman AS t
             ON t.id_pengumuman = k.id_pengumuman_temuan
         WHERE k.id_kecocokan = :id'
    );
    $cari->execute(['id' => $idKecocokan]);
    $kecocokan = $cari->fetch(PDO::FETCH_ASSOC);

    if ($kecocokan === false) {
        return ['ok' => false, 'message' => 'Pasangan kecocokan tidak ditemukan.'];
    }

    if ($kecocokan['status_kirim'] === null) {
        return [
            'ok' => false,
            'message' => 'Pasangan ini tidak ditandai cocok, jadi tidak ada email '
                . 'yang perlu dikirim.',
        ];
    }

    if ($kecocokan['status_kirim'] === 'terkirim') {
        return ['ok' => true, 'message' => 'Email sudah pernah terkirim.'];
    }

    // Alamat diambil dari laporan kehilangan yang berlaku sekarang, bukan dari
    // salinan saat keputusan dibuat: pelapor bisa memperbaiki email kontaknya
    // (halaman Detail laporan) setelah keputusan tersimpan.
    $tujuan = trim((string) ($kecocokan['email_kontak_terbaru'] ?? ''));

    if (!email_kontak_dapat_dikirim($tujuan)) {
        $tujuan = trim((string) $kecocokan['email_tujuan']);
    }

    $catatGagal = static function (string $pesan) use ($pdo, $idKecocokan): void {
        $update = $pdo->prepare(
            "UPDATE kecocokan
             SET status_kirim = 'gagal',
                 jumlah_percobaan = jumlah_percobaan + 1,
                 error_terakhir = :error
             WHERE id_kecocokan = :id"
        );
        $update->execute([
            'error' => substr($pesan, 0, 1500),
            'id' => $idKecocokan,
        ]);
    };

    if (!email_kontak_dapat_dikirim($tujuan)) {
        $pesan = 'Alamat email kontak laporan masih kosong atau placeholder. '
            . 'Minta pelapor memperbarui email lewat halaman Detail laporan, '
            . 'lalu kirim ulang dari popup Detail di halaman Kecocokan.';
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

        $notifikasi = susun_notifikasi_kecocokan($kecocokan);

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
        $mail->addAddress($tujuan);
        $mail->Subject = $notifikasi['subjek'];
        $mail->Body = $notifikasi['isi'];
        $mail->isHTML(false);
        $mail->send();

        $update = $pdo->prepare(
            "UPDATE kecocokan
             SET status_kirim = 'terkirim',
                 email_tujuan = :tujuan,
                 jumlah_percobaan = jumlah_percobaan + 1,
                 error_terakhir = NULL,
                 terkirim_pada = NOW()
             WHERE id_kecocokan = :id"
        );
        $update->execute(['tujuan' => $tujuan, 'id' => $idKecocokan]);

        return [
            'ok' => true,
            'message' => 'Email berhasil dikirim ke ' . $tujuan . '.',
        ];
    } catch (Throwable $error) {
        error_log(
            '[TitikTemu] Email kecocokan #' . $idKecocokan . ' gagal: '
                . $error->getMessage()
        );

        $catatGagal($error->getMessage());

        return [
            'ok' => false,
            'message' => 'Kecocokan tersimpan, tetapi email gagal dikirim. '
                . 'Periksa konfigurasi SMTP lalu coba lagi lewat tombol Detail '
                . 'di halaman Kecocokan.',
        ];
    }
}
