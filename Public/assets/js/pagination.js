/**
 * Public/assets/js/pagination.js
 * Pagination bersama untuk tabel dan daftar kartu yang sudah dirender PHP.
 * Dimuat di semua halaman lewat App/views/components/header.php.
 *
 * Cara pakai:
 *   1. Beri atribut data-paginate pada elemen yang anak-anaknya mau dibagi per halaman
 *      (biasanya <tbody>, atau <div> berisi kartu). Isi angka untuk jumlah per halaman,
 *      kosong = 8.
 *        <tbody id="tabel-kategori" data-paginate> ... </tbody>
 *   2. (Opsional) Taruh tempat nomor halaman, misalnya di samping judul tabel:
 *        <div data-pagination-for="tabel-kategori"></div>
 *      Kalau tidak ada, nomor halaman otomatis muncul di kanan bawah tabel.
 *
 * Kalau jumlah baris tidak lebih dari satu halaman, nomor halaman tidak ditampilkan.
 * Baris dengan atribut data-paginate-skip (misalnya baris "Belum ada data") tidak dihitung.
 * Item dengan atribut data-paginate-active (misalnya klaim yang sedang dibuka) membuat
 * halaman pertama yang tampil adalah halaman tempat item itu berada.
 */
document.addEventListener('DOMContentLoaded', () => {
    const PER_HALAMAN_BAWAAN = 8;

    // Nama class ditulis lengkap supaya ikut terbaca Tailwind saat build
    const KELAS_NAV = 'flex items-center gap-1 rounded-full bg-white px-3 py-2 shadow-sm';
    const KELAS_PANAH = 'flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-2xl font-semibold leading-none transition hover:bg-tt-tablehead disabled:cursor-not-allowed disabled:opacity-40';
    const KELAS_NOMOR = 'flex h-8 min-w-8 cursor-pointer items-center justify-center rounded-lg px-2 text-xs font-semibold text-tt-navy transition hover:bg-tt-navy/15';
    const KELAS_NOMOR_AKTIF = 'flex h-8 min-w-8 items-center justify-center rounded-lg bg-[#DCE3FD] px-2 text-xs font-semibold text-tt-navy';
    const KELAS_TITIK = 'flex h-8 min-w-8 items-center justify-center px-1 text-xs font-semibold text-tt-navy';

    // Daftar nomor yang tampil, contoh: 1 2 3 … 9  atau  1 … 4 5 6 … 9
    function daftarNomor(halaman, total) {
        if (total <= 5) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }
        if (halaman <= 3) {
            return [1, 2, 3, 4, '…', total];
        }
        if (halaman >= total - 2) {
            return [1, '…', total - 3, total - 2, total - 1, total];
        }
        return [1, '…', halaman - 1, halaman, halaman + 1, '…', total];
    }

    function buatTombol(teks, kelas, label) {
        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.className = kelas;
        tombol.textContent = teks;
        if (label) {
            tombol.setAttribute('aria-label', label);
        }
        return tombol;
    }

    document.querySelectorAll('[data-paginate]').forEach((wadah) => {
        const perHalaman = Number(wadah.dataset.paginate) || PER_HALAMAN_BAWAAN;
        const item = Array.from(wadah.children).filter((el) => !el.hasAttribute('data-paginate-skip'));
        const totalHalaman = Math.ceil(item.length / perHalaman);

        // Satu halaman saja: tidak perlu nomor halaman
        if (totalHalaman <= 1) {
            return;
        }

        // Tempat nomor halaman: yang disiapkan di HTML, atau dibuat di bawah tabel
        let tempat = wadah.id
            ? document.querySelector(`[data-pagination-for="${wadah.id}"]`)
            : null;

        if (!tempat) {
            tempat = document.createElement('div');
            tempat.className = 'mt-3 flex justify-end';
            const acuan = wadah.closest('.tt-table-wrap, .overflow-x-auto') || wadah;
            acuan.insertAdjacentElement('afterend', tempat);
        }

        const nav = document.createElement('nav');
        nav.className = KELAS_NAV;
        nav.setAttribute('aria-label', 'Halaman');
        tempat.appendChild(nav);

        let halamanAktif = 1;

        function tampilkan(halaman) {
            halamanAktif = Math.min(Math.max(halaman, 1), totalHalaman);
            const awal = (halamanAktif - 1) * perHalaman;

            item.forEach((el, i) => {
                el.style.display = i >= awal && i < awal + perHalaman ? '' : 'none';
            });

            nav.replaceChildren();

            const sebelumnya = buatTombol('‹', KELAS_PANAH, 'Halaman sebelumnya');
            sebelumnya.disabled = halamanAktif === 1;
            sebelumnya.addEventListener('click', () => tampilkan(halamanAktif - 1));
            nav.appendChild(sebelumnya);

            daftarNomor(halamanAktif, totalHalaman).forEach((nomor) => {
                if (nomor === '…') {
                    const titik = document.createElement('span');
                    titik.className = KELAS_TITIK;
                    titik.textContent = '…';
                    nav.appendChild(titik);
                    return;
                }

                if (nomor === halamanAktif) {
                    const aktif = buatTombol(String(nomor), KELAS_NOMOR_AKTIF);
                    aktif.setAttribute('aria-current', 'page');
                    nav.appendChild(aktif);
                    return;
                }

                const tombol = buatTombol(String(nomor), KELAS_NOMOR, `Halaman ${nomor}`);
                tombol.addEventListener('click', () => tampilkan(nomor));
                nav.appendChild(tombol);
            });

            const berikutnya = buatTombol('›', KELAS_PANAH, 'Halaman berikutnya');
            berikutnya.disabled = halamanAktif === totalHalaman;
            berikutnya.addEventListener('click', () => tampilkan(halamanAktif + 1));
            nav.appendChild(berikutnya);
        }

        // Mulai dari halaman item yang sedang dibuka, kalau ada
        const indeksAktif = item.findIndex((el) => el.hasAttribute('data-paginate-active'));
        tampilkan(indeksAktif >= 0 ? Math.floor(indeksAktif / perHalaman) + 1 : 1);
    });
});
