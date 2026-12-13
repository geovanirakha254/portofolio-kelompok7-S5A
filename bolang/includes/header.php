<?php
// Komponen Header & Navigasi Reusable Bolang.com (PHP Include)
$siteName = htmlspecialchars($siteSettings['site_name'] ?? 'Bolang.com', ENT_QUOTES, 'UTF-8');
?>
<nav>
    <div class="brand" onclick="navigateTo('landing')">
        <div class="brand-logo">
            <img src="assets/img/logo-bolang.png" alt="Logo <?= $siteName ?>">
        </div>
        <span class="brand-name">Bolang<span class="brand-dot">.com</span></span>
    </div>
    <button class="nav-toggle" onclick="document.getElementById('main-nav-links').classList.toggle('open')" aria-label="Menu">☰</button>
    <div class="nav-links" id="main-nav-links">
        <a onclick="navigateTo('landing')" id="nav-landing">Beranda</a>
        <a onclick="navigateTo('lapangan')" id="nav-lapangan">Lapangan</a>
        <a onclick="navigateTo('promo')" id="nav-promo">Promo</a>
        <a onclick="navigateTo('lacak')" id="nav-lacak">Cek Booking</a>
        <a onclick="navigateTo('testimoni')" id="nav-testimoni">Testimoni</a>
        <a onclick="navigateTo('blog')" id="nav-blog">Blog</a>
        <a onclick="navigateTo('tentang')" id="nav-tentang">Tentang</a>
        <a onclick="navigateTo('kontak')" id="nav-kontak">Kontak</a>
        <a onclick="navigateTo('faq')" id="nav-faq">FAQ</a>
        <a onclick="navigateTo('wishlist')" id="nav-wishlist" style="display:none;">Wishlist</a>
        <a onclick="navigateTo('booking')" id="nav-booking" style="display:none;">Sewa</a>
        <a onclick="navigateTo('riwayat')" id="nav-riwayat" style="display:none;">Riwayat</a>
    </div>
    <div class="nav-auth" id="nav-auth-container">
        <!-- Dinamis via JS -->
    </div>
</nav>
