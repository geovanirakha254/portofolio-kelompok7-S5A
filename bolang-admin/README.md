# Bolang.com — Platform Booking Lapangan Olahraga & ERP (PHP Native + MySQL)

Proyek Kerja Praktik (KP) **Kelompok 7 — Kelas S5A, Program Studi Sistem Informasi**.

## Struktur Direktori
- `bolang/` — Portal Pelanggan (Storefront E-Commerce: Katalog, Promo/Voucher, Wishlist, Booking Anti-Bentrok, Checkout Terpadu + COD + Upload Bukti, E-Ticket QR, Cek Booking Publik, Testimoni, Blog, Tentang Kami, Kontak + Google Maps, FAQ, Syarat & Ketentuan, Kebijakan Privasi, Pengaturan Akun).
- `bolang-admin/` — Panel Admin ERP (Dashboard & 2 Grafik Tren Pendapatan Bulanan/Mingguan, Pesanan & Transaksi, Verifikasi Pembayaran, Check-In E-Ticket QR, RMA Reschedule/Refund, Lapangan & Fasilitas, Kategori Olahraga, Kuota & Peringatan Slot Penuh, Promo & Voucher, Laporan Keuangan Laba/Rugi, CRM & Segmentasi Pelanggan, Pengguna RBAC, Pengaturan Website).
- `bolang-admin/database.sql` — Skema lengkap 14 tabel MySQL + seed data awal (password sudah terenkripsi bcrypt).

## Cara Instalasi (Localhost XAMPP / Hosting InfinityFree)
1. Buat database MySQL (contoh: `bolang`), lalu impor file `bolang-admin/database.sql` melalui phpMyAdmin.
2. Salin `bolang-admin/config/database.example.php` menjadi `bolang-admin/config/database.php`, lalu sesuaikan `$DB_HOST`, `$DB_NAME`, `$DB_USER`, dan `$DB_PASS`.
3. Unggah kedua folder `bolang/` dan `bolang-admin/` ke `htdocs/` (berdampingan di root yang sama).
4. Pastikan folder `bolang-admin/uploads/` dan `bolang/uploads/proofs/` memiliki izin tulis (writable).
5. Akses:
   - Storefront User: `/bolang/` (akun demo: `budi` / `password`)
   - Panel Admin ERP: `/bolang-admin/login.php` (akun demo: `admin` / `password`, mitra: `mitra1` / `password`)

## Persiapan Unggah ke GitHub (PR 3)
File `.gitignore` sudah disertakan agar `bolang-admin/config/database.php` (kredensial asli) tidak terunggah ke repositori publik. Gunakan `config/database.example.php` dan `database.sql` untuk dokumentasi publik.

## Konfigurasi Midtrans Payment Gateway (Mode Sandbox — Kompatibel InfinityFree)
1. Buka file `bolang-admin/config/midtrans.php` (atau salin dari `midtrans.example.php`).
2. Isi `MIDTRANS_CLIENT_KEY` dengan Client Key Sandbox (`SB-Mid-client-...`) dan `MIDTRANS_SERVER_KEY` dengan Server Key Sandbox (`SB-Mid-server-...`) dari Dashboard Midtrans -> Settings -> Access Keys -> General Credentials.
3. Simpan dan unggah `bolang-admin/config/midtrans.php` ke hosting Anda (file ini otomatis diabaikan oleh `.gitignore` agar tidak bocor ke GitHub).
4. Uji checkout dengan tab **Midtrans Gateway**, bayar lewat https://simulator.sandbox.midtrans.com/, lalu klik **Cek Status Midtrans** pada Riwayat atau Admin -> Verifikasi Pembayaran.
