# Lost & Found Fakultas Vokasi UNAIR

Proyek UAS Pengembangan Perangkat Lunak Web untuk mencatat barang hilang dan temuan di Gedung A, Gedung B, dan Gedung C Fakultas Vokasi Universitas Airlangga. Pelapor mengisi gedung sesuai master lokasi dan mengetik detail ruangan atau area. Resepsionis bisa mencatat laporan, titipan, klaim, dan serah terima untuk orang yang datang tanpa akun. Pengambilan mengikuti gedung tempat barang dititipkan.

Repositori ini berisi starter Laravel 12 dengan Blade dan contoh konfigurasi PostgreSQL. Bagian berikut merangkum fitur yang akan dikerjakan sesuai PRD tim.

## Hak akses

| Akses | Tugas |
|---|---|
| Guest | Melihat beranda, panduan, dan ringkasan barang. |
| User | Melaporkan barang hilang atau ditemukan, mengajukan klaim, dan melihat riwayat sendiri. |
| Resepsionis | Mencatat laporan langsung, menerima titipan, memeriksa klaim, dan mencatat penyerahan. |
| Admin | Mengelola tiga data master, akses akun Resepsionis, dan rekap. |

Guest adalah akses publik sebelum login. Role akun yang disimpan di database adalah User, Resepsionis, dan Admin. Pada layanan langsung, akun Resepsionis tercatat sebagai pencatat. Data orang yang dilayani dicatat seperlunya.

## Data master dan transaksi

- **M1 Lokasi Fakultas Vokasi** berisi Gedung A, Gedung B, dan Gedung C. Detail ruangan ditulis pada laporan.
- **M2 Kategori Barang** mengelompokkan jenis barang dalam laporan dan rekap.
- **M3 Tempat Penyimpanan** menghubungkan tempat penitipan dengan gedung pada M1.

| Kode | Transaksi | Alur singkat |
|---|---|---|
| T1 | Laporan Kehilangan | Catat satu kejadian dan satu atau beberapa barang yang hilang. |
| T2 | Laporan Penemuan | Catat barang temuan yang menunggu dititipkan. |
| T3 | Penerimaan Titipan | Resepsionis menerima barang fisik dan mencatat tempat penyimpanan. |
| T4 | Klaim Kepemilikan | User mengajukan klaim atau Resepsionis mencatat klaim langsung. Resepsionis memeriksa bukti dan mencatat keputusan. |
| T5 | Serah Terima Barang | Resepsionis menyerahkan barang berdasarkan klaim yang disetujui dan menyelesaikan statusnya. |

Setiap transaksi mencatat akun pelaku, waktu, dan rujukan ke data master. Bukti klaim serta kontak dipakai untuk pencatatan dan pemeriksaan. T1 memakai header dan detail dalam `DB::transaction()`. Rekap penerimaan dan serah terima per kategori dan periode memakai Query Builder.

## Pembagian kerja

| Anggota | Bagian | Tanggung jawab tambahan |
|---|---|---|
| Alvito | M1 dan T1 | Repo, autentikasi, hak akses, dan akun demo. |
| Daffa | M2 dan T2 | Layout Blade, halaman publik, dan dashboard per role. |
| Fadhil | M3 dan T3 | ERD, pengujian otomatis, dan README. |
| Fakhri | T4 dan T5 | Rekap Query Builder dan review pull request. |

Sepakati ERD dan status sebelum membuat migration. Acuan skema database tim tersedia di [docs/ERD.md](docs/ERD.md). Setelah autentikasi dan tiga master siap, T1 dan T2 bisa dikerjakan paralel. Lanjutkan ke T3, T4, T5, dan rekap. Buat branch per tugas dan ajukan pull request ke `main` setelah bagianmu diuji.

## Menjalankan di Windows

Siapkan PHP 8.2 atau lebih baru dengan ekstensi `pdo_pgsql`, Composer, Git, dan PostgreSQL. Buka PowerShell di folder repo.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Jalankan `Copy-Item` saat membuat `.env` pertama kali. Buat database PostgreSQL lokal bernama `lost_and_found_vokasi`, lalu sesuaikan host, port, nama database, pengguna, dan kata sandinya di `.env`.

```powershell
php artisan migrate --seed
php artisan serve
```

Buka alamat yang muncul di terminal. Pengaturan dan kredensial lokal disimpan di `.env`. Pengujian bawaan memakai SQLite dalam memori dengan ekstensi `pdo_sqlite`.

## Akun Demo (Seeder)

Semua akun demo memakai kata sandi `password123`:

| Role | Email | Keterangan |
|---|---|---|
| `admin` | `admin@vokasi.unair.ac.id` | Pengelola akun resepsionis, data master, dan rekap |
| `resepsionis` | `resepsionis.a@vokasi.unair.ac.id` | Petugas layanan Gedung A |
| `resepsionis` | `resepsionis.b@vokasi.unair.ac.id` | Petugas layanan Gedung B |
| `resepsionis` | `resepsionis.c@vokasi.unair.ac.id` | Petugas layanan Gedung C |
| `user` | `user1@vokasi.unair.ac.id` | Akun pengguna demo 1 |
| `user` | `user2@vokasi.unair.ac.id` | Akun pengguna demo 2 |
