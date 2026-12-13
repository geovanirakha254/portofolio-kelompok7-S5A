<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM vouchers WHERE id=?")->execute([$id]);
        flash('Voucher dihapus.');
    } else {
        $d = [
            strtoupper(trim($_POST['code'])), trim($_POST['title']), trim($_POST['description'] ?? ''),
            $_POST['discount_type'] === 'fixed' ? 'fixed' : 'percent', (int)$_POST['discount_value'],
            (int)$_POST['min_transaction'], $_POST['valid_from'], $_POST['valid_until'],
            max(1, (int)$_POST['quota']), $_POST['status'] === 'inactive' ? 'inactive' : 'active'
        ];
        if ($id) {
            $pdo->prepare("UPDATE vouchers SET code=?, title=?, description=?, discount_type=?, discount_value=?, min_transaction=?, valid_from=?, valid_until=?, quota=?, status=? WHERE id=?")->execute([...$d, $id]);
        } else {
            $pdo->prepare("INSERT INTO vouchers (code,title,description,discount_type,discount_value,min_transaction,valid_from,valid_until,quota,status) VALUES (?,?,?,?,?,?,?,?,?,?)")->execute($d);
        }
        flash('Voucher promo disimpan.');
    }
    header('Location: promos.php'); exit;
}
$rows = $pdo->query("SELECT * FROM vouchers ORDER BY id DESC")->fetchAll();
$title = 'Manajemen Promo & Voucher Diskon';
include 'includes/header.php';
?>
<div class="card p-3 mb-4"><h6>Tambah Voucher Baru</h6>
<form method="post" class="row g-2">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <div class="col-md-2"><input name="code" class="form-control" placeholder="KODE (mis. HEMAT20)" required></div>
  <div class="col-md-3"><input name="title" class="form-control" placeholder="Judul Promo" required></div>
  <div class="col-md-2"><select name="discount_type" class="form-select"><option value="percent">Persen (%)</option><option value="fixed">Nominal (Rp)</option></select></div>
  <div class="col-md-2"><input name="discount_value" type="number" min="1" class="form-control" placeholder="Nilai diskon" required></div>
  <div class="col-md-3"><input name="min_transaction" type="number" min="0" class="form-control" placeholder="Min. transaksi (Rp)" value="100000"></div>
  <div class="col-md-3"><input name="valid_from" type="date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
  <div class="col-md-3"><input name="valid_until" type="date" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required></div>
  <div class="col-md-2"><input name="quota" type="number" min="1" class="form-control" value="100" placeholder="Kuota"></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div>
  <div class="col-12"><input name="description" class="form-control" placeholder="Syarat & deskripsi promo"></div>
</form></div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>Kode</th><th>Judul</th><th>Diskon</th><th>Min. Belanja</th><th>Periode</th><th>Terpakai</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><strong class="text-success"><?= e($r['code']) ?></strong></td>
  <td><?= e($r['title']) ?><div class="small text-muted"><?= e($r['description']) ?></div></td>
  <td><?= $r['discount_type']==='percent' ? e($r['discount_value']).'%' : rp($r['discount_value']) ?></td>
  <td><?= rp($r['min_transaction']) ?></td>
  <td class="small"><?= e($r['valid_from']) ?> s/d <?= e($r['valid_until']) ?></td>
  <td><?= (int)$r['used_count'] ?> / <?= (int)$r['quota'] ?></td>
  <td><?= badge($r['status']) ?></td>
  <td><form method="post" onsubmit="return confirm('Hapus voucher?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger">Hapus</button></form></td>
</tr>
<?php endforeach; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
