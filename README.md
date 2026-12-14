# TitikTemu

Platform terintegrasi **Lost & Found** untuk Politeknik Negeri Malang (Polinema). TitikTemu membantu mahasiswa melaporkan barang hilang maupun barang temuan, memverifikasi laporan, mengajukan klaim kepemilikan, hingga mengonfirmasi serah terima barang.

## Fitur Utama

- Pelaporan barang hilang dan barang temuan
- Verifikasi laporan oleh petugas
- Pengajuan dan verifikasi klaim kepemilikan barang
- Konfirmasi penerimaan barang oleh pemilik
- Pencarian dan detail barang publik
- Notifikasi email dan pencocokan laporan
- Manajemen data master, akun staff, dan rekapitulasi untuk admin

## Teknologi

- **Backend:** PHP >= 8.1 (tanpa framework)
- **Database:** PostgreSQL (Supabase)
- **CSS:** Tailwind CSS v4
- **Storage:** Supabase Storage
- **Dependency:** Composer, npm

## Kebutuhan Sistem

- PHP >= 8.1 dengan ekstensi `pdo_pgsql`, `curl`, `fileinfo`
- Composer
- Node.js 22 + npm
- PostgreSQL client (`psql`) untuk menjalankan migrasi

## Cara Menjalankan

### 1. Clone dan instal dependency

```bash
composer install
npm ci
```

### 2. Konfigurasi environment

Salin file contoh environment lalu isi nilainya:

```bash
cp .env.example .env
```

Variabel yang wajib diisi antara lain `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `SUPABASE_URL`, dan `SUPABASE_SECRET_KEY`. Konfigurasi email (`MAIL_*`) bersifat opsional.

### 3. Build CSS

```bash
npm run build
```

### 4. Siapkan database

Jalankan migrasi secara berurutan:

```bash
psql "$DATABASE_URL" -f Database/migrations/001_initial_schema.sql
psql "$DATABASE_URL" -f Database/migrations/002_seed_master.sql
psql "$DATABASE_URL" -f Database/migrations/003_add_serah_terima.sql
psql "$DATABASE_URL" -f Database/migrations/004_add_storage_bucket_metadata.sql
psql "$DATABASE_URL" -f Database/migrations/005_adjust_student_authentication.sql
psql "$DATABASE_URL" -f Database/migrations/006_claim_pickup_confirmation.sql
```

Opsional, data contoh untuk pengujian alur klaim (khusus development):

```bash
psql "$DATABASE_URL" -f Database/seeds/sample_claim_pickup.sql
```

### 5. Jalankan aplikasi

Menggunakan server bawaan PHP:

```bash
php -S localhost:8000 -t Public
```

Lalu buka `http://localhost:8000/index.php`.

Alternatif dengan Laragon: arahkan document root ke folder `Public`, lalu buka `http://titiktemu.test`.

Saat mengubah tampilan, jalankan watch Tailwind:

```bash
npm run dev
```

## Akun Demo

Akun berikut tersedia untuk mencoba aplikasi:

| Role | NIM / Username | Password |
|---|---|---|
| Mahasiswa | `254107060901` | `Demo123!` |
| Mahasiswa | `254107060902` | `Demo123!` |
| Admin | `admin` | `admin123#` |
| Petugas | `petugas` | `petugas123#` |

> Login mahasiswa pada umumnya diverifikasi ke SIAKAD Polinema. Akun demo di atas disediakan untuk keperluan pengujian.

## Struktur Proyek

```
App/               kode backend (actions, queries, services, helpers, views)
Public/            halaman dan endpoint publik
Database/          migrasi dan seed database
resources/         sumber CSS Tailwind
docs/              dokumentasi dan catatan pengembangan
Panduan/           panduan lengkap pengembangan proyek
tests/             skrip pengujian
```

## Verifikasi

```bash
php tests/test_core_helpers.php
php tests/test_connection.php
php tests/test_siadak_profile_parser.php
```

## Lisensi

Proyek ini dikembangkan untuk keperluan PBL Politeknik Negeri Malang.
