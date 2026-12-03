<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/pengumuman_actions.php';

$currentUser = auth_require_role(['mahasiswa']);

require_post();
verify_csrf();

$jenisKembali = $_POST['jenis'] ?? 'hilang';

if (!in_array($jenisKembali, ['hilang', 'temuan'], true)) {
    $jenisKembali = 'hilang';
}

try {
    $idPengumuman = submit_pengumuman_report(
        (int) $currentUser['id_pengguna'],
        $_POST,
        $_FILES
    );

    flash([
        'type' => 'success',
        'message' => 'Laporan berhasil dikirim dan sedang menunggu verifikasi petugas.',
        'id_pengumuman' => $idPengumuman,
    ]);

    redirect('/mahasiswa/dashboard.php');
} catch (UserVisibleException $error) {
    flash([
        'type' => 'error',
        'message' => $error->getMessage(),
    ]);

    redirect('/mahasiswa/dashboard.php?laporan=1&jenis=' . urlencode($jenisKembali));
} catch (Throwable $error) {
    $reference = log_internal_error('Gagal menyimpan laporan', $error);

    flash([
        'type' => 'error',
        'message' => safe_error_message('Laporan', $reference),
    ]);

    redirect('/mahasiswa/dashboard.php?laporan=1&jenis=' . urlencode($jenisKembali));
}
