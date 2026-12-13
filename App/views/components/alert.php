<?php
/**
 * App/views/components/alert.php
 * Notifikasi mengambang (toast) gaya pgAdmin: muncul di pojok kanan atas,
 * menumpuk, bisa ditutup, dan hilang sendiri setelah 8 detik.
 *
 * Cara pakai di halaman:
 *   $pesan = flash();   // ambil pesan sekali pakai dari session
 *   require APP_ROOT . '/App/views/components/alert.php';
 *
 * Pesan tetap ada di DOM (bukan dihapus) supaya pembaca layar dan pengguna
 * yang butuh waktu lebih bisa membacanya sebelum menekan tombol tutup.
 */
$pesan = $pesan ?? null;

if ($pesan !== null && ($pesan['message'] ?? '') !== ''):
    $tipe = $pesan['type'] ?? 'error';

    $gaya = [
        'success' => [
            'judul' => 'Berhasil',
            'garis' => 'border-l-green-500',
            'ikon' => 'bg-green-500',
            'peran' => 'status',
        ],
        'warning' => [
            'judul' => 'Perhatian',
            'garis' => 'border-l-amber-500',
            'ikon' => 'bg-amber-500',
            'peran' => 'status',
        ],
        'error' => [
            'judul' => 'Gagal',
            'garis' => 'border-l-red-500',
            'ikon' => 'bg-red-500',
            'peran' => 'alert',
        ],
    ];
    $pilih = $gaya[$tipe] ?? $gaya['error'];
?>
    <div
        id="tt-toast"
        role="<?= h($pilih['peran']) ?>"
        aria-live="<?= $tipe === 'error' ? 'assertive' : 'polite' ?>"
        class="tt-toast fixed top-4 right-4 z-[70] flex w-[calc(100vw-2rem)] max-w-sm items-start gap-3 rounded-lg border border-tt-outline border-l-4 <?= h($pilih['garis']) ?> bg-white p-4 shadow-2xl"
    >
        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full <?= h($pilih['ikon']) ?>" aria-hidden="true"></span>

        <div class="min-w-0 flex-1">
            <p class="text-xs font-bold uppercase tracking-wide text-gray-500"><?= h($pilih['judul']) ?></p>
            <p class="mt-1 text-sm leading-5 break-words"><?= h($pesan['message']) ?></p>
        </div>

        <button
            type="button"
            class="shrink-0 rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-tt-navy"
            data-tt-toast-close
            aria-label="Tutup notifikasi"
        >&times;</button>
    </div>

    <style>
        @keyframes tt-toast-in {
            from { opacity: 0; transform: translateX(16px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        .tt-toast {
            animation: tt-toast-in .18s ease-out;
            transition: opacity .2s ease, transform .2s ease;
        }
        .tt-toast.tt-toast-out {
            opacity: 0;
            transform: translateX(16px);
        }
    </style>

    <script>
        (function () {
            var toast = document.getElementById('tt-toast');
            if (!toast) return;

            function tutup() {
                toast.classList.add('tt-toast-out');
                window.setTimeout(function () { toast.remove(); }, 220);
            }

            var tombol = toast.querySelector('[data-tt-toast-close]');
            if (tombol) tombol.addEventListener('click', tutup);

            // Hentikan hitungan selama kursor di atas notifikasi, lalu lanjutkan
            // dengan sisa waktu yang lebih pendek setelah kursor pergi.
            var sisa = window.setTimeout(tutup, 8000);
            toast.addEventListener('mouseenter', function () {
                window.clearTimeout(sisa);
            });
            toast.addEventListener('mouseleave', function () {
                sisa = window.setTimeout(tutup, 3000);
            });
        }());
    </script>
<?php endif; ?>
