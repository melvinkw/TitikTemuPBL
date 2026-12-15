-- 010_rename_kantin_lt8.sql
-- Revisi data master: "Kantin Lt. 7" -> "Kantin Lt. 8".
-- Aman dijalankan berulang kali.
--
-- Bila master "Kantin Lt. 8" sudah ada, laporan/pos yang menunjuk ke
-- "Kantin Lt. 7" dipindahkan ke lokasi "Kantin Lt. 8" lalu lokasi lama
-- dinonaktifkan (tidak dihapus) agar tidak melanggar unique index nama lokasi.
-- Bila belum ada, lokasi lama langsung diganti namanya.

DO $$
DECLARE
    id_lama INTEGER;
    id_baru INTEGER;
BEGIN
    SELECT id_lokasi INTO id_baru
      FROM lokasi
     WHERE LOWER(BTRIM(nama_lokasi)) = LOWER(BTRIM('Kantin Lt. 8'))
     LIMIT 1;

    SELECT id_lokasi INTO id_lama
      FROM lokasi
     WHERE LOWER(BTRIM(nama_lokasi)) IN (
               LOWER(BTRIM('Kantin Lt. 7')),
               LOWER(BTRIM('Kantin Lt 7')),
               LOWER(BTRIM('Kantin Lantai 7')),
               LOWER(BTRIM('Kantin Lantai 07'))
           )
     LIMIT 1;

    IF id_lama IS NOT NULL THEN
        IF id_baru IS NULL THEN
            UPDATE lokasi
               SET nama_lokasi = 'Kantin Lt. 8',
                   deskripsi = CASE WHEN deskripsi IS NULL THEN NULL ELSE
                       REPLACE(REPLACE(REPLACE(REPLACE(deskripsi,
                           'Kantin Lt. 7', 'Kantin Lt. 8'),
                           'Kantin Lt 7', 'Kantin Lt. 8'),
                           'Kantin Lantai 07', 'Kantin Lantai 08'),
                           'Kantin Lantai 7', 'Kantin Lantai 8')
                   END
             WHERE id_lokasi = id_lama;
        ELSE
            UPDATE pengumuman
               SET id_lokasi = id_baru
             WHERE id_lokasi = id_lama;

            UPDATE pos_penyerahan
               SET id_lokasi = id_baru
             WHERE id_lokasi = id_lama;

            UPDATE lokasi
               SET is_active = FALSE
             WHERE id_lokasi = id_lama;
        END IF;
    END IF;
END $$;

-- Teks lokasi yang tersimpan di laporan, pos, dan detail pos.
UPDATE pengumuman
   SET lokasi_kejadian = REPLACE(REPLACE(REPLACE(REPLACE(lokasi_kejadian,
       'Kantin Lt. 7', 'Kantin Lt. 8'),
       'Kantin Lt 7', 'Kantin Lt. 8'),
       'Kantin Lantai 07', 'Kantin Lantai 08'),
       'Kantin Lantai 7', 'Kantin Lantai 8')
 WHERE lokasi_kejadian ~* 'Kantin (Lt\.? ?7|Lantai 0?7)';

UPDATE pos_penyerahan
   SET nama_pos = REPLACE(REPLACE(REPLACE(REPLACE(nama_pos,
       'Kantin Lt. 7', 'Kantin Lt. 8'),
       'Kantin Lt 7', 'Kantin Lt. 8'),
       'Kantin Lantai 07', 'Kantin Lantai 08'),
       'Kantin Lantai 7', 'Kantin Lantai 8'),
       detail_lokasi = CASE WHEN detail_lokasi IS NULL THEN NULL ELSE
           REPLACE(REPLACE(REPLACE(REPLACE(detail_lokasi,
               'Kantin Lt. 7', 'Kantin Lt. 8'),
               'Kantin Lt 7', 'Kantin Lt. 8'),
               'Kantin Lantai 07', 'Kantin Lantai 08'),
               'Kantin Lantai 7', 'Kantin Lantai 8')
       END
 WHERE nama_pos ~* 'Kantin (Lt\.? ?7|Lantai 0?7)'
    OR detail_lokasi ~* 'Kantin (Lt\.? ?7|Lantai 0?7)';
