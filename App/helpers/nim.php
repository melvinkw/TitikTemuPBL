<?php

declare(strict_types=1);

/**
 * App/helpers/nim.php
 * Membaca jenjang, jurusan, dan program studi dari NIM Polinema (12 digit).
 *
 * Contoh NIM 254107060108:
 *   25  = tahun masuk
 *   4   = jenjang (2 D-II, 3 D-III, 4 D-IV, 5 S2)
 *   1   = bidang (1 rekayasa, 2 tata niaga)
 *   07  = jurusan
 *   06  = program studi
 *   0   = status masuk (0 reguler, 3/5 alih jenjang/pindahan)
 *   108 = nomor urut
 *
 * Kode prodi diambil dari Pedoman Akademik Polinema (format lama 10 digit:
 * kode prodi "76" = jurusan 07 + prodi 06 di format 12 digit).
 * Prodi yang belum ada di daftar ini menghasilkan null.
 */

/** Nama jenjang berdasarkan digit ke-3 NIM. */
const NIM_JENJANG = [
    '2' => 'D-II',
    '3' => 'D-III',
    '4' => 'D-IV',
    '5' => 'S2',
];

/**
 * Nama prodi: jenjang => "jurusan+prodi" (digit 5–8) => nama.
 * Kode yang sama bisa berarti prodi berbeda di jenjang lain.
 */
const NIM_PRODI = [
    '2' => [
        '0707' => 'Pengembangan Piranti Lunak Situs',
    ],
    '3' => [
        '0101' => 'Teknik Elektronika',
        '0102' => 'Teknik Listrik',
        '0103' => 'Teknik Telekomunikasi',
        '0201' => 'Teknik Mesin',
        '0204' => 'Teknik Mesin (Kediri)',
        '0206' => 'Teknologi Pemeliharaan Pesawat Udara',
        '0301' => 'Teknik Sipil',
        '0303' => 'Teknologi Konstruksi Jalan, Jembatan, dan Bangunan Air',
        '0304' => 'Teknik Pertambangan',
        '0306' => 'Teknologi Sipil (Lumajang)',
        '0401' => 'Teknik Kimia',
        '0501' => 'Akuntansi',
        '0505' => 'Akuntansi (Kediri)',
        '0506' => 'Akuntansi (Lumajang)',
        '0601' => 'Administrasi Bisnis',
        '0703' => 'Manajemen Informatika (Kediri)',
        '0704' => 'Teknologi Informasi (Lumajang)',
        '0705' => 'Manajemen Informatika (Pamekasan)',
        '0801' => 'Bahasa Inggris',
    ],
    '4' => [
        '0105' => 'Sistem Kelistrikan',
        '0106' => 'Jaringan Telekomunikasi Digital',
        '0107' => 'Teknik Elektronika',
        '0109' => 'Teknik Elektronika (Kediri)',
        '0202' => 'Teknik Otomotif Elektronik',
        '0203' => 'Teknik Mesin Produksi dan Perawatan',
        '0207' => 'Teknologi Rekayasa Otomotif (Lumajang)',
        '0208' => 'Teknik Mesin Produksi dan Perawatan (Kediri)',
        '0209' => 'Teknik Otomotif Elektronik (Pamekasan)',
        '0302' => 'Manajemen Rekayasa Konstruksi',
        '0305' => 'Teknologi Rekayasa Konstruksi Jalan dan Jembatan',
        '0402' => 'Teknologi Kimia Industri',
        '0502' => 'Akuntansi Manajemen',
        '0503' => 'Keuangan',
        '0507' => 'Keuangan (Kediri)',
        '0508' => 'Akuntansi Manajemen (Pamekasan)',
        '0602' => 'Manajemen Pemasaran',
        '0603' => 'Pengelolaan Arsip dan Rekaman Informasi',
        '0702' => 'Teknik Informatika',
        '0706' => 'Sistem Informasi Bisnis',
        '0802' => 'Bahasa Inggris untuk Komunikasi Bisnis dan Profesional',
        '0803' => 'Bahasa Inggris untuk Industri Pariwisata',
        '0804' => 'Usaha Perjalanan Wisata',
    ],
    '5' => [
        '0102' => 'Rekayasa Teknologi Informasi',
        '0108' => 'Teknik Elektro',
        '0205' => 'Rekayasa Teknologi Manufaktur',
        '0504' => 'Sistem Informasi Akuntansi',
    ],
];

/**
 * Mengembalikan nama prodi lengkap dengan jenjang, contoh "D-IV Sistem Informasi Bisnis".
 * Null kalau NIM bukan 12 digit angka atau kodenya belum dikenal.
 */
function prodi_dari_nim(?string $nim): ?string
{
    $nim = trim((string) $nim);

    if (preg_match('/^[0-9]{12}$/', $nim) !== 1) {
        return null;
    }

    $jenjang = $nim[2];
    $kodeProdi = substr($nim, 4, 4);
    $namaProdi = NIM_PRODI[$jenjang][$kodeProdi] ?? null;

    if ($namaProdi === null) {
        return null;
    }

    return NIM_JENJANG[$jenjang] . ' ' . $namaProdi;
}

/**
 * Teks prodi untuk ditampilkan: pakai prodi tersimpan di database,
 * kalau kosong baca dari NIM, kalau tetap tidak dikenal tampilkan keterangan.
 */
function tampilan_prodi(?string $prodiTersimpan, ?string $nim): string
{
    $prodiTersimpan = trim((string) $prodiTersimpan);

    if ($prodiTersimpan !== '') {
        return $prodiTersimpan;
    }

    return prodi_dari_nim($nim) ?? 'Prodi tidak dikenali';
}
