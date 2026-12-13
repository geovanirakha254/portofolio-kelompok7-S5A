<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid = (int)($_POST['court_id'] ?? 0);
    $quota = max(1, min(16, (int)($_POST['daily_quota'] ?? 16)));
    $pdo->prepare("UPDATE courts SET daily_quota=? WHERE id=?")->execute([$quota, $cid]);
    flash('Kuota slot harian lapangan diperbarui.');
    header('Location: slots.php?date=' . urlencode($_POST['date'] ?? date('Y-m-d'))); exit;
}
$date = $_GET['date'] ?? date('Y-m-d');
$rows = $pdo->prepare("SELECT c.id, c.name, c.type, c.location, c.daily_quota, c.status,
                              COUNT(d.id) AS booked_slots
                       FROM courts c
                       LEFT JOIN bookings b ON b.court_id=c.id AND b.booking_date=? AND b.status<>'Dibatalkan'
                       LEFT JOIN booking_details d ON d.booking_id=b.id
                       GROUP BY c.id ORDER BY booked_slots DESC, c.id ASC");
$rows->execute([$date]);
$list = $rows->fetchAll();
$lowAlerts = array_filter($list, fn($r) => ((int)$r['daily_quota'] - (int)$r['booked_slots']) <= 3 || $r['status'] === 'maintenance');

$title = 'Manajemen Kuota Slot & Peringatan Jadwal Penuh';
include 'includes/header.php';
?>
<form method="get" class="row g-2 mb-3 align-items-center">
  <div class="col-auto"><label class="form-label mb-0 small text-muted">Pantau Tanggal:</label></div>
  <div class="col-auto"><input type="date" name="date" value="<?= e($date) ?>" class="form-control form-control-sm"></div>
  <div class="col-auto"><button class="btn btn-sm btn-primary">Tampilkan</button></div>
</form>

<?php if ($lowAlerts): ?>
<div class="alert alert-danger py-2 mb-4">
  <strong><i class="bi bi-bell-fill me-1"></i>Low Slot Alert (Peringatan Kuota Tipis / Maintenance):</strong>
  <?= count($lowAlerts) ?> lapangan memiliki sisa ≤ 3 slot atau berstatus maintenance pada tanggal <?= e($date) ?>.
</div>
<?php else: ?>
<div class="alert alert-success py-2 mb-4"><i class="bi bi-check-circle me-1"></i>Semua lapangan memiliki ketersediaan slot aman pada tanggal <?= e($date) ?>.</div>
<?php endif; ?>

<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>Lapangan</th><th>Kategori</th><th>Kuota Harian</th><th>Terpesan</th><th>Sisa Slot</th><th>Status Peringatan</th><th>Ubah Kuota</th></tr>
<?php foreach ($list as $r):
  $quota = (int)($r['daily_quota'] ?: 16);
  $used  = (int)$r['booked_slots'];
  $rem   = max(0, $quota - $used);
  $alertBadge = $r['status'] === 'maintenance'
    ? '<span class="badge bg-warning text-dark">Maintenance</span>'
    : ($rem === 0 ? '<span class="badge bg-danger">PENUH (0 Slot)</span>'
      : ($rem <= 3 ? '<span class="badge bg-danger">KRITIS (Sisa '.$rem.')</span>' : '<span class="badge bg-success">Aman</span>'));
?>
<tr>
  <td><strong><?= e($r['name']) ?></strong><div class="small text-muted"><?= e($r['location']) ?></div></td>
  <td><?= e($r['type']) ?></td>
  <td><?= $quota ?> slot</td>
  <td><?= $used ?> slot</td>
  <td><strong><?= $rem ?> slot</strong></td>
  <td><?= $alertBadge ?></td>
  <td>
    <form method="post" class="d-flex gap-1"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="court_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="date" value="<?= e($date) ?>">
      <input type="number" name="daily_quota" min="1" max="16" value="<?= $quota ?>" class="form-control form-control-sm" style="width:70px">
      <button class="btn btn-sm btn-outline-success">Simpan</button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
