<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * App/queries/kecocokan_queries.php
 * Query halaman Kecocokan dan Log Email admin.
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
            h.judul AS judul_laporan_hilang,
            t.judul AS judul_laporan_temuan,
            u.nama AS nama_peninjau

        FROM kecocokan AS k

        INNER JOIN pengumuman AS h
            ON h.id_pengumuman = k.id_pengumuman_hilang

        INNER JOIN pengumuman AS t
            ON t.id_pengumuman = k.id_pengumuman_temuan

        LEFT JOIN pengguna AS u
            ON u.id_pengguna = k.id_peninjau

        ORDER BY k.ditinjau_pada DESC NULLS LAST, k.id_kecocokan DESC

        LIMIT :batas
        SQL;

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':batas', max(1, $batas), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

/** Antrean email kecocokan, terbaru di atas. */
function get_notifikasi_email_terbaru(PDO $pdo, int $batas = 100): array
{
    $sql = <<<'SQL'
        SELECT
            n.id_notifikasi,
            n.email_tujuan,
            n.subjek,
            n.status_kirim,
            n.jumlah_percobaan,
            n.error_terakhir,
            n.dibuat_pada,
            n.terkirim_pada,
            u.nama AS nama_penerima,
            h.judul AS judul_laporan_hilang,
            t.judul AS judul_laporan_temuan

        FROM notifikasi_email AS n

        INNER JOIN pengguna AS u
            ON u.id_pengguna = n.id_penerima

        INNER JOIN kecocokan AS k
            ON k.id_kecocokan = n.id_kecocokan

        INNER JOIN pengumuman AS h
            ON h.id_pengumuman = k.id_pengumuman_hilang

        INNER JOIN pengumuman AS t
            ON t.id_pengumuman = k.id_pengumuman_temuan

        ORDER BY n.dibuat_pada DESC

        LIMIT :batas
        SQL;

    $statement = $pdo->prepare($sql);
    $statement->bindValue(':batas', max(1, $batas), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Jumlah email yang masih perlu dikirim: menunggu, atau gagal dengan
 * percobaan di bawah 5 kali. Dipakai halaman Kecocokan dan Log Email.
 */
function hitung_notifikasi_perlu_kirim(PDO $pdo): int
{
    $sql = <<<'SQL'
        SELECT COUNT(*)
        FROM notifikasi_email
        WHERE status_kirim = 'menunggu'
           OR (status_kirim = 'gagal' AND jumlah_percobaan < 5)
        SQL;

    return (int) $pdo->query($sql)->fetchColumn();
}
