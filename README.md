# CONVERA 2026 — Event & Ticket Management

Platform web pengelolaan acara, pemesanan tiket, jadwal pembicara, verifikasi pembayaran, dan check-in E-Ticket QR untuk **CONVERA 2026 (Seminar Nasional Teknologi)**.

- **Static UI Preview (GitHub Pages):** https://awkwardlp.github.io/event-management/ *(hanya tampilan frontend statis; fitur backend PHP/MySQL berjalan di server lokal/hosting PHP)*

## Tech Stack

- **Backend:** PHP 8.2 (native PDO, PSR-4 autoloading via Composer)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, JavaScript (ES6), jQuery 3.7.1, Bootstrap 5.3.3, SweetAlert2
- **QR Generator:** `endroid/qr-code` v5

## Fitur Utama

- **Publik:** Beranda dengan sticky scroll-zoom hero, katalog acara & tracks, katalog tiket (accordion), filter jadwal & pembicara, serta form kontak/venue.
- **Peserta:** Registrasi & login, pemesanan tiket, upload bukti pembayaran / simulasi bayar, riwayat booking, dan E-Ticket QR siap cetak.
- **Admin:** Dashboard ringkasan KPI, manajemen event & kuota tiket, manajemen jadwal & pembicara, verifikasi pembayaran, data peserta, check-in QR, dan laporan.

## Menjalankan Secara Lokal

1. Clone repository dan masuk ke direktori project:
   ```bash
   git clone https://github.com/Awkwardlp/event-management.git
   cd event-management
   ```
2. Install dependensi PHP:
   ```bash
   composer install
   ```
3. Import database `database/convera_event_db.sql` ke MySQL/MariaDB.
4. Buat file `.env` di root project dan sesuaikan koneksi database (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
5. Jalankan server lokal:
   ```bash
   php -S 127.0.0.1:8000 -t public
   ```
6. Buka `http://127.0.0.1:8000` di browser.
