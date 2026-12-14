/**
 * Public/assets/js/pemilih-foto.js
 * Pemilih foto dengan pratinjau + kompres otomatis, dipakai di:
 * - form laporan (App/views/components/mahasiswa/modal/modal-laporan.php), maks. 3 foto
 * - form klaim (Public/mahasiswa/klaim/detail.php), maks. 1 foto
 *
 * Cara pakai: beri input file atribut berikut.
 *   data-pemilih-foto
 *   data-maks-file="3"        jumlah foto maksimal
 *   data-maks-mb="5"          ukuran file asli maksimal (sebelum dikompres)
 *   data-error="id-elemen"    elemen <p> untuk pesan kesalahan
 *
 * Foto dikecilkan di browser pengguna sebelum dikirim: sisi terpanjang 1600px,
 * JPEG kualitas 80%. Foto yang sudah kecil (≤1600px dan <500 KB) dikirim apa adanya.
 * Backend tetap memeriksa format dan batas 5 MB seperti biasa.
 *
 * Setiap kali daftar foto berubah, input mengirim event 'pemilih-foto:berubah'.
 */
(function () {
    const SISI_MAKS = 1600;
    const KUALITAS_JPEG = 0.8;
    const BATAS_TANPA_KOMPRES = 500 * 1024;
    const EKSTENSI = ['jpg', 'jpeg', 'png', 'webp'];

    // Nama class ditulis lengkap supaya ikut terbaca Tailwind saat build.
    const KELAS_KOTAK = 'mt-2 flex flex-wrap items-center gap-3 rounded-2xl border border-tt-outline bg-slate-50 p-3';
    const KELAS_PILIH = 'flex h-24 w-36 flex-col items-center justify-center gap-1 rounded-xl border border-tt-outline bg-[#E8EDFC] text-sm font-semibold text-tt-navy transition hover:bg-tt-primary disabled:cursor-not-allowed disabled:opacity-50 sm:w-40';
    const KELAS_THUMB = 'relative h-24 w-36 overflow-hidden rounded-xl border border-tt-outline bg-white sm:w-40';
    const KELAS_TAMBAH = 'flex h-24 w-24 items-center justify-center rounded-xl border-2 border-dashed border-slate-400 text-slate-600 transition hover:border-tt-navy hover:text-tt-navy';

    const IKON_UPLOAD = '<svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 18a4.5 4.5 0 0 1-.6-8.96A6 6 0 0 1 18 8a4 4 0 0 1 1 7.87"/><path d="m12 12-3 3m3-3 3 3m-3-3v9"/></svg>';
    const IKON_TAMBAH = '<svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>';

    function ekstensiFile(nama) {
        return String(nama).split('.').pop().toLowerCase();
    }

    function bacaGambar(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const gambar = new Image();

            gambar.onload = () => {
                URL.revokeObjectURL(url);
                resolve(gambar);
            };
            gambar.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('Gambar tidak bisa dibaca'));
            };
            gambar.src = url;
        });
    }

    // Mengecilkan satu foto. Kalau gagal (format aneh, browser lama), file asli dipakai.
    async function kompresFoto(file) {
        try {
            const gambar = await bacaGambar(file);
            const lebar = gambar.naturalWidth;
            const tinggi = gambar.naturalHeight;
            const sisiTerpanjang = Math.max(lebar, tinggi);

            if (sisiTerpanjang <= SISI_MAKS && file.size < BATAS_TANPA_KOMPRES) {
                return file;
            }

            const skala = Math.min(1, SISI_MAKS / sisiTerpanjang);
            const kanvas = document.createElement('canvas');
            kanvas.width = Math.round(lebar * skala);
            kanvas.height = Math.round(tinggi * skala);

            const konteks = kanvas.getContext('2d');
            // Latar putih untuk PNG/WebP transparan, karena JPEG tidak punya transparansi.
            konteks.fillStyle = '#ffffff';
            konteks.fillRect(0, 0, kanvas.width, kanvas.height);
            konteks.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);

            const blob = await new Promise((resolve) => kanvas.toBlob(resolve, 'image/jpeg', KUALITAS_JPEG));

            if (!blob || blob.size >= file.size) {
                return file;
            }

            const namaBaru = file.name.replace(/\.[^.]+$/, '') + '.jpg';
            return new File([blob], namaBaru, { type: 'image/jpeg', lastModified: Date.now() });
        } catch (error) {
            return file;
        }
    }

    function pasang(input) {
        const maksFile = Math.max(1, parseInt(input.dataset.maksFile || '1', 10));
        const maksByte = Number(input.dataset.maksMb || '5') * 1024 * 1024;
        const elemenError = input.dataset.error ? document.getElementById(input.dataset.error) : null;
        const fotoTerpilih = []; // { file, url }
        let sedangProses = 0;

        // Input asli disembunyikan, tapi tetap ada di form supaya ikut terkirim & bisa divalidasi.
        // Class lama (w-full, p-3, dll.) dibuang karena bisa mengalahkan sr-only dan membuat halaman melebar.
        input.className = 'sr-only';
        input.tabIndex = -1;

        const kotak = document.createElement('div');
        kotak.className = KELAS_KOTAK;
        input.insertAdjacentElement('afterend', kotak);

        const tombolPilih = document.createElement('button');
        tombolPilih.type = 'button';
        tombolPilih.className = KELAS_PILIH;
        tombolPilih.innerHTML = IKON_UPLOAD + '<span>Choose File</span>';

        const daftarThumb = document.createElement('div');
        daftarThumb.className = 'contents';

        const tombolTambah = document.createElement('button');
        tombolTambah.type = 'button';
        tombolTambah.className = KELAS_TAMBAH;
        tombolTambah.innerHTML = IKON_TAMBAH;
        tombolTambah.setAttribute('aria-label', 'Tambah foto');

        kotak.append(tombolPilih, daftarThumb, tombolTambah);

        tombolPilih.addEventListener('click', () => input.click());
        tombolTambah.addEventListener('click', () => input.click());

        function tampilkanError(pesan) {
            if (!elemenError) {
                return;
            }
            elemenError.textContent = pesan;
            elemenError.classList.toggle('hidden', pesan === '');
        }

        // Salin daftar foto ke input asli, lalu gambar ulang kotak pratinjau.
        function perbarui() {
            const transfer = new DataTransfer();
            fotoTerpilih.forEach((foto) => transfer.items.add(foto.file));
            input.files = transfer.files;

            daftarThumb.innerHTML = '';

            fotoTerpilih.forEach((foto, indeks) => {
                const thumb = document.createElement('div');
                thumb.className = KELAS_THUMB;

                const gambar = document.createElement('img');
                gambar.src = foto.url;
                gambar.alt = foto.file.name;
                gambar.className = 'h-full w-full object-cover';

                const nama = document.createElement('span');
                nama.className = 'absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-2 pb-1.5 pt-4 text-xs font-semibold text-white';
                nama.textContent = foto.file.name;

                const hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-white/85 text-lg font-bold leading-none text-red-700 hover:bg-white';
                hapus.setAttribute('aria-label', 'Hapus ' + foto.file.name);
                hapus.textContent = '×';
                hapus.addEventListener('click', () => {
                    URL.revokeObjectURL(foto.url);
                    fotoTerpilih.splice(indeks, 1);
                    tampilkanError('');
                    perbarui();
                });

                thumb.append(gambar, nama, hapus);
                daftarThumb.append(thumb);
            });

            for (let i = 0; i < sedangProses; i++) {
                const proses = document.createElement('div');
                proses.className = KELAS_THUMB + ' flex items-center justify-center text-xs text-slate-500';
                proses.textContent = 'Memproses…';
                daftarThumb.append(proses);
            }

            const jumlah = fotoTerpilih.length + sedangProses;
            tombolPilih.disabled = jumlah >= maksFile;
            tombolTambah.classList.toggle('hidden', jumlah === 0 || jumlah >= maksFile);

            input.dispatchEvent(new Event('pemilih-foto:berubah'));
        }

        input.addEventListener('change', async () => {
            const fileBaru = Array.from(input.files || []);
            const pesan = [];
            const diterima = [];

            for (const file of fileBaru) {
                if (fotoTerpilih.length + sedangProses + diterima.length >= maksFile) {
                    pesan.push('Maksimal ' + maksFile + ' foto.');
                    break;
                }
                if (!EKSTENSI.includes(ekstensiFile(file.name))) {
                    pesan.push('"' + file.name + '" bukan JPG, PNG, atau WebP.');
                    continue;
                }
                if (file.size > maksByte) {
                    pesan.push('"' + file.name + '" lebih dari ' + input.dataset.maksMb + ' MB. Pilih file lain.');
                    continue;
                }
                diterima.push(file);
            }

            sedangProses += diterima.length;
            perbarui();
            tampilkanError(pesan.join(' '));

            for (const file of diterima) {
                const hasil = await kompresFoto(file);
                sedangProses -= 1;
                fotoTerpilih.push({ file: hasil, url: URL.createObjectURL(hasil) });
                perbarui();
                tampilkanError(pesan.join(' '));
            }
        });

        // Form tidak boleh terkirim selama foto masih dikompres.
        // Dipasang di fase capture supaya jalan sebelum handler submit lain di form.
        if (input.form) {
            input.form.addEventListener('submit', (event) => {
                if (sedangProses > 0) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    tampilkanError('Tunggu sebentar, foto masih diproses.');
                }
            }, true);
        }

        perbarui();
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Browser lama tanpa DataTransfer memakai input file biasa.
        if (typeof DataTransfer === 'undefined') {
            return;
        }

        try {
            new DataTransfer();
        } catch (error) {
            return;
        }

        document.querySelectorAll('input[type="file"][data-pemilih-foto]').forEach(pasang);
    });
})();
