<?php

/**
 * App/views/components/verifikasi-cepat-laporan.php
 * Form keputusan verifikasi langsung dari kartu daftar laporan, tanpa membuka
 * halaman detail. Memakai endpoint verifikasi yang sama dengan halaman detail.
 *
 * Variabel yang perlu disiapkan pemanggil:
 *   $report        array laporan (minimal id_pengumuman)
 *   $verifikasiUrl URL endpoint POST verifikasi (petugas/admin)
 */
$idLaporanCepat = (int) ($report['id_pengumuman'] ?? 0);
$verifikasiUrl = $verifikasiUrl ?? '';

if ($idLaporanCepat < 1 || $verifikasiUrl === '') {
    return;
}
?>
<details class="mt-3 rounded-xl border border-tt-outline bg-tt-primary/30">
    <summary class="cursor-pointer px-3 py-2 text-xs font-semibold">
        Verifikasi cepat
    </summary>

    <form
        action="<?= h($verifikasiUrl) ?>"
        method="post"
        class="space-y-2 border-t border-tt-outline p-3">

        <?= csrf_field() ?>
        <input type="hidden" name="id_pengumuman" value="<?= $idLaporanCepat ?>">

        <select
            name="keputusan"
            required
            aria-label="Keputusan verifikasi"
            class="h-10 w-full rounded-lg border border-tt-outline bg-white px-2 text-xs">
            <option value="">Pilih keputusan</option>
            <option value="setujui">Setujui laporan</option>
            <option value="tolak">Tolak laporan</option>
        </select>

        <textarea
            name="catatan"
            rows="2"
            maxlength="2000"
            placeholder="Catatan (wajib jika ditolak)"
            class="w-full rounded-lg border border-tt-outline p-2 text-xs"></textarea>

        <button
            type="submit"
            class="w-full rounded-lg bg-tt-navy px-3 py-2 text-xs font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">
            Proses Verifikasi
        </button>

    </form>
</details>
