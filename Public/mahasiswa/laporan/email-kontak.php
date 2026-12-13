<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/pengumuman_actions.php';

/**
 * Pelapor memperbarui email kontak laporannya sendiri.
 * Alamat ini dipakai notifikasi kecocokan, jadi perbaikan di sini langsung
 * berlaku saat admin mengirim ulang email.
 */
$currentUser = auth_require_role(['mahasiswa']);

require_post();
verify_csrf();

$idPengumuman = filter_var($_POST['id_pengumuman'] ?? null, FILTER_VALIDATE_INT);
$kembali = $idPengumuman !== false && $idPengumuman > 0
    ? '/mahasiswa/laporan/detail.php?id=' . (int) $idPengumuman
    : '/mahasiswa/riwayat.php?tab=hilang';

if ($idPengumuman === false || $idPengumuman < 1) {
    flash([
        'type' => 'error',
        'message' => 'ID laporan tidak valid.',
    ]);

    redirect($kembali);
}

$emailBaru = $_POST['email_kontak'] ?? '';

if (!is_string($emailBaru)) {
    $emailBaru = '';
}

try {
    $emailLama = perbarui_email_kontak_laporan(
        db(),
        (int) $idPengumuman,
        (int) $currentUser['id_pengguna'],
        $emailBaru
    );

    flash([
        'type' => 'success',
        'message' => $emailLama === trim($emailBaru)
            ? 'Email kontak tidak berubah.'
            : 'Email kontak diperbarui menjadi ' . trim($emailBaru) . '.',
    ]);
} catch (UserVisibleException $error) {
    flash([
        'type' => 'error',
        'message' => $error->getMessage(),
    ]);
} catch (Throwable $error) {
    error_log('[TitikTemu] Gagal memperbarui email kontak: ' . $error->getMessage());
    flash([
        'type' => 'error',
        'message' => 'Email kontak belum dapat disimpan. Coba lagi beberapa saat lagi.',
    ]);
}

redirect($kembali);
