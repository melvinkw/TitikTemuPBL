<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * App/queries/kecocokan_queries.php
 * Query halaman Kecocokan admin (kandidat, pasangan ditinjau, status email).
 *
 * Aturan kandidat (kategori sama, selisih tanggal maksimal 30 hari, pelapor
 * berbeda, kedua laporan sudah disetujui, dan belum pernah ditinjau) ada di
 * view v_kandidat_kecocokan, bukan di PHP. Skor kandidat dihitung di view.
 */

/**
 * Kandidat pasangan laporan kehilangan + temuan yang belum ditinjau.
 * Foto ikut diambil sekaligus supaya halaman tidak query per kandidat.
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
            v.skor_kandidat,
            foto_hilang.bucket_name AS foto_hilang_bucket,
            foto_hilang.file_path AS foto_hilang_path,
            foto_temuan.bucket_name AS foto_temuan_bucket,
            foto_temuan.file_path AS foto_temuan_path

        FROM v_kandidat_kecocokan AS v

        LEFT JOIN foto_pengumuman AS foto_hilang
            ON foto_hilang.id_foto = v.foto_hilang

        LEFT JOIN foto_pengumuman AS foto_temuan
            ON foto_temuan.id_foto = v.foto_temuan

        ORDER BY v.skor_kandidat DESC, v.lokasi_sama DESC, v.selisih_hari ASC

        LIMIT :batas
        SQL;

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':batas', max(1, $batas), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll(PDO::FETCH_ASSOC);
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
