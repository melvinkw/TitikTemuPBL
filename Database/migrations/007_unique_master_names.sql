-- TitikTemu migration 007
-- Nama data master tidak boleh dobel hanya karena beda kapitalisasi.
--
-- Role aplikasi (titiktemu_app) tidak punya hak CREATE di schema public, jadi
-- file ini harus dijalankan oleh role pemilik tabel (postgres) atau lewat
-- psql/SQL Editor sebagai superuser.
-- Jalankan satu kali setelah migration 006 berhasil.
-- Data sebelum migration ini sudah diverifikasi bebas duplikat.

BEGIN;

CREATE UNIQUE INDEX IF NOT EXISTS uq_kategori_nama_lower
    ON kategori (LOWER(BTRIM(nama_kategori)));

CREATE UNIQUE INDEX IF NOT EXISTS uq_lokasi_nama_lower
    ON lokasi (LOWER(BTRIM(nama_lokasi)));

-- Satu nama pos boleh muncul lagi di lokasi berbeda.
CREATE UNIQUE INDEX IF NOT EXISTS uq_pos_nama_lower
    ON pos_penyerahan (LOWER(BTRIM(nama_pos)), id_lokasi);

COMMIT;
