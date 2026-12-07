# Lost & Found Fakultas Vokasi UNAIR

Aplikasi web berbasis **Laravel 12**, **Blade**, dan **PostgreSQL** untuk mencatat barang hilang dan barang temuan di lingkungan **Fakultas Vokasi Universitas Airlangga** (Gedung A, Gedung B, dan Gedung C).

Pelapor memilih gedung sesuai master lokasi (M1) dan mengisi detail ruangan atau area secara manual. Sistem mendukung dua jalur layanan: pelaporan mandiri oleh pengguna terdaftar (*User*) serta pencatatan langsung oleh petugas meja layanan (*Resepsionis*) untuk pelapor, penemu, maupun pemilik barang yang datang tanpa akun. Lokasi pengambilan barang mengikuti gedung tempat barang tersebut dititipkan.

---

## 1. Daftar Anggota & Pembagian Peran

| No | Nama Lengkap | Peran | Tanggung Jawab Utama | Master | Transaksi |
|---|---|---|---|---|---|
| 1 | **Shafrie Alvito Wimala Rasendrya** | Anggota 1 (Ketua) | Pengelolaan repository & branch, autentikasi, RBAC (`roles`, middleware `role`), kelola akun resepsionis, seeder akun demo | M1 (`lokasis`) | T1 (`laporan_kehilangans`, `detail_laporan_kehilangans`) |
| 2 | **Muhammad Daffa Aqilah** | Anggota 2 | Layout Blade, halaman publik (Guest), daftar barang, dashboard per role | M2 (`kategoris`) | T2 (`laporan_penemuans`) |
| 3 | **Moch Ikhsan Fadhil Firmansyah** | Anggota 3 | Dokumentasi ERD, pengujian otomatis (PHPUnit), penyusunan README | M3 (`tempat_penyimpanans`) | T3 (`penerimaan_titipans`) |
| 4 | **Fakhri Maulana** | Anggota 4 | Laporan rekap dengan Query Builder, review pull request | — | T4 (`klaims`), T5 (`serah_terimas`) |

---

## 2. ERD & Skema Database

Dokumentasi lengkap diagram ERD (Mermaid), daftar tabel, relasi Eloquent, aturan penamaan status, serta pencegahan transaksi ganda pada PostgreSQL tersedia di [docs/ERD.md](docs/ERD.md).

Ringkasan relasi inti:
- `roles` 1 — N `users`
- `lokasis` (M1) 1 — N `tempat_penyimpanans` (M3)
- `lokasis` (M1) 1 — N `laporan_kehilangans` (T1) 1 — N `detail_laporan_kehilangans` (N — 1 `kategoris` M2)
- `lokasis` (M1) & `kategoris` (M2) 1 — N `laporan_penemuans` (T2) 1 — 0..1 `penerimaan_titipans` (T3)
- `tempat_penyimpanans` (M3) & `lokasis` (M1) 1 — N `penerimaan_titipans` (T3)
- `laporan_penemuans` (T2) 1 — N `klaims` (T4) 1 — 0..1 `serah_terimas` (T5)

---

## 3. Matriks Hak Akses (RBAC)

Role disimpan di tabel `roles` (`user`, `resepsionis`, `admin`) dan ditegakkan di sisi server melalui middleware `auth` dan `role`. Pengunjung tanpa login (*Guest*) diarahkan ke halaman login saat mengakses halaman privat, sedangkan role yang tidak berwenang mendapat respons **403 Forbidden**.

Keterangan kode: **C** = Create, **R** = Read, **U** = Update, **D** = Delete, **—** = Tidak memiliki akses.

| Fitur / Modul | Guest | User | Resepsionis | Admin |
|---|---|---|---|---|
| Beranda, panduan, & ringkasan barang publik | R | R | R | R |
| Login & Registrasi akun User | C R | — | — | — |
| **M1** Lokasi Fakultas Vokasi | — | R (pakai di form) | R (pakai di form) | C R U D |
| **M2** Kategori Barang | — | R (pakai di form) | R (pakai di form) | C R U D |
| **M3** Tempat Penyimpanan | — | — | R (pakai di T3) | C R U D |
| **T1** Laporan Kehilangan | — | C R (miliknya) | C R (semua & langsung) | — |
| **T2** Laporan Penemuan | — | C R (miliknya) | C R (semua & langsung) | — |
| **T3** Penerimaan Titipan | — | R (status miliknya) | C R (catat penerimaan) | — |
| **T4** Klaim Kepemilikan | — | C R (klaim miliknya) | C R U (catat & verifikasi) | — |
| **T5** Serah Terima Barang | — | R (status miliknya) | C R (catat serah terima) | — |
| Kelola Akun Resepsionis | — | — | — | C R U |
| Laporan Rekap (Query Builder) | — | — | — | R |

---

## 4. Daftar Data Master & Transaksi

### Data Master
1. **M1 — Lokasi Fakultas Vokasi (`lokasis`)**: Daftar gedung aktif (`Gedung A`, `Gedung B`, `Gedung C`). Mendukung CRUD, pencarian, pagination, nonaktif (`is_active`), serta pencegahan hapus jika sudah dirujuk transaksi atau M3.
2. **M2 — Kategori Barang (`kategoris`)**: Pengelompokan jenis barang (Elektronik, Kartu & Dokumen, Tas & Dompet, Kunci, Aksesori, Botol Minum & Perlengkapan).
3. **M3 — Tempat Penyimpanan (`tempat_penyimpanans`)**: Daftar loker/lemari/meja penyimpanan yang terhubung ke gedung M1 melalui relasi `belongsTo(Lokasi::class)`. Mendukung CRUD, filter gedung, pencarian, pagination, nonaktif status, validasi unik per gedung, serta pencegahan hapus jika sudah digunakan pada T3.

### Lima Transaksi
1. **T1 — Laporan Kehilangan (`laporan_kehilangans` & `detail_laporan_kehilangans`)**: Transaksi header–detail menggunakan `DB::transaction()`. Satu kejadian kehilangan dapat memuat satu atau beberapa detail barang.
2. **T2 — Laporan Penemuan (`laporan_penemuans`)**: Pencatatan barang temuan (online oleh User maupun langsung di meja layanan oleh Resepsionis) dengan status awal `menunggu_dititipkan`.
3. **T3 — Penerimaan Titipan (`penerimaan_titipans`)**: Resepsionis mencocokkan barang temuan fisik, memilih tempat penyimpanan M3, lalu sistem mencatat gedung penitipan, akun penerima (`received_by`), dan waktu penerimaan dalam `DB::transaction()` + `lockForUpdate()`, sekaligus mengubah status temuan menjadi `tersedia_diklaim` dan mencegah penerimaan ganda.
4. **T4 — Klaim Kepemilikan (`klaims`)**: Pengajuan klaim oleh User atau pencatatan langsung oleh Resepsionis, diikuti verifikasi bukti (`disetujui` / `ditolak`) dengan batas maksimal 1 klaim disetujui per barang temuan.
5. **T5 — Serah Terima Barang (`serah_terimas`)**: Penyerahan barang untuk klaim yang disetujui, mengubah status barang menjadi `diserahkan`, klaim menjadi `selesai`, serta menutup detail laporan kehilangan yang tertaut.

---

## 5. Cara Instalasi dan Menjalankan Aplikasi

### Prasyarat
- PHP 8.2 atau lebih baru (dengan ekstensi `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `mbstring`, `openssl`)
- Composer
- PostgreSQL 14+ (berjalan di lokal)
- Git

### Langkah Instalasi (Windows PowerShell)

1. Clone repository dan masuk ke folder proyek:
   ```powershell
   git clone https://github.com/rasendryadacosta/lost-and-found-vokasi.git
   cd lost-and-found-vokasi
   ```

2. Pasang dependensi PHP dan buat file konfigurasi `.env`:
   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Buat database PostgreSQL bernama `lost_and_found_vokasi`, lalu sesuaikan pengaturan koneksi di `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=lost_and_found_vokasi
   DB_USERNAME=postgres
   DB_PASSWORD=password_postgres_anda
   ```

4. Jalankan migration dan seeder data awal:
   ```powershell
   php artisan migrate --seed
   ```

5. Jalankan server pengembangan lokal:
   ```powershell
   php artisan serve
   ```
   Buka alamat yang muncul di terminal (umumnya `http://127.0.0.1:8000`).

6. Menjalankan pengujian otomatis (PHPUnit):
   ```powershell
   php artisan test
   ```
   *(Konfigurasi bawaan `phpunit.xml` menjalankan test suite menggunakan SQLite in-memory sehingga aman dan tidak menimpa data PostgreSQL lokal).*

---

## 6. Daftar Akun Seeder

Seeder `DatabaseSeeder` mengisi seluruh role, master awal (M1–M3), contoh data transaksi demo (T2 & T3), serta akun demo berikut (seluruh akun demo menggunakan kata sandi **`password123`**):

| Role | Nama Akun | Email | Kata Sandi |
|---|---|---|---|
| **Admin** | Admin Vokasi UNAIR | `admin@vokasi.unair.ac.id` | `password123` |
| **Resepsionis** | Resepsionis Gedung A | `resepsionis.a@vokasi.unair.ac.id` | `password123` |
| **Resepsionis** | Resepsionis Gedung B | `resepsionis.b@vokasi.unair.ac.id` | `password123` |
| **Resepsionis** | Resepsionis Gedung C | `resepsionis.c@vokasi.unair.ac.id` | `password123` |
| **User** | Mahasiswa Demo 1 | `user1@vokasi.unair.ac.id` | `password123` |
| **User** | Mahasiswa Demo 2 | `user2@vokasi.unair.ac.id` | `password123` |
