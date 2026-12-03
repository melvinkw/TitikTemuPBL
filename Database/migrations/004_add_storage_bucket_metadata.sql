-- TitikTemu migration 004: metadata bucket Storage.
-- Idempoten: kolom foto_pengumuman.bucket_name sudah dibuat oleh 001, jadi
-- IF NOT EXISTS mencegah error "column already exists" pada database baru.
-- Jalankan setelah 003 berhasil.

ALTER TABLE foto_pengumuman
ADD COLUMN IF NOT EXISTS bucket_name VARCHAR(100)
NOT NULL DEFAULT 'laporan-pending';

ALTER TABLE klaim
ADD COLUMN IF NOT EXISTS bukti_bucket VARCHAR(100)
NOT NULL DEFAULT 'klaim-private';