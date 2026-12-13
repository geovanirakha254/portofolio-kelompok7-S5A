<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = strtoupper(trim($_POST['id'] ?? ''));
    $act = $_POST['action'] ?? '';
    if ($act === 'checkin') {
        $pdo->prepare("UPDATE bookings SET checkin_status='Sudah Check-In', checked_in_at=NOW() WHERE id=? AND status='Berhasil'")->execute([$id]);
        flash("E-Ticket $id berhasil Check-In di venue!");
    } elseif ($act === 'finish') {
        $pdo->prepare("UPDATE bookings SET checkin_status='Selesai' WHERE id=?")->execute([$id]);
        flash("Sesi bermain $id ditandai Selesai.");
    }
    header('Location: checkin.php?code=' . urlencode($id)); exit;
}
$code = strtoupper(trim($_GET['code'] ?? ''));
$found = null;
if ($code !== '') {
    $s = $pdo->prepare("SELECT b.*, u.full_name, u.phone, c.name court, GROUP_CONCAT(d.time_slot ORDER BY d.time_slot SEPARATOR ', ') slots
                        FROM bookings b JOIN users u ON u.id=b.user_id JOIN courts c ON c.id=b.court_id LEFT JOIN booking_details d ON d.booking_id=b.id
                        WHERE b.id = ? GROUP BY b.id");
    $s->execute([$code]);
    $found = $s->fetch();
}
$upcoming = $pdo->query("SELECT b.*, u.full_name, c.name court, GROUP_CONCAT(d.time_slot ORDER BY d.time_slot SEPARATOR ', ') slots
                         FROM bookings b JOIN users u ON u.id=b.user_id JOIN courts c ON c.id=b.court_id LEFT JOIN booking_details d ON d.booking_id=b.id
                         WHERE b.status='Berhasil' ORDER BY b.booking_date DESC, b.id DESC LIMIT 15")->fetchAll();
$title = 'Digital Fulfillment & Check-In E-Ticket QR';
include 'includes/header.php';
?>
<div class="card p-3 mb-4">
  <h6 class="mb-2">Validasi Kode Booking / Scan E-Ticket QR</h6>
  <form method="get" class="row g-2">
    <div class="col-md-5"><input name="code" value="<?= e($code) ?>" class="form-control" placeholder="Masukkan kode booking (contoh: BOL-8906)" required></div>
    <div class="col-md-3"><button class="btn btn-primary"><i class="bi bi-qr-code-scan me-1"></i>Cek E-Ticket</button></div>
  </form>
  <?php if ($code !== ''): ?>
    <hr class="border-secondary">
    <?php if ($found): ?>
      <div class="row g-2 align-items-center">
        <div class="col-md-8">
          <h5 class="text-success mb-1"><?= e($found['id']) ?> — <?= e($found['court']) ?></h5>
          <div class="small">Pemesan: <strong><?= e($found['full_name']) ?></strong> (<?= e($found['team_name'] ?: '-') ?>) | Tanggal: <strong><?= e($found['booking_date']) ?></strong> | Slot: <strong><?= e($found['slots']) ?></strong></div>
          <div class="mt-2">Pembayaran: <?= badge($found['status']) ?> &nbsp; Status Venue: <?= badge($found['checkin_status'] ?? 'Belum Check-In') ?></div>
        </div>
        <div class="col-md-4 text-md-end">
          <?php if ($found['status'] === 'Berhasil' && ($found['checkin_status'] ?? '') === 'Belum Check-In'): ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= e($found['id']) ?>">
              <button name="action" value="checkin" class="btn btn-primary">Validasi Check-In Sekarang</button></form>
          <?php elseif (($found['checkin_status'] ?? '') === 'Sudah Check-In'): ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= e($found['id']) ?>">
              <button name="action" value="finish" class="btn btn-outline-success">Tandai Selesai Main</button></form>
          <?php else: ?>
            <span class="text-muted small">Pastikan pembayaran berstatus Berhasil sebelum Check-In.</span>
          <?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="alert alert-danger py-2 mb-0">Kode E-Ticket <strong><?= e($code) ?></strong> tidak ditemukan.</div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="card p-3">
  <h6 class="mb-3">Daftar E-Ticket Aktif (Siap Check-In Venue)</h6>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <tr><th>Kode E-Ticket</th><th>Pelanggan / Tim</th><th>Lapangan</th><th>Tanggal &amp; Jam</th><th>Status Venue</th><th>Aksi</th></tr>
    <?php foreach ($upcoming as $u): ?>
    <tr>
      <td><strong><?= e($u['id']) ?></strong></td>
      <td><?= e($u['full_name']) ?><div class="small text-muted"><?= e($u['team_name'] ?: '-') ?></div></td>
      <td><?= e($u['court']) ?></td>
      <td class="small"><?= e($u['booking_date']) ?><br><span class="text-muted"><?= e($u['slots']) ?></span></td>
      <td><?= badge($u['checkin_status'] ?? 'Belum Check-In') ?></td>
      <td>
        <?php if (($u['checkin_status'] ?? 'Belum Check-In') === 'Belum Check-In'): ?>
          <form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= e($u['id']) ?>">
            <button name="action" value="checkin" class="btn btn-sm btn-primary">Check-In</button></form>
        <?php elseif ($u['checkin_status'] === 'Sudah Check-In'): ?>
          <form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= e($u['id']) ?>">
            <button name="action" value="finish" class="btn btn-sm btn-outline-success">Selesai</button></form>
        <?php else: ?>-<?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php include 'includes/footer.php'; ?>
