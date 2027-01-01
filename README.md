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

## Telegram Bot

Bot menerima pesan melalui webhook. Telegram memerlukan URL HTTPS publik yang
mengarah ke aplikasi Laravel yang memproses webhook.

1. Atur variabel berikut di environment aplikasi:
   ```dotenv
   APP_URL=https://domain-publik-anda
   TELEGRAM_BOT_TOKEN=token-dari-BotFather
   TELEGRAM_WEBHOOK_SECRET=secret-acak
   TELEGRAM_MONTHLY_FEE=15000
   ```
   `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_WEBHOOK_SECRET` harus tersedia pada runtime
   aplikasi yang menerima webhook. Mengubah `.env` lokal tidak mengubah environment
   aplikasi hosting.
2. Pastikan URL publik memakai HTTPS. Jika Laravel berjalan lokal, arahkan tunnel
   HTTPS ke aplikasi lokal dan gunakan URL tunnel sebagai `APP_URL`.
3. Bersihkan config cache pada runtime aplikasi, lalu daftarkan webhook:
   ```bash
   php artisan config:clear
   php artisan telegram:set-webhook
   ```
   Command memverifikasi endpoint publik setelah mendaftarkan webhook.
4. Buka bot di Telegram lalu kirim `/start`. Masukkan data dalam satu baris:
   ```text
   08100000000 - A00/00
   ```
   Setelah input iuran berhasil, chat Telegram terdaftar pada blok tersebut menerima
   tanggal pembayaran, periode yang tersimpan, blok rumah, dan total nominal.
   Warga yang sudah terdaftar juga mendapat menu untuk cek tagihan, melihat riwayat
   dan status iuran tahun berjalan, serta melihat nomor telepon pengurus aktif.
   Tagihan dihitung dari periode tahun berjalan yang belum dibayar dikalikan
   `TELEGRAM_MONTHLY_FEE` (default Rp15.000 per bulan).
