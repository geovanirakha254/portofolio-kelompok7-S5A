<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $act = $_POST['action'] ?? 'save';
    if ($act === 'delete') {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        flash('Kategori dihapus.');
    } else {
        $d = [trim($_POST['name']), trim($_POST['icon'] ?: '🏟️'), trim($_POST['description'] ?? ''), trim($_POST['image_url'] ?? ''), ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active'];
        if ($id) {
            $pdo->prepare("UPDATE categories SET name=?, icon=?, description=?, image_url=?, status=? WHERE id=?")->execute([...$d, $id]);
        } else {
            $pdo->prepare("INSERT INTO categories (name, icon, description, image_url, status) VALUES (?,?,?,?,?)")->execute($d);
        }
        flash('Kategori olahraga disimpan.');
    }
    header('Location: categories.php'); exit;
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare("SELECT * FROM categories WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch(); }
$rows = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM courts ct WHERE ct.type = c.name) court_count FROM categories c ORDER BY c.id DESC")->fetchAll();
$title = 'Manajemen Kategori Olahraga';
include 'includes/header.php';
?>
<div class="card p-3 mb-4"><h6><?= $edit ? 'Edit Kategori' : 'Tambah Kategori Olahraga' ?></h6>
<form method="post" class="row g-2">
  <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <div class="col-md-3"><input name="name" class="form-control" placeholder="Nama kategori (mis. Tenis)" value="<?= e($edit['name'] ?? '') ?>" required></div>
  <div class="col-md-1"><input name="icon" class="form-control" placeholder="🎾" value="<?= e($edit['icon'] ?? '🏟️') ?>"></div>
  <div class="col-md-4"><input name="description" class="form-control" placeholder="Deskripsi singkat" value="<?= e($edit['description'] ?? '') ?>"></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="active">Aktif</option><option value="inactive" <?= ($edit['status'] ?? '')==='inactive'?'selected':'' ?>>Nonaktif</option></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div>
</form></div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>Ikon</th><th>Nama Kategori</th><th>Deskripsi</th><th>Jumlah Lapangan</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td style="font-size:20px;"><?= e($r['icon']) ?></td>
  <td><strong><?= e($r['name']) ?></strong></td>
  <td class="small text-muted"><?= e($r['description']) ?></td>
  <td><?= (int)$r['court_count'] ?> lapangan</td>
  <td><?= badge($r['status']) ?></td>
  <td class="text-nowrap"><a href="?edit=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-success">Edit</a>
    <form method="post" class="d-inline" onsubmit="return confirm('Hapus kategori?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger">Hapus</button></form></td>
</tr>
<?php endforeach; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
