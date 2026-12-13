<?php
// Koneksi MySQL terpusat menggunakan PDO Prepared Statements asli (anti SQL Injection)
// Sesuaikan host, dbname, user, dan password sesuai lingkungan localhost / InfinityFree Anda
$DB_HOST = 'localhost';
$DB_NAME = 'bolang';
$DB_USER = 'root';
$DB_PASS = '';

$pdo = new PDO(
    "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
    $DB_USER,
    $DB_PASS,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

/**
 * Helper: memastikan kolom & tabel tambahan ERP tersedia otomatis
 * jika database lama belum menjalankan import penuh database.sql baru.
 */
function bolangEnsureSchema(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        // Pastikan kolom tambahan pada users & bookings ada
        $userCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('email', $userCols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(100) NULL AFTER username");
        }
        if (!in_array('team_name', $userCols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN team_name VARCHAR(100) NULL AFTER phone");
        }
        if (!in_array('notif_email', $userCols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN notif_email TINYINT(1) NOT NULL DEFAULT 1 AFTER team_name");
        }
        if (!in_array('notif_wa', $userCols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN notif_wa TINYINT(1) NOT NULL DEFAULT 1 AFTER notif_email");
        }

        $bookCols = $pdo->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('team_name', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN team_name VARCHAR(100) NULL AFTER booking_date");
        }
        if (!in_array('subtotal', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN subtotal DECIMAL(12,0) NOT NULL DEFAULT 0 AFTER team_name");
        }
        if (!in_array('admin_fee', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN admin_fee DECIMAL(12,0) NOT NULL DEFAULT 5000 AFTER subtotal");
        }
        if (!in_array('discount_amount', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN discount_amount DECIMAL(12,0) NOT NULL DEFAULT 0 AFTER admin_fee");
        }
        if (!in_array('voucher_code', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN voucher_code VARCHAR(30) NULL AFTER discount_amount");
        }
        if (!in_array('payment_proof', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN payment_proof VARCHAR(255) NULL AFTER payment_method");
        }
        if (!in_array('checkin_status', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN checkin_status ENUM('Belum Check-In','Sudah Check-In','Selesai') NOT NULL DEFAULT 'Belum Check-In' AFTER status");
        }
        if (!in_array('checked_in_at', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN checked_in_at DATETIME NULL AFTER checkin_status");
        }
        if (!in_array('snap_token', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN snap_token VARCHAR(255) NULL AFTER payment_proof");
        }
        if (!in_array('midtrans_status', $bookCols, true)) {
            $pdo->exec("ALTER TABLE bookings ADD COLUMN midtrans_status VARCHAR(40) NULL AFTER snap_token");
        }

        $courtCols = $pdo->query("SHOW COLUMNS FROM courts")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('daily_quota', $courtCols, true)) {
            $pdo->exec("ALTER TABLE courts ADD COLUMN daily_quota INT NOT NULL DEFAULT 16 AFTER image_url");
        }

        // Buat tabel tambahan ERP jika belum ada
        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(50) NOT NULL UNIQUE,
            icon VARCHAR(20) NOT NULL DEFAULT '🏟️',
            description VARCHAR(255) NULL,
            image_url VARCHAR(255) NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS vouchers (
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
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            court_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_court (user_id, court_id)
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS testimonials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            customer_name VARCHAR(100) NOT NULL,
            court_id INT NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            review TEXT NOT NULL,
            status ENUM('published','hidden') NOT NULL DEFAULT 'published',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_posts (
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
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS rma_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id VARCHAR(20) NOT NULL,
            user_id INT NOT NULL,
            request_type ENUM('Reschedule','Refund') NOT NULL,
            requested_date DATE NULL,
            requested_slots VARCHAR(255) NULL,
            reason TEXT NOT NULL,
            admin_note VARCHAR(255) NULL,
            status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            expense_date DATE NOT NULL,
            category VARCHAR(60) NOT NULL,
            description VARCHAR(255) NOT NULL,
            amount DECIMAL(12,0) NOT NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS crm_interactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            contact_name VARCHAR(100) NOT NULL,
            contact_email VARCHAR(100) NULL,
            channel ENUM('Website Contact','WhatsApp','Telepon','Email','Walk-in') NOT NULL DEFAULT 'Website Contact',
            subject VARCHAR(150) NOT NULL,
            notes TEXT NOT NULL,
            follow_up_status ENUM('Baru','Diproses','Selesai') NOT NULL DEFAULT 'Baru',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(60) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
    } catch (Throwable $e) {
        // Biarkan halaman tetap berjalan walau hak ALTER terbatas di shared hosting
    }
}

function bolangGetSettings(PDO $pdo): array {
    $defaults = [
        'site_name'       => 'Bolang.com',
        'site_tagline'    => 'Platform Booking Lapangan Olahraga Terpercaya & Premium',
        'contact_address' => 'Jl. Kemang Raya No. 88, Jakarta Selatan, DKI Jakarta 12730',
        'contact_phone'   => '+62 812-8800-7007',
        'contact_email'   => 'halo@bolang.com',
        'business_hours'  => 'Setiap Hari, 06:00 – 22:00 WIB',
        'maps_embed_url'  => 'https://www.google.com/maps?q=Kemang,+Jakarta+Selatan&output=embed',
        'footer_text'     => '© 2026 Bolang.com — Platform Booking Lapangan Olahraga Premium (PHP Native & MySQL). Hak Cipta Dilindungi.',
    ];
    try {
        $rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_merge($defaults, $rows ?: []);
    } catch (Throwable $e) {
        return $defaults;
    }
}

bolangEnsureSchema($pdo);
