<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/pengumuman_actions.php';

/**
 * Menyimpan laporan yang dibuat petugas (mis. satpam yang menemukan barang).
 * Laporan petugas tidak langsung terbit: masuk antrean 'menunggu' dan harus
 * diverifikasi petugas atau admin lain (dua tahap). Petugas tidak bisa
 * menyetujui laporannya sendiri.
 */
$currentUser = auth_require_role(['petugas']);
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
        'message' => 'Laporan berhasil dibuat dan menunggu verifikasi petugas atau admin lain.',
        'id_pengumuman' => $idPengumuman,
    ]);

    redirect('/petugas/laporan/Detail-Laporan.php?id=' . $idPengumuman);
} catch (UserVisibleException $error) {
    // Kembali ke modal dengan isian lama + pesan error (bukan halaman teks polos).
    kembali_ke_modal_laporan($jenisKembali, 'Laporan belum tersimpan. ' . $error->getMessage());
} catch (Throwable $error) {
    // Detail teknis cukup di log server, jangan ditampilkan ke pengguna.
    $reference = log_internal_error('Gagal menyimpan laporan petugas', $error);
    kembali_ke_modal_laporan(
        $jenisKembali,
        'Laporan belum tersimpan karena kendala teknis. Coba lagi beberapa saat lagi. '
        . '(Kode: ' . $reference . ')'
    );
}

/**
 * Simpan pesan error + isian lama ke session, lalu buka lagi modal laporan
 * di halaman Laporan Masuk.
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

    redirect('/petugas/laporan/Laporan-Masuk.php?modal=' . $jenis);
}
