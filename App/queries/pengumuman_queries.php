<?php

declare(strict_types=1);

/**
 * Menambahkan satu laporan kehilangan/penemuan ke tabel pengumuman.
 *
 * Status awal default 'menunggu' karena setiap laporan, termasuk yang dibuat
 * petugas, harus diverifikasi petugas/admin lain. Parameter 'status' tetap bisa
 * diisi 'aktif'/'tersedia' untuk seed atau perbaikan data manual, dengan syarat
 * verifikatornya berperan petugas/admin (dijaga trigger fn_validasi_staff_laporan).
 *
 * @return int ID pengumuman yang baru dibuat.
 */
function insert_pengumuman_record(PDO $pdo, array $data): int
{
    $sql = <<<'SQL'
        INSERT INTO pengumuman (
            id_pengguna,
            id_kategori,
            id_lokasi,
            id_pos,
            jenis,
            judul,
            deskripsi,
            email_kontak,
            lokasi_kejadian,
            tanggal_waktu_kejadian,
            detail_lokasi,
            status,
            id_verifikator,
            tanggal_verifikasi,
            catatan_verifikasi
        ) VALUES (
            :id_pengguna,
            :id_kategori,
            :id_lokasi,
            :id_pos,
            :jenis,
            :judul,
            :deskripsi,
            :email_kontak,
            :lokasi_kejadian,
            :tanggal_waktu_kejadian,
            NULL,
            :status,
            :id_verifikator,
            :tanggal_verifikasi,
            :catatan_verifikasi
        )
        RETURNING id_pengumuman
        SQL;

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'id_pengguna' => $data['id_pengguna'],
        'id_kategori' => $data['id_kategori'],
        'id_lokasi' => $data['id_lokasi'] ?? null,
        'id_pos' => $data['id_pos'],
        'jenis' => $data['jenis'],
        'judul' => $data['judul'],
        'deskripsi' => $data['deskripsi'],
        'email_kontak' => $data['email_kontak'],
        'lokasi_kejadian' => $data['lokasi_kejadian'],
        'tanggal_waktu_kejadian' => $data['tanggal_waktu_kejadian'],
        'status' => $data['status'] ?? 'menunggu',
        'id_verifikator' => $data['id_verifikator'] ?? null,
        'tanggal_verifikasi' => $data['tanggal_verifikasi'] ?? null,
        'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
    ]);

    $idPengumuman = $statement->fetchColumn();

    if ($idPengumuman === false) {
        throw new RuntimeException('Database tidak mengembalikan ID laporan baru.');
    }

    return (int) $idPengumuman;
}

/** Menyimpan metadata file yang sudah berhasil diunggah ke Supabase Storage. */
function insert_foto_pengumuman_record(
    PDO $pdo,
    int $idPengumuman,
    string $bucketName,
    string $filePath,
    string $originalName,
    string $mimeType,
    int $sizeBytes,
    int $urutan
): void {
    $sql = <<<'SQL'
        INSERT INTO foto_pengumuman (
            id_pengumuman,
            bucket_name,
            file_path,
            nama_file,
            mime_type,
            ukuran_byte,
            urutan
        ) VALUES (
            :id_pengumuman,
            :bucket_name,
            :file_path,
            :nama_file,
            :mime_type,
            :ukuran_byte,
            :urutan
        )
        SQL;

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'id_pengumuman' => $idPengumuman,
        'bucket_name' => $bucketName,
        'file_path' => $filePath,
        'nama_file' => $originalName,
        'mime_type' => $mimeType,
        'ukuran_byte' => $sizeBytes,
        'urutan' => $urutan,
    ]);
}

/** Mencatat status awal laporan pada tabel riwayat_status_pengumuman. */
function insert_riwayat_awal_pengumuman(
    PDO $pdo,
    int $idPengumuman,
    int $idPengguna,
    string $statusBaru,
    string $catatan
): void {
    $sql = <<<'SQL'
        INSERT INTO riwayat_status_pengumuman (
            id_pengumuman,
            status_sebelumnya,
            status_baru,
            id_pengubah,
            catatan
        ) VALUES (
            :id_pengumuman,
            NULL,
            :status_baru,
            :id_pengubah,
            :catatan
        )
        SQL;

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'id_pengumuman' => $idPengumuman,
        'status_baru' => $statusBaru,
        'id_pengubah' => $idPengguna,
        'catatan' => $catatan,
    ]);
}
