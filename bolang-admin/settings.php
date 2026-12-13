<?php
require 'includes/auth.php';
adminOnly(); checkCsrf();
$keys = ['site_name','site_tagline','contact_address','contact_phone','contact_email','business_hours','maps_embed_url','footer_text'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($keys as $k) {
        $stmt->execute([$k, trim($_POST[$k] ?? '')]);
    }
    flash('Pengaturan Website berhasil disimpan dan langsung aktif di Storefront!');
    header('Location: settings.php'); exit;
}
$cfg = bolangGetSettings($pdo);
$title = 'Manajemen Pengaturan Website';
include 'includes/header.php';
?>
<div class="card p-4">
  <form method="post" class="row g-3">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <div class="col-md-6"><label class="form-label">Nama Situs / Brand</label><input name="site_name" class="form-control" value="<?= e($cfg['site_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Tagline Utama</label><input name="site_tagline" class="form-control" value="<?= e($cfg['site_tagline']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Nomor Telepon / WhatsApp Resmi</label><input name="contact_phone" class="form-control" value="<?= e($cfg['contact_phone']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Email Resmi Bisnis</label><input name="contact_email" type="email" class="form-control" value="<?= e($cfg['contact_email']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Jam Operasional</label><input name="business_hours" class="form-control" value="<?= e($cfg['business_hours']) ?>"></div>
    <div class="col-md-6"><label class="form-label">URL Google Maps Embed</label><input name="maps_embed_url" class="form-control" value="<?= e($cfg['maps_embed_url']) ?>"></div>
    <div class="col-12"><label class="form-label">Alamat Lengkap Bisnis</label><input name="contact_address" class="form-control" value="<?= e($cfg['contact_address']) ?>"></div>
    <div class="col-12"><label class="form-label">Teks Footer Website (Tampil di Storefront)</label><input name="footer_text" class="form-control" value="<?= e($cfg['footer_text']) ?>"></div>
    <div class="col-12"><button class="btn btn-primary">Simpan Pengaturan Website</button></div>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
