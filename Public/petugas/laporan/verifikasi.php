<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/App/config/bootstrap.php';
require_once APP_ROOT . '/App/config/database.php';
require_once APP_ROOT . '/App/helpers/auth.php';
require_once APP_ROOT . '/App/actions/petugas_actions.php';

/**
 * Endpoint keputusan pemeriksaan laporan untuk petugas.
 *
 * Logika tidak diduplikasi: validasi POST dan redirect ada di
 * proses_verifikasi_laporan_http(), aturan status di verify_pengumuman_report().
 */
$currentUser = auth_require_role(['petugas']);

require_post();
verify_csrf();

proses_verifikasi_laporan_http($currentUser, 'petugas/laporan/Laporan-Masuk.php');
