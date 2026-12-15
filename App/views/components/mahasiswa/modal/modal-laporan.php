<?php

/**
 * App/views/components/mahasiswa/modal/modal-laporan.php
 * Modal form "Laporan Kehilangan / Penemuan Barang".
 *
 * Cara pakai di halaman:
 *   $jenisLaporan = 'hilang';   // pilihan: hilang atau temuan
 *   $linkTutup    = base_url('mahasiswa/dashboard.php');   // tujuan tombol Batal
 *   $formAction   = base_url('mahasiswa/laporan/simpan.php'); // opsional
 *   $judulModal   = '...';      // opsional, judul & teks info
 *   $teksInfo     = '...';
 *   require_once APP_ROOT . '/App/views/components/mahasiswa/modal/modal-laporan.php';
 *
 * Kalau jenisnya "temuan", ada tambahan kolom "Titik penyerahan barang temuan".
 *
 * Dropdown: <select> bawaan browser disembunyikan panahnya (appearance-none),
 * lalu diganti ikon chevron dari Figma (icon-chevron-down.svg).
 */
$jenisLaporan = $jenisLaporan ?? 'hilang';
$linkTutup    = $linkTutup ?? '#';

// Halaman boleh menimpa tujuan form dan teksnya. Dipakai halaman petugas:
// laporan buatan petugas juga masuk antrean verifikasi (diperiksa petugas lain).
$formAction   = $formAction ?? base_url('mahasiswa/laporan/simpan.php');
$judulModal   = $judulModal ?? 'Laporan Kehilangan / Penemuan Barang';
$teksInfo     = $teksInfo ?? 'Isi data barang selengkap mungkin. Laporan akan diperiksa petugas sebelum ditampilkan di daftar barang.';

// Kalau laporan sebelumnya ditolak server (lihat Public/mahasiswa/laporan/simpan.php),
// isian lama dan pesan errornya disimpan di session supaya modal terbuka lagi
// dengan isian yang sama, tanpa membuka halaman error polos.
$formLaporan = $_SESSION['form_laporan'] ?? null;
unset($_SESSION['form_laporan']);

$errorLaporan = is_array($formLaporan) ? (string) ($formLaporan['error'] ?? '') : '';
$isianLama    = is_array($formLaporan['old'] ?? null) ? $formLaporan['old'] : [];
$lama = static fn (string $kunci): string => is_string($isianLama[$kunci] ?? null) ? $isianLama[$kunci] : '';

if (in_array($lama('jenis'), ['hilang', 'temuan'], true)) {
    $jenisLaporan = $lama('jenis');
}
?>
<!-- Latar gelap di belakang modal.
     Yang bisa di-scroll adalah lapisan ini (bukan halaman di belakangnya).
     Kotak modal dipusatkan lewat min-h-full + items-start/sm:items-center, BUKAN
     "items-center" langsung di lapisan scroll: cara lama itu membuat bagian atas modal
     terpotong dan tidak bisa di-scroll di HP saat modal lebih tinggi dari layar. -->
<div id="modal-laporan" class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-black/40"
     role="dialog" aria-modal="true" aria-labelledby="judul-modal-laporan">
    <div class="flex min-h-full items-start justify-center p-3 sm:items-center sm:p-6">

    <!-- Kotak modal -->
    <form
        id="form-laporan"
        action="<?= h($formAction) ?>"
        method="POST"
        enctype="multipart/form-data"
        class="w-full max-w-[806px] min-w-0 rounded-2xl bg-white p-4 sm:p-[18px]">
        <?= csrf_field() ?>
        <!-- Judul -->
        <div>
            <h2 id="judul-modal-laporan" class="font-display text-xl font-semibold"><?= h($judulModal) ?></h2>
            <p class="mt-3 text-xs"><?= h($teksInfo) ?></p>
        </div>

        <?php if ($errorLaporan !== ''): ?>
            <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <?= h($errorLaporan) ?>
            </div>
        <?php endif; ?>

        <!-- Jenis laporan (dropdown) -->
        <label class="mt-4 block font-display text-base font-semibold">Jenis laporan*</label>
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

        <div class="mt-2">
            <!-- Select ini diubah jadi combobox (bisa diketik) oleh
                 Public/assets/js/searchable-select.js. Tanpa JS tetap select biasa. -->
            <div class="relative">
                <select
                    name="id_kategori"
                    id="kategori"
                    required
                    class="h-12 w-full appearance-none rounded-[10px] border border-tt-outline bg-white px-3 pr-12 text-sm">
                    <option value="">Pilih Kategori</option>

                    <?php foreach ($kategoriAktif as $kategori): ?>
                        <option value="<?= (int) $kategori['id_kategori'] ?>" <?= $lama('id_kategori') === (string) $kategori['id_kategori'] ? 'selected' : '' ?>>
                            <?= h($kategori['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <img
                    src="<?= h(base_url('assets/images/icon-chevron-down.svg')) ?>"
                    alt=""
                    class="pointer-events-none absolute right-3 top-3 h-6 w-6">
            </div>
        </div>

        <!-- Nama barang & email -->
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="min-w-0">
                <label class="block font-display text-base font-semibold">Nama barang*</label>
                <input
                    type="text"
                    name="judul"
                    value="<?= h($lama('judul')) ?>"
                    maxlength="150"
                    required
                    placeholder="Contoh: Earbuds, Tumbler, Charger Laptop"
                    class="mt-2 h-12 w-full rounded-[10px] border border-tt-outline px-3 text-sm placeholder:text-tt-outline">
            </div>
            <div class="min-w-0">
                <label class="block font-display text-base font-semibold">Email*</label>
                <input
                    type="email"
                    name="email_kontak"
                    value="<?= h($lama('email_kontak')) ?>"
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
            class="mt-2 h-[89px] w-full rounded-[10px] border border-tt-outline p-3 text-sm placeholder:text-tt-outline"><?= h($lama('deskripsi')) ?></textarea>

        <!-- Tanggal (dengan ikon kalender) & lokasi (dropdown) -->
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="min-w-0">
                <label for="tanggal-kejadian" class="block font-display text-base font-semibold">Tanggal dan waktu kejadian*</label>
                <div class="relative mt-2">
                    <!-- Ikon kalender bawaan browser dibuat transparan dan diganti ikon Figma.
                         Klik di mana pun pada kolom ini membuka pemilih tanggal lewat showPicker()
                         (lihat script di bawah), karena ikon bawaan yang transparan tidak sejajar
                         dengan ikon Figma sehingga sulit diklik. -->
                    <input
                        type="datetime-local"
                        id="tanggal-kejadian"
                        name="tanggal_waktu_kejadian"
                        value="<?= h($lama('tanggal_waktu_kejadian')) ?>"
                        required
                        class="block h-12 w-full min-w-0 appearance-none [&::-webkit-date-and-time-value]:text-left rounded-[10px] border border-tt-outline bg-white px-3 pr-11 text-sm [&::-webkit-calendar-picker-indicator]:opacity-0">
                    <img src="<?= base_url('assets/images/icon-kalender.svg') ?>" alt="" data-picker-icon class="absolute right-3 top-1/2 h-[21px] w-[22px] -translate-y-1/2">
                </div>
            </div>
            <div class="min-w-0">
                <label class="block font-display text-base font-semibold">
                    Lokasi kejadian*
                </label>

                <div class="mt-2">
                    <div class="relative">
                        <select
                            name="id_lokasi"
                            id="lokasi"
                            required
                            class="h-12 w-full appearance-none rounded-[10px] border border-tt-outline bg-white px-3 pr-12 text-sm">
                            <option value="">Pilih Lokasi</option>

                            <?php foreach ($lokasiAktif as $lokasi): ?>
                                <option value="<?= (int) $lokasi['id_lokasi'] ?>" <?= $lama('id_lokasi') === (string) $lokasi['id_lokasi'] ? 'selected' : '' ?>>
                                    <?= h($lokasi['nama_lokasi']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <img
                            src="<?= h(base_url('assets/images/icon-chevron-down.svg')) ?>"
                            alt=""
                            class="pointer-events-none absolute right-3 top-3 h-6 w-6">
                    </div>
                </div>
            </div> <!-- Penutup kolom lokasi -->
        </div> <!-- Penutup grid tanggal dan lokasi -->

        <!-- Upload dan pos penyerahan -->

        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2" id="upload-fields">

            <!-- Foto -->
            <div id="foto-field" class="min-w-0 md:col-span-2">
                <label class="block font-display text-base font-semibold" id="label-foto">
                    Foto barang (opsional)
                </label>

                <input
                    type="file"
                    name="foto[]"
                    id="foto"
                    multiple
                    accept=".jpg,.jpeg,.png,.webp"
                    data-pemilih-foto
                    data-maks-file="3"
                    data-maks-mb="5"
                    data-error="foto-error"
                    aria-describedby="foto-bantuan foto-error"
                    class="mt-2 block w-full min-w-0 rounded-[10px] border border-tt-outline p-3 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-tt-primary file:px-3 file:py-1.5 file:font-semibold file:text-tt-navy">

                <p id="foto-bantuan" class="mt-2 text-xs">
                    Maksimal 3 file. Format JPG, PNG, atau WebP, maks. 5 MB per file.
                </p>
                <p id="foto-error" class="mt-1 hidden text-xs font-semibold text-red-700" aria-live="polite"></p>
            </div>

            <!-- Pos penyerahan -->
            <div id="pos-field" class="hidden min-w-0">
                <label class="block font-display text-base font-semibold">
                    Titik penyerahan barang temuan*
                </label>

                <div class="relative mt-2">
                <select
                    name="id_pos"
                    id="id-pos"
                    class="h-12 w-full appearance-none rounded-[10px] border border-tt-outline bg-white px-3 pr-12 text-sm"
                    disabled>
                    <option value="">Pilih Pos Penyerahan</option>

                    <?php foreach ($posAktif as $pos): ?>
                        <?php
                        $labelPos = (string) $pos['nama_pos']
                            . ' — ' . (string) $pos['nama_lokasi']
                            . (!empty($pos['detail_lokasi']) ? ' (' . $pos['detail_lokasi'] . ')' : '');
                        ?>
                        <option
                            value="<?= (int) $pos['id_pos'] ?>"
                            data-detail="<?= h((string) ($pos['detail_lokasi'] ?? '')) ?>"
                            data-lokasi="<?= h((string) $pos['nama_lokasi']) ?>"
                            <?= $lama('id_pos') === (string) $pos['id_pos'] ? 'selected' : '' ?>>
                            <?= h($labelPos) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                    <img src="<?= h(base_url('assets/images/icon-chevron-down.svg')) ?>" alt="" class="pointer-events-none absolute top-3 right-3 h-6 w-6">
                </div>
                <p id="pos-detail" class="mt-2 text-xs text-tt-navy/70">
                    Pilih pos penyerahan yang paling spesifik agar pemilik barang tahu tempat pengambilan.
                </p>
            </div>

        </div>
        <!-- Tombol -->
        <div class="mt-6 flex flex-wrap gap-2.5">
            <button
                type="submit"
                id="tombol-kirim-laporan"
                class="h-[43px] rounded-[10px] disabled:cursor-not-allowed disabled:opacity-60 bg-tt-navy px-[11px] text-sm font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">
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
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('form-laporan');
        const jenisSelect = document.getElementById('jenis-laporan');
        const posField = document.getElementById('pos-field');
        const posSelect = document.getElementById('id-pos');
        const posDetail = document.getElementById('pos-detail');
        const fotoField = document.getElementById('foto-field');
        const fotoInput = document.getElementById('foto');
        const fotoLabel = document.getElementById('label-foto');
        const fotoError = document.getElementById('foto-error');
        const tanggalInput = document.getElementById('tanggal-kejadian');
        const tombolKirim = document.getElementById('tombol-kirim-laporan');

        if (!form || !jenisSelect || !posField || !posSelect || !fotoField || !fotoInput || !fotoLabel) {
            return;
        }

        // Halaman di belakang modal tidak ikut ter-scroll.
        document.documentElement.classList.add('overflow-hidden');

        // Batas yang sama dengan server (App/actions/pengumuman_actions.php).
        const MAKS_FILE = 3;
        const MAKS_UKURAN = 5 * 1024 * 1024;
        const EKSTENSI = ['jpg', 'jpeg', 'png', 'webp'];

        function updateForm(updateUrl) {
            const isTemuan = jenisSelect.value === 'temuan';

            posField.classList.toggle('hidden', !isTemuan);
            posSelect.disabled = !isTemuan;
            posSelect.required = isTemuan;

            fotoInput.required = isTemuan;
            fotoField.classList.toggle('md:col-span-2', !isTemuan);

            fotoLabel.textContent = isTemuan ? 'Foto barang*' : 'Foto barang (opsional)';

            // Sinkronisasi URL dengan jenis laporan.
            if (updateUrl === true) {
                const url = new URL(window.location.href);
                url.searchParams.set('modal', isTemuan ? 'temuan' : 'hilang');
                window.history.replaceState({}, '', url.toString());
            }
        }

        // Cek foto di browser supaya kesalahan langsung terlihat sebelum dikirim.
        function cekFoto() {
            const files = Array.from(fotoInput.files || []);
            let pesan = '';

            if (files.length > MAKS_FILE) {
                pesan = 'Kamu memilih ' + files.length + ' file. Pilih maksimal ' + MAKS_FILE + ' file.';
            } else {
                for (const file of files) {
                    const ekstensi = file.name.split('.').pop().toLowerCase();

                    if (!EKSTENSI.includes(ekstensi)) {
                        pesan = '"' + file.name + '" bukan JPG, PNG, atau WebP.';
                        break;
                    }

                    if (file.size > MAKS_UKURAN) {
                        pesan = '"' + file.name + '" lebih dari 5 MB. Kecilkan ukurannya atau pilih file lain.';
                        break;
                    }
                }
            }

            fotoInput.setCustomValidity(pesan);

            if (fotoError) {
                fotoError.textContent = pesan;
                fotoError.classList.toggle('hidden', pesan === '');
            }

            fotoInput.classList.toggle('border-red-500', pesan !== '');
        }

        // Tanggal kejadian tidak boleh melewati waktu sekarang (zona waktu perangkat).
        function setBatasTanggal() {
            if (!tanggalInput) {
                return;
            }

            const sekarang = new Date();
            sekarang.setMinutes(sekarang.getMinutes() - sekarang.getTimezoneOffset());
            tanggalInput.max = sekarang.toISOString().slice(0, 16);
        }

        function cekTanggal() {
            if (!tanggalInput) {
                return;
            }

            setBatasTanggal();
            tanggalInput.setCustomValidity(
                tanggalInput.value !== '' && tanggalInput.value > tanggalInput.max
                    ? 'Tanggal kejadian tidak boleh melewati waktu sekarang.'
                    : ''
            );
        }

        jenisSelect.addEventListener('change', function() {
            updateForm(true);
        });

        function updatePosDetail() {
            if (!posDetail) {
                return;
            }

            const opsi = posSelect.options[posSelect.selectedIndex];
            const detail = opsi ? (opsi.getAttribute('data-detail') || '').trim() : '';

            posDetail.textContent = detail !== ''
                ? 'Titik penyerahan: ' + detail + '. Pastikan kamu membawa barang ke titik tersebut.'
                : 'Pilih pos penyerahan yang paling spesifik agar pemilik barang tahu tempat pengambilan.';
        }

        posSelect.addEventListener('change', updatePosDetail);
        updatePosDetail();
        // Pemilih foto (pemilih-foto.js) mengirim event ini setelah foto ditambah, dihapus, atau dikompres.
        fotoInput.addEventListener('pemilih-foto:berubah', cekFoto);

        if (tanggalInput) {
            tanggalInput.addEventListener('focus', setBatasTanggal);
            tanggalInput.addEventListener('change', cekTanggal);

            // Klik di bagian mana pun (teks, area kosong, atau ikon kalender) langsung
            // membuka pemilih tanggal & waktu. Browser lama tanpa showPicker() tetap
            // memakai cara bawaannya.
            tanggalInput.addEventListener('click', function() {
                if (typeof tanggalInput.showPicker !== 'function') {
                    return;
                }

                try {
                    setBatasTanggal();
                    tanggalInput.showPicker();
                } catch (error) {
                    // Pemilih sudah terbuka atau browser menolak; biarkan perilaku bawaan.
                }
            });
        }

        // Cegah laporan terkirim dobel karena tombol ditekan berkali-kali.
        form.addEventListener('submit', function(event) {
            cekFoto();
            cekTanggal();

            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
                return;
            }

            if (tombolKirim) {
                tombolKirim.disabled = true;
                tombolKirim.textContent = 'Mengirim…';
            }
        });

        // Kalau pengguna kembali ke halaman ini lewat tombol Back, tombol aktif lagi.
        window.addEventListener('pageshow', function() {
            if (tombolKirim) {
                tombolKirim.disabled = false;
                tombolKirim.textContent = 'Kirim Laporan';
            }
        });

        setBatasTanggal();
        updateForm(false);
    });
</script>
