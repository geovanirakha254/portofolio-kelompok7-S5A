<?php
require 'includes/auth.php';
checkCsrf();
$catRows = [];
try { $catRows = $pdo->query("SELECT name FROM categories WHERE status='active' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) {}
$types = $catRows ?: ['Futsal', 'Badminton', 'Mini Soccer', 'Padel', 'Basket', 'Tenis', 'Voli'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        try {
            $old = $pdo->prepare('SELECT image_url FROM courts WHERE id=?'); $old->execute([$id]); $img = $old->fetchColumn();
            $pdo->prepare('DELETE FROM courts WHERE id=?')->execute([$id]);
            if ($img && str_starts_with($img, 'uploads/') && is_file(__DIR__ . '/' . $img)) unlink(__DIR__ . '/' . $img);
            flash('Lapangan dihapus.');
        } catch (PDOException $ex) { flash('Tidak bisa dihapus: sudah memiliki riwayat pemesanan. Ubah status ke maintenance.'); }
    } else {
        $img = null;
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
            if (!$ext || $_FILES['image']['size'] > 2 * 1024 * 1024) { flash('Gambar harus JPG/PNG/WEBP, maks 2MB.'); header('Location: courts.php'); exit; }
            $img = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/' . $img);
        }
        $d = [trim($_POST['name']), $_POST['type'], (int)$_POST['price'], trim($_POST['location']), $_POST['status'] === 'maintenance' ? 'maintenance' : 'active'];
        $pdo->beginTransaction();
        if ($id) {
            $pdo->prepare('UPDATE courts SET name=?, type=?, price_per_hour=?, location=?, status=? WHERE id=?')->execute([...$d, $id]);
            if ($img) $pdo->prepare('UPDATE courts SET image_url=? WHERE id=?')->execute([$img, $id]);
        } else {
            $pdo->prepare('INSERT INTO courts (name,type,price_per_hour,location,status,image_url) VALUES (?,?,?,?,?,?)')->execute([...$d, $img]);
            $id = (int)$pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM facilities WHERE court_id=?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO facilities (court_id, facility_name) VALUES (?,?)');
        foreach (array_filter(array_map('trim', explode("\n", $_POST['facilities'] ?? ''))) as $f) $ins->execute([$id, mb_substr($f, 0, 100)]);
        $pdo->commit();
        flash('Data lapangan disimpan.');
    }
    header('Location: courts.php'); exit;
}
$edit = null; $efac = '';
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM courts WHERE id=?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch();
    $f = $pdo->prepare('SELECT facility_name FROM facilities WHERE court_id=?'); $f->execute([(int)$_GET['edit']]); $efac = implode("\n", $f->fetchAll(PDO::FETCH_COLUMN));
}
$courts = $pdo->query("SELECT c.*, GROUP_CONCAT(f.facility_name SEPARATOR '||') fac FROM courts c LEFT JOIN facilities f ON f.court_id=c.id GROUP BY c.id ORDER BY c.id DESC")->fetchAll();
$title = 'Lapangan & Fasilitas'; include 'includes/header.php';
?>
<div class="card p-3 mb-4"><h6><?= $edit ? 'Edit Lapangan' : 'Tambah Lapangan Baru' ?></h6>
<form method="post" enctype="multipart/form-data" class="row g-2">
  <input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <div class="col-md-4"><input name="name" class="form-control" placeholder="Nama lapangan" value="<?= e($edit['name'] ?? '') ?>" required></div>
  <div class="col-md-2"><select name="type" class="form-select"><?php foreach ($types as $t): ?><option <?= ($edit['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input name="price" type="number" min="0" class="form-control" placeholder="Harga/jam" value="<?= e($edit['price_per_hour'] ?? '') ?>" required></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="active">Aktif</option><option value="maintenance" <?= ($edit['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Maintenance</option></select></div>
  <div class="col-md-2"><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
  <div class="col-md-6"><input name="location" class="form-control" placeholder="Lokasi (contoh: Kemang, Jakarta Selatan)" value="<?= e($edit['location'] ?? '') ?>"></div>
  <div class="col-md-6"><textarea name="facilities" rows="2" class="form-control" placeholder="Fasilitas (satu per baris)"><?= e($efac) ?></textarea></div>
  <div class="col-12"><button class="btn btn-primary">Simpan Lapangan</button> <?php if ($edit): ?><a href="courts.php" class="btn btn-outline-light">Batal</a><?php endif; ?></div>
</form></div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>Nama</th><th>Kategori</th><th>Harga/Jam</th><th>Lokasi</th><th>Fasilitas</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($courts as $c): ?>
<tr>
  <td><strong><?= e($c['name']) ?></strong></td>
  <td><span class="badge bg-success-subtle text-success"><?= e($c['type']) ?></span></td>
  <td><?= rp($c['price_per_hour']) ?></td>
  <td class="small"><?= e($c['location']) ?></td>
  <td><?php foreach (array_filter(explode('||', (string)$c['fac'])) as $f): ?><span class="badge bg-secondary me-1"><?= e($f) ?></span><?php endforeach; ?></td>
  <td><?= badge($c['status']) ?></td>
  <td class="text-nowrap"><a class="btn btn-sm btn-outline-success" href="?edit=<?= (int)$c['id'] ?>">Edit</a>
    <form method="post" class="d-inline" onsubmit="return confirm('Hapus lapangan ini?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger">Hapus</button></form></td>
</tr>
<?php endforeach; ?></table></div></div>
<?php include 'includes/footer.php'; ?>
