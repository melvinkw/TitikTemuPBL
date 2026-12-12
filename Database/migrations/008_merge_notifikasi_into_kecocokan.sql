-- TitikTemu migration 008
-- Menggabungkan notifikasi_email ke dalam kecocokan.
--
-- Satu kecocokan = satu keputusan admin = satu email ke pemilik laporan
-- kehilangan. Karena relasinya selalu 1:1, tabel notifikasi_email tidak
-- membawa informasi yang tidak bisa ditampung baris kecocokan.
--
-- Yang dibuang dari notifikasi_email:
--   id_notifikasi     -> identitas jadi id_kecocokan
--   id_penerima       -> diturunkan dari pengumuman hilang (id_pengguna)
--   jenis_notifikasi  -> nilainya selalu 'kemungkinan_barang_ditemukan'
--   subjek, isi_email -> dibuat ulang dari judul laporan saat dikirim
--   dibuat_pada       -> dipakai ditinjau_pada (waktu baris dibuat sama)
--   updated_at        -> kecocokan sudah punya updated_at
--
-- status_kirim NULL berarti keputusan tidak memerlukan email (tidak_cocok).
--
-- Role aplikasi (titiktemu_app) tidak punya hak DROP TABLE, jadi file ini
-- harus dijalankan oleh role pemilik tabel (postgres) atau lewat SQL Editor
-- Supabase sebagai superuser. Jalankan satu kali setelah migration 007.
--
-- Untuk membatalkan: Database/migrations/008_rollback_merge_notifikasi.sql

BEGIN;

-- 1. Kolom baru pada kecocokan.
ALTER TABLE kecocokan
    ADD COLUMN IF NOT EXISTS email_tujuan VARCHAR(254),
    ADD COLUMN IF NOT EXISTS status_kirim VARCHAR(20),
    ADD COLUMN IF NOT EXISTS jumlah_percobaan SMALLINT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS error_terakhir TEXT,
    ADD COLUMN IF NOT EXISTS terkirim_pada TIMESTAMPTZ;

-- 2. Hentikan migrasi kalau relasinya ternyata bukan 1:1.
DO $$
DECLARE
    v_duplikat INTEGER;
BEGIN
    IF to_regclass('public.notifikasi_email') IS NULL THEN
        RAISE EXCEPTION 'Tabel notifikasi_email tidak ditemukan. '
            'Migration 008 hanya dijalankan sekali, dari skema 001-007.';
    END IF;

    SELECT COUNT(*) INTO v_duplikat
    FROM (
        SELECT id_kecocokan
        FROM notifikasi_email
        GROUP BY id_kecocokan
        HAVING COUNT(*) > 1
    ) AS duplikat;

    IF v_duplikat > 0 THEN
        RAISE EXCEPTION 'notifikasi_email punya % kecocokan dengan lebih dari '
            'satu baris. Periksa manual sebelum menjalankan migration 008.',
            v_duplikat;
    END IF;
END $$;

-- 3. Pindahkan status kirim yang sudah ada.
UPDATE kecocokan AS k
SET email_tujuan = n.email_tujuan,
    status_kirim = n.status_kirim,
    jumlah_percobaan = n.jumlah_percobaan,
    error_terakhir = n.error_terakhir,
    terkirim_pada = n.terkirim_pada
FROM notifikasi_email AS n
WHERE n.id_kecocokan = k.id_kecocokan;

-- 4. Aturan nilai kolom email.
ALTER TABLE kecocokan
    ADD CONSTRAINT chk_kecocokan_status_kirim
        CHECK (status_kirim IS NULL OR status_kirim IN ('menunggu','terkirim','gagal')),
    ADD CONSTRAINT chk_kecocokan_email_tujuan
        CHECK ((status_kirim IS NULL) = (email_tujuan IS NULL));

-- 5. Tabel lama dibuang setelah datanya pindah.
DROP TABLE notifikasi_email;

-- 6. Index antrean: hanya baris yang memang perlu email.
CREATE INDEX IF NOT EXISTS idx_kecocokan_status_kirim
    ON kecocokan(status_kirim, ditinjau_pada DESC)
    WHERE status_kirim IS NOT NULL;

COMMENT ON COLUMN kecocokan.email_tujuan IS 'Salinan email kontak pemilik laporan hilang saat keputusan diambil; NULL berarti tidak perlu email.';
COMMENT ON COLUMN kecocokan.status_kirim IS 'menunggu/terkirim/gagal. NULL = keputusan tidak_cocok sehingga tidak ada email.';
COMMENT ON COLUMN kecocokan.jumlah_percobaan IS 'Jumlah percobaan SMTP, termasuk yang gagal. Batas kirim ulang 5.';
COMMENT ON COLUMN kecocokan.error_terakhir IS 'Pesan error SMTP terakhir, dipotong 1500 karakter.';
COMMENT ON COLUMN kecocokan.terkirim_pada IS 'Waktu email berhasil dikirim; NULL kalau belum pernah sukses.';

COMMIT;
