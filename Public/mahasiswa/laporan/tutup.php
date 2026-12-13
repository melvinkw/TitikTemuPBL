<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/pengumuman_actions.php';

/** Pelapor menandai laporan kehilangannya sudah ditemukan (aktif -> ditutup). */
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

$catatan = $_POST['catatan'] ?? '';

try {
    tutup_laporan_hilang(
        db(),
        (int) $idPengumuman,
        (int) $currentUser['id_pengguna'],
        is_string($catatan) ? $catatan : null
    );

    flash([
        'type' => 'success',
        'message' => 'Laporan ditandai sudah ditemukan dan tidak lagi tampil sebagai barang hilang.',
    ]);
} catch (UserVisibleException $error) {
    flash([
        'type' => 'error',
        'message' => $error->getMessage(),
    ]);
} catch (Throwable $error) {
    error_log('[TitikTemu] Gagal menutup laporan hilang: ' . $error->getMessage());
    flash([
        'type' => 'error',
        'message' => 'Laporan belum dapat ditutup. Coba lagi beberapa saat lagi.',
    ]);
}

redirect($kembali);
