<?php
/**
 * App/views/components/header.php
 * Bagian atas HTML yang dipakai semua halaman (semua role).
 *
 * Cara pakai di halaman:
 *   $pageTitle = 'Dashboard';   // judul tab browser
 *   require_once APP_ROOT . '/App/views/components/header.php';
 *
 * Ditutup oleh App/views/components/footer.php.
 */
$pageTitle = $pageTitle ?? 'TitikTemu';

/*
 * Versi aset = waktu ubah file. Tanpa ini browser bisa memakai app.css/JS lama
 * setelah `npm run build` atau setelah file JS diubah, sehingga halaman tampil
 * dengan gaya lama.
 */
$aset = static function (string $relatif): string {
    $path = APP_ROOT . '/Public/' . ltrim($relatif, '/');
    return $relatif . '?v=' . (is_file($path) ? (string) filemtime($path) : '0');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> — TitikTemu</title>

    <!-- Font: Inter (teks biasa) & League Spartan (judul) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=League+Spartan:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- CSS hasil build Tailwind (npm run dev / npm run build) -->
    <link rel="stylesheet" href="<?= h(base_url($aset('assets/css/app.css'))) ?>">

    <!-- Pagination tabel/kartu yang ditandai data-paginate (lihat file JS-nya) -->
    <script src="<?= h(base_url($aset('assets/js/pagination.js'))) ?>" defer></script>

    <!-- Konfirmasi sebelum form beraksi (atribut data-konfirmasi) -->
    <script src="<?= h(base_url($aset('assets/js/konfirmasi-form.js'))) ?>" defer></script>

    <!-- Select yang bisa diketik (select[data-searchable]) -->
    <script src="<?= h(base_url($aset('assets/js/searchable-select.js'))) ?>" defer></script>

    <!-- Pemilih foto + kompres otomatis (input file[data-pemilih-foto]) -->
    <script src="<?= h(base_url($aset('assets/js/pemilih-foto.js'))) ?>" defer></script>

    <!-- Ikon kalender pada input tanggal membuka pemilih tanggal -->
    <script src="<?= h(base_url($aset('assets/js/date-picker.js'))) ?>" defer></script>
</head>

<body class="bg-tt-primary font-body text-tt-navy antialiased">
    <div class="mx-auto flex min-h-screen max-w-360 flex-col">
