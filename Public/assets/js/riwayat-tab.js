/**
 * Public/assets/js/riwayat-tab.js
 * Tab di halaman Riwayat mahasiswa: Laporan Temuan, Laporan Kehilangan, Riwayat Klaim.
 *
 * Tab pertama yang terbuka ditentukan PHP dari ?tab=... (riwayat.php).
 * Saat tab diganti, alamat halaman ikut diganti (tanpa reload), jadi waktu
 * mahasiswa kembali dari halaman detail, tab yang sama tetap terbuka.
 */
document.addEventListener('DOMContentLoaded', () => {
    // Nama class ditulis lengkap supaya ikut terbaca Tailwind saat build
    const KELAS_AKTIF = ['border-tt-orange', 'bg-tt-orange'];
    const KELAS_BIASA = ['border-tt-outline', 'bg-white', 'hover:bg-white/70'];

    const tombolTab = document.querySelectorAll('[data-tab-riwayat]');
    const panelTab = document.querySelectorAll('[data-panel-riwayat]');

    tombolTab.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const tab = tombol.dataset.tabRiwayat;

            tombolTab.forEach((lain) => {
                const aktif = lain === tombol;
                lain.classList.remove(...(aktif ? KELAS_BIASA : KELAS_AKTIF));
                lain.classList.add(...(aktif ? KELAS_AKTIF : KELAS_BIASA));
                lain.setAttribute('aria-selected', aktif ? 'true' : 'false');
            });

            panelTab.forEach((panel) => {
                panel.hidden = panel.dataset.panelRiwayat !== tab;
            });

            const alamat = new URL(window.location.href);
            alamat.searchParams.set('tab', tab);
            window.history.replaceState(null, '', alamat);
        });
    });
});
