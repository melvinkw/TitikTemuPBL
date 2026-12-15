/**
 * Public/assets/js/searchable-select.js
 * Mengubah SEMUA <select> menjadi combobox: kotak pilihannya sendiri bisa
 * diketik, lalu daftar opsi di bawahnya tersaring sesuai teks.
 *
 * Select asli tetap jadi pemegang nilai dan tetap ikut terkirim lewat form;
 * ia hanya disembunyikan saat JS aktif. Tanpa JS, select biasa tetap berfungsi
 * (termasuk validasi required).
 *
 * Opt-out: beri atribut data-searchable="off" pada <select> yang harus tetap
 * jadi dropdown bawaan browser.
 *
 * Contoh:
 *   <div class="relative">
 *     <select name="id_kategori" id="kategori" required>
 *       <option value="">Pilih Kategori</option>
 *       ...
 *     </select>
 *     <img src="…icon-chevron-down.svg" class="pointer-events-none absolute right-3 top-3 h-6 w-6">
 *   </div>
 *
 * Perilaku:
 *   - mengetik menyaring opsi (substring, tidak peduli besar-kecil huruf)
 *   - klik atau Enter memilih; Esc menutup dan mengembalikan teks pilihan
 *   - mengetik setelah memilih mengosongkan nilai, supaya teks baru tidak
 *     diam-diam mengirim nilai lama
 *   - menekan Enter saat teks sama persis dengan satu opsi langsung memilihnya
 *   - opsi "Semua ..." (value kosong) tetap bisa dipilih; hanya opsi pertama
 *     yang kosong dan berlabel "Pilih ..." (atau kosong/disabled) yang
 *     diperlakukan sebagai placeholder
 *   - required/disabled milik select ikut tersalin ke kotak teks, termasuk
 *     saat diubah dari skrip halaman (mis. pos penyerahan hanya untuk temuan)
 */
(function () {
    'use strict';

    var PENANDA_SIAP = 'comboSiap';

    function normalkan(teks) {
        return (teks || '').toLocaleLowerCase('id-ID').trim();
    }

    /** "Pilih Lokasi" -> "Ketik untuk mencari lokasi" */
    function teksPlaceholder(label) {
        var bersih = (label || '').trim();

        if (bersih === '') {
            return 'Ketik untuk mencari';
        }

        if (normalkan(bersih).indexOf('pilih ') === 0) {
            return 'Ketik untuk mencari ' + bersih.slice(6).toLocaleLowerCase('id-ID');
        }

        return bersih;
    }

    function pasang(select) {
        if (select.dataset[PENANDA_SIAP] === '1' || select.multiple) {
            return;
        }

        var induk = select.parentElement;

        if (!induk) {
            return;
        }

        select.dataset[PENANDA_SIAP] = '1';

        if (window.getComputedStyle(induk).position === 'static') {
            induk.style.position = 'relative';
        }

        var semuaOpsi = Array.prototype.slice.call(select.options);
        var opsiPlaceholder = null;
        var opsiPilih = [];

        // Opsi pertama yang kosong hanya dianggap placeholder kalau memang
        // berperan begitu. "Semua jenis" juga bernilai kosong tetapi harus
        // tetap bisa dipilih, jadi tidak boleh dibuang.
        semuaOpsi.forEach(function (opsi, indeks) {
            var teks = opsi.textContent.trim();

            if (
                indeks === 0
                && opsi.value === ''
                && (opsi.disabled || teks === '' || /^pilih\b/i.test(teks))
            ) {
                opsiPlaceholder = opsi;
                return;
            }

            opsiPilih.push({ opsi: opsi, indeks: indeks });
        });

        var labelPlaceholder = opsiPlaceholder ? opsiPlaceholder.textContent.trim() : '';
        var namaField = labelPlaceholder.replace(/^Pilih\s+/i, '').trim().toLocaleLowerCase('id-ID');

        if (namaField === '') {
            namaField = 'opsi';
        }

        var idDaftar = 'combo-daftar-' + (select.id || Math.random().toString(36).slice(2));

        // Kotak teks yang menggantikan tampilan select.
        var kotak = document.createElement('input');
        kotak.type = 'text';
        // Kelas select disalin supaya ukuran, margin, dan border tiap field
        // sama persis dengan dropdown aslinya (tt-input, h-12, mt-2, pr-12, …).
        kotak.className = (select.className + ' tt-combo-input').trim();
        kotak.autocomplete = 'off';
        kotak.spellcheck = false;
        kotak.placeholder = teksPlaceholder(labelPlaceholder);
        kotak.setAttribute('role', 'combobox');
        kotak.setAttribute('aria-expanded', 'false');
        kotak.setAttribute('aria-autocomplete', 'list');
        kotak.setAttribute('aria-controls', idDaftar);
        kotak.setAttribute('aria-label', kotak.placeholder);
        kotak.dataset.untuk = select.id || select.name || '';

        if (select.required) {
            // Validasi pindah ke kotak teks; select tersembunyi tidak divalidasi
            // (select display:none yang required membuat browser menolak submit
            // dengan "not focusable").
            kotak.required = true;
        }

        // Atribut required pada select dilepas supaya browser tidak memvalidasi
        // kontrol yang tersembunyi.
        select.removeAttribute('required');

        // Properti required pada select dijadikan proksi ke kotak teks, supaya
        // skrip halaman yang mengubah select.required ikut berlaku.
        try {
            Object.defineProperty(select, 'required', {
                configurable: true,
                get: function () {
                    return kotak.required;
                },
                set: function (nilai) {
                    kotak.required = Boolean(nilai);
                }
            });
        } catch (abaikan) {
            // Kalau browser menolak, required tetap tersalin sekali di awal.
        }

        kotak.disabled = select.disabled;

        // Daftar opsi.
        var daftar = document.createElement('div');
        daftar.className = 'tt-combo-list';
        daftar.id = idDaftar;
        daftar.setAttribute('role', 'listbox');
        daftar.hidden = true;

        var kosong = document.createElement('div');
        kosong.className = 'tt-combo-empty';
        kosong.textContent = 'Tidak ada yang cocok';
        kosong.hidden = true;
        daftar.appendChild(kosong);

        var item = [];

        opsiPilih.forEach(function (entri, urutan) {
            var teks = entri.opsi.textContent.trim();
            var baris = document.createElement('div');
            baris.className = 'tt-combo-option';
            baris.id = idDaftar + '-opsi-' + urutan;
            baris.setAttribute('role', 'option');
            baris.setAttribute('aria-selected', 'false');
            baris.dataset.opsi = String(entri.indeks);
            baris.dataset.nilai = entri.opsi.value;
            baris.dataset.teks = teks;
            baris.textContent = teks;
            daftar.appendChild(baris);
            item.push(baris);
        });

        // Select asli tetap ada (pemegang nilai + ikut form), hanya tidak tampil.
        // Sengaja inline, bukan kelas, supaya tidak bergantung pada CSS build.
        select.style.display = 'none';
        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;

        induk.insertBefore(kotak, select);
        induk.appendChild(daftar);

        // Ikon chevron di dalam pembungkus juga berfungsi membuka/menutup daftar.
        var ikonChevron = induk.querySelector('img');

        if (ikonChevron) {
            ikonChevron.style.pointerEvents = 'auto';
            ikonChevron.style.cursor = 'pointer';
            ikonChevron.style.transition = 'transform 150ms ease';
            ikonChevron.setAttribute('role', 'button');
            ikonChevron.setAttribute('tabindex', '0');
            ikonChevron.setAttribute('aria-label', 'Buka atau tutup pilihan');

            function alihkanDariIkon(event) {
                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                if (kotak.disabled) {
                    return;
                }

                if (daftar.hidden) {
                    kotak.focus();
                    buka();
                    tampilkanSemua();
                } else {
                    tutup();
                }
            }

            ikonChevron.addEventListener('mousedown', function (event) {
                event.preventDefault();
            });
            ikonChevron.addEventListener('click', alihkanDariIkon);
            ikonChevron.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    alihkanDariIkon(event);
                }
            });
        }

        var aktif = -1;

        function terpilih() {
            var indeks = select.selectedIndex;

            if (indeks < 0) {
                return null;
            }

            return item.filter(function (baris) {
                return Number(baris.dataset.opsi) === indeks;
            })[0] || null;
        }

        function cariPersis(kata) {
            return item.filter(function (baris) {
                return normalkan(baris.dataset.teks) === kata;
            })[0] || null;
        }

        function tandaiAktif(baris) {
            item.forEach(function (lain) {
                lain.classList.toggle('is-active', lain === baris);
            });

            if (baris) {
                kotak.setAttribute('aria-activedescendant', baris.id);
            } else {
                kotak.removeAttribute('aria-activedescendant');
            }
        }

        function buka() {
            daftar.hidden = false;
            kotak.setAttribute('aria-expanded', 'true');

            if (ikonChevron) {
                ikonChevron.style.transform = 'rotate(180deg)';
            }
        }

        function tutup() {
            daftar.hidden = true;
            kotak.setAttribute('aria-expanded', 'false');
            aktif = -1;
            tandaiAktif(null);

            if (ikonChevron) {
                ikonChevron.style.transform = '';
            }
        }

        function tandaiTerpilih() {
            item.forEach(function (baris) {
                baris.setAttribute(
                    'aria-selected',
                    Number(baris.dataset.opsi) === select.selectedIndex ? 'true' : 'false'
                );
            });
        }

        function tampilkanSemua() {
            item.forEach(function (baris) {
                baris.hidden = false;
            });
            kosong.hidden = true;
            aktif = -1;
            tandaiAktif(null);
            tandaiTerpilih();
        }

        function saring() {
            var kata = normalkan(kotak.value);
            var terlihat = [];

            item.forEach(function (baris) {
                var cocok = kata === '' || normalkan(baris.dataset.teks).indexOf(kata) !== -1;
                baris.hidden = !cocok;

                if (cocok) {
                    terlihat.push(baris);
                }
            });

            kosong.hidden = terlihat.length > 0;
            aktif = -1;
            tandaiAktif(null);

            return terlihat;
        }

        function pilih(baris) {
            select.selectedIndex = Number(baris.dataset.opsi);
            kotak.value = baris.dataset.teks;
            kotak.setCustomValidity('');
            tandaiTerpilih();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            tutup();
        }

        function kembalikanTeks() {
            var baris = terpilih();

            if (baris) {
                kotak.value = baris.dataset.teks;
                return;
            }

            // Tidak ada pilihan sah: kosongkan supaya required menolak kirim.
            kotak.value = '';
            select.selectedIndex = -1;
        }

        function opsiTerlihat() {
            return item.filter(function (baris) {
                return !baris.hidden;
            });
        }

        function geserArah(langkah) {
            var terlihat = opsiTerlihat();

            if (terlihat.length === 0) {
                return;
            }

            var posisi = terlihat.indexOf(item[aktif]);
            var berikut = posisi + langkah;

            if (berikut < 0) {
                berikut = terlihat.length - 1;
            }

            if (berikut >= terlihat.length) {
                berikut = 0;
            }

            aktif = item.indexOf(terlihat[berikut]);
            tandaiAktif(item[aktif]);
            terlihat[berikut].scrollIntoView({ block: 'nearest' });
        }

        // Nilai awal (misalnya isian lama setelah laporan ditolak server).
        var awal = terpilih();

        if (awal) {
            kotak.value = awal.dataset.teks;
            tandaiTerpilih();
        }

        kotak.addEventListener('focus', function () {
            buka();
            tampilkanSemua();
        });

        kotak.addEventListener('click', function () {
            // Klik saat daftar tertutup: tampilkan semua opsi, bukan hasil saring
            // dari teks yang sedang tampil (itu nilai terpilih, bukan kata kunci).
            var tertutup = daftar.hidden;
            buka();

            if (tertutup) {
                tampilkanSemua();

                var terpilihSekarang = terpilih();

                if (terpilihSekarang) {
                    terpilihSekarang.scrollIntoView({ block: 'nearest' });
                }
            }
        });

        kotak.addEventListener('input', function () {
            // Teks berubah = pilihan lama tidak berlaku lagi.
            select.selectedIndex = -1;
            item.forEach(function (baris) {
                baris.setAttribute('aria-selected', 'false');
            });
            kotak.setCustomValidity('');
            buka();
            saring();
        });

        kotak.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                buka();
                geserArah(1);
                return;
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                buka();
                geserArah(-1);
                return;
            }

            if (event.key === 'Enter') {
                if (daftar.hidden) {
                    return;
                }

                event.preventDefault();

                if (aktif >= 0) {
                    pilih(item[aktif]);
                    return;
                }

                // Enter tanpa menyorot: terima hanya kalau teks sama persis.
                var kata = normalkan(kotak.value);
                var persis = cariPersis(kata);

                if (persis) {
                    pilih(persis);
                    return;
                }

                // Kalau hasil saring tinggal satu, itulah yang dimaksud.
                var terlihat = opsiTerlihat();

                if (terlihat.length === 1) {
                    pilih(terlihat[0]);
                }

                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                kembalikanTeks();
                tutup();
                return;
            }

            if (event.key === 'Tab') {
                kembalikanTeks();
                tutup();
            }
        });

        kotak.addEventListener('blur', function () {
            kembalikanTeks();
            tutup();
        });

        item.forEach(function (baris) {
            // mousedown dicegah supaya blur kotak tidak menutup daftar lebih dulu.
            baris.addEventListener('mousedown', function (event) {
                event.preventDefault();
            });

            baris.addEventListener('click', function () {
                pilih(baris);
            });
        });

        // Select bisa di-enable/disable dari skrip halaman (mis. pos penyerahan
        // hanya muncul untuk barang temuan). Kotak teks ikut menyesuaikan.
        if (window.MutationObserver) {
            var pengawasSifat = new MutationObserver(function () {
                if (kotak.disabled === select.disabled) {
                    return;
                }

                kotak.disabled = select.disabled;

                if (select.disabled) {
                    kembalikanTeks();
                    tutup();
                }
            });

            pengawasSifat.observe(select, {
                attributes: true,
                attributeFilter: ['disabled']
            });
        }

        // Jaring pengaman: teks harus cocok dengan satu opsi saat form dikirim.
        var form = select.form;

        if (form) {
            form.addEventListener('submit', function (event) {
                if (terpilih()) {
                    return;
                }

                var kata = normalkan(kotak.value);

                if (kata === '') {
                    kotak.setCustomValidity('');
                    return;
                }

                var persis = cariPersis(kata);

                if (persis) {
                    select.selectedIndex = Number(persis.dataset.opsi);
                    kotak.setCustomValidity('');
                    return;
                }

                event.preventDefault();
                kotak.setCustomValidity('Pilih ' + namaField + ' dari daftar.');
                kotak.reportValidity();
            });
        }
    }

    function mulai() {
        document.querySelectorAll('select:not([data-searchable="off"])').forEach(pasang);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
}());
