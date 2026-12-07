# ERD & Skema Database — Lost & Found Fakultas Vokasi UNAIR

Dokumen ini menjadi acuan bersama tim (Alvito, Daffa, Fadhil, Fakhri) sebelum membuat migration Laravel di PostgreSQL. Seluruh entitas, kolom, relasi, dan status disusun mengikuti [PRD Lost and Found Fakultas Vokasi UNAIR](../README.md) dan ketentuan UAS.

---

## 1. Diagram ERD

```mermaid
erDiagram
    roles {
        bigint id PK
        string name UK "user | resepsionis | admin"
        string description
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string phone
        string password
        boolean is_active
        timestamp email_verified_at
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    lokasis {
        bigint id PK
        string nama_gedung UK "M1: Gedung A, Gedung B, Gedung C"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    kategoris {
        bigint id PK
        string nama_kategori UK "M2: Elektronik, Kartu, Aksesori, dll."
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    tempat_penyimpanans {
        bigint id PK
        bigint lokasi_id FK "M3 -> M1"
        string nama_tempat "Contoh: Loker A-01, Meja Resepsionis C"
        text keterangan
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    laporan_kehilangans {
        bigint id PK
        bigint user_id FK "Nullable jika pelapor tanpa akun"
        bigint recorded_by FK "Akun User atau Resepsionis pencatat"
        bigint lokasi_id FK "M1 Gedung kejadian"
        string detail_lokasi "Ruangan/area diketik manual"
        timestamp waktu_kejadian
        string nama_pelapor
        string kontak_pelapor
        text catatan
        string status "terbuka | selesai"
        timestamp created_at
        timestamp updated_at
    }

    detail_laporan_kehilangans {
        bigint id PK
        bigint laporan_kehilangan_id FK
        bigint kategori_id FK "M2"
        string nama_barang
        text ciri_barang
        string status "terbuka | selesai"
        timestamp created_at
        timestamp updated_at
    }

    laporan_penemuans {
        bigint id PK
        bigint user_id FK "Nullable jika penemu tanpa akun"
        bigint recorded_by FK "Akun User atau Resepsionis pencatat"
        bigint lokasi_id FK "M1 Gedung temuan"
        bigint kategori_id FK "M2"
        string nama_barang
        text deskripsi
        string detail_lokasi "Ruangan/area diketik manual"
        timestamp waktu_ditemukan
        string foto_path
        string nama_penemu
        string kontak_penemu
        string status "menunggu_dititipkan | tersedia_diklaim | menunggu_diambil | diserahkan"
        timestamp created_at
        timestamp updated_at
    }

    penerimaan_titipans {
        bigint id PK
        bigint laporan_penemuan_id FK,UK "1 laporan temuan = 1 penerimaan"
        bigint tempat_penyimpanan_id FK "M3"
        bigint lokasi_id FK "M1 Gedung penitipan"
        bigint received_by FK "Akun Resepsionis penerima"
        timestamp waktu_penerimaan
        text catatan
        timestamp created_at
        timestamp updated_at
    }

    klaims {
        bigint id PK
        bigint laporan_penemuan_id FK
        bigint detail_laporan_kehilangan_id FK "Nullable, tautan opsional ke T1"
        bigint user_id FK "Nullable jika pemilik tanpa akun"
        bigint recorded_by FK "User pengaju atau Resepsionis pencatat"
        string nama_pengklaim
        string kontak_pengklaim
        text ciri_khusus_bukti
        string foto_bukti_path
        string status "diajukan | disetujui | ditolak | selesai"
        bigint verified_by FK "Nullable, Resepsionis pemeriksa"
        timestamp waktu_verifikasi
        text catatan_pemeriksaan
        timestamp created_at
        timestamp updated_at
    }

    serah_terimas {
        bigint id PK
        bigint klaim_id FK,UK "1 klaim disetujui = 1 serah terima"
        bigint laporan_penemuan_id FK,UK "Cegah serah terima ganda"
        bigint handed_over_by FK "Akun Resepsionis penyerah"
        string nama_penerima
        string kontak_penerima
        timestamp waktu_serah_terima
        text catatan
        timestamp created_at
        timestamp updated_at
    }

    roles ||--o{ users : "memiliki"
    lokasis ||--o{ tempat_penyimpanans : "memiliki"

    users ||--o{ laporan_kehilangans : "pelapor (user_id) / pencatat (recorded_by)"
    lokasis ||--o{ laporan_kehilangans : "lokasi kejadian"
    laporan_kehilangans ||--|{ detail_laporan_kehilangans : "memuat detail barang"
    kategoris ||--o{ detail_laporan_kehilangans : "mengelompokkan"

    users ||--o{ laporan_penemuans : "penemu (user_id) / pencatat (recorded_by)"
    lokasis ||--o{ laporan_penemuans : "lokasi temuan"
    kategoris ||--o{ laporan_penemuans : "mengelompokkan"

    laporan_penemuans ||--o| penerimaan_titipans : "diterima di pos (T3)"
    tempat_penyimpanans ||--o{ penerimaan_titipans : "disimpan di"
    lokasis ||--o{ penerimaan_titipans : "gedung penitipan"
    users ||--o{ penerimaan_titipans : "diterima oleh (received_by)"

    laporan_penemuans ||--o{ klaims : "diajukan klaim (T4)"
    detail_laporan_kehilangans ||--o{ klaims : "ditautkan opsional"
    users ||--o{ klaims : "pengklaim / pencatat / verifikator"

    klaims ||--o| serah_terimas : "diselesaikan lewat (T5)"
    laporan_penemuans ||--o| serah_terimas : "diserahkan sekali"
    users ||--o{ serah_terimas : "diserahkan oleh (handed_over_by)"
```

---

## 2. Daftar Tabel, Fungsi, dan PIC

| Kelompok | Tabel | Keterangan | PIC |
|---|---|---|---|
| **RBAC** | `roles`, `users` | Role disimpan di database (`user`, `resepsionis`, `admin`) | Alvito |
| **M1** | `lokasis` | Gedung A, Gedung B, Gedung C (`is_active`) | Alvito |
| **M2** | `kategoris` | Kategori barang untuk filter & rekap (`is_active`) | Daffa |
| **M3** | `tempat_penyimpanans` | Tempat penyimpanan per gedung (`lokasi_id` → `lokasis.id`) | Fadhil |
| **T1** | `laporan_kehilangans`, `detail_laporan_kehilangans` | Header + detail barang hilang (`DB::transaction()`) | Alvito |
| **T2** | `laporan_penemuans` | Laporan barang temuan (online atau langsung via Resepsionis) | Daffa |
| **T3** | `penerimaan_titipans` | Pencatatan barang fisik masuk pos oleh Resepsionis | Fadhil |
| **T4** | `klaims` | Pengajuan & verifikasi klaim kepemilikan | Fakhri |
| **T5** | `serah_terimas` | Penyerahan barang ke pemilik & penutupan status | Fakhri |

---

## 3. Aturan Penting Skema & Status

### A. Penamaan Status yang Disepakati
1. **`laporan_penemuans.status`:**
   - `menunggu_dititipkan` *(awal saat T2 dibuat)*
   - `tersedia_diklaim` *(setelah T3 Penerimaan Titipan dicatat)*
   - `menunggu_diambil` *(setelah ada 1 klaim berstatus `disetujui` di T4)*
   - `diserahkan` *(setelah T5 Serah Terima dicatat)*
2. **`klaims.status`:**
   - `diajukan` → `disetujui` → `selesai` *(setelah T5)*, atau `diajukan` → `ditolak` *(barang tetap `tersedia_diklaim` jika belum ada klaim disetujui lain)*.
3. **`detail_laporan_kehilangans.status` & `laporan_kehilangans.status`:**
   - `terbuka` *(awal saat T1)* → `selesai` *(ketika klaim yang tertaut diselesaikan di T5; header `laporan_kehilangans` menjadi `selesai` jika semua detailnya `selesai`)*.

### B. Konvensi Teknis Bersama
- **Role & Middleware:** Nilai `roles.name` menggunakan huruf kecil `user`, `resepsionis`, `admin` dengan alias middleware `role` (contoh: `middleware('role:admin')`).
- **Layout & Flash Message:** Layout Blade menggunakan `@yield('content')` dan flash session `'success'` serta `'error'`.

### C. Penanganan Layanan Langsung (Tanpa Akun)
- Pada **T1, T2, dan T4**, kolom `user_id` bersifat **nullable** (`onDelete('set null')`) agar pelapor/penemu/pemilik yang datang langsung ke resepsionis tanpa akun tetap bisa dicatat.
- Kolom **`recorded_by`** wajib terisi `users.id`: jika User melapor/mengajukan sendiri maka berisi ID User tersebut; jika datang langsung maka berisi ID akun **Resepsionis** yang mencatat.
- Nama & kontak pihak yang dilayani disimpan langsung di kolom transaksi (`nama_pelapor`/`kontak_pelapor`, `nama_penemu`/`kontak_penemu`, `nama_pengklaim`/`kontak_pengklaim`, `nama_penerima`/`kontak_penerima`).

### D. Integritas & Pencegahan Transaksi Ganda (PostgreSQL)
- **M1–M3:** Gunakan `onDelete('restrict')` (atau cek di controller sebelum hapus) agar master yang sudah dipakai transaksi tidak bisa dihapus, dan arahkan ke nonaktifkan (`is_active = false`).
- **M3 (`tempat_penyimpanans`):** Kombinasi `(lokasi_id, nama_tempat)` diberi constraint `unique()` agar tidak ada nama loker/lemari ganda pada gedung yang sama.
- **T3 (`penerimaan_titipans`):** `laporan_penemuan_id` diberi constraint `unique()` sehingga satu temuan hanya bisa diterima satu kali.
- **T4 (`klaims`):** Satu barang temuan hanya boleh memiliki maksimal **1 klaim disetujui** (`disetujui` / `selesai`). Di PostgreSQL, selain validasi + `lockForUpdate()` di dalam `DB::transaction()`, gunakan *partial unique index*:
  ```sql
  CREATE UNIQUE INDEX klaims_one_approved_per_temuan
  ON klaims (laporan_penemuan_id)
  WHERE status IN ('disetujui', 'selesai');
  ```
- **T5 (`serah_terimas`):** `klaim_id` dan `laporan_penemuan_id` masing-masing diberi constraint `unique()` untuk mencegah serah terima ganda.

---

## 4. Urutan Eksekusi Migration
Agar foreign key tidak error saat `php artisan migrate`, urutkan pembuatan/timestamp migration sebagai berikut:
1. `roles` & perubahan `users` (`role_id`, `phone`, `is_active`) — **Alvito**
2. `lokasis` (M1) — **Alvito**
3. `kategoris` (M2) — **Daffa**
4. `tempat_penyimpanans` (M3, butuh `lokasis`) — **Fadhil**
5. `laporan_kehilangans` & `detail_laporan_kehilangans` (T1, butuh `users`, `lokasis`, `kategoris`) — **Alvito**
6. `laporan_penemuans` (T2, butuh `users`, `lokasis`, `kategoris`) — **Daffa**
7. `penerimaan_titipans` (T3, butuh `laporan_penemuans`, `tempat_penyimpanans`, `lokasis`, `users`) — **Fadhil**
8. `klaims` (T4, butuh `laporan_penemuans`, `detail_laporan_kehilangans`, `users`) — **Fakhri**
9. `serah_terimas` (T5, butuh `klaims`, `laporan_penemuans`, `users`) — **Fakhri**
