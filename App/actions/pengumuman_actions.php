<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/helpers/core.php';
require_once dirname(__DIR__) . '/queries/master_queries.php';
require_once dirname(__DIR__) . '/queries/pengumuman_queries.php';
require_once dirname(__DIR__) . '/services/supabase_storage.php';

const TITIKTEMU_MAX_REPORT_PHOTOS = 3;
const TITIKTEMU_MAX_REPORT_PHOTO_SIZE = 5 * 1024 * 1024;
const TITIKTEMU_MAX_REPORT_DESCRIPTION_LENGTH = 5000;

/** Mengubah nilai POST menjadi integer positif yang valid. */
function report_positive_id(mixed $value, string $fieldLabel): int
{
    if (!is_string($value) && !is_int($value)) {
        throw new UserVisibleException($fieldLabel . ' wajib dipilih.');
    }

    $id = filter_var((string) $value, FILTER_VALIDATE_INT);

    if ($id === false || $id < 1) {
        throw new UserVisibleException($fieldLabel . ' tidak valid.');
    }

    return (int) $id;
}

/** Membaca field teks POST tanpa menerima array atau tipe tak terduga. */
function report_post_text(array $post, string $key, string $label): string
{
    $value = $post[$key] ?? null;

    if (!is_string($value)) {
        throw new UserVisibleException($label . ' wajib diisi.');
    }

    return trim($value);
}

/**
 * Memeriksa dan menormalkan file foto[] dari $_FILES.
 * Validasi MIME dilakukan dari isi file menggunakan Fileinfo, bukan ekstensi.
 *
 * @return array<int, array{tmp_name:string, original_name:string, mime_type:string, extension:string, size:int}>
 */
function normalize_report_uploads(?array $fileBag): array
{
    if ($fileBag === null) {
        return [];
    }

    $names = $fileBag['name'] ?? null;
    $temporaryNames = $fileBag['tmp_name'] ?? null;
    $errors = $fileBag['error'] ?? null;

    if (!is_array($names) || !is_array($temporaryNames) || !is_array($errors)) {
        throw new UserVisibleException('Format unggahan foto tidak valid.');
    }

    if (!class_exists('finfo')) {
        throw new RuntimeException('Ekstensi PHP Fileinfo belum aktif.');
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $normalized = [];

    foreach ($names as $index => $submittedName) {
        $uploadError = (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE);

        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            if (in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                throw new UserVisibleException('Ukuran foto terlalu besar. Maksimal 5 MB per file.');
            }

            throw new UserVisibleException('Salah satu file gagal diunggah. Pilih ulang file tersebut.');
        }

        $temporaryFile = $temporaryNames[$index] ?? '';

        if (!is_string($temporaryFile) || $temporaryFile === '' || !is_uploaded_file($temporaryFile)) {
            throw new UserVisibleException('File unggahan tidak dikenali. Silakan pilih ulang file.');
        }

        $actualSize = filesize($temporaryFile);

        if ($actualSize === false || $actualSize < 1) {
            throw new UserVisibleException('File kosong atau tidak dapat dibaca.');
        }

        if ($actualSize > TITIKTEMU_MAX_REPORT_PHOTO_SIZE) {
            throw new UserVisibleException('Ukuran foto maksimal 5 MB per file.');
        }

        $mimeType = $fileInfo->file($temporaryFile);

        if (!is_string($mimeType) || !isset($allowedMimeTypes[$mimeType])) {
            throw new UserVisibleException('Format file harus JPG, PNG, atau WebP.');
        }

        $originalName = is_string($submittedName) ? $submittedName : 'file';
        $originalName = str_replace('\\', '/', $originalName);
        $originalName = basename($originalName);
        $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?? 'file';
        $originalName = trim($originalName);

        if ($originalName === '') {
            $originalName = 'file.' . $allowedMimeTypes[$mimeType];
        }

        if (function_exists('mb_substr')) {
            $originalName = mb_substr($originalName, 0, 255, 'UTF-8');
        } else {
            $originalName = substr($originalName, 0, 255);
        }

        $normalized[] = [
            'tmp_name' => $temporaryFile,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'extension' => $allowedMimeTypes[$mimeType],
            'size' => (int) $actualSize,
        ];
    }

    if (count($normalized) > TITIKTEMU_MAX_REPORT_PHOTOS) {
        throw new UserVisibleException('Maksimal 3 file untuk setiap laporan.');
    }

    return $normalized;
}

/**
 * Memproses satu laporan kehilangan/penemuan.
 *
 * Urutan proses:
 * 1. Validasi input dan file.
 * 2. Mulai transaksi PostgreSQL.
 * 3. Pastikan kategori/pos masih aktif.
 * 4. Simpan pengumuman (status 'menunggu').
 * 5. Unggah foto ke bucket private laporan-pending.
 * 6. Simpan metadata foto dan riwayat status.
 * 7. Commit transaksi.
 *
 * Semua laporan baru masuk antrean 'menunggu', termasuk yang dibuat petugas:
 * laporan harus diverifikasi pengguna lain (dua tahap), sehingga petugas tidak
 * bisa langsung menerbitkan laporannya sendiri.
 *
 * Jika proses database gagal setelah file terunggah, objek Storage dihapus kembali.
 *
 * @return int ID laporan yang berhasil dibuat.
 */
function submit_pengumuman_report(int $idPengguna, array $post, array $files): int
{
    if ($idPengguna < 1) {
        throw new UserVisibleException('Sesi pengguna tidak valid. Silakan login kembali.');
    }

    $jenis = report_post_text($post, 'jenis', 'Jenis laporan');

    if (!in_array($jenis, ['hilang', 'temuan'], true)) {
        throw new UserVisibleException('Jenis laporan tidak dikenal.');
    }

    $idKategori = report_positive_id($post['id_kategori'] ?? null, 'Kategori barang');
    $idLokasi = report_positive_id($post['id_lokasi'] ?? null, 'Lokasi kejadian');
    $judul = report_post_text($post, 'judul', 'Nama barang');
    $emailKontak = report_post_text($post, 'email_kontak', 'Email kontak');
    $deskripsi = report_post_text($post, 'deskripsi', 'Deskripsi barang');
    $tanggalInput = report_post_text($post, 'tanggal_waktu_kejadian', 'Tanggal dan waktu kejadian');

    if ($judul === '' || text_length($judul) > 150) {
        throw new UserVisibleException('Nama barang wajib diisi dan maksimal 150 karakter.');
    }

    $emailKontak = validasi_email_kontak($emailKontak);

    if ($deskripsi === '' || text_length($deskripsi) > TITIKTEMU_MAX_REPORT_DESCRIPTION_LENGTH) {
        throw new UserVisibleException('Deskripsi wajib diisi dan maksimal 5.000 karakter.');
    }

    $tanggalWaktu = parse_datetime_local($tanggalInput);

    $idPos = null;

    if ($jenis === 'temuan') {
        $idPos = report_positive_id($post['id_pos'] ?? null, 'Titik penyerahan');
    }

    $photoFiles = normalize_report_uploads(
        isset($files['foto']) && is_array($files['foto'])
            ? $files['foto']
            : null
    );

    if ($jenis === 'temuan' && $photoFiles === []) {
        throw new UserVisibleException('Foto wajib diunggah untuk laporan barang temuan.');
    }

    $statusAwal = 'menunggu';
    $catatanAwal = 'Laporan dibuat dan menunggu verifikasi petugas.';

    $pdo = db();
    $uploadedPaths = [];
    $bucketName = null;

    try {
        $pdo->beginTransaction();

        if (!kategori_aktif_tersedia($pdo, $idKategori)) {
            throw new UserVisibleException('Kategori sudah tidak tersedia. Muat ulang halaman lalu pilih kategori lain.');
        }

        // Lokasi wajib berasal dari data master aktif. Nama lokasi tetap
        // disimpan sebagai teks agar filter dan rekapitulasi lama tetap jalan.
        $lokasiKejadian = lokasi_aktif_nama($pdo, $idLokasi);

        if ($lokasiKejadian === null) {
            throw new UserVisibleException('Lokasi kejadian sudah tidak tersedia. Muat ulang halaman lalu pilih lokasi lain.');
        }

        if ($jenis === 'temuan' && ($idPos === null || !pos_aktif_tersedia($pdo, $idPos))) {
            throw new UserVisibleException('Titik penyerahan sudah tidak tersedia. Muat ulang halaman lalu pilih pos lain.');
        }

        $idPengumuman = insert_pengumuman_record($pdo, [
            'id_pengguna' => $idPengguna,
            'id_kategori' => $idKategori,
            'id_lokasi' => $idLokasi,
            'id_pos' => $idPos,
            'jenis' => $jenis,
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'email_kontak' => $emailKontak,
            'lokasi_kejadian' => $lokasiKejadian,
            'tanggal_waktu_kejadian' => $tanggalWaktu,
            'status' => $statusAwal,
            'id_verifikator' => null,
            'tanggal_verifikasi' => null,
            'catatan_verifikasi' => null,
        ]);

        if ($photoFiles !== []) {
            $bucketName = supabase_storage_pending_bucket();

            foreach ($photoFiles as $index => $photo) {
                $filePath = 'pengumuman/'
                    . $idPengumuman
                    . '/'
                    . bin2hex(random_bytes(16))
                    . '.'
                    . $photo['extension'];

                supabase_storage_upload_file(
                    $bucketName,
                    $filePath,
                    $photo['tmp_name'],
                    $photo['mime_type']
                );

                // Simpan path untuk kompensasi jika transaksi DB akhirnya gagal.
                $uploadedPaths[] = $filePath;

                insert_foto_pengumuman_record(
                    $pdo,
                    $idPengumuman,
                    $bucketName,
                    $filePath,
                    $photo['original_name'],
                    $photo['mime_type'],
                    $photo['size'],
                    $index + 1
                );
            }
        }

        insert_riwayat_awal_pengumuman($pdo, $idPengumuman, $idPengguna, $statusAwal, $catatanAwal);
        $pdo->commit();

        return $idPengumuman;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($bucketName !== null && $uploadedPaths !== []) {
            $cleanupSuccess = supabase_storage_delete_objects($bucketName, $uploadedPaths);

            if (!$cleanupSuccess) {
                error_log(
                    '[TitikTemu] File Storage mungkin tertinggal setelah rollback. '
                    . 'Bucket: ' . $bucketName
                    . '; jumlah file: ' . count($uploadedPaths)
                );
            }
        }

        throw $error;
    }
}

/**
 * Validasi format email kontak. Aturannya sama dengan constraint
 * chk_email_kontak_format supaya pesan ke pengguna muncul sebelum database
 * menolak dengan error mentah.
 */
function validasi_email_kontak(string $email): string
{
    $email = trim($email);

    if (
        $email === ''
        || strlen($email) > 254
        || preg_match('/^[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}$/i', $email) !== 1
    ) {
        throw new UserVisibleException(
            'Masukkan alamat email kontak yang valid, misalnya nama@domain.com.'
        );
    }

    return $email;
}

/**
 * Mengunci satu laporan milik pengguna tertentu untuk diubah.
 * Dipakai aksi tutup, ajukan ulang, dan ubah email kontak.
 *
 * @return array{id_pengumuman:int,jenis:string,status:string,email_kontak:string}
 */
function kunci_laporan_milik(PDO $pdo, int $idPengumuman, int $idPengguna): array
{
    $statement = $pdo->prepare(
        'SELECT id_pengumuman, jenis, status, email_kontak
         FROM pengumuman
         WHERE id_pengumuman = :id AND id_pengguna = :pengguna
         FOR UPDATE'
    );
    $statement->execute([
        'id' => $idPengumuman,
        'pengguna' => $idPengguna,
    ]);
    $laporan = $statement->fetch(PDO::FETCH_ASSOC);

    if (!is_array($laporan)) {
        throw new UserVisibleException('Laporan tidak ditemukan atau bukan milik Anda.');
    }

    return $laporan;
}

/** Mencatat perubahan status laporan ke riwayat. */
function catat_riwayat_status(
    PDO $pdo,
    int $idPengumuman,
    ?string $statusSebelumnya,
    string $statusBaru,
    int $idPengubah,
    string $catatan
): void {
    $statement = $pdo->prepare(
        'INSERT INTO riwayat_status_pengumuman (
            id_pengumuman, status_sebelumnya, status_baru, id_pengubah, catatan
         ) VALUES (:id, :lama, :baru, :pengubah, :catatan)'
    );
    $statement->execute([
        'id' => $idPengumuman,
        'lama' => $statusSebelumnya,
        'baru' => $statusBaru,
        'pengubah' => $idPengubah,
        'catatan' => $catatan,
    ]);
}

/**
 * Pelapor menandai barang hilangnya sudah ditemukan.
 * Laporan hilang yang aktif berubah menjadi ditutup, sehingga hilang dari
 * daftar publik dan dari kandidat kecocokan.
 */
function tutup_laporan_hilang(
    PDO $pdo,
    int $idPengumuman,
    int $idPengguna,
    ?string $catatan = null
): void {
    $catatan = $catatan !== null ? trim($catatan) : '';

    if (text_length($catatan) > 500) {
        throw new UserVisibleException('Catatan maksimal 500 karakter.');
    }

    try {
        $pdo->beginTransaction();
        $laporan = kunci_laporan_milik($pdo, $idPengumuman, $idPengguna);

        if ($laporan['jenis'] !== 'hilang') {
            throw new UserVisibleException('Hanya laporan kehilangan yang bisa ditandai sudah ditemukan.');
        }

        if ($laporan['status'] !== 'aktif') {
            throw new UserVisibleException(
                'Laporan ini tidak bisa ditutup karena statusnya sudah ' . $laporan['status'] . '.'
            );
        }

        $update = $pdo->prepare(
            "UPDATE pengumuman
             SET status = 'ditutup', updated_at = NOW()
             WHERE id_pengumuman = :id AND status = 'aktif'"
        );
        $update->execute(['id' => $idPengumuman]);

        if ($update->rowCount() !== 1) {
            throw new UserVisibleException('Status laporan berubah. Muat ulang halaman lalu coba lagi.');
        }

        catat_riwayat_status(
            $pdo,
            $idPengumuman,
            'aktif',
            'ditutup',
            $idPengguna,
            $catatan !== ''
                ? $catatan
                : 'Pelapor menandai barang sudah ditemukan.'
        );

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $error;
    }
}

/**
 * Pelapor mengajukan ulang laporan yang ditolak.
 * Laporan kembali ke antrean 'menunggu' dengan verifikator dan catatan
 * penolakan dikosongkan, lalu diverifikasi ulang oleh petugas.
 */
function ajukan_ulang_laporan(PDO $pdo, int $idPengumuman, int $idPengguna): void
{
    try {
        $pdo->beginTransaction();
        $laporan = kunci_laporan_milik($pdo, $idPengumuman, $idPengguna);

        if ($laporan['status'] !== 'ditolak') {
            throw new UserVisibleException(
                'Hanya laporan yang ditolak yang bisa diajukan ulang.'
            );
        }

        $update = $pdo->prepare(
            "UPDATE pengumuman
             SET status = 'menunggu',
                 id_verifikator = NULL,
                 catatan_verifikasi = NULL,
                 tanggal_verifikasi = NULL,
                 updated_at = NOW()
             WHERE id_pengumuman = :id AND status = 'ditolak'"
        );
        $update->execute(['id' => $idPengumuman]);

        if ($update->rowCount() !== 1) {
            throw new UserVisibleException('Status laporan berubah. Muat ulang halaman lalu coba lagi.');
        }

        catat_riwayat_status(
            $pdo,
            $idPengumuman,
            'ditolak',
            'menunggu',
            $idPengguna,
            'Laporan diajukan ulang oleh pelapor.'
        );

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $error;
    }
}

/**
 * Pelapor memperbarui email kontak laporannya.
 * Email ini yang dipakai saat admin mengirim notifikasi kecocokan, jadi
 * alamat placeholder bisa diperbaiki tanpa membuat laporan baru.
 *
 * @return string Email lama sebelum diperbarui.
 */
function perbarui_email_kontak_laporan(
    PDO $pdo,
    int $idPengumuman,
    int $idPengguna,
    string $emailBaru
): string {
    $emailBaru = validasi_email_kontak($emailBaru);

    try {
        $pdo->beginTransaction();
        $laporan = kunci_laporan_milik($pdo, $idPengumuman, $idPengguna);
        $emailLama = (string) $laporan['email_kontak'];

        if ($emailLama !== $emailBaru) {
            $update = $pdo->prepare(
                'UPDATE pengumuman
                 SET email_kontak = :email, updated_at = NOW()
                 WHERE id_pengumuman = :id'
            );
            $update->execute([
                'email' => $emailBaru,
                'id' => $idPengumuman,
            ]);
        }

        $pdo->commit();

        return $emailLama;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $error;
    }
}
