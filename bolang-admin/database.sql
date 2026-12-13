-- =====================================================================
-- BOLANG.COM — COMPLETE DATABASE SCHEMA & SEED DATA (PHP Native + MySQL)
-- Kelompok 7 Kelas S5A - Program Studi Sistem Informasi
-- Kompatibel dengan MySQL 5.7+ / 8.0+ dan MariaDB (XAMPP & InfinityFree)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS bolang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bolang;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS crm_interactions;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS rma_requests;
DROP TABLE IF EXISTS testimonials;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS blog_posts;
DROP TABLE IF EXISTS vouchers;
DROP TABLE IF EXISTS site_settings;
DROP TABLE IF EXISTS booking_details;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS facilities;
DROP TABLE IF EXISTS courts;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Pengguna & Administrator (RBAC: user, mitra, admin)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NULL,
  team_name VARCHAR(100) NULL,
  notif_email TINYINT(1) NOT NULL DEFAULT 1,
  notif_wa TINYINT(1) NOT NULL DEFAULT 1,
  role ENUM('user','mitra','admin') NOT NULL DEFAULT 'user',
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Kategori Olahraga
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  icon VARCHAR(20) NOT NULL DEFAULT '🏟️',
  description VARCHAR(255) NULL,
  image_url VARCHAR(255) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Tabel Lapangan (Produk / Service)
CREATE TABLE courts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  type VARCHAR(50) NOT NULL,
  price_per_hour DECIMAL(12,0) NOT NULL,
  location VARCHAR(255) NOT NULL,
  rating DECIMAL(2,1) DEFAULT 4.8,
  image_url VARCHAR(255) NULL,
  daily_quota INT NOT NULL DEFAULT 16,
  status ENUM('active','maintenance') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Tabel Fasilitas Lapangan
CREATE TABLE facilities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  court_id INT NOT NULL,
  facility_name VARCHAR(100) NOT NULL,
  FOREIGN KEY (court_id) REFERENCES courts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Tabel Promo & Voucher Diskon
CREATE TABLE vouchers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(12,0) NOT NULL,
  min_transaction DECIMAL(12,0) NOT NULL DEFAULT 0,
  valid_from DATE NOT NULL,
  valid_until DATE NOT NULL,
  quota INT NOT NULL DEFAULT 100,
  used_count INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Tabel Transaksi Booking (termasuk Digital Fulfillment & Payment Proof)
CREATE TABLE bookings (
  id VARCHAR(20) PRIMARY KEY,
  user_id INT NOT NULL,
  court_id INT NOT NULL,
  booking_date DATE NOT NULL,
  team_name VARCHAR(100) NULL,
  subtotal DECIMAL(12,0) NOT NULL DEFAULT 0,
  admin_fee DECIMAL(12,0) NOT NULL DEFAULT 5000,
  discount_amount DECIMAL(12,0) NOT NULL DEFAULT 0,
  voucher_code VARCHAR(30) NULL,
  total_amount DECIMAL(12,0) NOT NULL,
  payment_method VARCHAR(60) NULL,
  payment_proof VARCHAR(255) NULL,
  snap_token VARCHAR(255) NULL,
  midtrans_status VARCHAR(40) NULL,
  status ENUM('Pending','Berhasil','Dibatalkan') NOT NULL DEFAULT 'Pending',
  checkin_status ENUM('Belum Check-In','Sudah Check-In','Selesai') NOT NULL DEFAULT 'Belum Check-In',
  checked_in_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (court_id) REFERENCES courts(id) ON DELETE RESTRICT,
  INDEX idx_booking_date (booking_date),
  INDEX idx_booking_status (status)
) ENGINE=InnoDB;

-- 7. Tabel Detail Slot Waktu Booking
CREATE TABLE booking_details (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id VARCHAR(20) NOT NULL,
  time_slot VARCHAR(20) NOT NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  INDEX idx_booking_slot (booking_id, time_slot)
) ENGINE=InnoDB;

-- 8. Tabel Wishlist Lapangan Favorit
CREATE TABLE wishlists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  court_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_court (user_id, court_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (court_id) REFERENCES courts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Tabel Testimoni & Ulasan Pelanggan
CREATE TABLE testimonials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  customer_name VARCHAR(100) NOT NULL,
  court_id INT NULL,
  rating TINYINT NOT NULL DEFAULT 5,
  review TEXT NOT NULL,
  status ENUM('published','hidden') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (court_id) REFERENCES courts(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. Tabel Blog / Berita Olahraga
CREATE TABLE blog_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  category VARCHAR(50) NOT NULL DEFAULT 'Tips Olahraga',
  thumbnail VARCHAR(255) NULL,
  excerpt VARCHAR(300) NOT NULL,
  content TEXT NOT NULL,
  published_at DATE NOT NULL,
  status ENUM('published','draft') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 11. Tabel Pengembalian & Penukaran (RMA: Refund & Reschedule)
CREATE TABLE rma_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id VARCHAR(20) NOT NULL,
  user_id INT NOT NULL,
  request_type ENUM('Reschedule','Refund') NOT NULL,
  requested_date DATE NULL,
  requested_slots VARCHAR(255) NULL,
  reason TEXT NOT NULL,
  admin_note VARCHAR(255) NULL,
  status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Tabel Pengeluaran Operasional (Untuk Laporan Keuangan Laba/Rugi)
CREATE TABLE expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expense_date DATE NOT NULL,
  category VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(12,0) NOT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_expense_date (expense_date)
) ENGINE=InnoDB;

-- 13. Tabel CRM (Log Interaksi, Leads, Pesan Kontak & Follow-up)
CREATE TABLE crm_interactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  contact_name VARCHAR(100) NOT NULL,
  contact_email VARCHAR(100) NULL,
  channel ENUM('Website Contact','WhatsApp','Telepon','Email','Walk-in') NOT NULL DEFAULT 'Website Contact',
  subject VARCHAR(150) NOT NULL,
  notes TEXT NOT NULL,
  follow_up_status ENUM('Baru','Diproses','Selesai') NOT NULL DEFAULT 'Baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 14. Tabel Pengaturan Website (Dynamic Storefront Config)
CREATE TABLE site_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- SEED DATA AWAL
-- Login default: admin / password  |  mitra1 / password  |  budi / password
-- (Password menggunakan bcrypt hash dari PHP password_hash())
-- =====================================================================

INSERT INTO users (username, email, password, full_name, phone, team_name, role) VALUES
('admin', 'admin@bolang.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Bolang', '081200000001', 'Tim Pengelola', 'admin'),
('mitra1', 'mitra@bolang.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mitra Arena Hijau', '081200000002', 'Arena Hijau FC', 'mitra'),
('budi', 'budi@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Santoso', '081200000003', 'Garuda Kemang FC', 'user'),
('sari', 'sari@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sari Wulandari', '081200000004', 'Smash Club Jaksel', 'user'),
('dimas', 'dimas@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dimas Pratama', '081200000005', 'Pejaten Padel Squad', 'user'),
('nabila', 'nabila@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nabila Putri', '081200000006', 'Tebet Runners', 'user');

INSERT INTO categories (name, icon, description, image_url, status) VALUES
('Futsal', '⚽', 'Lapangan futsal indoor interlock & rumput sintetis standar nasional.', 'assets/img/courts/futsal-1.jpg', 'active'),
('Badminton', '🏸', 'Lapangan bulu tangkis karpet BWF dengan pencahayaan anti-silau.', 'assets/img/courts/badminton-1.jpg', 'active'),
('Padel', '🎾', 'Lapangan padel kaca tempered indoor/semi-outdoor berstandar internasional.', 'assets/img/courts/padel-1.jpg', 'active'),
('Mini Soccer', '⚽', 'Lapangan mini soccer 7v7 rumput sintetis FIFA Quality dengan lampu sorot LED.', 'assets/img/courts/minisoc-1.jpg', 'active');

INSERT INTO courts (name, type, price_per_hour, location, rating, image_url, status) VALUES
('Arena Hijau Futsal Kemang 1', 'Futsal', 150000, 'Kemang, Jakarta Selatan', 4.8, 'assets/img/courts/futsal-1.jpg', 'active'),
('Arena Hijau Futsal Kemang 2', 'Futsal', 150000, 'Kemang, Jakarta Selatan', 4.7, 'assets/img/courts/futsal-2.jpg', 'active'),
('Tebet Futsal Arena A', 'Futsal', 165000, 'Tebet, Jakarta Selatan', 4.9, 'assets/img/courts/futsal-3.jpg', 'active'),
('Cilandak Indoor Futsal B', 'Futsal', 160000, 'Cilandak, Jakarta Selatan', 4.8, 'assets/img/courts/futsal-4.jpg', 'active'),
('GOR Smash Badminton Tebet 1', 'Badminton', 65000, 'Tebet, Jakarta Selatan', 4.8, 'assets/img/courts/badminton-1.jpg', 'active'),
('GOR Smash Badminton Tebet 2', 'Badminton', 65000, 'Tebet, Jakarta Selatan', 4.7, 'assets/img/courts/badminton-2.jpg', 'active'),
('Fatmawati Badminton Hall A', 'Badminton', 75000, 'Fatmawati, Jakarta Selatan', 4.9, 'assets/img/courts/badminton-3.jpg', 'active'),
('Pejaten Badminton Center B', 'Badminton', 70000, 'Pejaten, Jakarta Selatan', 4.7, 'assets/img/courts/badminton-4.jpg', 'active'),
('The Field Pejaten - Padel Court 1', 'Padel', 350000, 'Pejaten, Jakarta Selatan', 4.9, 'assets/img/courts/padel-1.jpg', 'active'),
('The Field Pejaten - Padel Court 2', 'Padel', 350000, 'Pejaten, Jakarta Selatan', 4.8, 'assets/img/courts/padel-2.jpg', 'active'),
('Kemang Padel Club - Indoor 1', 'Padel', 380000, 'Kemang, Jakarta Selatan', 4.9, 'assets/img/courts/padel-3.jpg', 'active'),
('Cilandak Padel House - Court 2', 'Padel', 340000, 'Cilandak, Jakarta Selatan', 4.8, 'assets/img/courts/padel-4.jpg', 'active'),
('The Field Pejaten - Mini Soccer A', 'Mini Soccer', 650000, 'Pejaten, Jakarta Selatan', 4.9, 'assets/img/courts/minisoc-1.jpg', 'active'),
('The Field Pejaten - Mini Soccer B', 'Mini Soccer', 650000, 'Pejaten, Jakarta Selatan', 4.8, 'assets/img/courts/minisoc-2.jpg', 'active'),
('Kemang Rooftop Mini Soccer', 'Mini Soccer', 700000, 'Kemang, Jakarta Selatan', 4.9, 'assets/img/courts/minisoc-3.jpg', 'active'),
('Cilandak Green Mini Soccer', 'Mini Soccer', 620000, 'Cilandak, Jakarta Selatan', 4.8, 'assets/img/courts/minisoc-4.jpg', 'active');

INSERT INTO facilities (court_id, facility_name) VALUES
(1,'Lampu LED Pro'),(1,'Locker Room'),(1,'Parkir Luas'),(1,'Kantin & Mushola'),
(2,'Lampu LED Pro'),(2,'Locker Room'),(2,'Parkir Luas'),
(3,'Lantai Interlock'),(3,'AC & Ventilasi'),(3,'Tribun Penonton'),
(4,'Lantai Interlock'),(4,'Shower Room'),(4,'Parkir Luas'),
(5,'Karpet BWF'),(5,'Lampu Anti-Silau'),(5,'Sewa Raket'),
(6,'Karpet BWF'),(6,'Lampu Anti-Silau'),(6,'Parkir Luas'),
(7,'Karpet BWF'),(7,'Ruang Ganti'),(7,'Kantin'),
(8,'Karpet BWF'),(8,'Parkir Luas'),
(9,'Sewa Raket Padel'),(9,'Lampu LED Indoor'),(9,'Shower & Locker Room'),(9,'Cafe & Lounge'),
(10,'Sewa Raket Padel'),(10,'Lampu LED Indoor'),(10,'Shower & Locker Room'),
(11,'Sewa Raket Padel'),(11,'AC Indoor'),(11,'Parkir VIP'),
(12,'Sewa Raket Padel'),(12,'Lampu LED'),(12,'Parkir Luas'),
(13,'Rumput Sintetis FIFA'),(13,'Lampu Sorot LED'),(13,'Bench & Ruang Ganti'),(13,'Parkir Luas'),
(14,'Rumput Sintetis FIFA'),(14,'Lampu Sorot LED'),(14,'Bench & Ruang Ganti'),
(15,'Rumput Sintetis FIFA'),(15,'Rooftop View'),(15,'Cafe & Lounge'),
(16,'Rumput Sintetis FIFA'),(16,'Lampu Sorot LED'),(16,'Parkir Luas');

INSERT INTO vouchers (code, title, description, discount_type, discount_value, min_transaction, valid_from, valid_until, quota, used_count, status) VALUES
('BOLANG10', 'Diskon Member Baru 10%', 'Potongan 10% untuk semua cabang olahraga di Jakarta Selatan minimal transaksi Rp 100.000.', 'percent', 10, 100000, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 90 DAY, 200, 12, 'active'),
('PADEL50K', 'Promo Padel Hemat Rp 50.000', 'Potongan langsung Rp 50.000 untuk penyewaan lapangan Padel minimal Rp 300.000.', 'fixed', 50000, 300000, CURDATE() - INTERVAL 15 DAY, CURDATE() + INTERVAL 60 DAY, 100, 5, 'active'),
('MINISOC15', 'Weekend Mini Soccer 15%', 'Diskon 15% khusus booking Mini Soccer minimal Rp 500.000.', 'percent', 15, 500000, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 60 DAY, 50, 3, 'active');

INSERT INTO bookings (id, user_id, court_id, booking_date, team_name, subtotal, admin_fee, discount_amount, voucher_code, total_amount, payment_method, status, checkin_status) VALUES
('BOL-8901', 3, 1, CURDATE() - INTERVAL 45 DAY, 'Garuda Kemang FC', 300000, 5000, 0, NULL, 305000, 'Transfer Bank (BCA)', 'Berhasil', 'Selesai'),
('BOL-8902', 4, 5, CURDATE() - INTERVAL 28 DAY, 'Smash Club Jaksel', 130000, 5000, 0, NULL, 135000, 'E-Wallet (GoPay)', 'Berhasil', 'Selesai'),
('BOL-8903', 5, 9, CURDATE() - INTERVAL 14 DAY, 'Pejaten Padel Squad', 700000, 5000, 50000, 'PADEL50K', 655000, 'QRIS Instant', 'Berhasil', 'Selesai'),
('BOL-8904', 3, 13, CURDATE() - INTERVAL 6 DAY, 'Garuda Kemang FC', 650000, 5000, 0, NULL, 655000, 'QRIS Instant', 'Berhasil', 'Sudah Check-In'),
('BOL-8905', 4, 3, CURDATE() - INTERVAL 2 DAY, 'Smash Club Jaksel', 165000, 5000, 0, NULL, 170000, 'Transfer Bank (Mandiri)', 'Pending', 'Belum Check-In'),
('BOL-8906', 6, 7, CURDATE() + INTERVAL 1 DAY, 'Tebet Runners', 150000, 5000, 15000, 'BOLANG10', 140000, 'QRIS Instant', 'Berhasil', 'Belum Check-In'),
('BOL-8907', 5, 11, CURDATE(), 'Pejaten Padel Squad', 380000, 5000, 0, NULL, 385000, 'Bayar di Venue (COD)', 'Pending', 'Belum Check-In'),
('BOL-8908', 3, 2, CURDATE() - INTERVAL 1 DAY, 'Garuda Kemang FC', 150000, 5000, 0, NULL, 155000, 'QRIS Instant', 'Dibatalkan', 'Belum Check-In');

INSERT INTO booking_details (booking_id, time_slot) VALUES
('BOL-8901', '19:00 - 20:00'), ('BOL-8901', '20:00 - 21:00'),
('BOL-8902', '18:00 - 19:00'), ('BOL-8902', '19:00 - 20:00'),
('BOL-8903', '17:00 - 18:00'), ('BOL-8903', '18:00 - 19:00'),
('BOL-8904', '20:00 - 21:00'),
('BOL-8905', '19:00 - 20:00'),
('BOL-8906', '16:00 - 17:00'), ('BOL-8906', '17:00 - 18:00'),
('BOL-8907', '19:00 - 20:00'),
('BOL-8908', '17:00 - 18:00');

INSERT INTO wishlists (user_id, court_id) VALUES
(3, 9), (3, 13), (4, 5), (5, 11);

INSERT INTO testimonials (user_id, customer_name, court_id, rating, review, status) VALUES
(3, 'Budi Santoso', 1, 5, 'Lapangan interlock sangat rapi, pencahayaan terang, dan booking lewat Bolang.com langsung dapat E-Ticket QR tanpa antre.', 'published'),
(4, 'Sari Wulandari', 5, 5, 'Karpet badminton bersih dan tidak licin. Proses pilih jadwal slot anti-bentrok sangat membantu tim kami.', 'published'),
(5, 'Dimas Pratama', 9, 5, 'Padel Court Pejaten keren banget! Pakai voucher PADEL50K langsung kepotong otomatis saat checkout.', 'published'),
(6, 'Nabila Putri', 13, 4, 'Rumput sintetis Mini Soccer empuk dan parkir luas. Fitur cek status booking sangat praktis dibagikan ke anggota tim.', 'published');

INSERT INTO blog_posts (title, slug, category, thumbnail, excerpt, content, published_at, status) VALUES
('Tips Memilih Lapangan Padel Terbaik di Jakarta Selatan', 'tips-memilih-lapangan-padel-jakarta-selatan', 'Padel', 'assets/img/courts/padel-1.jpg', 'Panduan memilih lapangan padel indoor maupun outdoor dengan kaca tempered dan pencahayaan standar internasional.', 'Olahraga padel semakin populer di Jakarta Selatan. Saat memilih lapangan, perhatikan kualitas rumput sintetis berpasir halus, tinggi plafon minimal 8 meter untuk arena indoor, serta pencahayaan LED yang merata agar bola tidak menyilaukan mata. Di Bolang.com, seluruh mitra lapangan padel telah melalui kurasi kualitas fasilitas termasuk penyewaan raket dan ruang bilas yang bersih.', CURDATE() - INTERVAL 12 DAY, 'published'),
('Panduan Pemanasan 10 Menit Sebelum Bermain Mini Soccer', 'panduan-pemanasan-mini-soccer', 'Kesehatan', 'assets/img/courts/minisoc-1.jpg', 'Kurangi risiko cedera hamstring dan engkel dengan rutinitas dynamic stretching sebelum kick-off.', 'Bermain mini soccer 7v7 menuntut sprint pendek berulang yang membebani otot paha dan pergelangan kaki. Lakukan jogging ringan 3 menit, dilanjutkan leg swings, high knees, butt kicks, dan lunges dengan rotasi tubuh. Pastikan juga memilih sepatu turf (TF) yang sesuai dengan rumput sintetis agar traksi tetap stabil.', CURDATE() - INTERVAL 6 DAY, 'published'),
('Cara Mengatur Jadwal Rutin Sparring Futsal Tanpa Bentrok', 'atur-jadwal-sparring-futsal-anti-bentrok', 'Komunitas', 'assets/img/courts/futsal-1.jpg', 'Manfaatkan sistem reservasi real-time dan E-Ticket QR untuk mengelola latihan rutin komunitas Anda.', 'Koordinasi jadwal futsal sering terkendala miskomunikasi jam main atau slot lapangan yang tiba-tiba penuh. Dengan Bolang.com, kapten tim dapat memantau ketersediaan slot secara real-time, menyimpan lapangan favorit di Wishlist, serta membagikan kode booking BOL-xxxx agar seluruh anggota tim bisa mengecek status jadwal secara transparan.', CURDATE() - INTERVAL 2 DAY, 'published');

INSERT INTO rma_requests (booking_id, user_id, request_type, requested_date, requested_slots, reason, admin_note, status) VALUES
('BOL-8906', 6, 'Reschedule', CURDATE() + INTERVAL 3 DAY, '18:00 - 19:00, 19:00 - 20:00', 'Beberapa anggota tim berhalangan di jam sore, mohon pindah ke jam malam.', NULL, 'Menunggu');

INSERT INTO expenses (expense_date, category, description, amount, created_by) VALUES
(CURDATE() - INTERVAL 35 DAY, 'Utilitas', 'Tagihan Listrik & Lampu Sorot LED Arena', 320000, 1),
(CURDATE() - INTERVAL 20 DAY, 'Perawatan', 'Pembersihan & Maintenance Rumput Sintetis', 250000, 1),
(CURDATE() - INTERVAL 7 DAY, 'Operasional', 'Perlengkapan Kebersihan & Air Minum Venue', 145000, 1),
(CURDATE() - INTERVAL 2 DAY, 'Pemasaran', 'Promosi Digital & Subsidi Voucher Member', 120000, 1);

INSERT INTO crm_interactions (user_id, contact_name, contact_email, channel, subject, notes, follow_up_status) VALUES
(3, 'Budi Santoso', 'budi@example.com', 'WhatsApp', 'Kerja Sama Booking Rutin Mingguan', 'Tim Garuda Kemang FC berminat booking rutin tiap Jumat malam 2 jam.', 'Diproses'),
(5, 'Dimas Pratama', 'dimas@example.com', 'Website Contact', 'Tanya Sewa Raket Padel', 'Menanyakan ketersediaan 4 raket padel untuk sesi akhir pekan.', 'Selesai'),
(NULL, 'Raka Wijaya', 'raka.corp@example.com', 'Email', 'Penawaran Turnamen Mini Soccer Kantor', 'Ingin menyewa 2 lapangan Mini Soccer selama 4 jam untuk acara kantor.', 'Baru');

INSERT INTO site_settings (setting_key, setting_value) VALUES
('site_name', 'Bolang.com'),
('site_tagline', 'Platform Booking Lapangan Olahraga Terpercaya & Premium'),
('contact_address', 'Jl. Kemang Raya No. 88, Jakarta Selatan, DKI Jakarta 12730'),
('contact_phone', '+62 812-8800-7007'),
('contact_email', 'halo@bolang.com'),
('business_hours', 'Setiap Hari, 06:00 – 22:00 WIB'),
('maps_embed_url', 'https://www.google.com/maps?q=Kemang,+Jakarta+Selatan&output=embed'),
('footer_text', '© 2026 Bolang.com — Platform Booking Lapangan Olahraga Premium (PHP Native & MySQL). Hak Cipta Dilindungi.');
