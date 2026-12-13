<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/klaim_actions.php';

/** Mahasiswa membatalkan klaim yang masih menunggu verifikasi petugas. */
$currentUser = auth_require_role(['mahasiswa']);

require_post();
verify_csrf();

$idKlaim = filter_var($_POST['id_klaim'] ?? null, FILTER_VALIDATE_INT);

if ($idKlaim === false || $idKlaim < 1) {
    flash([
        'type' => 'error',
        'message' => 'ID klaim tidak valid.',
    ]);

    redirect('/mahasiswa/riwayat.php?tab=klaim');
}

try {
    batalkan_klaim_mahasiswa(db(), (int) $idKlaim, (int) $currentUser['id_pengguna']);

    flash([
        'type' => 'success',
        'message' => 'Klaim dibatalkan. Kamu bisa mengajukan klaim lain untuk barang ini.',
    ]);
} catch (UserVisibleException $error) {
    flash([
        'type' => 'error',
        'message' => $error->getMessage(),
    ]);
} catch (Throwable $error) {
    error_log('[TitikTemu] Gagal membatalkan klaim: ' . $error->getMessage());
    flash([
        'type' => 'error',
        'message' => 'Klaim belum dapat dibatalkan. Coba lagi beberapa saat lagi.',
    ]);
}

redirect('/mahasiswa/riwayat.php?tab=klaim');
