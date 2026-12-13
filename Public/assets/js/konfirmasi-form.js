/**
 * Public/assets/js/konfirmasi-form.js
 * Form dengan atribut data-konfirmasi minta persetujuan sebelum dikirim.
 *
 * Contoh:
 *   <form method="post" data-konfirmasi="Tandai barang sudah ditemukan?">...</form>
 */
(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        var pesan = form.getAttribute('data-konfirmasi');

        if (!pesan) {
            return;
        }

        if (!window.confirm(pesan)) {
            event.preventDefault();
        }
    });
}());
