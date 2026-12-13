<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $act = $_POST['action'] ?? '';
    $note = trim($_POST['admin_note'] ?? '');
    $s = $pdo->prepare("SELECT * FROM rma_requests WHERE id=?");
    $s->execute([$id]);
    $req = $s->fetch();
    if ($req) {
        if ($act === 'approve') {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE rma_requests SET status='Disetujui', admin_note=? WHERE id=?")->execute([$note ?: 'Disetujui admin', $id]);
            if ($req['request_type'] === 'Refund') {
                $pdo->prepare("UPDATE bookings SET status='Dibatalkan' WHERE id=?")->execute([$req['booking_id']]);
            } elseif ($req['request_type'] === 'Reschedule' && !empty($req['requested_date'])) {
                $pdo->prepare("UPDATE bookings SET booking_date=? WHERE id=?")->execute([$req['requested_date'], $req['booking_id']]);
            }
            $pdo->commit();
            flash("Pengajuan RMA #{$id} ({$req['request_type']}) disetujui.");
        } elseif ($act === 'reject') {
            $pdo->prepare("UPDATE rma_requests SET status='Ditolak', admin_note=? WHERE id=?")->execute([$note ?: 'Ditolak admin', $id]);
            flash("Pengajuan RMA #{$id} ditolak.");
        }
    }
    header('Location: rma.php'); exit;
}
$rows = $pdo->query("SELECT r.*, u.full_name, b.booking_date old_date, b.total_amount, c.name court
                     FROM rma_requests r
                     JOIN users u ON u.id=r.user_id
                     JOIN bookings b ON b.id=r.booking_id
                     JOIN courts c ON c.id=b.court_id
                     ORDER BY FIELD(r.status,'Menunggu','Disetujui','Ditolak'), r.id DESC")->fetchAll();
$title = 'Manajemen Pengembalian & Penukaran (RMA)';
include 'includes/header.php';
?>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>#</th><th>Booking</th><th>Pelanggan</th><th>Jenis</th><th>Permintaan Baru</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td>#<?= (int)$r['id'] ?></td>
  <td><strong><?= e($r['booking_id']) ?></strong><div class="small text-muted"><?= e($r['court']) ?> (<?= e($r['old_date']) ?>)</div></td>
  <td><?= e($r['full_name']) ?><div class="small text-muted"><?= rp($r['total_amount']) ?></div></td>
  <td><span class="badge bg-info text-dark"><?= e($r['request_type']) ?></span></td>
  <td class="small"><?= e($r['requested_date'] ?: '-') ?><br><?= e($r['requested_slots'] ?: '') ?></td>
  <td class="small"><?= e($r['reason']) ?></td>
  <td><?= badge($r['status']) ?></td>
  <td>
    <?php if ($r['status'] === 'Menunggu'): ?>
      <form method="post" class="d-flex flex-column gap-1"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input name="admin_note" class="form-control form-control-sm" placeholder="Catatan admin">
        <div class="d-flex gap-1">
          <button name="action" value="approve" class="btn btn-sm btn-primary">Setujui</button>
          <button name="action" value="reject" class="btn btn-sm btn-outline-danger">Tolak</button>
        </div>
      </form>
    <?php else: ?><span class="small text-muted"><?= e($r['admin_note'] ?: '-') ?></span><?php endif; ?>
  </td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-center text-muted">Belum ada pengajuan RMA.</td></tr><?php endif; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
