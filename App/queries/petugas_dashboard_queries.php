<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/helpers/nim.php';
require_once dirname(__DIR__) . '/services/supabase_storage.php';

function get_petugas_dashboard_data(): array
{
    $pdo = db();

    $statsSql = <<<'SQL'
        SELECT
            (SELECT COUNT(*)
             FROM pengumuman
             WHERE status = 'menunggu') AS pending_reports,

            (SELECT COUNT(*)
             FROM klaim
             WHERE status_verifikasi = 'menunggu') AS pending_claims,

            (SELECT COUNT(*)
             FROM pengguna
             WHERE role = 'mahasiswa'
             AND is_active = TRUE) AS active_students
    SQL;

    $stats = $pdo->query($statsSql)->fetch(PDO::FETCH_ASSOC);

    $reportsSql = <<<'SQL'
        SELECT
            CASE p.jenis
                WHEN 'temuan' THEN 'Temuan'
                WHEN 'hilang' THEN 'Kehilangan'
                ELSE p.jenis
            END AS jenis,
            p.jenis AS jenis_kode,
            p.judul,
            p.deskripsi,
            k.nama_kategori,
            u.nama AS pelapor,
            p.lokasi_kejadian AS lokasi,
            p.created_at,
            p.id_pengumuman,
            f.bucket_name AS foto_bucket,
            f.file_path AS foto_path
        FROM pengumuman AS p
        INNER JOIN pengguna AS u
            ON u.id_pengguna = p.id_pengguna
        LEFT JOIN kategori AS k
            ON k.id_kategori = p.id_kategori
        -- Foto pertama laporan (sama seperti Laporan Masuk)
        LEFT JOIN LATERAL (
            SELECT fp.bucket_name, fp.file_path
            FROM foto_pengumuman AS fp
            WHERE fp.id_pengumuman = p.id_pengumuman
            ORDER BY fp.urutan ASC
            LIMIT 1
        ) AS f ON TRUE
        WHERE p.status = 'menunggu'
        ORDER BY p.created_at ASC
        LIMIT 8
    SQL;

    $reports = $pdo->query($reportsSql)->fetchAll(PDO::FETCH_ASSOC);

    // Signed URL foto dibuat per laporan; kegagalan satu foto tidak
    // menggagalkan dashboard (kartu menampilkan "Foto belum tersedia").
    foreach ($reports as &$report) {
        $report['foto_url'] = null;

        $bucket = (string) ($report['foto_bucket'] ?? '');
        $path = (string) ($report['foto_path'] ?? '');

        if ($bucket === '' || $path === '') {
            continue;
        }

        try {
            $report['foto_url'] = supabase_storage_create_signed_url($bucket, $path, 300);
        } catch (Throwable $photoError) {
            error_log(
                '[TitikTemu] Gagal membuat signed URL foto dashboard: '
                    . $photoError->getMessage()
            );
        }
    }
    unset($report);

    $studentsSql = <<<'SQL'
        SELECT
            nama,
            nim,
            prodi,
            last_login
        FROM pengguna
        WHERE role = 'mahasiswa'
          AND is_active = TRUE
          AND last_login IS NOT NULL
        ORDER BY last_login DESC
        LIMIT 5
    SQL;

    $students = $pdo->query($studentsSql)->fetchAll(PDO::FETCH_ASSOC);

    // Prodi kosong (akun lama sebelum prodi disimpan) dibaca dari NIM
    foreach ($students as &$student) {
        $student['prodi'] = tampilan_prodi($student['prodi'] ?? null, $student['nim'] ?? null);
    }
    unset($student);

    return [
        'stats' => [
            'pending_reports' => (int) ($stats['pending_reports'] ?? 0),
            'pending_claims' => (int) ($stats['pending_claims'] ?? 0),
            'active_students' => (int) ($stats['active_students'] ?? 0),
        ],
        'reports' => $reports,
        'recent_students' => $students,
    ];
}
