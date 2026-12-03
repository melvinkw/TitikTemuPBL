document.addEventListener('DOMContentLoaded', () => {
    const containers = document.querySelectorAll('[data-pagination]');
    if (containers.length === 0) {
        return;
    }

    const storageKey = 'tt_pagination_post:' + window.location.pathname;
    let savedPages = {};

    // Membaca state halaman satu kali setelah submit form POST (mirip flash PHP).
    try {
        const raw = window.sessionStorage.getItem(storageKey);
        if (raw) {
            window.sessionStorage.removeItem(storageKey);
            const parsed = JSON.parse(raw);
            if (parsed && typeof parsed === 'object') {
                savedPages = parsed;
            }
        }
    } catch {
        savedPages = {};
    }

    const controllers = [];

    containers.forEach((container) => {
        const id = container.dataset.pagination || '';
        const targetSelector = container.dataset.paginationTarget || '';
        const perPage = Math.max(1, Number(container.dataset.paginationPerPage) || 8);
        const scrollMode = container.dataset.paginationScroll || '';
        const target = targetSelector ? document.querySelector(targetSelector) : null;
        const prevButton = container.querySelector('[data-pagination-prev]');
        const nextButton = container.querySelector('[data-pagination-next]');
        const pageNumbers = container.querySelector('[data-pagination-pages]');

        if (!target || !prevButton || !nextButton || !pageNumbers) {
            return;
        }

        const items = Array.from(target.querySelectorAll(':scope > [data-pagination-item]'));
        const totalPages = Math.max(1, Math.ceil(items.length / perPage));

        let currentPage = 1;

        // Jika ada item aktif (mis. ?id= atau ?edit=), langsung buka halaman item tersebut.
        const activeIndex = items.findIndex((item) => item.dataset.paginationActive === 'true');
        if (activeIndex >= 0) {
            currentPage = Math.floor(activeIndex / perPage) + 1;
        } else if (id && Number(savedPages[id]) >= 1) {
            currentPage = Math.min(totalPages, Math.floor(Number(savedPages[id])));
        }

        function renderPage(shouldScroll) {
            if (currentPage > totalPages) {
                currentPage = totalPages;
            }
            if (currentPage < 1) {
                currentPage = 1;
            }

            const startIndex = (currentPage - 1) * perPage;
            const endIndex = startIndex + perPage;

            items.forEach((item, index) => {
                const visible = index >= startIndex && index < endIndex;
                item.hidden = !visible;
                item.style.display = visible ? '' : 'none';
            });

            renderControls();

            if (shouldScroll && scrollMode === 'nearest') {
                target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function renderControls() {
            pageNumbers.innerHTML = '';
            prevButton.disabled = currentPage === 1;
            nextButton.disabled = currentPage === totalPages;

            let pages = [];

            // Menentukan angka halaman yang ditampilkan (sama dengan data-master.js).
            if (totalPages <= 4) {
                for (let page = 1; page <= totalPages; page++) {
                    pages.push(page);
                }
            } else if (currentPage <= 3) {
                pages = [1, 2, 3, '...', totalPages];
            } else if (currentPage >= totalPages - 2) {
                pages = [1, '...', totalPages - 2, totalPages - 1, totalPages];
            } else {
                pages = [1, '...', currentPage - 1, currentPage, currentPage + 1, '...', totalPages];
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
                button.dataset.page = String(page);
                button.textContent = String(page);
                button.setAttribute('aria-label', 'Halaman ' + page);

                if (page === currentPage) {
                    button.className = 'flex h-8 min-w-8 cursor-pointer items-center justify-center rounded-lg bg-[#DCE3FD] px-2 text-xs font-semibold text-tt-navy transition-all duration-150';
                    button.setAttribute('aria-current', 'page');
                } else {
                    button.className = 'flex h-8 min-w-8 cursor-pointer items-center justify-center rounded-lg px-2 text-xs font-semibold text-tt-navy transition-all duration-150 hover:bg-tt-navy/15';
                }

                button.addEventListener('click', () => {
                    if (currentPage !== page) {
                        currentPage = page;
                        renderPage(true);
                    }
                });

                pageNumbers.appendChild(button);
            });
        }

        prevButton.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                renderPage(true);
            }
        });

        nextButton.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                renderPage(true);
            }
        });

        controllers.push({
            id,
            getPage: () => currentPage,
        });

        renderPage(false);
    });

    // Simpan posisi halaman sementara saat submit form POST agar setelah redirect tetap di halaman yang sama.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') {
            return;
        }

        const state = {};
        controllers.forEach((controller) => {
            if (controller.id) {
                state[controller.id] = controller.getPage();
            }
        });

        try {
            window.sessionStorage.setItem(storageKey, JSON.stringify(state));
        } catch {
            // Abaikan jika sessionStorage tidak tersedia.
        }
    });
});
