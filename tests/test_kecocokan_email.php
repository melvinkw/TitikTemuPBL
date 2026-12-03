<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| KECOCOKAN & EMAIL TEST
|--------------------------------------------------------------------------
| Pengujian aturan kecocokan dan notifikasi email tanpa database maupun
| koneksi SMTP. Yang diuji hanya keputusan yang bisa dihitung dari data:
| kelayakan email kontak, isi email, label status, dan poin kecocokan.
*/

$_SERVER['SCRIPT_NAME'] = '/PBL_TitikTemu/Public/admin/kecocokan/kecocokan.php';
$_SERVER['REQUEST_METHOD'] = 'GET';

require_once dirname(__DIR__) . '/App/actions/kecocokan_actions.php';

$passed = 0;
$failed = 0;

function test_result(string $name, bool $condition): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[LULUS] {$name}\n";
    } else {
        $failed++;
        echo "[GAGAL] {$name}\n";
    }
}

// 1. Kelayakan email kontak
test_result(
    'email_kontak_dapat_dikirim() menerima email kampus',
    email_kontak_dapat_dikirim('budi.santoso@polinema.ac.id')
);

test_result(
    'email_kontak_dapat_dikirim() menolak email kosong',
    !email_kontak_dapat_dikirim('')
);

test_result(
    'email_kontak_dapat_dikirim() menolak teks bukan email',
    !email_kontak_dapat_dikirim('bukan-email')
);

test_result(
    'email_kontak_dapat_dikirim() menolak domain placeholder .test',
    !email_kontak_dapat_dikirim('demo@example.test')
);

test_result(
    'email_kontak_dapat_dikirim() menolak domain placeholder .example',
    !email_kontak_dapat_dikirim('admin@contoh.example')
);

test_result(
    'email_kontak_dapat_dikirim() menolak host localhost',
    !email_kontak_dapat_dikirim('petugas@localhost')
);

// 2. Isi notifikasi
$notifikasi = susun_notifikasi_kecocokan([
    'judul_laporan_hilang' => 'Tumbler Hitam',
    'judul_laporan_temuan' => 'Tumbler hitam polos',
]);

test_result(
    'susun_notifikasi_kecocokan() memakai subjek tetap',
    $notifikasi['subjek'] === 'TitikTemu: ada barang temuan yang mungkin sesuai dengan laporan Anda'
);

test_result(
    'susun_notifikasi_kecocokan() menyebut kedua judul laporan',
    str_contains($notifikasi['isi'], 'Tumbler Hitam')
        && str_contains($notifikasi['isi'], 'Tumbler hitam polos')
);

test_result(
    'susun_notifikasi_kecocokan() menyatakan kemungkinan, bukan kepastian',
    str_contains($notifikasi['isi'], 'kemungkinan kecocokan')
        && str_contains($notifikasi['isi'], 'bukan konfirmasi')
);

// 3. Label status
test_result(
    'label_status_kecocokan() menerjemahkan kemungkinan_cocok',
    label_status_kecocokan('kemungkinan_cocok') === 'Kemungkinan cocok'
);

test_result(
    'label_status_kecocokan() menerjemahkan tidak_cocok',
    label_status_kecocokan('tidak_cocok') === 'Tidak cocok'
);

test_result(
    'label_status_kecocokan() mengembalikan status tak dikenal apa adanya',
    label_status_kecocokan('menunggu_review') === 'menunggu_review'
);

// 4. Poin kecocokan
test_result(
    'poin_kecocokan() menyebut judul, lokasi, dan selisih hari',
    poin_kecocokan(['judul_sama' => 1, 'lokasi_sama' => 1, 'selisih_hari' => 0])
        === ['Judul sama', 'Lokasi sama', 'Selisih 0 hari']
);

test_result(
    'poin_kecocokan() melewati judul/lokasi yang tidak sama',
    poin_kecocokan(['judul_sama' => 0, 'lokasi_sama' => 0, 'selisih_hari' => 12])
        === ['Selisih 12 hari']
);

// 5. Batas panjang catatan admin
test_result(
    'validasi_catatan_kecocokan() menerima catatan pendek',
    validasi_catatan_kecocokan('Sudah dicek fisik barangnya.') === 'Sudah dicek fisik barangnya.'
);

test_result(
    'validasi_catatan_kecocokan() memangkas spasi tepi',
    validasi_catatan_kecocokan('  sama warna  ') === 'sama warna'
);

// Hasil akhir
echo "\n====================================\n";
echo "HASIL PENGUJIAN KECOCOKAN & EMAIL\n";
echo "====================================\n";
echo "Lulus : {$passed}\n";
echo "Gagal : {$failed}\n";

exit($failed === 0 ? 0 : 1);
