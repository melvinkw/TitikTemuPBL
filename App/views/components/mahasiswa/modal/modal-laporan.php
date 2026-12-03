<?php

/**
 * App/views/components/mahasiswa/modal/modal-laporan.php
 * Modal form "Laporan Kehilangan / Penemuan Barang".
 *
 * Cara pakai di halaman:
 *   $jenisLaporan = 'hilang';   // pilihan: hilang atau temuan
 *   $linkTutup    = base_url('mahasiswa/dashboard.php');   // tujuan tombol Batal
 *   require_once APP_ROOT . '/App/views/components/mahasiswa/modal/modal-laporan.php';
 *
 * Kalau jenisnya "temuan", ada tambahan kolom "Titik penyerahan barang temuan".
 * Tombol belum berfungsi (belum ada proses ke database).
 *
 * Dropdown: <select> bawaan browser disembunyikan panahnya (appearance-none),
 * lalu diganti ikon chevron dari Figma (icon-chevron-down.svg).
 */
$jenisLaporan = $jenisLaporan ?? 'hilang';
$linkTutup    = $linkTutup ?? '#';
?>
<!-- Latar gelap di belakang modal -->
<div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/40 p-4">

    <!-- Kotak modal -->
    <form
        action="<?= h(base_url('mahasiswa/laporan/simpan.php')) ?>"
        method="POST"
        enctype="multipart/form-data"
        class="my-8 w-full max-w-[806px] rounded-2xl bg-white p-[18px]">
        <?= csrf_field() ?>
        <!-- Judul -->
        <div class="p-4">
            <h2 class="font-display text-xl font-semibold">Laporan Kehilangan / Penemuan Barang</h2>
            <p class="mt-3 text-xs">Isi data barang selengkap mungkin. Laporan akan diperiksa petugas sebelum ditampilkan di daftar barang.</p>
        </div>

        <!-- Jenis laporan (dropdown) -->
        <label class="mt-4 block font-display text-base font-semibold">Jenis Laporan *</label>
        <div class="relative mt-2">
            <select
                name="jenis"
                id="jenis-laporan"
                required
                class="h-12 w-full appearance-none rounded-[10px] border border-tt-outline bg-white px-3 pr-12 text-sm">
                <option value="hilang" <?= $jenisLaporan === 'hilang' ? 'selected' : '' ?>>Barang Hilang</option>
                <option value="temuan" <?= $jenisLaporan === 'temuan' ? 'selected' : '' ?>>Barang Temuan</option>
            </select>
            <img src="<?= base_url('assets/images/icon-chevron-down.svg') ?>" alt="" class="pointer-events-none absolute right-3 top-3 h-6 w-6">
        </div>

        <!-- Kategori (dropdown) -->
        <!-- Kategori -->
        <label class="mt-4 block font-display text-base font-semibold">
            Kategori barang*
        </label>

        <div class="relative mt-2">
            <select
                name="id_kategori"
                required
                class="h-12 w-full appearance-none rounded-[10px] border border-tt-outline bg-white px-3 pr-12 text-sm">
                <option value="">Pilih Kategori</option>

                <?php foreach ($kategoriAktif as $kategori): ?>
                    <option value="<?= (int) $kategori['id_kategori'] ?>">
                        <?= h($kategori['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <img
                src="<?= h(base_url('assets/images/icon-chevron-down.svg')) ?>"
                alt=""
                class="pointer-events-none absolute right-3 top-3 h-6 w-6">
        </div>

        <!-- Nama barang & email -->
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="block font-display text-base font-semibold">Nama Barang*</label>
                <input
                    type="text"
                    name="judul"
                    maxlength="150"
                    required
                    placeholder="Contoh: Earbuds, Tumbler, Charger Laptop"
                    class="mt-2 h-12 w-full rounded-[10px] border border-tt-outline px-3 text-sm placeholder:text-tt-outline">
            </div>
            <div>
                <label class="block font-display text-base font-semibold">Email*</label>
                <input
                    type="email"
                    name="email_kontak"
                    maxlength="254"
                    required
                    class="mt-2 h-12 w-full rounded-[10px] border border-tt-outline px-3 text-sm placeholder:text-tt-outline">
            </div>
        </div>

        <!-- Deskripsi -->
        <label class="mt-4 block font-display text-base font-semibold">Deskripsi dan ciri khusus*</label>
        <textarea
            name="deskripsi"
            rows="3"
            required
            placeholder="Tuliskan detail/ciri-ciri umum barang"
            class="mt-2 h-[89px] w-full rounded-[10px] border border-tt-outline p-3 text-sm placeholder:text-tt-outline"></textarea>

        <!-- Tanggal (dengan ikon kalender) & lokasi (dropdown) -->
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="block font-display text-base font-semibold">Tanggal dan waktu kejadian*</label>
                <div class="relative mt-2">
                    <!-- Ikon kalender bawaan browser dibuat transparan, posisinya tetap di kanan
                         sehingga saat ikon Figma di atasnya diklik, pemilih tanggal tetap terbuka -->
                    <input
                        type="datetime-local"
                        name="tanggal_waktu_kejadian"
                        id="tanggal-kejadian"
                        required
                        class="h-12 w-full rounded-[10px] border border-tt-outline bg-white px-3 text-sm">
                    <img src="<?= base_url('assets/images/icon-kalender.svg') ?>" alt="" class="pointer-events-none absolute right-3 top-3.5 h-[21px] w-[22px]">
                </div>
            </div>
            <div>
                <label class="block font-display text-base font-semibold">
                    Lokasi Kejadian*
                </label>

                <div class="relative mt-2">
                    <select
                        name="id_lokasi"
                        required
                        class="h-12 w-full appearance-none rounded-[10px] border border-tt-outline bg-white px-3 pr-12 text-sm">
                        <option value="">Pilih Lokasi</option>

                        <?php foreach ($lokasiAktif as $lokasi): ?>
                            <option value="<?= (int) $lokasi['id_lokasi'] ?>">
                                <?= h($lokasi['nama_lokasi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <img
                        src="<?= h(base_url('assets/images/icon-chevron-down.svg')) ?>"
                        alt=""
                        class="pointer-events-none absolute right-3 top-3 h-6 w-6">
                </div>
            </div> <!-- Penutup kolom lokasi -->
        </div> <!-- Penutup grid tanggal dan lokasi -->

        <!-- Upload dan pos penyerahan -->

        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2" id="upload-fields">

            <!-- Foto -->
            <div id="foto-field" class="md:col-span-2">
                <label class="block font-display text-base font-semibold" id="label-foto">
                    Foto barang (opsional)
                </label>

                <input
                    type="file"
                    name="foto[]"
                    id="foto"
                    multiple
                    accept=".jpg,.jpeg,.png,.webp"
                    class="mt-2 w-full rounded-[10px] border border-tt-outline p-3 text-sm">

                <p class="mt-2 text-xs" id="foto-hint">
                    Maksimal 3 foto, format JPG, PNG, atau WebP, maksimal 5 MB per file.
                </p>

                <p class="mt-1 hidden text-xs text-red-600" id="foto-error" role="alert"></p>
            </div>

            <!-- Pos penyerahan -->
            <div id="pos-field" class="hidden">
                <label class="block font-display text-base font-semibold">
                    Titik penyerahan barang temuan*
                </label>

                <select
                    name="id_pos"
                    id="id-pos"
                    class="mt-2 h-12 w-full rounded-[10px] border border-tt-outline px-3 text-sm"
                    disabled>
                    <option value="">Pilih Pos Penyerahan</option>

                    <?php foreach ($posAktif as $pos): ?>
                        <option value="<?= (int) $pos['id_pos'] ?>">
                            <?= h($pos['nama_pos']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>
        <!-- Tombol -->
        <div class="mt-4 flex gap-2.5 p-2.5">
            <button
                type="submit"
                id="tombol-kirim"
                class="h-[43px] rounded-[10px] bg-tt-navy px-[11px] text-sm font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">
                Kirim Laporan
            </button>

            <a
                href="<?= h($linkTutup) ?>"
                class="flex h-[43px] items-center rounded-[10px] border border-tt-navy px-[11px] text-sm font-semibold hover:bg-tt-primary">
                Batal
            </a>
        </div> <!-- Penutup area tombol -->

    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const jenisSelect = document.getElementById('jenis-laporan');
        const posField = document.getElementById('pos-field');
        const posSelect = document.getElementById('id-pos');
        const fotoField = document.getElementById('foto-field');
        const fotoInput = document.getElementById('foto');
        const fotoLabel = document.getElementById('label-foto');
        const fotoError = document.getElementById('foto-error');
        const tanggalInput = document.getElementById('tanggal-kejadian');
        const form = jenisSelect ? jenisSelect.form : null;
        const tombolKirim = document.getElementById('tombol-kirim');
        const MAX_FOTO = 3;

        if (
            !jenisSelect ||
            !posField ||
            !posSelect ||
            !fotoField ||
            !fotoInput ||
            !fotoLabel ||
            !form
        ) {
            return;
        }

        // Batasi tanggal kejadian maksimal waktu sekarang (waktu lokal).
        function setTanggalMaksimal() {
            if (!tanggalInput) {
                return;
            }

            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');

            tanggalInput.max =
                now.getFullYear() +
                '-' + pad(now.getMonth() + 1) +
                '-' + pad(now.getDate()) +
                'T' + pad(now.getHours()) +
                ':' + pad(now.getMinutes());
        }

        // Cegah lebih dari 3 foto dipilih sebelum form dikirim.
        function periksaJumlahFoto() {
            let bermasalah = false;

            if (fotoError) {
                fotoError.classList.add('hidden');
                fotoError.textContent = '';
            }

            if (fotoInput.files && fotoInput.files.length > MAX_FOTO) {
                fotoInput.value = '';
                bermasalah = true;

                if (fotoError) {
                    fotoError.textContent =
                        'Maksimal 3 foto. Pilih ulang file yang ingin diunggah.';
                    fotoError.classList.remove('hidden');
                }
            }

            return !bermasalah;
        }

        if (fotoInput) {
            fotoInput.addEventListener('change', periksaJumlahFoto);
        }

        // Cegah pengiriman ganda: tombol dikunci sekali form dikirim.
        form.addEventListener('submit', function(event) {
            if (!periksaJumlahFoto()) {
                event.preventDefault();
                return;
            }

            if (tombolKirim) {
                tombolKirim.disabled = true;
                tombolKirim.classList.add('opacity-60', 'cursor-not-allowed');
                tombolKirim.textContent = 'Mengirim…';
            }
        });

        setTanggalMaksimal();

        function updateForm(updateUrl = false) {
            const isTemuan = jenisSelect.value === 'temuan';

            posField.classList.toggle('hidden', !isTemuan);
            posSelect.disabled = !isTemuan;
            posSelect.required = isTemuan;

            fotoInput.required = isTemuan;
            fotoField.classList.toggle('md:col-span-2', !isTemuan);

            fotoLabel.textContent = isTemuan ?
                'Foto barang (maksimal 3)*' :
                'Foto barang (opsional)';

            // Sinkronisasi URL dengan jenis laporan.
            if (updateUrl) {
                const url = new URL(window.location.href);

                url.searchParams.set(
                    'modal',
                    isTemuan ? 'temuan' : 'hilang'
                );

                window.history.replaceState({}, '', url.toString());
            }
        }

        jenisSelect.addEventListener('change', function() {
            updateForm(true);
        });

        updateForm(false);
        // Jalankan ketika dropdown berubah.
        jenisSelect.addEventListener('change', updateForm);

        // Jalankan juga ketika modal pertama kali dibuka.
        updateForm();
    });
</script>