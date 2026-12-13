-- =====================================================================
-- TAMBAH KOLOM EMAIL & PASTIKAN KOLOM PHONE PADA TABEL USERS BOLANG.COM
-- Jalankan di phpMyAdmin pada database Bolang.com Anda
-- =====================================================================

-- 1. Tambahkan kolom email setelah username (jika belum ada)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS email VARCHAR(100) NULL AFTER username,
    ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL AFTER email;

-- 2. (Opsional) Tambahkan index unik untuk email agar tidak ada email ganda
-- ALTER TABLE users ADD UNIQUE KEY uq_users_email (email);
