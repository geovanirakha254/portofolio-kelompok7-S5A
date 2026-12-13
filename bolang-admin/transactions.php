<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $map = ['confirm' => 'Berhasil', 'cancel' => 'Dibatalkan'];
    if (isset($map[$_POST['action'] ?? ''])) {
        $pdo->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$map[$_POST['action']], $_POST['id'] ?? '']);
        flash('Status pesanan ' . ($_POST['id'] ?? '') . ' diperbarui.');
    }
    header('Location: transactions.php?' . $_SERVER['QUERY_STRING']); exit;
}
$q = trim($_GET['q'] ?? ''); $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? ''; $st = $_GET['status'] ?? '';
$w = []; $p = [];
if ($q !== '') { $w[] = '(b.id LIKE ? OR u.full_name LIKE ? OR c.name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
if ($from) { $w[] = 'b.booking_date >= ?'; $p[] = $from; }
if ($to)   { $w[] = 'b.booking_date <= ?'; $p[] = $to; }
if (in_array($st, ['Pending', 'Berhasil', 'Dibatalkan'], true)) { $w[] = 'b.status = ?'; $p[] = $st; }
$sql = "SELECT b.*, u.full_name, c.name court, GROUP_CONCAT(d.time_slot ORDER BY d.time_slot SEPARATOR ', ') slots
        FROM bookings b JOIN users u ON u.id=b.user_id JOIN courts c ON c.id=b.court_id LEFT JOIN booking_details d ON d.booking_id=b.id"
     . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' GROUP BY b.id ORDER BY b.booking_date DESC, b.created_at DESC';
$s = $pdo->prepare($sql); $s->execute($p); $rows = $s->fetchAll();

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transaksi-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['ID', 'Pelanggan', 'Lapangan', 'Tanggal', 'Jam', 'Metode', 'Diskon', 'Total', 'Status', 'Check-In']);
    foreach ($rows as $r) fputcsv($o, [$r['id'], $r['full_name'], $r['court'], $r['booking_date'], $r['slots'], $r['payment_method'], $r['discount_amount'] ?? 0, $r['total_amount'], $r['status'], $r['checkin_status'] ?? '-']);
    exit;
}
if (isset($_GET['print'])) {
    $ok = array_sum(array_map(fn($r) => $r['status'] === 'Berhasil' ? $r['total_amount'] : 0, $rows)); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Ringkasan Transaksi</title>
<style>body{font-family:Arial,sans-serif;padding:24px}table{width:100%;border-collapse:collapse;font-size:12px}th,td{border:1px solid #999;padding:5px;text-align:left}th{background:#28a745;color:#fff}</style></head>
<body onload="print()"><h2>Bolang.com - Ringkasan Transaksi</h2>
<p>Dicetak: <?= date('d/m/Y H:i') ?> | Jumlah: <?= count($rows) ?> | Pendapatan (Berhasil): <b><?= rp($ok) ?></b></p>
<table><tr><th>ID</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal</th><th>Jam</th><th>Total</th><th>Status</th><th>Check-In</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['id']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['court']) ?></td><td><?= e($r['booking_date']) ?></td><td><?= e($r['slots']) ?></td><td><?= rp($r['total_amount']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['checkin_status'] ?? '-') ?></td></tr><?php endforeach; ?>
</table></body></html>
<?php exit; }
$title = 'Pesanan & Transaksi'; include 'includes/header.php';
$qs = http_build_query(array_filter(['q' => $q, 'from' => $from, 'to' => $to, 'status' => $st]));
?>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-3"><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari ID / pelanggan / lapangan"></div>
  <div class="col-6 col-md-2"><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
  <div class="col-6 col-md-2"><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Semua status</option>
    <?php foreach (['Pending', 'Berhasil', 'Dibatalkan'] as $o): ?><option <?= $st === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3 d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-search"></i></button>
    <a class="btn btn-outline-success" href="?<?= $qs ?>&export=1">CSV</a>
    <a class="btn btn-outline-light" target="_blank" href="?<?= $qs ?>&print=1">Cetak PDF</a>
  </div>
</form>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>ID</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal &amp; Jam</th><th>Metode</th><th>Total</th><th>Status</th><th>Check-In</th><th>Aksi</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><strong><?= e($r['id']) ?></strong></td>
  <td><?= e($r['full_name']) ?></td>
  <td><?= e($r['court']) ?></td>
  <td class="small"><?= e($r['booking_date']) ?><br><span class="text-muted"><?= e($r['slots']) ?></span></td>
  <td class="small"><?= e($r['payment_method']) ?></td>
  <td><?= rp($r['total_amount']) ?></td>
  <td><?= badge($r['status']) ?></td>
  <td><?= badge($r['checkin_status'] ?? 'Belum Check-In') ?></td>
  <td><?php if ($r['status'] === 'Pending'): ?>
    <form method="post" action="?<?= e($_SERVER['QUERY_STRING']) ?>" class="d-flex gap-1"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
      <button name="action" value="confirm" class="btn btn-sm btn-primary">Verifikasi</button>
      <button name="action" value="cancel" class="btn btn-sm btn-outline-danger" onclick="return confirm('Batalkan pesanan?')">Batal</button></form>
  <?php elseif ($r['status'] === 'Berhasil'): ?>
    <form method="post" action="?<?= e($_SERVER['QUERY_STRING']) ?>"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
      <button name="action" value="cancel" class="btn btn-sm btn-outline-danger" onclick="return confirm('Batalkan pesanan?')">Batalkan</button></form>
  <?php else: ?>-<?php endif; ?></td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="9" class="text-center text-muted">Tidak ada data transaksi.</td></tr><?php endif; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
