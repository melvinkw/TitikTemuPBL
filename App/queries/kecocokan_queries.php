<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * App/queries/kecocokan_queries.php
 * Query halaman Kecocokan admin (kandidat, pasangan ditinjau, status email).
 *
 * Aturan kandidat (kategori sama, selisih tanggal maksimal 30 hari, pelapor
 * berbeda, kedua laporan sudah disetujui, dan belum pernah ditinjau) ada di
 * view v_kandidat_kecocokan. Skor kemiripan teks + ambang > 40 dihitung di PHP.
 */

/**
 * Kemiripan teks 0-100 berbasis irisan token (dibobot panjang karakter).
 * "Jam Tangan" vs "Jam Tangan Rolex" = 78.26.
 */
function kemiripan_teks_kandidat(?string $a, ?string $b): float
{
    $token = static function (?string $teks): array {
        $hasil = [];
        $kataKata = preg_split('/[^a-z0-9]+/', strtolower((string) $teks)) ?: [];

        foreach ($kataKata as $kata) {
            if (strlen($kata) >= 2) {
                $hasil[$kata] = strlen($kata);
            }
        }

        return $hasil;
    };

    $tokenA = $token($a);
    $tokenB = $token($b);

    if ($tokenA === [] || $tokenB === []) {
        return 0.0;
    }

    $bersama = 0;

    foreach ($tokenA as $kata => $panjang) {
        if (isset($tokenB[$kata])) {
            $bersama += $panjang;
        }
    }

    $total = array_sum($tokenA) + array_sum($tokenB);

    if ($total === 0) {
        return 0.0;
    }

    return round((2 * $bersama / $total) * 100, 2);
}

/**
 * Kandidat pasangan laporan kehilangan + temuan yang belum ditinjau.
 * Foto ikut diambil sekaligus supaya halaman tidak query per kandidat.
 *
 * Skor dihitung di PHP dari kemiripan judul/deskripsi/lokasi + kedekatan
 * tanggal. Hanya kandidat dengan skor > 40 yang ditampilkan supaya daftar
 * benar-benar berisi pasangan yang mirip, bukan sekadar kategori sama.
 */
function get_kandidat_kecocokan(PDO $pdo, int $batas = 50): array
{
    $sql = <<<'SQL'
        SELECT
            v.id_pengumuman_hilang,
            v.judul_laporan_hilang,
            v.deskripsi_hilang,
            v.lokasi_hilang,
            v.waktu_hilang,
            v.nama_pelapor_hilang,
            v.id_pengumuman_temuan,
            v.judul_laporan_temuan,
            v.deskripsi_temuan,
            v.lokasi_temuan,
            v.waktu_temuan,
            v.nama_pelapor_temuan,
            v.nama_kategori,
            v.judul_sama,
            v.lokasi_sama,
            v.selisih_hari,
            foto_hilang.bucket_name AS foto_hilang_bucket,
            foto_hilang.file_path AS foto_hilang_path,
            foto_temuan.bucket_name AS foto_temuan_bucket,
            foto_temuan.file_path AS foto_temuan_path

        FROM v_kandidat_kecocokan AS v

        LEFT JOIN foto_pengumuman AS foto_hilang
            ON foto_hilang.id_foto = v.foto_hilang

        LEFT JOIN foto_pengumuman AS foto_temuan
            ON foto_temuan.id_foto = v.foto_temuan
        SQL;

    $statement = $pdo->query($sql);
    $kandidat = [];

    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $baris) {
        $kemiripanJudul = (int) ($baris['judul_sama'] ?? 0) === 1
            ? 100.0
            : kemiripan_teks_kandidat(
                $baris['judul_laporan_hilang'] ?? '',
                $baris['judul_laporan_temuan'] ?? ''
            );
        $kemiripanDeskripsi = kemiripan_teks_kandidat(
            $baris['deskripsi_hilang'] ?? '',
            $baris['deskripsi_temuan'] ?? ''
        );
        $kemiripanLokasi = (int) ($baris['lokasi_sama'] ?? 0) === 1
            ? 100.0
            : kemiripan_teks_kandidat(
                $baris['lokasi_hilang'] ?? '',
                $baris['lokasi_temuan'] ?? ''
            );
        $selisihHari = (int) ($baris['selisih_hari'] ?? 0);
        $poinTanggal = $selisihHari <= 1 ? 10 : ($selisihHari <= 7 ? 7 : 3);
        $skor = (int) round(
            ($kemiripanJudul * 0.55)
            + ($kemiripanDeskripsi * 0.20)
            + ($kemiripanLokasi * 0.15)
            + $poinTanggal
        );

        if ($skor <= 40) {
            continue;
        }

        $baris['kemiripan_judul'] = $kemiripanJudul;
        $baris['kemiripan_deskripsi'] = $kemiripanDeskripsi;
        $baris['kemiripan_lokasi'] = $kemiripanLokasi;
        $baris['skor_kandidat'] = $skor;
        $kandidat[] = $baris;
    }

    usort($kandidat, static function (array $a, array $b): int {
        return [$b['skor_kandidat'], $b['lokasi_sama'], $a['selisih_hari']]
            <=> [$a['skor_kandidat'], $a['lokasi_sama'], $b['selisih_hari']];
    });

    return array_slice($kandidat, 0, max(1, $batas));
}

/** Pasangan yang sudah diputuskan admin, terbaru di atas. */
function get_kecocokan_ditinjau(PDO $pdo, int $batas = 100): array
{
    $sql = <<<'SQL'
        SELECT
            k.id_kecocokan,
            k.status_kecocokan,
            k.catatan_admin,
            k.skor_kecocokan,
            k.ditinjau_pada,
            k.email_tujuan,
            k.status_kirim,
            k.jumlah_percobaan,
            k.error_terakhir,
            k.terkirim_pada,
            h.judul AS judul_laporan_hilang,
            t.judul AS judul_laporan_temuan,
            u.nama AS nama_peninjau,
            p.nama AS nama_penerima

        FROM kecocokan AS k

        INNER JOIN pengumuman AS h
            ON h.id_pengumuman = k.id_pengumuman_hilang

        INNER JOIN pengumuman AS t
            ON t.id_pengumuman = k.id_pengumuman_temuan

        LEFT JOIN pengguna AS u
            ON u.id_pengguna = k.id_peninjau

        INNER JOIN pengguna AS p
            ON p.id_pengguna = h.id_pengguna

        ORDER BY k.ditinjau_pada DESC NULLS LAST, k.id_kecocokan DESC

        LIMIT :batas
        SQL;

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':batas', max(1, $batas), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}
