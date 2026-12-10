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

    lokasi {
        bigint id PK
        string nama_gedung UK "M1: Gedung A, Gedung B, Gedung C"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    kategori {
        bigint id PK
        string nama_kategori UK "M2: Elektronik, Kartu, Aksesori, dll."
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    tempat_penyimpanan {
        bigint id PK
        bigint lokasi_id FK "M3 -> M1"
        string nama_tempat "Contoh: Loker A-01, Meja Resepsionis C"
        text keterangan
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    laporan_kehilangan {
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

    detail_laporan_kehilangan {
        bigint id PK
        bigint laporan_kehilangan_id FK
        bigint kategori_id FK "M2"
        string nama_barang
        text ciri_barang
        string foto_path
        string status "terbuka | selesai"
        timestamp created_at
        timestamp updated_at
    }

    laporan_penemuan {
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

    penerimaan_titipan {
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

    klaim {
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

    serah_terima {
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
    lokasi ||--o{ tempat_penyimpanan : "memiliki"

    users ||--o{ laporan_kehilangan : "pelapor (user_id) / pencatat (recorded_by)"
    lokasi ||--o{ laporan_kehilangan : "lokasi kejadian"
    laporan_kehilangan ||--|{ detail_laporan_kehilangan : "memuat detail barang"
    kategori ||--o{ detail_laporan_kehilangan : "mengelompokkan"

    users ||--o{ laporan_penemuan : "penemu (user_id) / pencatat (recorded_by)"
    lokasi ||--o{ laporan_penemuan : "lokasi temuan"
    kategori ||--o{ laporan_penemuan : "mengelompokkan"

    laporan_penemuan ||--o| penerimaan_titipan : "diterima di pos (T3)"
    tempat_penyimpanan ||--o{ penerimaan_titipan : "disimpan di"
    lokasi ||--o{ penerimaan_titipan : "gedung penitipan"
    users ||--o{ penerimaan_titipan : "diterima oleh (received_by)"

    laporan_penemuan ||--o{ klaim : "diajukan klaim (T4)"
    detail_laporan_kehilangan ||--o{ klaim : "ditautkan opsional"
    users ||--o{ klaim : "pengklaim / pencatat / verifikator"

    klaim ||--o| serah_terima : "diselesaikan lewat (T5)"
    laporan_penemuan ||--o| serah_terima : "diserahkan sekali"
    users ||--o{ serah_terima : "diserahkan oleh (handed_over_by)"
```

---

## 2. Daftar Tabel, Fungsi, dan PIC

| Kelompok | Tabel | Keterangan | PIC |
|---|---|---|---|
| **RBAC** | `roles`, `users` | Role disimpan di database (`user`, `resepsionis`, `admin`) | Alvito |
| **M1** | `lokasi` | Gedung A, Gedung B, Gedung C (`is_active`) | Alvito |
| **M2** | `kategori` | Kategori barang untuk filter & rekap (`is_active`) | Daffa |
| **M3** | `tempat_penyimpanan` | Tempat penyimpanan per gedung (`lokasi_id` → `lokasi.id`) | Fadhil |
| **T1** | `laporan_kehilangan`, `detail_laporan_kehilangan` | Header + detail barang hilang (`DB::transaction()`) | Alvito |
| **T2** | `laporan_penemuan` | Laporan barang temuan (online atau langsung via Resepsionis) | Daffa |
| **T3** | `penerimaan_titipan` | Pencatatan barang fisik masuk pos oleh Resepsionis | Fadhil |
| **T4** | `klaim` | Pengajuan & verifikasi klaim kepemilikan | Fakhri |
| **T5** | `serah_terima` | Penyerahan barang ke pemilik & penutupan status | Fakhri |

---

## 3. Aturan Penting Skema & Status

### A. Penamaan Status yang Disepakati
1. **`laporan_penemuan.status`:**
   - `menunggu_dititipkan` *(awal saat T2 dibuat)*
   - `tersedia_diklaim` *(setelah T3 Penerimaan Titipan dicatat)*
   - `menunggu_diambil` *(setelah ada 1 klaim berstatus `disetujui` di T4)*
   - `diserahkan` *(setelah T5 Serah Terima dicatat)*
2. **`klaim.status`:**
   - `diajukan` → `disetujui` → `selesai` *(setelah T5)*, atau `diajukan` → `ditolak` *(barang tetap `tersedia_diklaim` jika belum ada klaim disetujui lain)*.
3. **`detail_laporan_kehilangan.status` & `laporan_kehilangan.status`:**
   - `terbuka` *(awal saat T1)* → `selesai` *(ketika klaim yang tertaut diselesaikan di T5; header `laporan_kehilangan` menjadi `selesai` jika semua detailnya `selesai`)*.

### B. Konvensi Teknis Bersama
- **Role & Middleware:** Nilai `roles.name` menggunakan huruf kecil `user`, `resepsionis`, `admin` dengan alias middleware `role` (contoh: `middleware('role:admin')`).
- **Layout & Flash Message:** Layout Blade menggunakan `@yield('content')` dan flash session `'success'` serta `'error'`.

### C. Penanganan Layanan Langsung (Tanpa Akun)
- Pada **T1, T2, dan T4**, kolom `user_id` bersifat **nullable** (`onDelete('set null')`) agar pelapor/penemu/pemilik yang datang langsung ke resepsionis tanpa akun tetap bisa dicatat.
- Kolom **`recorded_by`** wajib terisi `users.id`: jika User melapor/mengajukan sendiri maka berisi ID User tersebut; jika datang langsung maka berisi ID akun **Resepsionis** yang mencatat.
- Nama & kontak pihak yang dilayani disimpan langsung di kolom transaksi (`nama_pelapor`/`kontak_pelapor`, `nama_penemu`/`kontak_penemu`, `nama_pengklaim`/`kontak_pengklaim`, `nama_penerima`/`kontak_penerima`).

### D. Integritas & Pencegahan Transaksi Ganda (PostgreSQL)
- **M1–M3:** Gunakan `onDelete('restrict')` (atau cek di controller sebelum hapus) agar master yang sudah dipakai transaksi tidak bisa dihapus, dan arahkan ke nonaktifkan (`is_active = false`).
- **M3 (`tempat_penyimpanan`):** Kombinasi `(lokasi_id, nama_tempat)` diberi constraint `unique()` agar tidak ada nama loker/lemari ganda pada gedung yang sama.
- **T3 (`penerimaan_titipan`):** `laporan_penemuan_id` diberi constraint `unique()` sehingga satu temuan hanya bisa diterima satu kali.
- **T4 (`klaim`):** Satu barang temuan hanya boleh memiliki maksimal **1 klaim disetujui** (`disetujui` / `selesai`). Di PostgreSQL, selain validasi + `lockForUpdate()` di dalam `DB::transaction()`, gunakan *partial unique index*:
  ```sql
  CREATE UNIQUE INDEX klaims_one_approved_per_temuan
  ON klaim (laporan_penemuan_id)
  WHERE status IN ('disetujui', 'selesai');
  ```
- **T5 (`serah_terima`):** `klaim_id` dan `laporan_penemuan_id` masing-masing diberi constraint `unique()` untuk mencegah serah terima ganda.

---

## 4. Urutan Eksekusi Migration
Agar foreign key tidak error saat `php artisan migrate`, urutkan pembuatan/timestamp migration sebagai berikut:
1. `roles` & perubahan `users` (`role_id`, `phone`, `is_active`) — **Alvito**
2. `lokasi` (M1) — **Alvito**
3. `kategori` (M2) — **Daffa**
4. `tempat_penyimpanan` (M3, butuh `lokasi`) — **Fadhil**
5. `laporan_kehilangan` & `detail_laporan_kehilangan` (T1, butuh `users`, `lokasi`, `kategori`) — **Alvito**
6. `laporan_penemuan` (T2, butuh `users`, `lokasi`, `kategori`) — **Daffa**
7. `penerimaan_titipan` (T3, butuh `laporan_penemuan`, `tempat_penyimpanan`, `lokasi`, `users`) — **Fadhil**
8. `klaim` (T4, butuh `laporan_penemuan`, `detail_laporan_kehilangan`, `users`) — **Fakhri**
9. `serah_terima` (T5, butuh `klaim`, `laporan_penemuan`, `users`) — **Fakhri**
