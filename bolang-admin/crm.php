<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'add_log') {
        $pdo->prepare("INSERT INTO crm_interactions (contact_name, contact_email, channel, subject, notes, follow_up_status) VALUES (?,?,?,?,?,?)")
            ->execute([trim($_POST['contact_name']), trim($_POST['contact_email']), $_POST['channel'], trim($_POST['subject']), trim($_POST['notes']), $_POST['follow_up_status']]);
        flash('Log interaksi CRM ditambahkan.');
    } elseif ($act === 'set_status') {
        $pdo->prepare("UPDATE crm_interactions SET follow_up_status=? WHERE id=?")->execute([$_POST['follow_up_status'], (int)$_POST['id']]);
        flash('Status follow-up CRM diperbarui.');
    }
    header('Location: crm.php'); exit;
}
// Segmentasi & Tiering Pelanggan berdasarkan total belanja Berhasil
$segments = $pdo->query("SELECT u.id, u.full_name, u.email, u.phone, u.team_name,
                                COUNT(CASE WHEN b.status='Berhasil' THEN 1 END) AS total_trx,
                                COALESCE(SUM(CASE WHEN b.status='Berhasil' THEN b.total_amount ELSE 0 END), 0) AS total_spend
                         FROM users u
                         LEFT JOIN bookings b ON b.user_id = u.id
                         WHERE u.role='user'
                         GROUP BY u.id ORDER BY total_spend DESC, total_trx DESC")->fetchAll();
$logs = $pdo->query("SELECT * FROM crm_interactions ORDER BY FIELD(follow_up_status,'Baru','Diproses','Selesai'), id DESC")->fetchAll();

$title = 'CRM — Segmentasi & Interaksi Pelanggan';
include 'includes/header.php';
?>
<div class="card p-3 mb-4">
  <h6 class="mb-3">Analisis &amp; Segmentasi Pelanggan (Tiering Otomatis)</h6>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <tr><th>Pelanggan</th><th>Tim</th><th>Kontak</th><th>Transaksi Berhasil</th><th>Total Belanja</th><th>Tier Segmen</th></tr>
    <?php foreach ($segments as $s):
      $spend = (float)$s['total_spend'];
      $tier = $spend >= 750000 ? ['VIP', 'warning text-dark']
            : ($spend >= 300000 ? ['Gold', 'success']
            : ($spend > 0 ? ['Silver', 'info text-dark'] : ['Bronze / Lead', 'secondary']));
    ?>
    <tr>
      <td><strong><?= e($s['full_name']) ?></strong></td>
      <td class="small"><?= e($s['team_name'] ?: '-') ?></td>
      <td class="small"><?= e($s['email'] ?: '-') ?><br><?= e($s['phone'] ?: '-') ?></td>
      <td><?= (int)$s['total_trx'] ?>x</td>
      <td class="text-success fw-semibold"><?= rp($spend) ?></td>
      <td><span class="badge bg-<?= $tier[1] ?>"><?= $tier[0] ?></span></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="card p-3 mb-4"><h6>Catat Interaksi / Leads CRM Baru</h6>
<form method="post" class="row g-2">
  <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="add_log">
  <div class="col-md-3"><input name="contact_name" class="form-control" placeholder="Nama Pelanggan / Lead" required></div>
  <div class="col-md-3"><input name="contact_email" type="email" class="form-control" placeholder="Email"></div>
  <div class="col-md-2"><select name="channel" class="form-select"><option>WhatsApp</option><option>Website Contact</option><option>Email</option><option>Telepon</option><option>Walk-in</option></select></div>
  <div class="col-md-2"><select name="follow_up_status" class="form-select"><option>Baru</option><option>Diproses</option><option>Selesai</option></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Simpan Log</button></div>
  <div class="col-md-4"><input name="subject" class="form-control" placeholder="Topik / Subjek" required></div>
  <div class="col-md-8"><input name="notes" class="form-control" placeholder="Catatan interaksi / kebutuhan pelanggan" required></div>
</form></div>

<div class="card p-3"><h6 class="mb-3">Riwayat Interaksi &amp; Pesan Masuk (Kontak Kami + CRM)</h6>
<div class="table-responsive"><table class="table align-middle mb-0">
  <tr><th>Tanggal</th><th>Kontak</th><th>Kanal</th><th>Subjek &amp; Catatan</th><th>Status Follow-Up</th><th>Ubah Status</th></tr>
  <?php foreach ($logs as $l): ?>
  <tr>
    <td class="small text-muted"><?= e(substr($l['created_at'], 0, 16)) ?></td>
    <td><strong><?= e($l['contact_name']) ?></strong><div class="small text-muted"><?= e($l['contact_email'] ?: '-') ?></div></td>
    <td><span class="badge bg-secondary"><?= e($l['channel']) ?></span></td>
    <td class="small"><strong><?= e($l['subject']) ?></strong><br><?= e($l['notes']) ?></td>
    <td><?= badge($l['follow_up_status']) ?></td>
    <td>
      <form method="post" class="d-flex gap-1"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
        <select name="follow_up_status" class="form-select form-select-sm">
          <?php foreach (['Baru','Diproses','Selesai'] as $st): ?><option <?= $l['follow_up_status']===$st?'selected':'' ?>><?= $st ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-outline-success">OK</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
