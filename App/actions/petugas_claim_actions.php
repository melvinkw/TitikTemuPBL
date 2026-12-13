<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Memproses keputusan verifikasi klaim.
 *
 * Setujui:
 * klaim menunggu -> siap_diambil
 * barang tersedia -> diproses
 *
 * Tolak:
 * klaim menunggu -> ditolak
 * barang tetap tersedia
 */
function verify_petugas_claim(
    PDO $pdo,
    int $idKlaim,
    int $idPetugas,
    string $keputusan,
    ?string $catatan
): string {

    if ($idKlaim < 1 || $idPetugas < 1) {
        throw new UserVisibleException(
            'Identitas klaim atau petugas tidak valid.'
        );
    }

    if (!in_array($keputusan, ['setujui', 'tolak'], true)) {
        throw new UserVisibleException(
            'Keputusan verifikasi tidak valid.'
        );
    }

    $catatan = trim($catatan ?? '');

    if (strlen($catatan) > 2000) {
        throw new UserVisibleException(
            'Catatan maksimal 2.000 karakter.'
        );
    }

    if ($keputusan === 'tolak' && $catatan === '') {
        throw new UserVisibleException(
            'Catatan wajib diisi ketika klaim ditolak.'
        );
    }

    try {
        $pdo->beginTransaction();

        // Pastikan akun petugas masih aktif.
        $staffQuery = $pdo->prepare(
            "SELECT role, is_active
             FROM pengguna
             WHERE id_pengguna = :id"
        );

        $staffQuery->execute([
            'id' => $idPetugas,
        ]);

        $staff = $staffQuery->fetch(PDO::FETCH_ASSOC);

        if (
            !$staff
            || !in_array($staff['role'], ['petugas', 'admin'], true)
            || !in_array(
                $staff['is_active'],
                [true, 1, '1', 't', 'true'],
                true
            )
        ) {
            throw new UserVisibleException(
                'Akun petugas tidak aktif atau tidak memiliki izin.'
            );
        }

        // Kunci klaim dan barang untuk mencegah
        // dua petugas memproses klaim yang sama bersamaan.
        $lock = $pdo->prepare(
            "SELECT
                c.id_klaim,
                c.id_pengguna,
                c.id_pengumuman,
                c.status_verifikasi,
                p.id_pengguna AS pemilik_laporan,
                p.jenis,
                p.status AS status_barang

             FROM klaim c

             INNER JOIN pengumuman p
                ON p.id_pengumuman = c.id_pengumuman

             WHERE c.id_klaim = :id_klaim

             FOR UPDATE OF c, p"
        );

        $lock->execute([
            'id_klaim' => $idKlaim,
        ]);

        $claim = $lock->fetch(PDO::FETCH_ASSOC);

        if (!$claim) {
            throw new UserVisibleException(
                'Klaim tidak ditemukan.'
            );
        }

        if ($claim['status_verifikasi'] !== 'menunggu') {
            throw new UserVisibleException(
                'Klaim sudah diproses sebelumnya.'
            );
        }

        if (
            $claim['jenis'] !== 'temuan'
            || $claim['status_barang'] !== 'tersedia'
            || (int) $claim['pemilik_laporan'] === (int) $claim['id_pengguna']
        ) {
            throw new UserVisibleException(
                'Barang tidak lagi memenuhi syarat verifikasi klaim.'
            );
        }

        if ($keputusan === 'setujui') {
            $statusKlaim = 'siap_diambil';
            $statusBarang = 'diproses';
        } else {
            $statusKlaim = 'ditolak';
            $statusBarang = 'tersedia';
        }

        // Update klaim.
        $updateClaim = $pdo->prepare(
            "UPDATE klaim
             SET status_verifikasi = :status,
                 id_petugas = :id_petugas,
                 tanggal_verifikasi = NOW(),
                 catatan_verifikasi = :catatan,
                 updated_at = NOW()
             WHERE id_klaim = :id_klaim
               AND status_verifikasi = 'menunggu'"
        );

        $updateClaim->execute([
            'status' => $statusKlaim,
            'id_petugas' => $idPetugas,
            'catatan' => $catatan !== '' ? $catatan : null,
            'id_klaim' => $idKlaim,
        ]);

        if ($updateClaim->rowCount() !== 1) {
            throw new UserVisibleException(
                'Klaim berubah. Silakan muat ulang halaman.'
            );
        }

        // Barang hanya berubah ketika klaim disetujui.
        if ($keputusan === 'setujui') {
            $updateReport = $pdo->prepare(
                "UPDATE pengumuman
                 SET status = 'diproses',
                     updated_at = NOW()
                 WHERE id_pengumuman = (
                     SELECT id_pengumuman
                     FROM klaim
                     WHERE id_klaim = :id_klaim
                 )
                 AND jenis = 'temuan'
                 AND status = 'tersedia'"
            );

            $updateReport->execute([
                'id_klaim' => $idKlaim,
            ]);

            if ($updateReport->rowCount() !== 1) {
                throw new UserVisibleException(
                    'Status barang berubah. Verifikasi dibatalkan.'
                );
            }

            // Klaim lain untuk barang yang sama otomatis ditolak: barang sudah
            // disetujui untuk satu pemohon, jadi tidak ada yang bisa diproses
            // lagi. Tanpa ini, klaim lain tertahan 'menunggu' selamanya.
            $tolakLain = $pdo->prepare(
                "UPDATE klaim
                 SET status_verifikasi = 'ditolak',
                     id_petugas = :id_petugas,
                     tanggal_verifikasi = NOW(),
                     catatan_verifikasi = 'Ditolak otomatis: barang sudah disetujui untuk pemohon lain.',
                     updated_at = NOW()
                 WHERE id_pengumuman = :id_pengumuman
                   AND id_klaim <> :id_klaim
                   AND status_verifikasi = 'menunggu'"
            );
            $tolakLain->execute([
                'id_petugas' => $idPetugas,
                'id_pengumuman' => (int) $claim['id_pengumuman'],
                'id_klaim' => $idKlaim,
            ]);

            // Pasangan kecocokan yang menunjuk barang ini berstatus
            // ditindaklanjuti supaya rekap tidak menyebutnya belum diproses.
            $tindakLanjut = $pdo->prepare(
                "UPDATE kecocokan
                 SET status_kecocokan = 'ditindaklanjuti',
                     updated_at = NOW()
                 WHERE id_pengumuman_temuan = :id_pengumuman
                   AND status_kecocokan = 'kemungkinan_cocok'"
            );
            $tindakLanjut->execute(['id_pengumuman' => (int) $claim['id_pengumuman']]);

            // Catat riwayat status barang.
            $history = $pdo->prepare(
                "INSERT INTO riwayat_status_pengumuman (
                    id_pengumuman,
                    status_sebelumnya,
                    status_baru,
                    id_pengubah,
                    catatan
                )
                SELECT
                    id_pengumuman,
                    'tersedia',
                    'diproses',
                    :id_petugas,
                    :catatan
                FROM klaim
                WHERE id_klaim = :id_klaim"
            );

            $history->execute([
                'id_petugas' => $idPetugas,
                'catatan' => $catatan !== ''
                    ? $catatan
                    : 'Klaim disetujui. Barang siap diambil pemilik.',
                'id_klaim' => $idKlaim,
            ]);
        }

        $pdo->commit();

        return $statusKlaim;
    } catch (Throwable $error) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Unique index uq_klaim_aktif_per_barang
        // tetap menjadi perlindungan terakhir.
        if (
            $error instanceof PDOException
            && $error->getCode() === '23505'
        ) {
            throw new UserVisibleException(
                'Barang sudah memiliki klaim aktif atau sudah diterima.',
                0,
                $error
            );
        }

        throw $error;
    }
}
