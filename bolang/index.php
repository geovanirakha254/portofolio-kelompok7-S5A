<?php
// Portal Pelanggan Bolang.com (PHP Native + MySQL)
$siteSettings = [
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
    require_once __DIR__ . '/../bolang-admin/config/database.php';
    if (is_file(__DIR__ . '/../bolang-admin/config/midtrans.php')) require_once __DIR__ . '/../bolang-admin/config/midtrans.php';
    if (isset($pdo)) {
        $siteSettings = bolangGetSettings($pdo);
    }
} catch (Throwable $e) {
    // Fallback ke default settings jika DB belum dikonfigurasi
}
$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esc($siteSettings['site_name']) ?> - Sewa Lapangan Olahraga Premium</title>
    <link rel="icon" type="image/png" href="assets/img/logo-bolang.png">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .bg-video { position: fixed; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: -2; }
        .bg-video-overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.72); z-index: -1; }
        :root {
            --bg-color: #000000;
            --bg-card: #141414;
            --bg-card-hover: #1e1e1e;
            --primary: #28a745;
            --primary-dark: #218838;
            --primary-light: rgba(40, 167, 69, 0.16);
            --text-main: #ffffff;
            --text-muted: #aaaaaa;
            --border-color: #282828;
            --accent-red: #ff4d4d;
            --accent-amber: #f59e0b;
            --font-family: 'Plus Jakarta Sans', sans-serif;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { background: var(--bg-color); scroll-behavior: smooth; }
        body {
            background: transparent; color: var(--text-main); font-family: var(--font-family);
            min-height: 100vh; display: flex; flex-direction: column; overflow-x: hidden;
        }
        input, select, textarea, button { font-family: inherit; }

        /* NAVIGASI */
        nav {
            position: sticky; top: 0; z-index: 200;
            background: rgba(16, 16, 16, 0.96); backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
            min-height: 70px; display: flex; align-items: center; justify-content: space-between;
            padding: 0 5%; gap: 16px; flex-wrap: wrap;
        }
        .brand { display: flex; align-items: center; gap: 10px; cursor: pointer; }
        .brand-logo {
            width: 42px; height: 42px; border-radius: 50%; background: #07150a;
            border: 1.5px solid var(--primary); overflow: hidden; flex-shrink: 0;
            box-shadow: 0 0 14px rgba(40,167,69,0.45);
        }
        .brand-logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .brand-name { font-size: 21px; font-weight: 800; color: #fff; }
        .brand-dot { color: var(--primary); }
        .nav-toggle {
            display: none; background: #1c1c1c; border: 1px solid var(--border-color);
            color: #fff; padding: 6px 12px; border-radius: 8px; font-size: 18px; cursor: pointer;
        }
        .nav-links { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .nav-links a {
            color: var(--text-muted); font-size: 13.5px; font-weight: 500; cursor: pointer;
            transition: color .2s; text-decoration: none; white-space: nowrap;
        }
        .nav-links a:hover, .nav-links a.active { color: var(--primary); font-weight: 700; }
        .nav-auth { display: flex; align-items: center; gap: 10px; }
        .user-badge {
            background: var(--primary-light); color: var(--primary); border: 1px solid rgba(40,167,69,.35);
            padding: 6px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 600; cursor: pointer;
        }
        .btn-logout {
            background: transparent; border: 1px solid #444; color: #ddd;
            padding: 6px 12px; border-radius: 8px; font-size: 12.5px; cursor: pointer;
        }
        .btn-logout:hover { border-color: var(--accent-red); color: var(--accent-red); }

        /* LAYOUT & KOMPONEN */
        .wrapper { width: 100%; max-width: 1200px; margin: 0 auto; padding: 32px 20px 60px; flex: 1; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 22px; border-radius: 10px; font-weight: 700; font-size: 14px;
            border: none; cursor: pointer; transition: all .2s; text-decoration: none;
        }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
        .btn-secondary { background: #1e1e1e; color: #fff; border: 1px solid #333; }
        .btn-secondary:hover { border-color: var(--primary); color: var(--primary); }
        .btn-danger { background: rgba(255,77,77,.15); color: #ff6b6b; border: 1px solid rgba(255,77,77,.4); }
        .btn-danger:hover { background: #ff4d4d; color: #fff; }
        .btn-sm { padding: 7px 14px; font-size: 12.5px; border-radius: 8px; }

        .card {
            background: rgba(20, 20, 20, 0.94); border: 1px solid var(--border-color);
            border-radius: 16px; padding: 24px;
        }
        .section-title { font-size: 28px; font-weight: 800; margin-bottom: 8px; }
        .section-sub { color: var(--text-muted); font-size: 14.5px; margin-bottom: 24px; line-height: 1.6; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 22px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }

        .alert {
            display: none; align-items: center; gap: 12px; padding: 14px 18px;
            border-radius: 12px; margin-bottom: 22px; font-size: 14px; font-weight: 500;
        }
        .alert-success { background: rgba(40,167,69,.18); border: 1px solid var(--primary); color: #a7f3d0; }
        .alert-error { background: rgba(255,77,77,.18); border: 1px solid var(--accent-red); color: #fecaca; }

        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 13px; color: #ccc; margin-bottom: 6px; font-weight: 600; }
        .form-input {
            width: 100%; background: #0c0c0c; border: 1px solid #303030; color: #fff;
            padding: 11px 14px; border-radius: 10px; font-size: 14px; outline: none;
        }
        .form-input:focus { border-color: var(--primary); }
        textarea.form-input { resize: vertical; min-height: 95px; }

        /* HERO & LANDING */
        .hero { text-align: center; padding: 56px 20px 44px; max-width: 820px; margin: 0 auto; }
        .hero h1 { font-size: clamp(38px, 6vw, 60px); font-weight: 800; color: var(--primary); margin-bottom: 10px; }
        .hero h2 { font-size: clamp(19px, 3vw, 25px); font-weight: 600; margin-bottom: 16px; color: #f3f4f6; }
        .hero p { color: var(--text-muted); font-size: 15.5px; line-height: 1.7; margin-bottom: 28px; }
        .cta-buttons { display: flex; justify-content: center; gap: 14px; flex-wrap: wrap; }
        .feature-card {
            background: rgba(20,20,20,.92); border: 1px solid var(--border-color);
            border-radius: 16px; padding: 24px; text-align: center; transition: transform .2s, border-color .2s;
        }
        .feature-card:hover { transform: translateY(-4px); border-color: var(--primary); }
        .feature-icon { font-size: 36px; margin-bottom: 12px; }
        .feature-card h3 { font-size: 17px; margin-bottom: 8px; }
        .feature-card p { font-size: 13.5px; color: var(--text-muted); line-height: 1.6; }

        /* KATALOG LAPANGAN */
        .filter-bar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; align-items: center; }
        .filter-chip {
            padding: 8px 16px; border-radius: 999px; border: 1px solid #333; background: #141414;
            color: #ccc; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .filter-chip.active { background: var(--primary); color: #fff; border-color: var(--primary); }
        .court-card {
            background: rgba(20,20,20,.95); border: 1px solid var(--border-color); border-radius: 16px;
            overflow: hidden; display: flex; flex-direction: column; transition: transform .2s, border-color .2s;
        }
        .court-card:hover { transform: translateY(-4px); border-color: var(--primary); }
        .court-img-wrap { position: relative; height: 175px; background: #0f2414; overflow: hidden; }
        .court-img-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .court-badge {
            position: absolute; top: 10px; left: 10px; background: rgba(0,0,0,.78);
            color: var(--primary); padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700;
            border: 1px solid rgba(40,167,69,.4);
        }
        .wish-btn {
            position: absolute; top: 10px; right: 10px; width: 34px; height: 34px; border-radius: 50%;
            background: rgba(0,0,0,.75); border: 1px solid #444; color: #fff; cursor: pointer;
            display: flex; align-items: center; justify-content: center; font-size: 16px;
        }
        .wish-btn.saved { background: rgba(255,77,77,.25); border-color: #ff4d4d; color: #ff4d4d; }
        .court-body { padding: 16px; flex: 1; display: flex; flex-direction: column; gap: 8px; }
        .court-title { font-size: 16px; font-weight: 700; }
        .court-meta { font-size: 12.5px; color: var(--text-muted); display: flex; justify-content: space-between; }
        .court-price { font-size: 18px; font-weight: 800; color: var(--primary); margin-top: auto; }
        .fac-tags { display: flex; flex-wrap: wrap; gap: 5px; margin: 4px 0; }
        .fac-tag { font-size: 11px; background: #222; color: #bbb; padding: 3px 8px; border-radius: 6px; }

        /* BOOKING SLOTS */
        .slots-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 16px 0; }
        .slot-btn {
            padding: 12px 8px; border-radius: 10px; border: 1px solid #333; background: #101010;
            color: #fff; font-size: 12.5px; font-weight: 600; cursor: pointer; text-align: center;
        }
        .slot-btn:hover:not(:disabled) { border-color: var(--primary); }
        .slot-btn.selected { background: var(--primary); border-color: var(--primary); color: #fff; }
        .slot-btn:disabled { background: #1d1414; border-color: #3a1f1f; color: #777; cursor: not-allowed; text-decoration: line-through; }

        /* PAYMENT TABS */
        .pay-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
        .pay-tab {
            padding: 9px 14px; border-radius: 10px; border: 1px solid #333; background: #111;
            color: #ccc; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .pay-tab.active { background: var(--primary-light); border-color: var(--primary); color: var(--primary); }

        /* E-TICKET & QR */
        .ticket {
            background: #141414; border: 1px solid var(--primary); border-radius: 18px; overflow: hidden;
            max-width: 680px; margin: 0 auto 24px;
        }
        .ticket-top { background: linear-gradient(135deg, #12381c, #28a745); padding: 20px 24px; text-align: center; }
        .ticket-top h2 { font-size: 20px; font-weight: 800; letter-spacing: 1px; }
        .ticket-top p { font-size: 12.5px; opacity: .9; margin-top: 4px; }
        .ticket-body { padding: 24px; }
        .ticket-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; margin-bottom: 18px; }
        .ticket-info label { display: block; font-size: 11px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 4px; }
        .ticket-info span { font-size: 14.5px; font-weight: 700; }
        .qr-box {
            background: #fff; padding: 14px; border-radius: 12px; display: inline-flex;
            flex-direction: column; align-items: center; gap: 6px; margin-top: 8px;
        }
        .status-pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
        .st-ok { background: rgba(40,167,69,.2); color: #4ade80; }
        .st-wait { background: rgba(245,158,11,.2); color: #fbbf24; }
        .st-bad { background: rgba(255,77,77,.2); color: #f87171; }

        /* FAQ ACCORDION */
        .faq-item { background: rgba(20,20,20,.94); border: 1px solid var(--border-color); border-radius: 12px; margin-bottom: 10px; overflow: hidden; }
        .faq-q {
            width: 100%; background: transparent; border: none; color: #fff; padding: 16px 20px;
            text-align: left; font-size: 15px; font-weight: 600; cursor: pointer;
            display: flex; justify-content: space-between; align-items: center;
        }
        .faq-a { display: none; padding: 0 20px 16px; color: var(--text-muted); font-size: 14px; line-height: 1.7; }
        .faq-item.open .faq-a { display: block; }

        /* PROMO & BLOG */
        .promo-code {
            display: inline-flex; align-items: center; gap: 8px; background: #0c2212;
            border: 1px dashed var(--primary); color: #4ade80; padding: 6px 12px;
            border-radius: 8px; font-weight: 800; letter-spacing: 1px; font-size: 14px;
        }
        .blog-thumb { width: 100%; height: 170px; object-fit: cover; border-radius: 10px; margin-bottom: 12px; }

        /* MODAL */
        .modal-backdrop {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,.78);
            z-index: 500; align-items: center; justify-content: center; padding: 20px;
        }
        .modal-backdrop.open { display: flex; }
        .modal-card {
            background: #161616; border: 1px solid #333; border-radius: 16px;
            max-width: 640px; width: 100%; max-height: 88vh; overflow-y: auto; padding: 26px;
        }

        /* FOOTER */
        .site-footer {
            background: #0d0d0d; border-top: 1px solid var(--border-color);
            padding: 40px 5% 24px; margin-top: auto; color: var(--text-muted); font-size: 13.5px;
        }
        .footer-grid {
            max-width: 1200px; margin: 0 auto 28px;
            display: grid; grid-template-columns: 2fr 1fr 1fr 1.5fr; gap: 28px;
        }
        .footer-brand { font-size: 20px; font-weight: 800; color: var(--primary); margin-bottom: 10px; }
        .footer-desc { line-height: 1.65; }
        .site-footer h4 { color: #fff; font-size: 14.5px; margin-bottom: 12px; }
        .site-footer ul { list-style: none; display: flex; flex-direction: column; gap: 8px; }
        .site-footer ul a { color: var(--text-muted); cursor: pointer; text-decoration: none; }
        .site-footer ul a:hover { color: var(--primary); }
        .footer-contact { margin-bottom: 7px; line-height: 1.5; }
        .footer-bottom {
            max-width: 1200px; margin: 0 auto; padding-top: 18px;
            border-top: 1px solid #222; text-align: center; font-size: 12.5px;
        }

        .loader-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,.65);
            z-index: 999; align-items: center; justify-content: center;
        }
        .spinner {
            width: 44px; height: 44px; border: 4px solid #333; border-top-color: var(--primary);
            border-radius: 50%; animation: spin .75s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        @media (max-width: 960px) {
            .grid-4 { grid-template-columns: repeat(2, 1fr); }
            .grid-3 { grid-template-columns: repeat(2, 1fr); }
            .footer-grid { grid-template-columns: 1fr 1fr; }
            .slots-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 720px) {
            .nav-toggle { display: block; }
            .nav-links { display: none; width: 100%; flex-direction: column; align-items: flex-start; padding: 12px 0; }
            .nav-links.open { display: flex; }
            .grid-2, .grid-3, .grid-4, .footer-grid { grid-template-columns: 1fr; }
            .slots-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
    <?php if (function_exists('midtransIsConfigured') && midtransIsConfigured()): ?>
    <script src="<?= $esc(midtransSnapJsUrl()) ?>" data-client-key="<?= $esc(MIDTRANS_CLIENT_KEY) ?>"></script>
    <?php endif; ?>
</head>
<body>
    <video class="bg-video" autoplay muted loop playsinline>
        <source src="assets/video/videobolang.mp4" type="video/mp4">
    </video>
    <div class="bg-video-overlay"></div>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="wrapper">
        <div class="alert" id="global-alert">
            <span id="alert-icon">✅</span>
            <p id="alert-text"></p>
        </div>

        <!-- 1. BERANDA -->
        <section id="page-landing">
            <div class="hero">
                <h1><?= $esc($siteSettings['site_name']) ?></h1>
                <h2><?= $esc($siteSettings['site_tagline']) ?></h2>
                <p>Pesan lapangan Futsal, Badminton, Padel, dan Mini Soccer terbaik di Jakarta Selatan secara real-time. Dilengkapi sistem slot anti-bentrok, E-Ticket QR otomatis, voucher diskon, serta pelacakan status booking transparan.</p>
                <div class="cta-buttons">
                    <button onclick="handleHeroCta()" class="btn btn-primary" id="cta-main-btn">Masuk &amp; Mulai Booking</button>
                    <button onclick="navigateTo('lapangan')" class="btn btn-secondary">Lihat Katalog Lapangan</button>
                    <button onclick="navigateTo('lacak')" class="btn btn-secondary">🔍 Cek Status Booking</button>
                </div>
            </div>

            <div class="grid-3" style="margin-bottom:36px;">
                <div class="feature-card">
                    <div class="feature-icon">🏟️</div>
                    <h3>16+ Arena Premium</h3>
                    <p>Lapangan Padel kaca tempered, Mini Soccer rumput FIFA, Futsal interlock, dan Badminton karpet BWF di Jakarta Selatan.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🎫</div>
                    <h3>E-Ticket QR &amp; Check-In Cepat</h3>
                    <p>Setiap transaksi menghasilkan kode booking unik (BOL-xxxx) dan QR Code resmi untuk validasi check-in di gerbang arena.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h3>Anti-Bentrok &amp; Multi-Pembayaran</h3>
                    <p>Validasi slot real-time di database MySQL dengan opsi QRIS, Transfer VA, E-Wallet, hingga Bayar di Venue (COD).</p>
                </div>
            </div>

            <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
                <div>
                    <h3 style="font-size:20px;margin-bottom:4px;">🎁 Promo Spesial Member Bolang.com</h3>
                    <p style="color:var(--text-muted);font-size:14px;">Gunakan kode voucher aktif seperti <strong>BOLANG10</strong> atau <strong>PADEL50K</strong> saat checkout untuk potongan langsung.</p>
                </div>
                <button onclick="navigateTo('promo')" class="btn btn-primary">Lihat Semua Promo</button>
            </div>
        </section>

        <!-- 2. LOGIN & DAFTAR -->
        <section id="page-auth" style="display:none;">
            <h2 class="section-title">Akses Portal Anggota Bolang</h2>
            <p class="section-sub">Masuk untuk melakukan booking, menyimpan lapangan favorit di Wishlist, atau mengelola E-Ticket Anda.</p>
            <div class="grid-2">
                <div class="card">
                    <h3 style="margin-bottom:16px;">Masuk Akun (Login)</h3>
                    <div class="form-group">
                        <label>Username / Email / No. HP</label>
                        <input type="text" id="login-username" class="form-input" placeholder="Contoh: budi atau budi@example.com">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="login-password" class="form-input" placeholder="Masukkan password">
                    </div>
                    <button onclick="submitAuth('login')" class="btn btn-primary" style="width:100%;">Masuk Sekarang</button>
                </div>
                <div class="card">
                    <h3 style="margin-bottom:16px;">Daftar Anggota Baru</h3>
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" id="reg-fullname" class="form-input" placeholder="Nama lengkap Anda">
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" id="reg-username" class="form-input" placeholder="3–30 karakter (huruf/angka/_)">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="reg-email" class="form-input" placeholder="nama@email.com">
                    </div>
                    <div class="form-group">
                        <label>Nomor HP / WhatsApp</label>
                        <input type="tel" id="reg-phone" class="form-input" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label>Nama Tim / Komunitas (Opsional)</label>
                        <input type="text" id="reg-team" class="form-input" placeholder="Contoh: Garuda Kemang FC">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="reg-password" class="form-input" placeholder="Minimal 6 karakter">
                    </div>
                    <button onclick="submitAuth('register')" class="btn btn-primary" style="width:100%;">Daftar Akun</button>
                </div>
            </div>
        </section>

        <!-- 3. KATALOG LAPANGAN -->
        <section id="page-lapangan" style="display:none;">
            <h2 class="section-title">Katalog Lapangan Olahraga</h2>
            <p class="section-sub">Pilih cabang olahraga dan area Jakarta Selatan favorit Anda, simpan ke Wishlist, atau langsung booking slot jam bermain.</p>
            <div class="filter-bar" id="type-filters"></div>
            <div class="filter-bar" id="location-filters"></div>
            <div class="grid-4" id="courts-grid"></div>
        </section>

        <!-- 4. PROMO & VOUCHER -->
        <section id="page-promo" style="display:none;">
            <h2 class="section-title">Promo &amp; Kode Voucher Diskon</h2>
            <p class="section-sub">Salin kode voucher aktif di bawah ini dan masukkan saat checkout untuk mendapatkan potongan harga otomatis.</p>
            <div class="grid-3" id="promo-grid"></div>
        </section>

        <!-- 5. WISHLIST -->
        <section id="page-wishlist" style="display:none;">
            <h2 class="section-title">Wishlist Lapangan Favorit</h2>
            <p class="section-sub">Daftar lapangan olahraga yang Anda simpan untuk booking cepat kapan saja.</p>
            <div class="grid-3" id="wishlist-grid"></div>
        </section>

        <!-- 6. SEWA / KERANJANG SLOT -->
        <section id="page-booking" style="display:none;">
            <h2 class="section-title">Pilih Jadwal &amp; Slot Sewa</h2>
            <p class="section-sub">Sistem secara otomatis memblokir slot yang sudah dipesan pengguna lain agar tidak terjadi bentrok jadwal.</p>
            <div class="grid-2">
                <div class="card">
                    <div class="form-group">
                        <label>Pilih Lapangan</label>
                        <select id="booking-court" class="form-input" onchange="onBookingInputChange()"></select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Bermain</label>
                        <input type="date" id="booking-date" class="form-input" onchange="onBookingInputChange()">
                    </div>
                    <div class="form-group">
                        <label>Nama Tim / Catatan Peserta (Untuk E-Ticket)</label>
                        <input type="text" id="booking-team" class="form-input" placeholder="Contoh: Garuda Kemang FC">
                    </div>
                    <div id="slot-quota-alert" style="font-size:13px;margin:10px 0;"></div>
                    <label style="font-size:13px;color:#ccc;font-weight:600;">Pilih Slot Jam (bisa lebih dari 1 jam):</label>
                    <div class="slots-grid" id="slots-container"></div>
                </div>
                <div class="card">
                    <h3 style="margin-bottom:14px;">Ringkasan Keranjang Booking</h3>
                    <div id="booking-summary-box" style="color:var(--text-muted);font-size:14px;line-height:1.8;margin-bottom:18px;">
                        Pilih lapangan dan minimal 1 slot jam bermain.
                    </div>
                    <button onclick="proceedToPayment()" class="btn btn-primary" style="width:100%;">Lanjut ke Checkout &amp; Pembayaran →</button>
                </div>
            </div>
        </section>

        <!-- 7. PEMBAYARAN / CHECKOUT TERPADU -->
        <section id="page-pembayaran" style="display:none;">
            <h2 class="section-title">Checkout &amp; Pembayaran Terpadu</h2>
            <p class="section-sub">Terapkan kode voucher jika ada, pilih metode pembayaran (QRIS, Virtual Account, E-Wallet, atau Bayar di Venue/COD), lalu selesaikan pesanan.</p>
            <div class="grid-2">
                <div class="card">
                    <h3 style="margin-bottom:14px;">Metode Pembayaran &amp; Voucher</h3>
                    <div class="form-group">
                        <label>Kode Voucher Promo (Opsional)</label>
                        <div style="display:flex;gap:8px;">
                            <input type="text" id="checkout-voucher" class="form-input" placeholder="Masukkan kode (mis. BOLANG10)">
                            <button onclick="applyCheckoutVoucher()" class="btn btn-secondary">Terapkan</button>
                        </div>
                        <small id="voucher-feedback" style="color:#4ade80;display:block;margin-top:6px;"></small>
                    </div>
                    <div class="pay-tabs">
                        <button class="pay-tab active" onclick="selectPayTab('midtrans', this)">⚡ Midtrans Gateway</button>
                        <button class="pay-tab" onclick="selectPayTab('qris', this)">📱 QRIS Instant</button>
                        <button class="pay-tab" onclick="selectPayTab('bank', this)">🏦 Transfer Bank / VA</button>
                        <button class="pay-tab" onclick="selectPayTab('ewallet', this)">💳 E-Wallet</button>
                        <button class="pay-tab" onclick="selectPayTab('cod', this)">🏟️ Bayar di Venue (COD)</button>
                    </div>
                    <div id="pay-instructions" class="card" style="background:#0d0d0d;padding:16px;font-size:13.5px;line-height:1.7;margin-bottom:16px;"></div>
                    <button onclick="confirmPayment()" class="btn btn-primary" style="width:100%;">Buat Pesanan &amp; Terbitkan E-Ticket</button>
                </div>
                <div class="card">
                    <h3 style="margin-bottom:14px;">Rincian Tagihan</h3>
                    <div id="checkout-summary" style="font-size:14px;line-height:1.9;"></div>
                </div>
            </div>
        </section>

        <!-- 8. RIWAYAT, E-TICKET QR, UPLOAD BUKTI, RMA -->
        <section id="page-riwayat" style="display:none;">
            <h2 class="section-title">Riwayat Pesanan &amp; E-Ticket QR</h2>
            <p class="section-sub">Tunjukkan E-Ticket QR saat tiba di venue. Anda juga dapat mengunggah bukti pembayaran atau mengajukan Reschedule / Refund (RMA).</p>

            <div id="active-ticket-wrap" style="display:none;">
                <div class="ticket" id="printable-ticket">
                    <div class="ticket-top">
                        <h2>E-TICKET RESMI BOLANG.COM</h2>
                        <p>Tunjukkan QR Code ini kepada petugas venue untuk proses Check-In</p>
                    </div>
                    <div class="ticket-body">
                        <div class="ticket-grid">
                            <div class="ticket-info"><label>Kode Booking</label><span id="t-id" style="color:var(--primary);font-size:18px;">-</span></div>
                            <div class="ticket-info"><label>Status Pembayaran</label><span id="t-status">-</span></div>
                            <div class="ticket-info"><label>Lapangan</label><span id="t-court">-</span></div>
                            <div class="ticket-info"><label>Tanggal Bermain</label><span id="t-date">-</span></div>
                            <div class="ticket-info"><label>Tim / Pemesan</label><span id="t-team">-</span></div>
                            <div class="ticket-info"><label>Status Check-In Venue</label><span id="t-checkin">-</span></div>
                            <div class="ticket-info"><label>Slot Waktu</label><span id="t-slots">-</span></div>
                            <div class="ticket-info"><label>Total Pembayaran</label><span id="t-total" style="color:var(--primary);">-</span></div>
                        </div>
                        <div style="text-align:center;border-top:1px dashed #333;padding-top:16px;">
                            <div class="qr-box">
                                <canvas id="ticket-qr-canvas" width="140" height="140"></canvas>
                                <span id="t-qr-label" style="color:#111;font-size:11px;font-weight:800;letter-spacing:1.5px;">BOL-0000</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upload Bukti Bayar untuk pesanan Pending -->
                <div id="proof-upload-box" class="card" style="max-width:680px;margin:0 auto 20px;display:none;">
                    <h4 style="margin-bottom:8px;">📤 Konfirmasi &amp; Unggah Bukti Pembayaran</h4>
                    <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px;">Pesanan Anda berstatus <strong>Pending</strong>. Unggah tangkapan layar bukti transfer agar admin segera memverifikasi.</p>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                        <input type="file" id="proof-file-input" accept="image/jpeg,image/png,image/webp" class="form-input" style="max-width:360px;">
                        <button onclick="uploadPaymentProof()" class="btn btn-primary btn-sm">Unggah Bukti</button>
                    </div>
                    <div id="proof-preview-note" style="margin-top:8px;font-size:12.5px;color:#4ade80;"></div>
                </div>

                <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-bottom:28px;" id="ticket-actions"></div>
            </div>

            <div class="card" style="margin-bottom:24px;">
                <h3 style="margin-bottom:14px;">Daftar Transaksi Anda</h3>
                <div id="history-list"></div>
            </div>

            <div class="card">
                <h3 style="margin-bottom:14px;">Status Pengajuan Reschedule / Refund (RMA)</h3>
                <div id="rma-list" style="font-size:13.5px;color:var(--text-muted);">Belum ada pengajuan RMA.</div>
            </div>
        </section>

        <!-- 9. LACAK / CEK STATUS BOOKING PUBLIK -->
        <section id="page-lacak" style="display:none;">
            <h2 class="section-title">Cek Validitas &amp; Status Booking</h2>
            <p class="section-sub">Masukkan kode booking (contoh: <strong>BOL-8903</strong> atau <strong>BOL-8906</strong>) untuk melihat status pembayaran, jadwal lapangan, dan status check-in secara real-time.</p>
            <div class="card" style="max-width:680px;margin:0 auto;">
                <div style="display:flex;gap:10px;margin-bottom:18px;">
                    <input type="text" id="track-code-input" class="form-input" placeholder="Masukkan kode booking (BOL-xxxx)">
                    <button onclick="trackBookingCode()" class="btn btn-primary">Lacak</button>
                </div>
                <div id="track-result"></div>
            </div>
        </section>

        <!-- 10. TESTIMONI PELANGGAN -->
        <section id="page-testimoni" style="display:none;">
            <h2 class="section-title">Testimoni &amp; Ulasan Pelanggan</h2>
            <p class="section-sub">Pengalaman nyata para pemain dan komunitas olahraga yang telah memesan lapangan melalui Bolang.com.</p>
            <div id="testimonial-form-card" class="card" style="margin-bottom:24px;display:none;">
                <h3 style="margin-bottom:12px;">Tulis Ulasan Anda</h3>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Lapangan</label>
                        <select id="testi-court" class="form-input"></select>
                    </div>
                    <div class="form-group">
                        <label>Rating Bintang (1–5)</label>
                        <select id="testi-rating" class="form-input">
                            <option value="5">⭐⭐⭐⭐⭐ (5 - Sangat Puas)</option>
                            <option value="4">⭐⭐⭐⭐ (4 - Puas)</option>
                            <option value="3">⭐⭐⭐ (3 - Cukup)</option>
                            <option value="2">⭐⭐ (2 - Kurang)</option>
                            <option value="1">⭐ (1 - Sangat Kurang)</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Ulasan Anda</label>
                    <textarea id="testi-review" class="form-input" placeholder="Ceritakan pengalaman bermain Anda..."></textarea>
                </div>
                <button onclick="submitTestimonial()" class="btn btn-primary">Kirim Testimoni</button>
            </div>
            <div class="grid-3" id="testimonials-grid"></div>
        </section>

        <!-- 11. BLOG / BERITA OLAHRAGA -->
        <section id="page-blog" style="display:none;">
            <h2 class="section-title">Blog &amp; Berita Olahraga</h2>
            <p class="section-sub">Tips latihan, panduan memilih arena, dan berita komunitas olahraga Jakarta Selatan.</p>
            <div class="grid-3" id="blog-grid"></div>
        </section>

        <!-- 12. TENTANG KAMI -->
        <section id="page-tentang" style="display:none;">
            <h2 class="section-title">Tentang Bolang.com</h2>
            <p class="section-sub">Mengenal profil bisnis, visi, misi, dan nilai korporat platform reservasi lapangan olahraga digital karya Kelompok 7.</p>
            <div class="card" style="margin-bottom:20px;line-height:1.8;">
                <h3 style="color:var(--primary);margin-bottom:8px;">Profil Perusahaan</h3>
                <p style="color:#d4d4d8;">Bolang.com (Booking Lapangan) adalah platform E-Commerce &amp; ERP manajemen reservasi lapangan olahraga berbasis web (PHP Native &amp; MySQL) yang menghubungkan pecinta olahraga di Jakarta Selatan dengan mitra venue Futsal, Badminton, Padel, dan Mini Soccer berkualitas premium. Kami menghadirkan transparansi jadwal real-time, E-Ticket QR, serta analitik bisnis terintegrasi bagi pengelola arena.</p>
            </div>
            <div class="grid-2" style="margin-bottom:20px;">
                <div class="card" style="line-height:1.8;">
                    <h3 style="color:var(--primary);margin-bottom:8px;">🎯 Visi</h3>
                    <p style="color:#d4d4d8;">Menjadi ekosistem digital booking dan pengelolaan fasilitas olahraga nomor satu di Indonesia yang mendorong gaya hidup sehat, transparan, dan bebas bentrok jadwal.</p>
                </div>
                <div class="card" style="line-height:1.8;">
                    <h3 style="color:var(--primary);margin-bottom:8px;">🚀 Misi</h3>
                    <ul style="padding-left:18px;color:#d4d4d8;">
                        <li>Menyediakan akses reservasi lapangan olahraga yang cepat, aman, dan real-time.</li>
                        <li>Mendigitalisasi operasional mitra venue melalui ERP (Check-In QR, Keuangan, CRM).</li>
                        <li>Membangun komunitas olahraga yang aktif dengan promo rutin dan ulasan terverifikasi.</li>
                    </ul>
                </div>
            </div>
            <div class="grid-3">
                <div class="feature-card"><div class="feature-icon">⚡</div><h3>Kecepatan &amp; Akurasi</h3><p>Validasi slot anti-bentrok berbasis transaksi database MySQL.</p></div>
                <div class="feature-card"><div class="feature-icon">🤝</div><h3>Transparansi</h3><p>Harga sewa per jam, biaya admin, dan diskon voucher tampil terbuka tanpa biaya tersembunyi.</p></div>
                <div class="feature-card"><div class="feature-icon">🛡️</div><h3>Keamanan Data</h3><p>Enkripsi password bcrypt, prepared statement anti SQL injection, dan proteksi sesi.</p></div>
            </div>
        </section>

        <!-- 13. KONTAK KAMI + GOOGLE MAPS -->
        <section id="page-kontak" style="display:none;">
            <h2 class="section-title">Kontak Kami</h2>
            <p class="section-sub">Punya pertanyaan seputar booking rutin, turnamen korporat, atau kemitraan venue? Kirim pesan langsung ke tim CRM kami.</p>
            <div class="grid-2">
                <div class="card">
                    <h3 style="margin-bottom:14px;">Kirim Pesan</h3>
                    <div class="form-group"><label>Nama Lengkap</label><input type="text" id="contact-name" class="form-input" placeholder="Nama Anda"></div>
                    <div class="form-group"><label>Email</label><input type="email" id="contact-email" class="form-input" placeholder="email@contoh.com"></div>
                    <div class="form-group"><label>Subjek</label><input type="text" id="contact-subject" class="form-input" placeholder="Contoh: Booking Turnamen Kantor"></div>
                    <div class="form-group"><label>Pesan</label><textarea id="contact-message" class="form-input" placeholder="Tulis pesan Anda secara lengkap..."></textarea></div>
                    <button onclick="submitContactForm()" class="btn btn-primary" style="width:100%;">Kirim Pesan ke Tim Bolang</button>
                </div>
                <div class="card" style="display:flex;flex-direction:column;gap:14px;">
                    <h3>Informasi Resmi &amp; Peta Lokasi</h3>
                    <p style="font-size:14px;color:#d4d4d8;">📍 <strong>Alamat:</strong> <?= $esc($siteSettings['contact_address']) ?></p>
                    <p style="font-size:14px;color:#d4d4d8;">📞 <strong>Telepon / WA:</strong> <?= $esc($siteSettings['contact_phone']) ?></p>
                    <p style="font-size:14px;color:#d4d4d8;">✉️ <strong>Email Resmi:</strong> <?= $esc($siteSettings['contact_email']) ?></p>
                    <p style="font-size:14px;color:#d4d4d8;">🕒 <strong>Jam Operasional:</strong> <?= $esc($siteSettings['business_hours']) ?></p>
                    <iframe
                        src="<?= $esc($siteSettings['maps_embed_url']) ?>"
                        width="100%" height="240" style="border:0;border-radius:12px;" allowfullscreen loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi Bolang.com"></iframe>
                </div>
            </div>
        </section>

        <!-- 14. FAQ (ACCORDION + SEARCH) -->
        <section id="page-faq" style="display:none;">
            <h2 class="section-title">FAQ — Pertanyaan yang Sering Diajukan</h2>
            <p class="section-sub">Cari jawaban cepat mengenai cara booking, metode pembayaran, E-Ticket QR, serta kebijakan reschedule dan refund.</p>
            <div style="max-width:760px;margin:0 auto;">
                <input type="text" id="faq-search" class="form-input" placeholder="🔍 Cari pertanyaan (misal: QRIS, reschedule, refund, E-Ticket)..." oninput="filterFaq()" style="margin-bottom:18px;">
                <div id="faq-list"></div>
            </div>
        </section>

        <!-- 15. SYARAT & KETENTUAN -->
        <section id="page-syarat" style="display:none;">
            <h2 class="section-title">Syarat &amp; Ketentuan Penggunaan</h2>
            <p class="section-sub">Aturan resmi penggunaan layanan reservasi lapangan olahraga Bolang.com.</p>
            <div class="card" style="line-height:1.85;color:#d4d4d8;font-size:14.5px;">
                <h3 style="color:var(--primary);margin-bottom:6px;">1. Ketentuan Umum Reservasi</h3>
                <p style="margin-bottom:14px;">Pengguna wajib mendaftar menggunakan data identitas, email, dan nomor telepon yang valid. Slot waktu yang dipilih akan dikunci secara otomatis pada database MySQL setelah pesanan dikonfirmasi untuk mencegah pemesanan ganda (double booking).</p>
                <h3 style="color:var(--primary);margin-bottom:6px;">2. Pembayaran &amp; Biaya Layanan</h3>
                <p style="margin-bottom:14px;">Tarif sewa lapangan dihitung per jam ditambah biaya layanan platform sebesar Rp 5.000 per transaksi. Pembayaran melalui QRIS terverifikasi otomatis, sedangkan Transfer Bank/E-Wallet memerlukan unggah bukti pembayaran dan verifikasi admin. Untuk metode Bayar di Venue (COD), pelanggan wajib hadir minimal 15 menit sebelum jadwal.</p>
                <h3 style="color:var(--primary);margin-bottom:6px;">3. Pembatalan, Reschedule &amp; Refund (RMA)</h3>
                <p style="margin-bottom:14px;">Pengajuan perubahan jadwal (Reschedule) atau pengembalian dana (Refund) dapat dilakukan melalui menu Riwayat minimal 24 jam sebelum jadwal main dan akan ditinjau oleh admin. Pembatalan langsung membebaskan slot agar dapat dipesan kembali.</p>
                <h3 style="color:var(--primary);margin-bottom:6px;">4. Hak Kekayaan Intelektual</h3>
                <p style="margin-bottom:14px;">Seluruh desain antarmuka, logo Bolang.com, konten artikel, dan kode sumber aplikasi merupakan hak kekayaan intelektual pengembang Bolang.com dan dilindungi oleh hukum yang berlaku.</p>
                <h3 style="color:var(--primary);margin-bottom:6px;">5. Batasan Tanggung Jawab</h3>
                <p>Bolang.com bertindak sebagai platform reservasi dan tidak bertanggung jawab atas cedera pribadi atau kehilangan barang pribadi di area venue olahraga.</p>
            </div>
        </section>

        <!-- 16. KEBIJAKAN PRIVASI -->
        <section id="page-privasi" style="display:none;">
            <h2 class="section-title">Kebijakan Privasi</h2>
            <p class="section-sub">Komitmen Bolang.com dalam melindungi data pribadi dan keamanan transaksi pengguna.</p>
            <div class="card" style="line-height:1.85;color:#d4d4d8;font-size:14.5px;">
                <h3 style="color:var(--primary);margin-bottom:6px;">1. Data yang Kami Kumpulkan</h3>
                <p style="margin-bottom:14px;">Kami mengumpulkan informasi yang Anda berikan saat mendaftar dan memesan lapangan: nama lengkap, username, email, nomor telepon, nama tim, riwayat transaksi, serta bukti pembayaran.</p>
                <h3 style="color:var(--primary);margin-bottom:6px;">2. Penggunaan Cookies &amp; Sesi</h3>
                <p style="margin-bottom:14px;">Bolang.com menggunakan session cookie PHP (<code>BOLANG_USER</code>) secara eksklusif untuk menjaga status login dan keamanan sesi Anda selama menggunakan aplikasi.</p>
                <h3 style="color:var(--primary);margin-bottom:6px;">3. Keamanan &amp; Enkripsi Informasi</h3>
                <p style="margin-bottom:14px;">Kata sandi pengguna tidak pernah disimpan dalam bentuk teks biasa melainkan dienkripsi menggunakan algoritma <code>bcrypt (password_hash)</code>. Seluruh interaksi database menggunakan PDO Prepared Statements untuk mencegah serangan SQL Injection.</p>
                <h3 style="color:var(--primary);margin-bottom:6px;">4. Hak Pengguna</h3>
                <p>Anda dapat memperbarui data profil, mengganti kata sandi, dan mengatur preferensi notifikasi email/WhatsApp kapan saja melalui halaman Pengaturan Akun.</p>
            </div>
        </section>

        <!-- 17. PENGATURAN AKUN PENGGUNA -->
        <section id="page-akun" style="display:none;">
            <h2 class="section-title">Pengaturan Akun &amp; Preferensi</h2>
            <p class="section-sub">Kelola profil pribadi, nama tim untuk E-Ticket, keamanan kata sandi, dan preferensi notifikasi Anda.</p>
            <div class="grid-2">
                <div class="card">
                    <h3 style="margin-bottom:14px;">Profil &amp; Preferensi Notifikasi</h3>
                    <div class="form-group"><label>Nama Lengkap</label><input type="text" id="prof-fullname" class="form-input"></div>
                    <div class="form-group"><label>Email</label><input type="email" id="prof-email" class="form-input"></div>
                    <div class="form-group"><label>Nomor HP / WhatsApp</label><input type="tel" id="prof-phone" class="form-input"></div>
                    <div class="form-group"><label>Nama Tim Default (Untuk E-Ticket)</label><input type="text" id="prof-team" class="form-input" placeholder="Contoh: Garuda Kemang FC"></div>
                    <div class="form-group" style="display:flex;gap:18px;margin-top:10px;">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="prof-notif-email"> Notifikasi Email</label>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="prof-notif-wa"> Notifikasi WhatsApp</label>
                    </div>
                    <button onclick="saveUserProfile()" class="btn btn-primary">Simpan Perubahan Profil</button>
                </div>
                <div class="card">
                    <h3 style="margin-bottom:14px;">Ganti Password</h3>
                    <div class="form-group"><label>Password Lama</label><input type="password" id="pw-old" class="form-input"></div>
                    <div class="form-group"><label>Password Baru (Min. 6 karakter)</label><input type="password" id="pw-new" class="form-input"></div>
                    <div class="form-group"><label>Konfirmasi Password Baru</label><input type="password" id="pw-confirm" class="form-input"></div>
                    <button onclick="submitChangePassword()" class="btn btn-primary">Perbarui Password</button>
                </div>
            </div>
        </section>
    </div>

    <!-- MODAL DETAIL ARTIKEL BLOG -->
    <div class="modal-backdrop" id="blog-modal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <span id="bm-cat" class="status-pill st-ok"></span>
                <button onclick="document.getElementById('blog-modal').classList.remove('open')" class="btn btn-secondary btn-sm">Tutup ✕</button>
            </div>
            <h2 id="bm-title" style="margin-bottom:6px;"></h2>
            <p id="bm-date" style="font-size:12.5px;color:var(--text-muted);margin-bottom:14px;"></p>
            <img id="bm-img" src="" alt="" style="width:100%;height:220px;object-fit:cover;border-radius:12px;margin-bottom:16px;">
            <p id="bm-content" style="line-height:1.8;color:#e5e7eb;font-size:14.5px;white-space:pre-line;"></p>
        </div>
    </div>

    <!-- MODAL PENGAJUAN RMA (RESCHEDULE / REFUND) -->
    <div class="modal-backdrop" id="rma-modal" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                <h3>Ajukan Reschedule / Refund (RMA)</h3>
                <button onclick="document.getElementById('rma-modal').classList.remove('open')" class="btn btn-secondary btn-sm">Tutup ✕</button>
            </div>
            <input type="hidden" id="rma-booking-id">
            <div class="form-group">
                <label>Jenis Pengajuan</label>
                <select id="rma-type" class="form-input" onchange="document.getElementById('rma-reschedule-fields').style.display=this.value==='Reschedule'?'block':'none'">
                    <option value="Reschedule">Reschedule (Ubah Jadwal Main)</option>
                    <option value="Refund">Refund (Pengembalian Dana)</option>
                </select>
            </div>
            <div id="rma-reschedule-fields">
                <div class="form-group"><label>Tanggal Baru yang Diinginkan</label><input type="date" id="rma-date" class="form-input"></div>
                <div class="form-group"><label>Slot Jam Baru yang Diinginkan</label><input type="text" id="rma-slots" class="form-input" placeholder="Contoh: 19:00 - 20:00, 20:00 - 21:00"></div>
            </div>
            <div class="form-group"><label>Alasan Pengajuan</label><textarea id="rma-reason" class="form-input" placeholder="Jelaskan alasan perubahan jadwal atau refund..."></textarea></div>
            <button onclick="submitRmaRequest()" class="btn btn-primary" style="width:100%;">Kirim Pengajuan RMA</button>
        </div>
    </div>

    <div class="loader-overlay" id="loading-overlay"><div class="spinner"></div></div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        const TIME_SLOTS = [
            '06:00 - 07:00','07:00 - 08:00','08:00 - 09:00','09:00 - 10:00',
            '10:00 - 11:00','11:00 - 12:00','12:00 - 13:00','13:00 - 14:00',
            '14:00 - 15:00','15:00 - 16:00','16:00 - 17:00','17:00 - 18:00',
            '18:00 - 19:00','19:00 - 20:00','20:00 - 21:00','21:00 - 22:00'
        ];

        const FAQ_DATA = [
            { q: 'Bagaimana cara melakukan booking lapangan di Bolang.com?', a: 'Daftar atau masuk ke akun Anda, buka menu Lapangan, pilih arena yang diinginkan, tentukan tanggal serta slot jam bermain, lalu selesaikan pembayaran untuk mendapatkan E-Ticket QR.' },
            { q: 'Apakah sistem menjamin jadwal tidak bentrok dengan tim lain?', a: 'Ya. Setiap pemesanan memvalidasi ketersediaan slot secara real-time di database MySQL dengan row-level locking (FOR UPDATE) sehingga dua tim tidak mungkin memesan lapangan dan jam yang sama.' },
            { q: 'Metode pembayaran apa saja yang didukung?', a: 'Kami mendukung QRIS Instant (otomatis terkonfirmasi), Transfer Bank / Virtual Account (BCA, Mandiri, BNI), E-Wallet (GoPay, OVO, DANA), serta opsi Bayar di Venue (COD).' },
            { q: 'Bagaimana cara menggunakan kode voucher diskon?', a: 'Buka menu Promo untuk menyalin kode voucher aktif (seperti BOLANG10 atau PADEL50K), lalu masukkan pada kolom Kode Voucher di halaman Checkout dan klik Terapkan.' },
            { q: 'Apakah saya bisa melakukan Reschedule atau Refund?', a: 'Bisa. Masuk ke halaman Riwayat, pilih pesanan Anda, lalu klik tombol Ajukan Reschedule / Refund (RMA). Tim admin akan memproses dan memverifikasi pengajuan Anda.' },
            { q: 'Bagaimana cara mengecek validitas kode booking BOL-xxxx?', a: 'Buka menu Cek Booking (bisa diakses tanpa login), masukkan kode booking seperti BOL-8903, lalu klik Lacak untuk melihat status pembayaran dan status check-in di venue.' }
        ];

        const state = {
            currentPage: 'landing',
            currentUser: null,
            userProfile: null,
            daftarLapangan: {},
            wishlist: [],
            globalBookedSlots: {},
            bookings: [],
            rmaRequests: [],
            promos: [],
            testimonials: [],
            blogs: [],
            selectedCourtId: null,
            selectedDate: new Date().toISOString().split('T')[0],
            selectedSlots: [],
            tempBooking: null,
            activePayTab: 'midtrans',
            midtrans: { enabled: false },
            activeBookingId: null,
            filterType: 'Semua',
            filterLocation: 'Semua'
        };

        // API Client Murni PHP + MySQL (api.php)
        async function apiCall(action, payload = {}) {
            try {
                const res = await fetch('api.php?action=' + encodeURIComponent(action), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                    credentials: 'same-origin'
                });
                return await res.json();
            } catch (err) {
                return { success: false, message: 'Gagal terhubung ke server: ' + err.message };
            }
        }

        const formatRp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        const escHtml = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

        function showNotification(text, type = 'success') {
            const box = document.getElementById('global-alert');
            box.className = 'alert ' + (type === 'success' ? 'alert-success' : 'alert-error');
            document.getElementById('alert-icon').textContent = type === 'success' ? '✅' : '⚠️';
            document.getElementById('alert-text').textContent = text;
            box.style.display = 'flex';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        function hideNotification() { document.getElementById('global-alert').style.display = 'none'; }
        function toggleLoader(show) { document.getElementById('loading-overlay').style.display = show ? 'flex' : 'none'; }

        function navigateTo(pageId) {
            hideNotification();
            document.getElementById('main-nav-links').classList.remove('open');
            const restricted = ['booking', 'pembayaran', 'riwayat', 'wishlist', 'akun'];
            if (restricted.includes(pageId) && !state.currentUser) {
                showNotification('Silakan login terlebih dahulu untuk mengakses halaman ini.', 'error');
                pageId = 'auth';
            }
            const pages = ['landing','auth','lapangan','promo','wishlist','booking','pembayaran','riwayat','lacak','testimoni','blog','tentang','kontak','faq','syarat','privasi','akun'];
            pages.forEach(p => {
                const el = document.getElementById('page-' + p);
                if (el) el.style.display = (p === pageId) ? 'block' : 'none';
                const nl = document.getElementById('nav-' + p);
                if (nl) nl.classList.toggle('active', p === pageId);
            });
            state.currentPage = pageId;
            window.scrollTo({ top: 0, behavior: 'smooth' });

            if (pageId === 'lapangan') renderCourts();
            else if (pageId === 'promo') renderPromos();
            else if (pageId === 'wishlist') renderWishlist();
            else if (pageId === 'booking') initBookingPage();
            else if (pageId === 'pembayaran') renderCheckout();
            else if (pageId === 'riwayat') renderHistory();
            else if (pageId === 'testimoni') renderTestimonials();
            else if (pageId === 'blog') renderBlog();
            else if (pageId === 'faq') renderFaq();
            else if (pageId === 'akun') fillAccountForm();
        }

        async function refreshState(cb) {
            toggleLoader(true);
            const r = await apiCall('init');
            toggleLoader(false);
            if (r && r.daftar_lapangan) {
                state.daftarLapangan = r.daftar_lapangan;
                state.currentUser = r.currentUser || null;
                state.userProfile = r.userProfile || null;
                state.wishlist = r.wishlist || [];
                state.globalBookedSlots = r.global_booked_slots || {};
                state.bookings = r.bookings || [];
                state.rmaRequests = r.rma_requests || [];
                state.promos = r.promos || [];
                state.testimonials = r.testimonials || [];
                state.blogs = r.blogs || [];
                state.midtrans = r.midtrans || { enabled: false };
                updateNavbar();
            } else {
                showNotification(r.message || 'Gagal memuat data server.', 'error');
            }
            if (cb) cb();
        }

        function updateNavbar() {
            const c = document.getElementById('nav-auth-container');
            const showAuthMenus = !!state.currentUser;
            ['nav-booking','nav-riwayat','nav-wishlist'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.display = showAuthMenus ? 'inline-block' : 'none';
            });
            const cta = document.getElementById('cta-main-btn');
            if (showAuthMenus) {
                c.innerHTML = `<span class="user-badge" onclick="navigateTo('akun')" title="Pengaturan Akun">👤 ${escHtml(state.currentUser)}</span>
                               <button onclick="logout()" class="btn-logout">Keluar</button>`;
                if (cta) cta.textContent = 'Sewa Lapangan Sekarang';
            } else {
                c.innerHTML = `<button onclick="navigateTo('auth')" class="btn btn-primary btn-sm">Login / Daftar</button>`;
                if (cta) cta.textContent = 'Masuk & Mulai Booking';
            }
        }

        function handleHeroCta() { navigateTo(state.currentUser ? 'lapangan' : 'auth'); }

        async function submitAuth(type) {
            const payload = type === 'login'
                ? { username: document.getElementById('login-username').value.trim(), password: document.getElementById('login-password').value }
                : {
                    full_name: document.getElementById('reg-fullname').value.trim(),
                    username: document.getElementById('reg-username').value.trim(),
                    email: document.getElementById('reg-email').value.trim(),
                    phone: document.getElementById('reg-phone').value.trim(),
                    team_name: document.getElementById('reg-team').value.trim(),
                    password: document.getElementById('reg-password').value
                  };
            toggleLoader(true);
            const r = await apiCall(type, payload);
            toggleLoader(false);
            if (!r.success) return showNotification(r.message, 'error');
            if (type === 'login') {
                await refreshState(() => { navigateTo('lapangan'); showNotification(r.message, 'success'); });
            } else {
                showNotification(r.message, 'success');
            }
        }

        async function logout() {
            await apiCall('logout');
            state.currentUser = null;
            state.userProfile = null;
            state.wishlist = [];
            state.bookings = [];
            updateNavbar();
            navigateTo('landing');
            showNotification('Anda telah keluar dari akun.', 'success');
        }

        // KATALOG & WISHLIST
        function renderCourts() {
            const courts = Object.entries(state.daftarLapangan);
            const types = ['Semua', ...new Set(courts.map(([,c]) => c.tipe))];
            const locs  = ['Semua', ...new Set(courts.map(([,c]) => (c.lokasi || '').split(',')[0].trim()).filter(Boolean))];

            document.getElementById('type-filters').innerHTML = types.map(t =>
                `<button class="filter-chip ${state.filterType===t?'active':''}" onclick="state.filterType='${escHtml(t)}';renderCourts()">${escHtml(t)}</button>`
            ).join('');
            document.getElementById('location-filters').innerHTML = `<span style="font-size:12.5px;color:#888;">Area:</span>` + locs.map(l =>
                `<button class="filter-chip ${state.filterLocation===l?'active':''}" onclick="state.filterLocation='${escHtml(l)}';renderCourts()">${escHtml(l)}</button>`
            ).join('');

            const filtered = courts.filter(([,c]) =>
                (state.filterType === 'Semua' || c.tipe === state.filterType) &&
                (state.filterLocation === 'Semua' || (c.lokasi || '').toLowerCase().includes(state.filterLocation.toLowerCase()))
            );
            document.getElementById('courts-grid').innerHTML = filtered.length ? filtered.map(([id, c]) => courtCardHtml(id, c)).join('')
                : '<p style="color:var(--text-muted);">Tidak ada lapangan sesuai filter.</p>';
        }

        function courtCardHtml(id, c) {
            const saved = state.wishlist.includes(String(id));
            const img = c.image_url ? `<img src="${escHtml(c.image_url)}" alt="${escHtml(c.nama)}">` : `<div style="height:100%;display:flex;align-items:center;justify-content:center;font-size:48px;">${c.icon || '🏟️'}</div>`;
            const facs = (c.fasilitas || []).slice(0, 3).map(f => `<span class="fac-tag">${escHtml(f)}</span>`).join('');
            return `<div class="court-card">
                <div class="court-img-wrap">
                    ${img}
                    <span class="court-badge">${escHtml(c.tipe)}</span>
                    <button class="wish-btn ${saved?'saved':''}" onclick="toggleWishlist('${id}')" title="Simpan ke Wishlist">${saved ? '❤️' : '🤍'}</button>
                </div>
                <div class="court-body">
                    <div class="court-title">${escHtml(c.nama)}</div>
                    <div class="court-meta"><span>📍 ${escHtml(c.lokasi)}</span><span>⭐ ${escHtml(c.rating)}</span></div>
                    <div class="fac-tags">${facs}</div>
                    <div class="court-price">${formatRp(c.harga)} <small style="font-size:12px;color:#aaa;font-weight:400;">/ jam</small></div>
                    <button onclick="pickCourtForBooking('${id}')" class="btn btn-primary btn-sm" style="width:100%;margin-top:6px;">Pilih &amp; Booking</button>
                </div>
            </div>`;
        }

        async function toggleWishlist(courtId) {
            if (!state.currentUser) return showNotification('Silakan login untuk menggunakan fitur Wishlist.', 'error');
            const r = await apiCall('toggle_wishlist', { court_id: courtId });
            if (!r.success) return showNotification(r.message, 'error');
            if (r.saved) { if (!state.wishlist.includes(String(courtId))) state.wishlist.push(String(courtId)); }
            else { state.wishlist = state.wishlist.filter(x => x !== String(courtId)); }
            showNotification(r.message, 'success');
            if (state.currentPage === 'lapangan') renderCourts();
            if (state.currentPage === 'wishlist') renderWishlist();
        }

        function renderWishlist() {
            const items = state.wishlist.map(id => [id, state.daftarLapangan[id]]).filter(([,c]) => !!c);
            document.getElementById('wishlist-grid').innerHTML = items.length
                ? items.map(([id, c]) => courtCardHtml(id, c)).join('')
                : '<div class="card"><p style="color:var(--text-muted);">Belum ada lapangan di Wishlist Anda. Klik ikon ❤️ pada katalog lapangan untuk menyimpan.</p></div>';
        }

        function pickCourtForBooking(courtId) {
            state.selectedCourtId = String(courtId);
            state.selectedSlots = [];
            navigateTo('booking');
        }

        // BOOKING & SLOT
        function initBookingPage() {
            const sel = document.getElementById('booking-court');
            const entries = Object.entries(state.daftarLapangan);
            sel.innerHTML = entries.map(([id, c]) => `<option value="${id}">${escHtml(c.nama)} — ${formatRp(c.harga)}/jam</option>`).join('');
            if (!state.selectedCourtId && entries.length) state.selectedCourtId = entries[0][0];
            sel.value = state.selectedCourtId || '';
            const dt = document.getElementById('booking-date');
            dt.min = new Date().toISOString().split('T')[0];
            dt.value = state.selectedDate;
            const teamInput = document.getElementById('booking-team');
            if (!teamInput.value && state.userProfile && state.userProfile.team_name) {
                teamInput.value = state.userProfile.team_name;
            }
            renderSlots();
        }

        function onBookingInputChange() {
            state.selectedCourtId = document.getElementById('booking-court').value;
            state.selectedDate = document.getElementById('booking-date').value;
            state.selectedSlots = [];
            renderSlots();
        }

        function renderSlots() {
            const cid = state.selectedCourtId;
            const dt  = state.selectedDate;
            const taken = (state.globalBookedSlots[dt] && state.globalBookedSlots[dt][cid]) ? state.globalBookedSlots[dt][cid] : [];
            const avail = TIME_SLOTS.length - taken.length;
            const alertEl = document.getElementById('slot-quota-alert');
            if (avail <= 3) {
                alertEl.innerHTML = `<span style="color:#f87171;font-weight:700;">⚠️ Peringatan Kuota Terbatas: tersisa ${avail} slot tersedia pada tanggal ini!</span>`;
            } else {
                alertEl.innerHTML = `<span style="color:#4ade80;">✅ Tersedia ${avail} dari ${TIME_SLOTS.length} slot pada tanggal ${escHtml(dt)}.</span>`;
            }
            document.getElementById('slots-container').innerHTML = TIME_SLOTS.map(slot => {
                const isTaken = taken.includes(slot);
                const isSel   = state.selectedSlots.includes(slot);
                return `<button class="slot-btn ${isSel?'selected':''}" ${isTaken?'disabled':''} onclick="toggleSlot('${slot}')">${slot}${isTaken?'<br><small>Terisi</small>':''}</button>`;
            }).join('');
            updateBookingSummary();
        }

        function toggleSlot(slot) {
            if (state.selectedSlots.includes(slot)) state.selectedSlots = state.selectedSlots.filter(s => s !== slot);
            else state.selectedSlots.push(slot);
            state.selectedSlots.sort();
            renderSlots();
        }

        function updateBookingSummary() {
            const c = state.daftarLapangan[state.selectedCourtId];
            const box = document.getElementById('booking-summary-box');
            if (!c || !state.selectedSlots.length) {
                box.innerHTML = 'Pilih lapangan dan minimal 1 slot jam bermain untuk melihat rincian biaya.';
                return;
            }
            const sub = c.harga * state.selectedSlots.length;
            const total = sub + 5000;
            box.innerHTML = `
                <div><strong>Lapangan:</strong> ${escHtml(c.nama)}</div>
                <div><strong>Tanggal:</strong> ${escHtml(state.selectedDate)}</div>
                <div><strong>Slot (${state.selectedSlots.length} jam):</strong> ${escHtml(state.selectedSlots.join(', '))}</div>
                <div><strong>Subtotal:</strong> ${formatRp(sub)}</div>
                <div><strong>Biaya Admin:</strong> Rp 5.000</div>
                <div style="font-size:18px;color:var(--primary);font-weight:800;margin-top:8px;">Estimasi Total: ${formatRp(total)}</div>`;
        }

        async function proceedToPayment() {
            if (!state.selectedSlots.length) return showNotification('Pilih minimal 1 slot waktu terlebih dahulu.', 'error');
            toggleLoader(true);
            const r = await apiCall('prebook', {
                court_id: state.selectedCourtId,
                tanggal: state.selectedDate,
                slots: state.selectedSlots,
                team_name: document.getElementById('booking-team').value.trim()
            });
            toggleLoader(false);
            if (!r.success) return showNotification(r.message, 'error');
            state.tempBooking = r.temp_booking;
            navigateTo('pembayaran');
        }

        // CHECKOUT & PAYMENT
        function selectPayTab(tab, btn) {
            state.activePayTab = tab;
            document.querySelectorAll('.pay-tab').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            renderPayInstructions();
        }

        function renderPayInstructions() {
            const el = document.getElementById('pay-instructions');
            const map = {
                midtrans: state.midtrans && state.midtrans.enabled
                    ? '<strong>⚡ Midtrans Snap Payment Gateway (Sandbox/Live)</strong><br>Bayar otomatis dengan Virtual Account (BCA, BNI, BRI, Mandiri), QRIS, GoPay, atau Kartu melalui pop-up resmi Midtrans. Status pembayaran diverifikasi langsung via Midtrans API.'
                    : '<strong>⚡ Midtrans Gateway (Belum Dikonfigurasi)</strong><br><span style="color:#fbbf24;">Isi Client Key &amp; Server Key Sandbox Anda di <code>bolang-admin/config/midtrans.php</code> agar pop-up Midtrans aktif.</span>',
                qris: '<strong>📱 QRIS Instant (Otomatis Terverifikasi)</strong><br>Scan kode QRIS Bolang.com melalui aplikasi m-Banking atau E-Wallet Anda. Status pesanan langsung berubah menjadi <b>Berhasil</b> dan E-Ticket QR aktif seketika.',
                bank: '<strong>🏦 Transfer Bank / Virtual Account</strong><br>BCA Virtual Account: <b>8800-0812-8800-7007</b> a.n. Bolang Sport Indonesia<br>Mandiri VA: <b>8900-0812-8800-7007</b><br>Setelah membuat pesanan, unggah bukti transfer di halaman Riwayat untuk verifikasi admin.',
                ewallet: '<strong>💳 E-Wallet (GoPay / OVO / DANA / ShopeePay)</strong><br>Transfer ke nomor resmi <b>0812-8800-7007</b> a.n. Bolang.com, lalu unggah screenshot bukti bayar pada halaman Riwayat.',
                cod: '<strong>🏟️ Bayar di Venue (COD / Pay at Court)</strong><br>Reservasi jadwal Anda dikunci sekarang dan pembayaran dilakukan tunai/EDC di resepsionis venue maksimal 15 menit sebelum jam main.'
            };
            el.innerHTML = map[state.activePayTab] || map.qris;
        }

        function renderCheckout() {
            const t = state.tempBooking;
            if (!t) { navigateTo('booking'); return; }
            renderPayInstructions();
            document.getElementById('checkout-summary').innerHTML = `
                <div><strong>Arena:</strong> ${escHtml(t.court_nama)}</div>
                <div><strong>Tanggal:</strong> ${escHtml(t.tanggal)}</div>
                <div><strong>Tim:</strong> ${escHtml(t.team_name || state.currentUser)}</div>
                <div><strong>Slot:</strong> ${escHtml(t.slots.join(', '))}</div>
                <hr style="border-color:#282828;margin:10px 0;">
                <div>Subtotal: <span style="float:right;">${formatRp(t.subtotal)}</span></div>
                <div>Biaya Admin: <span style="float:right;">${formatRp(t.admin_fee)}</span></div>
                <div style="color:#4ade80;">Diskon Voucher ${t.voucher_code ? '('+escHtml(t.voucher_code)+')' : ''}: <span style="float:right;">- ${formatRp(t.discount || 0)}</span></div>
                <hr style="border-color:#282828;margin:10px 0;">
                <div style="font-size:20px;font-weight:800;color:var(--primary);">Total Bayar: <span style="float:right;">${formatRp(t.total)}</span></div>`;
        }

        async function applyCheckoutVoucher() {
            if (!state.tempBooking) return;
            const code = document.getElementById('checkout-voucher').value.trim();
            const r = await apiCall('apply_voucher', { code, subtotal: state.tempBooking.subtotal });
            const fb = document.getElementById('voucher-feedback');
            if (!r.success) {
                fb.style.color = '#f87171';
                fb.textContent = r.message;
                return;
            }
            fb.style.color = '#4ade80';
            fb.textContent = r.message;
            state.tempBooking.discount = r.discount;
            state.tempBooking.voucher_code = r.code;
            state.tempBooking.total = Math.max(0, state.tempBooking.subtotal - r.discount) + state.tempBooking.admin_fee;
            renderCheckout();
        }

        async function confirmPayment() {
            if (!state.tempBooking) return;
            if (state.activePayTab === 'midtrans') {
                toggleLoader(true);
                const r = await apiCall('midtrans_pay', {
                    temp: state.tempBooking,
                    voucher_code: state.tempBooking.voucher_code || '',
                    team_name: state.tempBooking.team_name || ''
                });
                toggleLoader(false);
                if (!r.success) return showNotification(r.message, 'error');
                state.activeBookingId = r.invoiceId;
                state.tempBooking = null;
                state.selectedSlots = [];
                if (typeof window.snap !== 'undefined' && r.snap_token) {
                    window.snap.pay(r.snap_token, {
                        onSuccess: async () => { await syncMidtransStatus(r.invoiceId, true); },
                        onPending: async () => {
                            await refreshState(() => {
                                navigateTo('riwayat');
                                showNotification('Pesanan ' + r.invoiceId + ' menunggu pembayaran di Midtrans. Setelah bayar, klik Cek Status Midtrans.', 'success');
                            });
                        },
                        onError: async () => {
                            await refreshState(() => {
                                navigateTo('riwayat');
                                showNotification('Pembayaran Midtrans gagal atau dibatalkan. Anda dapat mencoba lagi dari Riwayat.', 'error');
                            });
                        },
                        onClose: async () => {
                            await refreshState(() => {
                                navigateTo('riwayat');
                                showNotification('Pop-up Midtrans ditutup. Klik Lanjutkan Bayar atau Cek Status Midtrans di Riwayat.', 'success');
                            });
                        }
                    });
                } else if (r.redirect_url) {
                    window.open(r.redirect_url, '_blank');
                    await refreshState(() => {
                        navigateTo('riwayat');
                        showNotification('Halaman pembayaran Midtrans dibuka di tab baru. Setelah selesai bayar, klik Cek Status Midtrans.', 'success');
                    });
                }
                return;
            }
            const methodMap = { qris: ['QRIS', 'QRIS Instant'], bank: ['Transfer', 'Transfer Bank / VA'], ewallet: ['E-Wallet', 'E-Wallet (GoPay/OVO/DANA)'], cod: ['COD', 'Bayar di Venue (COD)'] };
            const [method, detail] = methodMap[state.activePayTab] || methodMap.qris;
            toggleLoader(true);
            const r = await apiCall('pay', {
                temp: state.tempBooking,
                method,
                detail,
                voucher_code: state.tempBooking.voucher_code || '',
                team_name: state.tempBooking.team_name || ''
            });
            toggleLoader(false);
            if (!r.success) return showNotification(r.message, 'error');
            state.activeBookingId = r.invoiceId;
            state.tempBooking = null;
            state.selectedSlots = [];
            await refreshState(() => {
                navigateTo('riwayat');
                showNotification('Pesanan ' + r.invoiceId + ' berhasil dibuat! E-Ticket QR Anda sudah terbit.', 'success');
            });
        }

        async function syncMidtransStatus(bookingId, goRiwayat = false) {
            toggleLoader(true);
            const r = await apiCall('check_midtrans_status', { id: bookingId });
            toggleLoader(false);
            if (!r.success) {
                if (goRiwayat) await refreshState(() => navigateTo('riwayat'));
                return showNotification(r.message, 'error');
            }
            state.activeBookingId = bookingId;
            await refreshState(() => {
                if (goRiwayat) navigateTo('riwayat');
                else renderHistory();
                showNotification(r.message, r.status === 'Berhasil' ? 'success' : 'error');
            });
        }

        function resumeMidtransPay(token, bookingId) {
            if (typeof window.snap === 'undefined') {
                return showNotification('Snap.js belum dimuat. Pastikan Client Key di midtrans.php sudah diisi.', 'error');
            }
            window.snap.pay(token, {
                onSuccess: async () => { await syncMidtransStatus(bookingId, false); },
                onPending: () => showNotification('Transaksi masih menunggu pembayaran. Selesaikan di Simulator Midtrans lalu klik Cek Status Midtrans.', 'success'),
                onError: () => showNotification('Pembayaran Midtrans gagal.', 'error')
            });
        }

        // RIWAYAT, E-TICKET QR DETERMINISTIK, UPLOAD BUKTI, RMA
        function drawPseudoQR(canvas, text) {
            const ctx = canvas.getContext('2d');
            const size = 21, scale = Math.floor(canvas.width / size);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#111111';
            const drawFinder = (ox, oy) => {
                for (let y = 0; y < 7; y++) for (let x = 0; x < 7; x++) {
                    const border = x === 0 || x === 6 || y === 0 || y === 6;
                    const inner = x >= 2 && x <= 4 && y >= 2 && y <= 4;
                    if (border || inner) ctx.fillRect((ox + x) * scale, (oy + y) * scale, scale, scale);
                }
            };
            drawFinder(0, 0); drawFinder(size - 7, 0); drawFinder(0, size - 7);
            let seed = 2166136261;
            for (let i = 0; i < text.length; i++) seed = Math.imul(seed ^ text.charCodeAt(i), 16777619);
            for (let y = 0; y < size; y++) for (let x = 0; x < size; x++) {
                const inFinder = (x < 8 && y < 8) || (x >= size - 8 && y < 8) || (x < 8 && y >= size - 8);
                if (inFinder) continue;
                seed = (seed * 1664525 + 1013904223) >>> 0;
                if ((seed >>> 24) % 2 === 0) ctx.fillRect(x * scale, y * scale, scale, scale);
            }
        }

        function renderHistory() {
            const listEl = document.getElementById('history-list');
            if (!state.bookings.length) {
                document.getElementById('active-ticket-wrap').style.display = 'none';
                listEl.innerHTML = '<p style="color:var(--text-muted);">Belum ada riwayat pemesanan.</p>';
            } else {
                const active = state.bookings.find(b => b.id === state.activeBookingId) || state.bookings[0];
                showTicketDetail(active);
                listEl.innerHTML = state.bookings.map(b => {
                    const stCls = b.status === 'Berhasil' ? 'st-ok' : (b.status === 'Pending' ? 'st-wait' : 'st-bad');
                    return `<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:14px 0;border-bottom:1px solid #242424;">
                        <div>
                            <strong style="color:var(--primary);">${escHtml(b.id)}</strong> — ${escHtml(b.lapangan_nama)}
                            <div style="font-size:12.5px;color:var(--text-muted);">${escHtml(b.tanggal)} | ${escHtml(b.waktu.join(', '))} | ${escHtml(b.metode)}</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <strong>${formatRp(b.total)}</strong>
                            <span class="status-pill ${stCls}">${escHtml(b.status)}</span>
                            <button onclick="selectTicket('${escHtml(b.id)}')" class="btn btn-secondary btn-sm">Lihat E-Ticket</button>
                        </div>
                    </div>`;
                }).join('');
            }
            const rmaEl = document.getElementById('rma-list');
            rmaEl.innerHTML = state.rmaRequests.length ? state.rmaRequests.map(r =>
                `<div style="padding:10px 0;border-bottom:1px solid #242424;">
                    <strong>${escHtml(r.booking_id)}</strong> (${escHtml(r.request_type)}) — <span class="status-pill ${r.status==='Disetujui'?'st-ok':(r.status==='Ditolak'?'st-bad':'st-wait')}">${escHtml(r.status)}</span>
                    <div style="font-size:12.5px;color:#aaa;margin-top:4px;">Alasan: ${escHtml(r.reason)} ${r.admin_note ? ' | Catatan Admin: ' + escHtml(r.admin_note) : ''}</div>
                </div>`
            ).join('') : 'Belum ada pengajuan Reschedule atau Refund.';
        }

        function selectTicket(id) {
            state.activeBookingId = id;
            const b = state.bookings.find(x => x.id === id);
            if (b) showTicketDetail(b);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function showTicketDetail(b) {
            document.getElementById('active-ticket-wrap').style.display = 'block';
            document.getElementById('t-id').textContent = b.id;
            document.getElementById('t-status').textContent = b.status;
            document.getElementById('t-court').textContent = b.lapangan_nama;
            document.getElementById('t-date').textContent = b.tanggal;
            document.getElementById('t-team').textContent = b.team_name || state.currentUser;
            document.getElementById('t-checkin').textContent = b.checkin_status || 'Belum Check-In';
            document.getElementById('t-slots').textContent = (b.waktu || []).join(', ');
            document.getElementById('t-total').textContent = formatRp(b.total);
            document.getElementById('t-qr-label').textContent = b.id;
            drawPseudoQR(document.getElementById('ticket-qr-canvas'), 'BOLANG-ETICKET|' + b.id + '|' + b.tanggal);

            const proofBox = document.getElementById('proof-upload-box');
            proofBox.style.display = b.status === 'Pending' ? 'block' : 'none';
            document.getElementById('proof-preview-note').textContent = b.payment_proof ? '✅ Bukti bayar sudah terunggah: ' + b.payment_proof : '';

            const act = document.getElementById('ticket-actions');
            let btns = `<button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Cetak E-Ticket</button>`;
            if (b.status === 'Pending' && b.snap_token) {
                btns += `<button onclick="resumeMidtransPay('${escHtml(b.snap_token)}','${escHtml(b.id)}')" class="btn btn-primary btn-sm">💳 Lanjutkan Bayar Midtrans</button>`;
                btns += `<button onclick="syncMidtransStatus('${escHtml(b.id)}', false)" class="btn btn-secondary btn-sm">🔄 Cek Status Midtrans</button>`;
            }
            if (b.status !== 'Dibatalkan') {
                btns += `<button onclick="openRmaModal('${escHtml(b.id)}')" class="btn btn-secondary btn-sm">🔄 Ajukan Reschedule / Refund</button>`;
                btns += `<button onclick="cancelBooking('${escHtml(b.id)}')" class="btn btn-danger btn-sm">Batalkan Pesanan</button>`;
            }
            act.innerHTML = btns;
        }

        async function uploadPaymentProof() {
            const fileInput = document.getElementById('proof-file-input');
            if (!fileInput.files.length) return showNotification('Pilih gambar bukti transfer terlebih dahulu.', 'error');
            const fd = new FormData();
            fd.append('booking_id', state.activeBookingId || (state.bookings[0] && state.bookings[0].id) || '');
            fd.append('proof', fileInput.files[0]);
            toggleLoader(true);
            const res = await fetch('api.php?action=upload_proof', { method: 'POST', body: fd, credentials: 'same-origin' });
            const r = await res.json();
            toggleLoader(false);
            if (!r.success) return showNotification(r.message, 'error');
            showNotification(r.message, 'success');
            refreshState(() => renderHistory());
        }

        async function cancelBooking(id) {
            if (!confirm('Batalkan booking ' + id + '? Slot jadwal akan dibebaskan.')) return;
            toggleLoader(true);
            const r = await apiCall('cancel', { id });
            toggleLoader(false);
            if (!r.success) return showNotification(r.message, 'error');
            await refreshState(() => { renderHistory(); showNotification(r.message, 'success'); });
        }

        function openRmaModal(bookingId) {
            document.getElementById('rma-booking-id').value = bookingId;
            document.getElementById('rma-modal').classList.add('open');
        }

        async function submitRmaRequest() {
            const payload = {
                booking_id: document.getElementById('rma-booking-id').value,
                request_type: document.getElementById('rma-type').value,
                requested_date: document.getElementById('rma-date').value,
                requested_slots: document.getElementById('rma-slots').value.trim(),
                reason: document.getElementById('rma-reason').value.trim()
            };
            toggleLoader(true);
            const r = await apiCall('request_rma', payload);
            toggleLoader(false);
            if (!r.success) return showNotification(r.message, 'error');
            document.getElementById('rma-modal').classList.remove('open');
            await refreshState(() => { renderHistory(); showNotification(r.message, 'success'); });
        }

        // PROMO, TRACKING, TESTIMONI, BLOG, FAQ, KONTAK, AKUN
        function renderPromos() {
            document.getElementById('promo-grid').innerHTML = state.promos.length ? state.promos.map(p => {
                const label = p.discount_type === 'percent' ? p.discount_value + '%' : formatRp(p.discount_value);
                return `<div class="card">
                    <span class="status-pill st-ok" style="margin-bottom:10px;">Diskon ${escHtml(label)}</span>
                    <h3 style="margin-bottom:8px;">${escHtml(p.title)}</h3>
                    <p style="font-size:13.5px;color:var(--text-muted);line-height:1.6;margin-bottom:12px;">${escHtml(p.description)}</p>
                    <div style="font-size:12px;color:#aaa;margin-bottom:14px;">Min. transaksi: ${formatRp(p.min_transaction)} • Berlaku s/d ${escHtml(p.valid_until)}</div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <span class="promo-code">${escHtml(p.code)}</span>
                        <button onclick="copyVoucher('${escHtml(p.code)}')" class="btn btn-primary btn-sm">Salin Kode</button>
                    </div>
                </div>`;
            }).join('') : '<p style="color:var(--text-muted);">Belum ada promo aktif saat ini.</p>';
        }

        function copyVoucher(code) {
            if (navigator.clipboard) navigator.clipboard.writeText(code);
            showNotification('Kode voucher ' + code + ' disalin! Gunakan di halaman Checkout.', 'success');
        }

        async function trackBookingCode() {
            const code = document.getElementById('track-code-input').value.trim();
            const r = await apiCall('track_booking', { code });
            const outEl = document.getElementById('track-result');
            if (!r.success) {
                outEl.innerHTML = `<div class="alert alert-error" style="display:flex;"><span>⚠️</span><p>${escHtml(r.message)}</p></div>`;
                return;
            }
            const b = r.booking;
            const stCls = b.status === 'Berhasil' ? 'st-ok' : (b.status === 'Pending' ? 'st-wait' : 'st-bad');
            outEl.innerHTML = `<div class="card" style="background:#0d0d0d;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <h3 style="color:var(--primary);">${escHtml(b.id)}</h3>
                    <span class="status-pill ${stCls}">${escHtml(b.status)}</span>
                </div>
                <div style="font-size:14px;line-height:1.9;">
                    <div><strong>Pemesan / Tim:</strong> ${escHtml(b.full_name)} ${b.team_name ? '('+escHtml(b.team_name)+')' : ''}</div>
                    <div><strong>Lapangan:</strong> ${escHtml(b.court_name)} — ${escHtml(b.location)}</div>
                    <div><strong>Tanggal &amp; Jam:</strong> ${escHtml(b.booking_date)} | ${escHtml((b.slots||[]).join(', '))}</div>
                    <div><strong>Metode &amp; Total:</strong> ${escHtml(b.payment_method)} — ${formatRp(b.total_amount)}</div>
                    <div><strong>Status Check-In Venue:</strong> <span class="status-pill st-ok">${escHtml(b.checkin_status)}</span></div>
                </div>
            </div>`;
        }

        function renderTestimonials() {
            const formCard = document.getElementById('testimonial-form-card');
            formCard.style.display = state.currentUser ? 'block' : 'none';
            if (state.currentUser) {
                document.getElementById('testi-court').innerHTML = Object.entries(state.daftarLapangan)
                    .map(([id, c]) => `<option value="${id}">${escHtml(c.nama)}</option>`).join('');
            }
            document.getElementById('testimonials-grid').innerHTML = state.testimonials.map(t => `
                <div class="card">
                    <div style="color:#fbbf24;font-size:15px;margin-bottom:8px;">${'⭐'.repeat(Number(t.rating || 5))}</div>
                    <p style="font-size:14px;line-height:1.7;color:#e5e7eb;margin-bottom:14px;">"${escHtml(t.review)}"</p>
                    <div style="font-size:13px;font-weight:700;">${escHtml(t.customer_name)}</div>
                    <div style="font-size:12px;color:var(--text-muted);">${escHtml(t.court_name)}</div>
                </div>`).join('');
        }

        async function submitTestimonial() {
            const r = await apiCall('submit_testimonial', {
                court_id: document.getElementById('testi-court').value,
                rating: document.getElementById('testi-rating').value,
                review: document.getElementById('testi-review').value.trim()
            });
            if (!r.success) return showNotification(r.message, 'error');
            document.getElementById('testi-review').value = '';
            await refreshState(() => { renderTestimonials(); showNotification(r.message, 'success'); });
        }

        function renderBlog() {
            document.getElementById('blog-grid').innerHTML = state.blogs.map((b, idx) => `
                <div class="card" style="display:flex;flex-direction:column;">
                    <img class="blog-thumb" src="${escHtml(b.thumbnail || 'assets/img/courts/futsal-1.jpg')}" alt="${escHtml(b.title)}">
                    <span class="status-pill st-ok" style="align-self:flex-start;margin-bottom:8px;">${escHtml(b.category)}</span>
                    <h3 style="font-size:16.5px;margin-bottom:6px;">${escHtml(b.title)}</h3>
                    <small style="color:var(--text-muted);margin-bottom:10px;">📅 ${escHtml(b.published_at)}</small>
                    <p style="font-size:13.5px;color:#ccc;line-height:1.6;margin-bottom:14px;flex:1;">${escHtml(b.excerpt)}</p>
                    <button onclick="openBlogModal(${idx})" class="btn btn-secondary btn-sm">Baca Selengkapnya</button>
                </div>`).join('');
        }

        function openBlogModal(idx) {
            const b = state.blogs[idx];
            if (!b) return;
            document.getElementById('bm-cat').textContent = b.category;
            document.getElementById('bm-title').textContent = b.title;
            document.getElementById('bm-date').textContent = 'Dipublikasikan: ' + b.published_at;
            document.getElementById('bm-img').src = b.thumbnail || 'assets/img/courts/futsal-1.jpg';
            document.getElementById('bm-content').textContent = b.content;
            document.getElementById('blog-modal').classList.add('open');
        }

        function renderFaq(list = FAQ_DATA) {
            document.getElementById('faq-list').innerHTML = list.map(f => `
                <div class="faq-item">
                    <button class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                        <span>${escHtml(f.q)}</span><span>＋</span>
                    </button>
                    <div class="faq-a">${escHtml(f.a)}</div>
                </div>`).join('') || '<p style="color:var(--text-muted);">Tidak ditemukan pertanyaan yang cocok.</p>';
        }

        function filterFaq() {
            const q = document.getElementById('faq-search').value.toLowerCase().trim();
            renderFaq(FAQ_DATA.filter(f => f.q.toLowerCase().includes(q) || f.a.toLowerCase().includes(q)));
        }

        async function submitContactForm() {
            const r = await apiCall('submit_contact', {
                name: document.getElementById('contact-name').value.trim(),
                email: document.getElementById('contact-email').value.trim(),
                subject: document.getElementById('contact-subject').value.trim(),
                message: document.getElementById('contact-message').value.trim()
            });
            if (!r.success) return showNotification(r.message, 'error');
            ['contact-name','contact-email','contact-subject','contact-message'].forEach(id => document.getElementById(id).value = '');
            showNotification(r.message, 'success');
        }

        function fillAccountForm() {
            const p = state.userProfile || {};
            document.getElementById('prof-fullname').value = p.full_name || '';
            document.getElementById('prof-email').value = p.email || '';
            document.getElementById('prof-phone').value = p.phone || '';
            document.getElementById('prof-team').value = p.team_name || '';
            document.getElementById('prof-notif-email').checked = !!Number(p.notif_email ?? 1);
            document.getElementById('prof-notif-wa').checked = !!Number(p.notif_wa ?? 1);
        }

        async function saveUserProfile() {
            const r = await apiCall('update_profile', {
                full_name: document.getElementById('prof-fullname').value.trim(),
                email: document.getElementById('prof-email').value.trim(),
                phone: document.getElementById('prof-phone').value.trim(),
                team_name: document.getElementById('prof-team').value.trim(),
                notif_email: document.getElementById('prof-notif-email').checked ? 1 : 0,
                notif_wa: document.getElementById('prof-notif-wa').checked ? 1 : 0
            });
            if (!r.success) return showNotification(r.message, 'error');
            await refreshState(() => showNotification(r.message, 'success'));
        }

        async function submitChangePassword() {
            const o = document.getElementById('pw-old').value;
            const n = document.getElementById('pw-new').value;
            const c = document.getElementById('pw-confirm').value;
            if (n !== c) return showNotification('Konfirmasi password baru tidak sama.', 'error');
            const r = await apiCall('change_password', { old_password: o, new_password: n });
            if (!r.success) return showNotification(r.message, 'error');
            ['pw-old','pw-new','pw-confirm'].forEach(id => document.getElementById(id).value = '');
            showNotification(r.message, 'success');
        }

        // Inisialisasi Awal
        document.addEventListener('DOMContentLoaded', () => {
            refreshState(() => navigateTo('landing'));
        });
    </script>
</body>
</html>
