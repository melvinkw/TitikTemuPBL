/**
 * Public/assets/js/date-picker.js
 * Ikon kalender (img[data-picker-icon]) di samping input date/datetime-local
 * menjadi tombol yang membuka pemilih tanggal. Klik ikon tetap fokus ke input
 * sehingga perilaku keyboard dan validasi browser tidak berubah.
 */
(function () {
    'use strict';

    function pasang(input) {
        var pembungkus = input.parentElement;
        var ikon = pembungkus ? pembungkus.querySelector('img[data-picker-icon]') : null;

        if (!ikon) {
            return;
        }

        ikon.style.pointerEvents = 'auto';
        ikon.style.cursor = 'pointer';
        ikon.setAttribute('role', 'button');
        ikon.setAttribute('tabindex', '0');
        ikon.setAttribute('aria-label', 'Buka pemilih tanggal');

        function buka(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }

            input.focus();

            if (typeof input.showPicker === 'function') {
                try {
                    input.showPicker();
                    return;
                } catch (error) {
                    // Browser bisa menolak showPicker() bila pemilih sudah terbuka.
                }
            }

            input.click();
        }

        ikon.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });
        ikon.addEventListener('click', buka);
        ikon.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                buka(event);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var inputs = document.querySelectorAll('input[type="date"], input[type="datetime-local"]');

        Array.prototype.forEach.call(inputs, pasang);
    });
})();
