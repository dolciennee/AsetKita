# AsetKita

**AsetKita** adalah aplikasi web manajemen inventaris dan peminjaman barang sekolah berbasis **Laravel 10** dan **Tailwind CSS** (Vite). Aplikasi ini menggantikan pencatatan manual agar stok barang, riwayat peminjaman, dan kondisi pengembalian tercatat rapi serta transparan.

---

## Fitur Utama

- **Alur Peminjaman Lengkap**: Pengajuan multi-barang (barang dipinjam & barang habis pakai), verifikasi oleh Staf TU (ACC / Tolak), serah terima fisik barang, pengajuan pengembalian dengan cek kondisi per barang (`baik`, `rusak_ringan`, `rusak_berat`, `hilang`), serta konfirmasi pengembalian oleh TU.
- **Kunci Stok Anti Race-Condition**: Perubahan stok dibungkus transaksi database dan `lockForUpdate` sehingga stok tidak dapat terpotong dua kali.
- **Dua Mode Peminjam**:
  - **Akun Warga Sekolah (`peminjam`)**: Identitas otomatis dari akun, punya halaman profil & riwayat peminjaman pribadi.
  - **Akun Laptop Stand By (`standby`)**: Dipakai bergantian di ruang TU/perpus; peminjam menginput NIS/NIP manual dan diverifikasi ulang saat pengembalian.
- **Manajemen Inventaris, Kategori & Akun**: CRUD aset, kategori, dan pengguna lengkap dengan proteksi soft-delete untuk menjaga histori transaksi.
- **Laporan Cetak & Export Excel (`.xlsx`)**: Cetak laporan PDF/kertas dan unduh laporan Excel 2 sheet (Daftar Inventaris & Rekap Peminjaman) tanpa dependensi eksternal tambahan.
- **Keamanan**:
  - Pembatasan login (5 percobaan gagal per menit per email & IP).
  - Registrasi mandiri menggunakan kode pendaftaran dari Staf TU (`REGISTER_CODE`).
  - Middleware pemisah hak akses petugas (`staff`) dan peminjam (`borrower`), serta security headers (`X-Frame-Options`, `X-Content-Type-Options`, dll).
  - Password seeder otomatis acak di environment `production`.

---

## Teknologi

- **Backend**: PHP ^8.1, Laravel 10
- **Frontend**: Blade, Tailwind CSS 3 (Vite), Alpine.js, Chart.js
- **Database**: MySQL (produksi/lokal), SQLite `:memory:` (automated testing)
- **Testing**: PHPUnit 10

---

## Cara Instalasi Lokal

1. **Clone repository**
   ```bash
   git clone https://github.com/kharakaury-creator/AsetKita.git
   cd AsetKita
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Salin dan konfigurasi file `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan pengaturan database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) dan opsional `REGISTER_CODE` di file `.env`.

4. **Jalankan migrasi dan seeder**
   ```bash
   php artisan migrate --seed
   ```

5. **Build aset frontend (Tailwind CSS via Vite)**
   ```bash
   npm run build
   ```
   *(Atau gunakan `npm run dev` saat pengembangan).*

6. **Jalankan server lokal**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

---

## Akun Awal (Hasil `DatabaseSeeder`)

Setiap kali menjalankan `php artisan db:seed`, sistem membuat **password acak yang berbeda untuk setiap akun** dan menampilkannya sekali di terminal (tidak ada password hardcoded di dalam repository).

| Role | Email | Keterangan |
| :--- | :--- | :--- |
| `tu` | `admin.tu@asetkita.sch.id` | Admin Operasional / Staf TU |
| `sarpras` | `sarpras.aset@asetkita.sch.id` | Manajemen Sarana & Prasarana |
| `standby` | `kiosk.standby@asetkita.sch.id` | Akun Laptop Stand By (dipakai bergantian) |
| `peminjam` | `siswa.peminjam@asetkita.sch.id` | Akun Warga Sekolah — Siswa *(non-production)* |
| `peminjam` | `guru.peminjam@asetkita.sch.id` | Akun Warga Sekolah — Guru *(non-production)* |

---

## Menjalankan Automated Test

Pengujian menggunakan SQLite in-memory sehingga tidak memengaruhi database lokal Anda.

```bash
php artisan test
```

> **Catatan (Laragon / Windows):** Jika ekstensi `pdo_sqlite` belum aktif di `php.ini`, jalankan dengan:
> ```bash
> php -d extension=pdo_sqlite -d extension=sqlite3 artisan test
> ```

---

## Lisensi

Project ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
