<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/pengumuman_actions.php';
require_once APP_ROOT . '/App/queries/master_queries.php';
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

    $flash = [
        'type' => 'success',
        'message' => 'Laporan berhasil dikirim dan sedang menunggu verifikasi petugas.',
        'id_pengumuman' => $idPengumuman,
        'after_submit' => true,
        'jenis' => $jenisKembali,
        'email_kontak' => is_string($_POST['email_kontak'] ?? null)
            ? trim($_POST['email_kontak'])
            : '',
    ];

    if ($jenisKembali === 'temuan') {
        $idPos = (int) ($_POST['id_pos'] ?? 0);
        $pos = $idPos > 0 ? find_pos(db(), $idPos) : null;

        if ($pos !== null) {
            $flash['pos_nama'] = (string) $pos['nama_pos'];
            $flash['pos_lokasi'] = (string) $pos['nama_lokasi'];
            $flash['pos_detail'] = (string) ($pos['detail_lokasi'] ?? '');
        }
    }

    flash($flash);

    redirect('/mahasiswa/dashboard.php');
} catch (UserVisibleException $error) {
    // Kembali ke modal dengan isian lama + pesan error (bukan halaman teks polos).
    kembali_ke_modal_laporan($jenisKembali, 'Laporan belum terkirim. ' . $error->getMessage());
} catch (Throwable $error) {
    // Detail teknis cukup di log server, jangan ditampilkan ke pengguna.
    $reference = log_internal_error('Gagal menyimpan laporan', $error);

    kembali_ke_modal_laporan(
        $jenisKembali,
        'Laporan belum terkirim karena ada gangguan di server. Coba lagi beberapa saat lagi. '
            . '(Kode: ' . $reference . ')'
    );
}

/**
 * Simpan pesan error + isian lama ke session, lalu buka lagi modal laporan.
 * File foto tidak bisa disimpan ulang oleh browser, jadi foto perlu dipilih lagi.
 */
function kembali_ke_modal_laporan(string $jenis, string $pesan): never
{
    $kolom = [
        'jenis', 'id_kategori', 'judul', 'email_kontak', 'deskripsi',
        'tanggal_waktu_kejadian', 'id_lokasi', 'id_pos',
    ];
    $isianLama = [];

    foreach ($kolom as $nama) {
        $nilai = $_POST[$nama] ?? '';
        $isianLama[$nama] = is_string($nilai) ? mb_substr($nilai, 0, 5000) : '';
    }

    $_SESSION['form_laporan'] = [
        'error' => $pesan,
        'old' => $isianLama,
    ];

    redirect('/mahasiswa/dashboard.php?modal=' . $jenis);
}
