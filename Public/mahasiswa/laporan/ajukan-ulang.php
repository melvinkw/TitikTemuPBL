<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/pengumuman_actions.php';

/** Pelapor mengajukan ulang laporan yang ditolak (ditolak -> menunggu). */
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

try {
    ajukan_ulang_laporan(db(), (int) $idPengumuman, (int) $currentUser['id_pengguna']);

    flash([
        'type' => 'success',
        'message' => 'Laporan diajukan ulang dan kembali menunggu verifikasi petugas.',
    ]);
} catch (UserVisibleException $error) {
    flash([
        'type' => 'error',
        'message' => $error->getMessage(),
    ]);
} catch (Throwable $error) {
    error_log('[TitikTemu] Gagal mengajukan ulang laporan: ' . $error->getMessage());
    flash([
        'type' => 'error',
        'message' => 'Laporan belum dapat diajukan ulang. Coba lagi beberapa saat lagi.',
    ]);
}

redirect($kembali);
