<?php
// Komponen Footer Reusable Bolang.com (PHP Include — 100% PHP Native + MySQL)
$sName    = htmlspecialchars($siteSettings['site_name'] ?? 'Bolang.com', ENT_QUOTES, 'UTF-8');
$sTagline = htmlspecialchars($siteSettings['site_tagline'] ?? 'Platform Booking Lapangan Olahraga Terpercaya & Premium', ENT_QUOTES, 'UTF-8');
$sAddr    = htmlspecialchars($siteSettings['contact_address'] ?? 'Jl. Kemang Raya No. 88, Jakarta Selatan', ENT_QUOTES, 'UTF-8');
$sPhone   = htmlspecialchars($siteSettings['contact_phone'] ?? '+62 812-8800-7007', ENT_QUOTES, 'UTF-8');
$sEmail   = htmlspecialchars($siteSettings['contact_email'] ?? 'halo@bolang.com', ENT_QUOTES, 'UTF-8');
$sHours   = htmlspecialchars($siteSettings['business_hours'] ?? 'Setiap Hari, 06:00 – 22:00 WIB', ENT_QUOTES, 'UTF-8');
$sFooter  = htmlspecialchars($siteSettings['footer_text'] ?? '© 2026 Bolang.com — Platform Booking Lapangan Olahraga Premium (PHP Native & MySQL). Hak Cipta Dilindungi.', ENT_QUOTES, 'UTF-8');
?>
<footer class="site-footer">
    <div class="footer-grid">
        <div>
            <div class="footer-brand"><?= $sName ?></div>
            <p class="footer-desc"><?= $sTagline ?>. Sistem reservasi real-time anti-bentrok berbasis PHP Native &amp; MySQL untuk area Jakarta Selatan dan sekitarnya.</p>
        </div>
        <div>
            <h4>Navigasi</h4>
            <ul>
                <li><a onclick="navigateTo('landing')">Beranda</a></li>
                <li><a onclick="navigateTo('lapangan')">Katalog Lapangan</a></li>
                <li><a onclick="navigateTo('promo')">Promo &amp; Voucher</a></li>
                <li><a onclick="navigateTo('lacak')">Cek Status Booking</a></li>
                <li><a onclick="navigateTo('blog')">Blog &amp; Berita Olahraga</a></li>
            </ul>
        </div>
        <div>
            <h4>Informasi &amp; Bantuan</h4>
            <ul>
                <li><a onclick="navigateTo('tentang')">Tentang Kami</a></li>
                <li><a onclick="navigateTo('kontak')">Kontak Kami</a></li>
                <li><a onclick="navigateTo('faq')">FAQ (Tanya Jawab)</a></li>
                <li><a onclick="navigateTo('syarat')">Syarat &amp; Ketentuan</a></li>
                <li><a onclick="navigateTo('privasi')">Kebijakan Privasi</a></li>
            </ul>
        </div>
        <div>
            <h4>Hubungi Kami</h4>
            <p class="footer-contact">📍 <?= $sAddr ?></p>
            <p class="footer-contact">📞 <?= $sPhone ?></p>
            <p class="footer-contact">✉️ <?= $sEmail ?></p>
            <p class="footer-contact">🕒 <?= $sHours ?></p>
        </div>
    </div>
    <div class="footer-bottom">
        <p><?= $sFooter ?></p>
    </div>
</footer>
