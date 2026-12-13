<?php
require 'includes/auth.php';
if (is_file(__DIR__ . '/config/midtrans.php')) require_once __DIR__ . '/config/midtrans.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $act = $_POST['action'] ?? '';
    if ($act === 'verify') {
        $pdo->prepare("UPDATE bookings SET status='Berhasil' WHERE id=?")->execute([$id]);
        flash("Pembayaran $id diverifikasi (Berhasil).");
    } elseif ($act === 'sync_midtrans' && function_exists('midtransGetStatus')) {
        $res = midtransGetStatus($id);
        if ($res['ok']) {
            $tx = (string)($res['data']['transaction_status'] ?? 'pending');
            $fr = (string)($res['data']['fraud_status'] ?? 'accept');
            $st = midtransMapBookingStatus($tx, $fr);
            $pdo->prepare("UPDATE bookings SET status=?, midtrans_status=? WHERE id=?")->execute([$st, $tx, $id]);
            flash("Sinkronisasi Midtrans $id: $tx → Status $st.");
        } else {
            flash('Gagal cek Midtrans: ' . $res['message']);
        }
    } elseif ($act === 'reject') {
        $pdo->prepare("UPDATE bookings SET status='Dibatalkan' WHERE id=?")->execute([$id]);
        flash("Pembayaran $id ditolak dan pesanan dibatalkan.");
    }
    header('Location: payments.php'); exit;
}
$method = trim($_GET['method'] ?? '');
$sql = "SELECT b.*, u.full_name, u.phone, c.name court
        FROM bookings b JOIN users u ON u.id=b.user_id JOIN courts c ON c.id=b.court_id"
     . ($method !== '' ? " WHERE b.payment_method LIKE ?" : "")
     . " ORDER BY FIELD(b.status,'Pending','Berhasil','Dibatalkan'), b.created_at DESC";
$s = $pdo->prepare($sql);
$s->execute($method !== '' ? ["%$method%"] : []);
$rows = $s->fetchAll();

$sumOk = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status='Berhasil'")->fetchColumn();
$sumWait = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status='Pending'")->fetchColumn();
$title = 'Manajemen & Verifikasi Pembayaran';
include 'includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-md-6"><div class="card stat p-3"><div class="text-muted small">Total Pembayaran Terverifikasi</div><div class="v"><?= rp($sumOk) ?></div></div></div>
  <div class="col-md-6"><div class="card stat p-3"><div class="text-muted small">Menunggu Verifikasi (Pending)</div><div class="v text-warning"><?= rp($sumWait) ?></div></div></div>
</div>
<div class="mb-3 d-flex gap-2 flex-wrap">
  <?php foreach ([''=>'Semua Metode','Midtrans'=>'Midtrans Snap','QRIS'=>'QRIS','Transfer'=>'Transfer VA','E-Wallet'=>'E-Wallet','COD'=>'Bayar di Venue (COD)'] as $k=>$l): ?>
    <a href="?method=<?= urlencode($k) ?>" class="btn btn-sm <?= $method===$k?'btn-primary':'btn-outline-success' ?>"><?= e($l) ?></a>
  <?php endforeach; ?>
</div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>Kode</th><th>Pelanggan</th><th>Metode</th><th>Voucher / Diskon</th><th>Total</th><th>Bukti Bayar</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><strong><?= e($r['id']) ?></strong><div class="small text-muted"><?= e($r['booking_date']) ?></div></td>
  <td><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['phone'] ?? '-') ?></div></td>
  <td><?= e($r['payment_method']) ?></td>
  <td class="small"><?= $r['voucher_code'] ? e($r['voucher_code']) . ' (-' . rp($r['discount_amount']) . ')' : '-' ?></td>
  <td><strong><?= rp($r['total_amount']) ?></strong></td>
  <td><?php if (!empty($r['payment_proof'])): ?>
    <a href="../bolang/<?= e($r['payment_proof']) ?>" target="_blank" class="btn btn-sm btn-outline-info">Lihat Bukti</a>
  <?php else: ?><span class="text-muted small">Belum diunggah</span><?php endif; ?></td>
  <td><?= badge($r['status']) ?></td>
  <td><?php if ($r['status'] === 'Pending'): ?>
    <form method="post" class="d-flex gap-1"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
      <?php if (!empty($r['snap_token']) && function_exists('midtransIsConfigured') && midtransIsConfigured()): ?><button name="action" value="sync_midtrans" class="btn btn-sm btn-outline-info">Cek Midtrans</button><?php endif; ?>
      <button name="action" value="verify" class="btn btn-sm btn-primary">Setujui</button>
      <button name="action" value="reject" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak pembayaran ini?')">Tolak</button></form>
  <?php else: ?><span class="text-muted small">Selesai</span><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
