# RT17PAS

Aplikasi web manajemen RT 17 Perum Pasuruan Anggun Sejahtera (Laravel 11 + AdminLTE 3 + Sanctum + DomPDF).

## Fitur Utama

- **Autentikasi & Admin**: Login NIK/password (Sanctum token), mode Guest, manajemen user, department, role, dan permission.
- **Data Warga**: Tambah, edit, dan filter daftar warga berdasarkan status tinggal (`Stay`, `Kontrak`, `Kos`, `Singgah`).
- **Keuangan**:
  - Input dan rekap **Iuran Warga** per blok & periode tahunan (otomatis terhubung ke `tb_lpj`), detail transaksi, hapus dengan audit log (`tb_log`), serta cetak PDF.
  - Input dan laporan **LPJ** (pemasukan/pengeluaran) beserta cetak PDF laporan saldo berjalan.
- **Mobile & Guest API**: Endpoint publik/mobile untuk daftar pengurus, blok, warga, iuran warga, dan saldo bulan ini.

## Setup Lokal

1. Salin `.env.example` ke `.env` dan sesuaikan konfigurasi database MySQL.
2. Jalankan instalasi dependency:
   ```bash
   composer install
   npm install
   ```
3. Generate key dan jalankan migrasi:
   ```bash
   php artisan key:generate
   php artisan migrate
   ```
4. Jalankan server pengembangan:
   ```bash
   php artisan serve
   ```
