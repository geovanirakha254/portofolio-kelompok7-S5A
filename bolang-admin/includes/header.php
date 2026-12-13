<?php
$cur = basename($_SERVER['SCRIPT_NAME']);
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$groups = [
    'Utama' => [
        'index.php'        => ['Dashboard & Analitik', 'bi-speedometer2'],
        'transactions.php' => ['Pesanan & Transaksi', 'bi-receipt'],
        'payments.php'     => ['Verifikasi Pembayaran', 'bi-credit-card-2-front'],
        'checkin.php'      => ['Check-In E-Ticket QR', 'bi-qr-code-scan'],
        'rma.php'          => ['Reschedule & Refund', 'bi-arrow-repeat'],
    ],
    'Katalog & Kuota' => [
        'courts.php'       => ['Lapangan & Fasilitas', 'bi-trophy'],
        'categories.php'   => ['Kategori Olahraga', 'bi-tags'],
        'slots.php'        => ['Kuota & Peringatan Slot', 'bi-calendar2-check'],
        'promos.php'       => ['Promo & Voucher', 'bi-ticket-perforated'],
    ],
    'Tata Kelola & Laporan' => array_filter([
        'finance.php'      => ['Laporan Keuangan', 'bi-graph-up-arrow'],
        'crm.php'          => ['CRM & Pelanggan', 'bi-person-hearts'],
        'users.php'        => $isAdmin ? ['Pengguna & RBAC', 'bi-people'] : null,
        'settings.php'     => $isAdmin ? ['Pengaturan Website', 'bi-gear'] : null,
    ]),
];
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Admin') ?> - Bolang.com ERP</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head>
<body>
<aside class="sidebar" id="sb">
  <h4 class="fw-bold mb-2"><span class="text-success">Bo</span>lang<small class="text-muted">.com</small></h4>
  <div class="small text-muted mb-3">Panel ERP Admin</div>
  <?php foreach ($groups as $gName => $items): ?>
    <div class="nav-group"><?= e($gName) ?></div>
    <?php foreach ($items as $f => [$l, $i]): ?>
      <a href="<?= e($f) ?>" class="<?= $cur === $f ? 'active' : '' ?>"><i class="bi <?= e($i) ?>"></i><span><?= e($l) ?></span></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <hr class="border-secondary">
  <div class="small text-muted mb-2"><?= e($_SESSION['name']) ?> (<?= e($_SESSION['role']) ?>)</div>
  <a href="../bolang/index.php" target="_blank"><i class="bi bi-box-arrow-up-right"></i><span>Lihat Storefront</span></a>
  <a href="logout.php"><i class="bi bi-box-arrow-left"></i><span>Keluar</span></a>
</aside>
<main class="main">
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-outline-success d-lg-none" onclick="document.getElementById('sb').classList.toggle('show')"><i class="bi bi-list"></i></button>
    <h3 class="fw-bold mb-0"><?= e($title ?? '') ?></h3>
  </div>
  <span class="small text-muted d-none d-md-inline">Bolang.com ERP • PHP Native &amp; MySQL</span>
</div>
<?php if ($m = flash()): ?><div class="alert alert-success py-2"><?= e($m) ?></div><?php endif; ?>
