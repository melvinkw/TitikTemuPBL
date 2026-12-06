document.addEventListener('DOMContentLoaded', () => {
    const riwayatData = window.riwayatData || {};
    const riwayatTabs = window.riwayatTabs || {};

    const tabs = document.querySelectorAll('.riwayat-tab');
    const tableHead = document.getElementById('riwayat-table-head');
    const tableBody = document.getElementById('riwayat-table-body');
    const tableTitle = document.getElementById('table-title');
    const tableDescription = document.getElementById('table-description');
    const prevButton = document.getElementById('prev-page');
    const nextButton = document.getElementById('next-page');
    const pageNumbers = document.getElementById('page-numbers');

    const rowsPerPage = 8;
    let activeTab = 'temuan';
    let currentPage = 1;

    const tabMeta = {
        temuan: {
            title: 'Laporan Temuan Barang',
            description: 'Daftar barang temuan yang pernah kamu laporkan.',
            emptyText: 'Belum ada laporan.',
            headers: [
                'Nama Barang',
                'Kategori',
                'Lokasi',
                'Tanggal & Waktu',
                'Status',
                'Aksi',
            ],
        },
        hilang: {
            title: 'Laporan Kehilangan Barang',
            description: 'Daftar barang hilang yang pernah kamu laporkan.',
            emptyText: 'Belum ada laporan.',
            headers: [
                'Nama Barang',
                'Kategori',
                'Lokasi',
                'Tanggal & Waktu',
                'Status',
                'Aksi',
            ],
        },
        klaim: {
            title: 'Riwayat Klaim Barang',
            description: 'Daftar klaim barang yang pernah kamu ajukan.',
            emptyText: 'Belum ada klaim.',
            headers: [
                'Nama Barang',
                'Tanggal Pengajuan',
                'Status',
                'Catatan Petugas',
                'Aksi',
            ],
        },
    };

    function getCurrentData() {
        return Array.isArray(riwayatData[activeTab]) ? riwayatData[activeTab] : [];
    }

    function getTotalPages() {
        const data = getCurrentData();
        return Math.max(1, Math.ceil(data.length / rowsPerPage));
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderTableHeader(headers) {
        const thHtml = headers
            .map((label) => `<th class="px-6 py-5 whitespace-nowrap">${escapeHtml(label)}</th>`)
            .join('');

        tableHead.innerHTML = `
            <tr class="font-display text-base font-semibold">
                ${thHtml}
            </tr>
        `;
    }

    function renderLaporanRow(laporan) {
        return `
            <td class="px-6 py-4">${escapeHtml(laporan.judul)}</td>
            <td class="px-6 py-4">${escapeHtml(laporan.kategori)}</td>
            <td class="px-6 py-4">${escapeHtml(laporan.lokasi)}</td>
            <td class="px-6 py-4">${escapeHtml(laporan.tanggal)}</td>
            <td class="px-6 py-4">${escapeHtml(laporan.status)}</td>
            <td class="px-6 py-4">
                <a href="${escapeHtml(laporan.detail_url)}" class="font-semibold hover:text-tt-orange">
                    Lihat Detail
                </a>
            </td>
        `;
    }

    function renderKlaimAksi(klaim) {
        if (klaim.status_raw === 'siap_diambil') {
            return `
                <p class="text-xs">
                    Ambil di <strong>${escapeHtml(klaim.nama_pos)}</strong>
                </p>
                <a href="${escapeHtml(klaim.konfirmasi_url)}"
                   class="mt-2 inline-block rounded-lg bg-tt-navy px-3 py-2 text-xs font-semibold text-white hover:bg-tt-orange hover:text-tt-navy">
                    Konfirmasi Terima
                </a>
            `;
        }

        if (klaim.status_raw === 'diterima') {
            const komentarHtml = klaim.komentar
                ? `<p class="mt-1 text-xs text-gray-600">${escapeHtml(klaim.komentar)}</p>`
                : '';

            return `
                <p class="text-xs font-semibold">
                    Diterima ${escapeHtml(klaim.tanggal_diterima)}
                </p>
                <p class="mt-1 text-xs">
                    Rating: ${escapeHtml(klaim.rating)}/5
                </p>
                ${komentarHtml}
            `;
        }

        return '<span class="text-xs text-gray-500">-</span>';
    }

    function renderKlaimRow(klaim) {
        return `
            <td class="px-6 py-4">
                <p class="font-semibold">${escapeHtml(klaim.judul)}</p>
                <p class="text-xs">${escapeHtml(klaim.lokasi)}</p>
            </td>
            <td class="px-6 py-4">${escapeHtml(klaim.tanggal_pengajuan)}</td>
            <td class="px-6 py-4">${escapeHtml(klaim.status)}</td>
            <td class="px-6 py-4">${escapeHtml(klaim.catatan)}</td>
            <td class="px-6 py-4">${renderKlaimAksi(klaim)}</td>
        `;
    }

    function renderTable() {
        const data = getCurrentData();
        const totalPages = getTotalPages();
        const meta = tabMeta[activeTab] || tabMeta.temuan;

        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        const startIndex = (currentPage - 1) * rowsPerPage;
        const currentRows = data.slice(startIndex, startIndex + rowsPerPage);

        tableTitle.textContent = meta.title || riwayatTabs[activeTab] || 'Riwayat Laporan';
        tableDescription.textContent = meta.description || '';

        renderTableHeader(meta.headers);
        tableBody.innerHTML = '';

        if (currentRows.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="${meta.headers.length}" class="px-6 py-10 text-center text-slate-500">
                        ${escapeHtml(meta.emptyText)}
                    </td>
                </tr>
            `;

            renderPagination();
            return;
        }

        currentRows.forEach((row) => {
            const tr = document.createElement('tr');
            tr.className = 'transition-colors duration-150 hover:bg-slate-50';
            tr.innerHTML = activeTab === 'klaim'
                ? renderKlaimRow(row)
                : renderLaporanRow(row);

            tableBody.appendChild(tr);
        });

        renderPagination();
    }

    function renderPagination() {
        const totalPages = getTotalPages();

        pageNumbers.innerHTML = '';

        prevButton.disabled = currentPage === 1;
        nextButton.disabled = currentPage === totalPages;

        let pages = [];

        if (totalPages <= 4) {
            for (let page = 1; page <= totalPages; page++) {
                pages.push(page);
            }
        } else if (currentPage <= 3) {
            pages = [1, 2, 3, '...', totalPages];
        } else if (currentPage >= totalPages - 2) {
            pages = [1, '...', totalPages - 2, totalPages - 1, totalPages];
        } else {
            pages = [
                1,
                '...',
                currentPage - 1,
                currentPage,
                currentPage + 1,
                '...',
                totalPages,
            ];
        }

        pages.forEach((page) => {
            if (page === '...') {
                const dots = document.createElement('span');
                dots.className = 'flex h-8 min-w-8 items-center justify-center px-1 text-xs font-semibold text-tt-navy';
                dots.textContent = '...';
                pageNumbers.appendChild(dots);
                return;
            }

            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.page = page;
            button.textContent = page;

            if (page === currentPage) {
                button.className = 'flex h-8 min-w-8 items-center justify-center rounded-lg bg-[#DCE3FD] px-2 text-xs font-semibold text-tt-navy transition-all duration-150';
                button.setAttribute('aria-current', 'page');
            } else {
                button.className = 'flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-semibold text-tt-navy transition-all duration-150 hover:bg-tt-navy/15';
            }

            button.addEventListener('click', () => {
                currentPage = Number(page);
                renderTable();
            });

            pageNumbers.appendChild(button);
        });
    }

    prevButton.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            renderTable();
        }
    });

    nextButton.addEventListener('click', () => {
        const totalPages = getTotalPages();
        if (currentPage < totalPages) {
            currentPage++;
            renderTable();
        }
    });

    tabs.forEach((tab) => {
        tab.classList.add(
            'transition-all',
            'duration-150',
            'hover:-translate-y-0.5',
            'hover:shadow-sm'
        );

        tab.addEventListener('click', () => {
            activeTab = tab.dataset.tab;
            currentPage = 1;

            tabs.forEach((item) => {
                item.classList.remove('border-tt-orange', 'bg-tt-orange');
                item.classList.add('border-tt-outline', 'bg-white');
            });

            tab.classList.remove('border-tt-outline', 'bg-white');
            tab.classList.add('border-tt-orange', 'bg-tt-orange');

            renderTable();
        });
    });

    renderTable();
});