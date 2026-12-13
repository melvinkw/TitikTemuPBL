<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Memutuskan laporan yang masih berstatus menunggu.
 * Keputusan: setujui atau tolak.
 *
 * Laporan hilang yang disetujui menjadi aktif.
 * Laporan temuan yang disetujui menjadi tersedia.
 * Laporan yang ditolak menjadi ditolak.
 */
function verify_pengumuman_report(
    PDO $pdo,
    int $idPengumuman,
    int $idVerifikator,
    string $keputusan,
    ?string $catatan
): string {
    if ($idPengumuman < 1 || $idVerifikator < 1) {
        throw new UserVisibleException('Identitas laporan atau petugas tidak valid.');
    }

    if (!in_array($keputusan, ['setujui', 'tolak'], true)) {
        throw new UserVisibleException('Keputusan verifikasi tidak valid.');
    }

    $catatan = $catatan !== null ? trim($catatan) : null;
    if ($catatan !== null && function_exists('mb_strlen') && mb_strlen($catatan, 'UTF-8') > 2000) {
        throw new UserVisibleException('Catatan maksimal 2.000 karakter.');
    }
    if ($catatan !== null && !function_exists('mb_strlen') && strlen($catatan) > 2000) {
        throw new UserVisibleException('Catatan maksimal 2.000 karakter.');
    }
    if ($keputusan === 'tolak' && ($catatan === null || $catatan === '')) {
        throw new UserVisibleException('Catatan wajib diisi ketika laporan ditolak.');
    }

    try {
        $pdo->beginTransaction();

        $lock = $pdo->prepare(
            "SELECT jenis, status, id_pengguna
             FROM pengumuman
             WHERE id_pengumuman = :id_pengumuman
             FOR UPDATE"
        );
        $lock->execute(['id_pengumuman' => $idPengumuman]);
        $report = $lock->fetch(PDO::FETCH_ASSOC);

        if (!is_array($report)) {
            throw new UserVisibleException('Laporan tidak ditemukan.');
        }

        // Dua tahap: pembuat laporan tidak boleh menyetujui laporannya sendiri.
        if ((int) $report['id_pengguna'] === $idVerifikator) {
            throw new UserVisibleException(
                'Laporan yang Anda buat sendiri harus diverifikasi oleh petugas atau admin lain.'
            );
        }

        if ($report['status'] !== 'menunggu') {
            throw new UserVisibleException('Laporan ini sudah diproses atau tidak lagi menunggu verifikasi.');
        }

        if ($keputusan === 'tolak') {
            $statusBaru = 'ditolak';
        } elseif ($report['jenis'] === 'hilang') {
            $statusBaru = 'aktif';
        } elseif ($report['jenis'] === 'temuan') {
            $statusBaru = 'tersedia';
        } else {
            throw new UserVisibleException('Jenis laporan pada database tidak dikenali.');
        }

        $update = $pdo->prepare(
            "UPDATE pengumuman
             SET status = :status,
                 id_verifikator = :id_verifikator,
                 catatan_verifikasi = :catatan_verifikasi,
                 tanggal_verifikasi = NOW(),
                 updated_at = NOW()
             WHERE id_pengumuman = :id_pengumuman
               AND status = 'menunggu'"
        );
        $update->execute([
            'status' => $statusBaru,
            'id_verifikator' => $idVerifikator,
            'catatan_verifikasi' => $catatan,
            'id_pengumuman' => $idPengumuman,
        ]);

        if ($update->rowCount() !== 1) {
            throw new UserVisibleException('Status laporan berubah. Muat ulang halaman dan periksa kembali.');
        }

        $history = $pdo->prepare(
            "INSERT INTO riwayat_status_pengumuman (
                id_pengumuman,
                status_sebelumnya,
                status_baru,
                id_pengubah,
                catatan
             ) VALUES (
                :id_pengumuman,
                'menunggu',
                :status_baru,
                :id_pengubah,
                :catatan
             )"
        );
        $history->execute([
            'id_pengumuman' => $idPengumuman,
            'status_baru' => $statusBaru,
            'id_pengubah' => $idVerifikator,
            'catatan' => $catatan,
        ]);

        $pdo->commit();
        return $statusBaru;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/**
 * Endpoint HTTP keputusan verifikasi laporan, dipakai halaman admin dan
 * petugas supaya validasi POST, pesan flash, dan redirect tidak ditulis dua
 * kali. Pemanggil sudah melakukan auth_require_role(), require_post(), dan
 * verify_csrf() sebelum memanggil fungsi ini.
 */
function proses_verifikasi_laporan_http(array $currentUser, string $pathDaftar): never
{
    $idPengumuman = filter_var(
        $_POST['id_pengumuman'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($idPengumuman === false || $idPengumuman === null || $idPengumuman < 1) {
        flash([
            'type' => 'error',
            'message' => 'ID laporan tidak valid.',
        ]);

        redirect('/' . ltrim($pathDaftar, '/'));
    }

    $keputusan = $_POST['keputusan'] ?? '';
    $catatan = $_POST['catatan'] ?? '';

    if (!is_string($keputusan) || !is_string($catatan)) {
        flash([
            'type' => 'error',
            'message' => 'Data formulir tidak valid.',
        ]);

        redirect('/' . ltrim($pathDaftar, '/'));
    }

    $catatan = trim($catatan);

    try {
        $statusBaru = verify_pengumuman_report(
            db(),
            (int) $idPengumuman,
            (int) $currentUser['id_pengguna'],
            $keputusan,
            $catatan !== '' ? $catatan : null
        );

        flash([
            'type' => 'success',
            'message' => 'Laporan berhasil diproses. Status baru: ' . $statusBaru,
        ]);
    } catch (UserVisibleException $error) {
        flash([
            'type' => 'error',
            'message' => $error->getMessage(),
        ]);
    } catch (Throwable $error) {
        error_log('[TitikTemu] Gagal memproses verifikasi laporan: ' . $error->getMessage());
        flash([
            'type' => 'error',
            'message' => 'Laporan gagal diproses. Coba lagi atau hubungi admin.',
        ]);
    }

    redirect('/' . ltrim($pathDaftar, '/'));
}
