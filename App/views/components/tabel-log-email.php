<?php
/**
 * App/views/components/tabel-log-email.php
 * Tabel antrean email kecocokan (outbox).
 *
 * Dipakai halaman Kecocokan (hanya melihat) dan halaman Log Email
 * (dengan tombol kirim ulang).
 *
 * Cara pakai di halaman:
 *   $daftarNotifikasi  = get_notifikasi_email_terbaru(db());
 *   $bolehKirimUlang   = true;                        // opsional, bawaan false
 *   $halamanKirimUlang = 'admin/email/log-email.php'; // wajib kalau bolehKirimUlang
 *   require APP_ROOT . '/App/views/components/tabel-log-email.php';
 *
 * Baris tabel dibagi per halaman oleh pagination.js (id tbody: tabel-log-email).
 * Taruh <div data-pagination-for="tabel-log-email"></div> di samping judul kalau
 * nomor halaman mau tampil di atas; kalau tidak, muncul di bawah tabel.
 */
$daftarNotifikasi = $daftarNotifikasi ?? [];
$bolehKirimUlang = $bolehKirimUlang ?? false;
$halamanKirimUlang = $halamanKirimUlang ?? '';

$labelStatusKirim = [
    'menunggu' => ['Menunggu', 'bg-orange-100 text-tt-orange'],
    'terkirim' => ['Terkirim', 'bg-green-100 text-green-800'],
    'gagal' => ['Gagal', 'bg-red-100 text-red-700'],
];
?>
<div class="tt-table-wrap">
    <table class="tt-table min-w-250">
        <thead>
            <tr>
                <th class="w-1/6">Dibuat</th>
                <th class="w-1/6">Penerima</th>
                <th class="w-1/6">Pasangan Laporan</th>
                <th class="w-1/6">Status</th>
                <th class="w-1/6">Percobaan</th>
                <th class="w-1/6">Error Terakhir</th>
                <?php if ($bolehKirimUlang): ?>
                    <th>Aksi</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody id="tabel-log-email" data-paginate>
            <?php if ($daftarNotifikasi === []): ?>
                <tr>
                    <td colspan="<?= $bolehKirimUlang ? 7 : 6 ?>" class="text-center">
                        Belum ada email kecocokan yang disiapkan.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($daftarNotifikasi as $notifikasi): ?>
                <?php
                $statusKirim = (string) $notifikasi['status_kirim'];
                $tampilanStatus = $labelStatusKirim[$statusKirim] ?? [$statusKirim, 'bg-tt-tablehead text-tt-navy'];
                ?>
                <tr>
                    <td class="whitespace-nowrap"><?= h(format_date_time($notifikasi['dibuat_pada'] ?? null)) ?></td>
                    <td>
                        <p class="font-semibold"><?= h($notifikasi['nama_penerima'] ?? '—') ?></p>
                        <p><?= h($notifikasi['email_tujuan']) ?></p>
                    </td>
                    <td>
                        <p class="font-semibold"><?= h($notifikasi['judul_laporan_hilang'] ?? '—') ?></p>
                        <p class="whitespace-nowrap">mungkin sesuai dengan</p>
                        <p class="font-semibold"><?= h($notifikasi['judul_laporan_temuan'] ?? '—') ?></p>
                    </td>
                    <td>
                        <span class="tt-badge <?= h($tampilanStatus[1]) ?>"><?= h($tampilanStatus[0]) ?></span>
                    </td>
                    <td><?= (int) $notifikasi['jumlah_percobaan'] ?></td>
                    <td><?= h($notifikasi['error_terakhir'] ?: '—') ?></td>
                    <?php if ($bolehKirimUlang): ?>
                        <td>
                            <?php if ($statusKirim === 'terkirim'): ?>
                                —
                            <?php else: ?>
                                <form method="post" action="<?= h(base_url($halamanKirimUlang)) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_notifikasi" value="<?= (int) $notifikasi['id_notifikasi'] ?>">
                                    <button type="submit" class="tt-btn-outline">Kirim Ulang</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
