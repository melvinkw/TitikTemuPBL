<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/core.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/queries/kecocokan_queries.php';
require_once dirname(__DIR__) . '/services/mail_service.php';

/**
 * App/actions/kecocokan_actions.php
 * Keputusan admin atas kandidat pasangan laporan kehilangan + temuan.
 *
 * Sistem tidak pernah menyimpulkan sendiri bahwa dua laporan itu barang yang
 * sama. View v_kandidat_kecocokan hanya mengurutkan kandidat; admin yang
 * memutuskan, dan keputusannya dicatat di tabel kecocokan.
 *
 * Status pengiriman email menempel pada baris kecocokan yang sama (migration
 * 008): satu keputusan = satu email ke pemilik laporan kehilangan.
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
    } else {
        $kemiripanJudul = (int) round((float) ($kandidat['kemiripan_judul'] ?? 0));

        if ($kemiripanJudul > 0) {
            $poin[] = 'Judul mirip ' . $kemiripanJudul . '%';
        }
    }

    $kemiripanDeskripsi = (int) round((float) ($kandidat['kemiripan_deskripsi'] ?? 0));

    if ($kemiripanDeskripsi > 0) {
        $poin[] = 'Deskripsi mirip ' . $kemiripanDeskripsi . '%';
    }

    if ((int) ($kandidat['lokasi_sama'] ?? 0) === 1) {
        $poin[] = 'Lokasi sama';
    } else {
        $kemiripanLokasi = (int) round((float) ($kandidat['kemiripan_lokasi'] ?? 0));

        if ($kemiripanLokasi > 0) {
            $poin[] = 'Lokasi mirip ' . $kemiripanLokasi . '%';
        }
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
 * Menyimpan keputusan admin atas satu pasangan laporan.
 *
 * keputusan = 'cocok'        -> status kemungkinan_cocok + kolom email terisi
 * keputusan = 'tidak-cocok'  -> status tidak_cocok, tanpa email
 *
 * Semua tulisan terjadi dalam satu transaksi; pengiriman email dilakukan
 * pemanggil setelah commit supaya kegagalan SMTP tidak membatalkan keputusan.
 *
 * @return array{id_kecocokan:int,perlu_email:bool,sudah_terkirim:bool}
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
                h.deskripsi AS deskripsi_hilang,
                h.lokasi_kejadian AS lokasi_hilang,
                h.status AS status_hilang,
                t.id_pengumuman AS id_temuan,
                t.judul AS judul_laporan_temuan,
                t.deskripsi AS deskripsi_temuan,
                t.lokasi_kejadian AS lokasi_temuan,
                t.status AS status_temuan,
                ABS(DATE(t.tanggal_waktu_kejadian AT TIME ZONE 'Asia/Jakarta')
                    - DATE(h.tanggal_waktu_kejadian AT TIME ZONE 'Asia/Jakarta')) AS selisih_hari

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
            'SELECT id_kecocokan, status_kirim
             FROM kecocokan
             WHERE id_pengumuman_hilang = :id_hilang
               AND id_pengumuman_temuan = :id_temuan
             FOR UPDATE'
        );
        $cariKecocokan->execute([
            'id_hilang' => $idHilang,
            'id_temuan' => $idTemuan,
        ]);
        $kecocokanLama = $cariKecocokan->fetch(PDO::FETCH_ASSOC);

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

            // Keputusan tetap dicatat walau email kontak belum layak: status
            // kirim 'menunggu' akan berubah 'gagal' dengan pesan jelas setelah
            // percobaan kirim, dan tidak menghapus keputusan admin.
            $sudahTerkirim = $kecocokanLama !== false
                && $kecocokanLama['status_kirim'] === 'terkirim';
        }

        if ($kecocokanLama === false) {
            // Skor disimpan sebagai catatan; dihitung dengan rumus yang sama
            // seperti daftar kandidat (kemiripan teks + kedekatan tanggal).
            $kemiripanJudul = strtolower(trim((string) $pasangan['judul_laporan_hilang']))
                === strtolower(trim((string) $pasangan['judul_laporan_temuan']))
                ? 100.0
                : kemiripan_teks_kandidat(
                    $pasangan['judul_laporan_hilang'],
                    $pasangan['judul_laporan_temuan']
                );
            $kemiripanDeskripsi = kemiripan_teks_kandidat(
                $pasangan['deskripsi_hilang'],
                $pasangan['deskripsi_temuan']
            );
            $kemiripanLokasi = strtolower(trim((string) $pasangan['lokasi_hilang']))
                === strtolower(trim((string) $pasangan['lokasi_temuan']))
                ? 100.0
                : kemiripan_teks_kandidat(
                    $pasangan['lokasi_hilang'],
                    $pasangan['lokasi_temuan']
                );
            $selisihHari = (int) ($pasangan['selisih_hari'] ?? 0);
            $poinTanggal = $selisihHari <= 1 ? 10 : ($selisihHari <= 7 ? 7 : 3);
            $skor = (int) round(
                ($kemiripanJudul * 0.55)
                + ($kemiripanDeskripsi * 0.20)
                + ($kemiripanLokasi * 0.15)
                + $poinTanggal
            );

            $insert = $pdo->prepare(
                'INSERT INTO kecocokan (
                    id_pengumuman_hilang,
                    id_pengumuman_temuan,
                    skor_kecocokan,
                    status_kecocokan,
                    id_peninjau,
                    catatan_admin,
                    ditinjau_pada,
                    email_tujuan,
                    status_kirim
                 ) VALUES (
                    :id_hilang,
                    :id_temuan,
                    :skor,
                    :status,
                    :id_peninjau,
                    :catatan,
                    NOW(),
                    :email_tujuan,
                    :status_kirim
                 )
                 RETURNING id_kecocokan'
            );
            $insert->execute([
                'id_hilang' => $idHilang,
                'id_temuan' => $idTemuan,
                'skor' => $skor,
                'status' => $statusBaru,
                'id_peninjau' => $idAdmin,
                'catatan' => $catatan !== '' ? $catatan : $catatanBawaan,
                'email_tujuan' => $keputusan === 'cocok' ? $pasangan['email_kontak'] : null,
                'status_kirim' => $keputusan === 'cocok' ? 'menunggu' : null,
            ]);
            $idKecocokan = (int) $insert->fetchColumn();
        } else {
            $idKecocokan = (int) $kecocokanLama['id_kecocokan'];

            if ($keputusan === 'cocok') {
                // Email yang sudah terkirim tidak boleh kembali ke antrean;
                // selain itu alamat disegarkan dari laporan terbaru.
                $update = $pdo->prepare(
                    "UPDATE kecocokan
                     SET status_kecocokan = :status,
                         id_peninjau = :id_peninjau,
                         catatan_admin = :catatan,
                         ditinjau_pada = NOW(),
                         email_tujuan = :email_tujuan,
                         status_kirim = CASE
                             WHEN status_kirim = 'terkirim' THEN 'terkirim'
                             ELSE 'menunggu'
                         END,
                         error_terakhir = CASE
                             WHEN status_kirim = 'terkirim' THEN error_terakhir
                             ELSE NULL
                         END
                     WHERE id_kecocokan = :id_kecocokan"
                );
                $update->execute([
                    'status' => $statusBaru,
                    'id_peninjau' => $idAdmin,
                    'catatan' => $catatan !== '' ? $catatan : $catatanBawaan,
                    'email_tujuan' => $pasangan['email_kontak'],
                    'id_kecocokan' => $idKecocokan,
                ]);
            } else {
                // Keputusan tidak cocok membatalkan email yang belum terkirim:
                // tanpa ini, antrean CLI masih mengirim email untuk pasangan
                // yang sudah dinilai tidak cocok. Email yang sudah terkirim
                // dibiarkan sebagai jejak.
                $update = $pdo->prepare(
                    "UPDATE kecocokan
                     SET status_kecocokan = :status,
                         id_peninjau = :id_peninjau,
                         catatan_admin = :catatan,
                         ditinjau_pada = NOW(),
                         email_tujuan = CASE
                             WHEN status_kirim = 'terkirim' THEN email_tujuan
                             ELSE NULL
                         END,
                         status_kirim = CASE
                             WHEN status_kirim = 'terkirim' THEN 'terkirim'
                             ELSE NULL
                         END,
                         jumlah_percobaan = CASE
                             WHEN status_kirim = 'terkirim' THEN jumlah_percobaan
                             ELSE 0
                         END,
                         error_terakhir = CASE
                             WHEN status_kirim = 'terkirim' THEN error_terakhir
                             ELSE NULL
                         END,
                         terkirim_pada = CASE
                             WHEN status_kirim = 'terkirim' THEN terkirim_pada
                             ELSE NULL
                         END
                     WHERE id_kecocokan = :id_kecocokan"
                );
                $update->execute([
                    'status' => $statusBaru,
                    'id_peninjau' => $idAdmin,
                    'catatan' => $catatan !== '' ? $catatan : $catatanBawaan,
                    'id_kecocokan' => $idKecocokan,
                ]);
            }
        }

        $pdo->commit();

        return [
            'id_kecocokan' => $idKecocokan,
            'perlu_email' => $keputusan === 'cocok',
            'sudah_terkirim' => $sudahTerkirim,
        ];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $error;
    }
}
