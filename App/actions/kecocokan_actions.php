<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/core.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/mail_service.php';

/**
 * App/actions/kecocokan_actions.php
 * Keputusan admin atas kandidat pasangan laporan kehilangan + temuan.
 *
 * Sistem tidak pernah menyimpulkan sendiri bahwa dua laporan itu barang yang
 * sama. View v_kandidat_kecocokan hanya mengurutkan kandidat; admin yang
 * memutuskan, dan keputusannya dicatat di tabel kecocokan.
 */

/** Status kecocokan di database → label yang dibaca admin. */
function label_status_kecocokan(string $status): string
{
    $label = [
        'kemungkinan_cocok' => 'Kemungkinan cocok',
        'tidak_cocok' => 'Tidak cocok',
        'ditindaklanjuti' => 'Ditindaklanjuti',
        'selesai' => 'Selesai',
    ];

    return $label[$status] ?? $status;
}

/**
 * Alasan sebuah pasangan dianggap kandidat, dalam bahasa admin.
 * Diambil dari kolom bantu view supaya halaman tidak menghitung ulang.
 */
function poin_kecocokan(array $kandidat): array
{
    $poin = [];

    if ((int) ($kandidat['judul_sama'] ?? 0) === 1) {
        $poin[] = 'Judul sama';
    }

    if ((int) ($kandidat['lokasi_sama'] ?? 0) === 1) {
        $poin[] = 'Lokasi sama';
    }

    $poin[] = 'Selisih ' . (int) ($kandidat['selisih_hari'] ?? 0) . ' hari';

    return $poin;
}

/** Catatan admin dipangkas dan dibatasi panjangnya. */
function validasi_catatan_kecocokan(?string $catatan): string
{
    $catatan = trim((string) $catatan);

    if (text_length($catatan) > 2000) {
        throw new UserVisibleException('Catatan admin maksimal 2.000 karakter.');
    }

    return $catatan;
}

/**
 * Subjek dan isi email pemberitahuan kecocokan.
 * Email menyebut kemungkinan, bukan kepastian kepemilikan.
 *
 * @return array{subjek:string,isi:string}
 */
function susun_notifikasi_kecocokan(array $pasangan): array
{
    $judulHilang = trim((string) ($pasangan['judul_laporan_hilang'] ?? ''));
    $judulTemuan = trim((string) ($pasangan['judul_laporan_temuan'] ?? ''));

    $subjek = 'TitikTemu: ada barang temuan yang mungkin sesuai dengan laporan Anda';

    $isi = "Halo,\n\n"
        . "Admin TitikTemu menemukan laporan barang temuan yang mungkin sesuai "
        . "dengan laporan kehilangan Anda.\n\n"
        . "Laporan kehilangan: {$judulHilang}\n"
        . "Laporan barang temuan: {$judulTemuan}\n\n"
        . "Ini baru kemungkinan kecocokan, bukan konfirmasi bahwa barang tersebut "
        . "pasti milik Anda. Silakan login ke TitikTemu dan ikuti proses verifikasi "
        . "oleh petugas. Jangan membagikan password atau kode rahasia melalui email.\n\n"
        . "Salam,\nTim TitikTemu Polinema";

    return ['subjek' => $subjek, 'isi' => $isi];
}

/**
 * Menyimpan keputusan admin atas satu pasangan laporan.
 *
 * keputusan = 'cocok'        -> status kemungkinan_cocok + baris notifikasi_email
 * keputusan = 'tidak-cocok'  -> status tidak_cocok, tanpa email
 *
 * Semua tulisan terjadi dalam satu transaksi; pengiriman email dilakukan
 * pemanggil setelah commit supaya kegagalan SMTP tidak membatalkan keputusan.
 *
 * @return array{id_kecocokan:int,id_notifikasi:?int,sudah_terkirim:bool}
 */
function simpan_keputusan_kecocokan(
    PDO $pdo,
    int $idAdmin,
    int $idHilang,
    int $idTemuan,
    string $keputusan,
    ?string $catatan
): array {

    if ($idAdmin < 1 || $idHilang < 1 || $idTemuan < 1) {
        throw new UserVisibleException(
            'Identitas admin atau pasangan laporan tidak valid.'
        );
    }

    if (!in_array($keputusan, ['cocok', 'tidak-cocok'], true)) {
        throw new UserVisibleException('Keputusan kecocokan tidak valid.');
    }

    $catatan = validasi_catatan_kecocokan($catatan);
    $statusBaru = $keputusan === 'cocok' ? 'kemungkinan_cocok' : 'tidak_cocok';
    $catatanBawaan = $keputusan === 'cocok'
        ? 'Ditandai admin sebagai kemungkinan cocok.'
        : 'Admin menilai kedua laporan tidak cocok.';

    try {
        $pdo->beginTransaction();

        $pasanganSql = <<<'SQL'
            SELECT
                h.id_pengumuman AS id_hilang,
                h.id_pengguna AS id_pemilik_hilang,
                h.email_kontak,
                h.judul AS judul_laporan_hilang,
                h.status AS status_hilang,
                t.id_pengumuman AS id_temuan,
                t.judul AS judul_laporan_temuan,
                t.status AS status_temuan

            FROM pengumuman AS h

            INNER JOIN pengumuman AS t
                ON t.id_pengumuman = :id_temuan

            WHERE h.id_pengumuman = :id_hilang
              AND h.jenis = 'hilang'
              AND t.jenis = 'temuan'

            FOR UPDATE OF h, t
            SQL;

        $pasanganStatement = $pdo->prepare($pasanganSql);
        $pasanganStatement->execute([
            'id_hilang' => $idHilang,
            'id_temuan' => $idTemuan,
        ]);
        $pasangan = $pasanganStatement->fetch(PDO::FETCH_ASSOC);

        if ($pasangan === false) {
            throw new UserVisibleException(
                'Pasangan laporan tidak ditemukan atau jenisnya tidak sesuai.'
            );
        }

        $cariKecocokan = $pdo->prepare(
            'SELECT id_kecocokan
             FROM kecocokan
             WHERE id_pengumuman_hilang = :id_hilang
               AND id_pengumuman_temuan = :id_temuan
             FOR UPDATE'
        );
        $cariKecocokan->execute([
            'id_hilang' => $idHilang,
            'id_temuan' => $idTemuan,
        ]);
        $idKecocokanLama = $cariKecocokan->fetchColumn();

        $idNotifikasi = null;
        $sudahTerkirim = false;

        if ($keputusan === 'cocok') {
            if (
                $pasangan['status_hilang'] !== 'aktif'
                || $pasangan['status_temuan'] !== 'tersedia'
            ) {
                throw new UserVisibleException(
                    'Kedua laporan harus sudah disetujui dan masih aktif/tersedia '
                        . 'sebelum email kecocokan dikirim.'
                );
            }

            if (!email_kontak_dapat_dikirim($pasangan['email_kontak'])) {
                throw new UserVisibleException(
                    'Email kontak pada laporan kehilangan belum dapat digunakan. '
                        . 'Minta pelapor memperbarui email yang benar sebelum mengirim '
                        . 'notifikasi.'
                );
            }
        }

        if ($idKecocokanLama === false) {
            // Skor hanya disimpan sebagai catatan; nilainya dihitung view.
            $skorStatement = $pdo->prepare(
                'SELECT skor_kandidat
                 FROM v_kandidat_kecocokan
                 WHERE id_pengumuman_hilang = :id_hilang
                   AND id_pengumuman_temuan = :id_temuan
                 LIMIT 1'
            );
            $skorStatement->execute([
                'id_hilang' => $idHilang,
                'id_temuan' => $idTemuan,
            ]);
            $skor = $skorStatement->fetchColumn();

            $insert = $pdo->prepare(
                'INSERT INTO kecocokan (
                    id_pengumuman_hilang,
                    id_pengumuman_temuan,
                    skor_kecocokan,
                    status_kecocokan,
                    id_peninjau,
                    catatan_admin,
                    ditinjau_pada
                 ) VALUES (
                    :id_hilang,
                    :id_temuan,
                    :skor,
                    :status,
                    :id_peninjau,
                    :catatan,
                    NOW()
                 )
                 RETURNING id_kecocokan'
            );
            $insert->execute([
                'id_hilang' => $idHilang,
                'id_temuan' => $idTemuan,
                'skor' => $skor === false ? null : $skor,
                'status' => $statusBaru,
                'id_peninjau' => $idAdmin,
                'catatan' => $catatan !== '' ? $catatan : $catatanBawaan,
            ]);
            $idKecocokan = (int) $insert->fetchColumn();
        } else {
            $idKecocokan = (int) $idKecocokanLama;

            $update = $pdo->prepare(
                'UPDATE kecocokan
                 SET status_kecocokan = :status,
                     id_peninjau = :id_peninjau,
                     catatan_admin = :catatan,
                     ditinjau_pada = NOW()
                 WHERE id_kecocokan = :id_kecocokan'
            );
            $update->execute([
                'status' => $statusBaru,
                'id_peninjau' => $idAdmin,
                'catatan' => $catatan !== '' ? $catatan : $catatanBawaan,
                'id_kecocokan' => $idKecocokan,
            ]);
        }

        if ($keputusan === 'cocok') {
            $notifikasi = susun_notifikasi_kecocokan($pasangan);

            $insertNotifikasi = $pdo->prepare(
                "INSERT INTO notifikasi_email (
                    id_kecocokan,
                    id_penerima,
                    jenis_notifikasi,
                    email_tujuan,
                    subjek,
                    isi_email,
                    status_kirim
                 ) VALUES (
                    :id_kecocokan,
                    :id_penerima,
                    'kemungkinan_barang_ditemukan',
                    :email_tujuan,
                    :subjek,
                    :isi_email,
                    'menunggu'
                 )
                 ON CONFLICT (id_kecocokan, id_penerima, jenis_notifikasi)
                 DO NOTHING
                 RETURNING id_notifikasi"
            );
            $insertNotifikasi->execute([
                'id_kecocokan' => $idKecocokan,
                'id_penerima' => (int) $pasangan['id_pemilik_hilang'],
                'email_tujuan' => $pasangan['email_kontak'],
                'subjek' => $notifikasi['subjek'],
                'isi_email' => $notifikasi['isi'],
            ]);
            $idNotifikasiBaru = $insertNotifikasi->fetchColumn();

            if ($idNotifikasiBaru === false) {
                // Baris sudah ada: pakai ulang, dan segarkan alamat/isi email
                // kalau pelapor sudah memperbaiki email kontaknya.
                $cariNotifikasi = $pdo->prepare(
                    "SELECT id_notifikasi, status_kirim
                     FROM notifikasi_email
                     WHERE id_kecocokan = :id_kecocokan
                       AND id_penerima = :id_penerima
                       AND jenis_notifikasi = 'kemungkinan_barang_ditemukan'
                     FOR UPDATE"
                );
                $cariNotifikasi->execute([
                    'id_kecocokan' => $idKecocokan,
                    'id_penerima' => (int) $pasangan['id_pemilik_hilang'],
                ]);
                $notifikasiLama = $cariNotifikasi->fetch(PDO::FETCH_ASSOC);

                if ($notifikasiLama === false) {
                    throw new UserVisibleException(
                        'Notifikasi email tidak dapat disiapkan untuk pasangan ini.'
                    );
                }

                $idNotifikasi = (int) $notifikasiLama['id_notifikasi'];
                $sudahTerkirim = $notifikasiLama['status_kirim'] === 'terkirim';

                if (!$sudahTerkirim) {
                    $segarkan = $pdo->prepare(
                        'UPDATE notifikasi_email
                         SET email_tujuan = :email_tujuan,
                             subjek = :subjek,
                             isi_email = :isi_email
                         WHERE id_notifikasi = :id_notifikasi'
                    );
                    $segarkan->execute([
                        'email_tujuan' => $pasangan['email_kontak'],
                        'subjek' => $notifikasi['subjek'],
                        'isi_email' => $notifikasi['isi'],
                        'id_notifikasi' => $idNotifikasi,
                    ]);
                }
            } else {
                $idNotifikasi = (int) $idNotifikasiBaru;
            }
        }

        $pdo->commit();

        return [
            'id_kecocokan' => $idKecocokan,
            'id_notifikasi' => $idNotifikasi,
            'sudah_terkirim' => $sudahTerkirim,
        ];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $error;
    }
}
