<?php
require 'includes/auth.php';
adminOnly(); checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $a = $_POST['action'] ?? '';
    try {
        if ($a === 'save') {
            $role = in_array($_POST['role'], ['user', 'mitra', 'admin'], true) ? $_POST['role'] : 'user';
            $pw = $_POST['password'] ?? '';
            if ($id) {
                $pdo->prepare("UPDATE users SET username=?, email=?, full_name=?, phone=?, role=? WHERE id=?")->execute([trim($_POST['username']), trim($_POST['email'] ?: '') ?: null, trim($_POST['full_name']), trim($_POST['phone']), $role, $id]);
                if ($pw !== '') $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
            } else {
                if (strlen($pw) < 6) throw new Exception('Password minimal 6 karakter.');
                $pdo->prepare('INSERT INTO users (username,email,password,full_name,phone,role) VALUES (?,?,?,?,?,?)')->execute([trim($_POST['username']), trim($_POST['email'] ?: '') ?: null, password_hash($pw, PASSWORD_DEFAULT), trim($_POST['full_name']), trim($_POST['phone']), $role]);
            }
            flash('Data pengguna disimpan.');
        } elseif ($a === 'toggle') {
            $pdo->prepare("UPDATE users SET status = IF(status='active','blocked','active') WHERE id=? AND id<>?")->execute([$id, $_SESSION['uid']]); flash('Status akun diperbarui.');
        } elseif ($a === 'delete') {
            $pdo->prepare("DELETE FROM users WHERE id=? AND id<>?")->execute([$id, $_SESSION['uid']]); flash('Pengguna dihapus.');
        }
    } catch (PDOException $ex) { flash('Gagal: username/email sudah dipakai atau pengguna masih memiliki transaksi.'); }
    catch (Exception $ex) { flash($ex->getMessage()); }
    header('Location: users.php'); exit;
}
$role = $_GET['role'] ?? '';
$sql = "SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id=u.id) trx_count FROM users u"
     . (in_array($role, ['user','mitra','admin'], true) ? " WHERE u.role=?" : "") . " ORDER BY u.id DESC";
$s = $pdo->prepare($sql); $s->execute(in_array($role, ['user','mitra','admin'], true) ? [$role] : []); $users = $s->fetchAll();
$edit = null;
if (isset($_GET['edit'])) { $e = $pdo->prepare("SELECT * FROM users WHERE id=?"); $e->execute([(int)$_GET['edit']]); $edit = $e->fetch(); }
$title = 'Manajemen Pengguna & Hak Akses (RBAC)'; include 'includes/header.php';
?>
<div class="card p-3 mb-4"><h6><?= $edit ? 'Edit Pengguna' : 'Tambah Pengguna / Mitra / Admin' ?></h6>
<form method="post" class="row g-2"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <div class="col-md-2"><input name="full_name" class="form-control" placeholder="Nama lengkap" value="<?= e($edit['full_name'] ?? '') ?>" required></div>
  <div class="col-md-2"><input name="username" class="form-control" placeholder="Username" value="<?= e($edit['username'] ?? '') ?>" required></div>
  <div class="col-md-2"><input name="email" type="email" class="form-control" placeholder="Email" value="<?= e($edit['email'] ?? '') ?>"></div>
  <div class="col-md-2"><input name="phone" class="form-control" placeholder="No. HP" value="<?= e($edit['phone'] ?? '') ?>"></div>
  <div class="col-md-2"><input name="password" type="password" class="form-control" placeholder="<?= $edit ? 'Password baru (opsional)' : 'Password' ?>"></div>
  <div class="col-md-1"><select name="role" class="form-select"><option value="user">User</option><option value="mitra" <?= ($edit['role'] ?? '')==='mitra'?'selected':'' ?>>Mitra</option><option value="admin" <?= ($edit['role'] ?? '')==='admin'?'selected':'' ?>>Admin</option></select></div>
  <div class="col-md-1"><button class="btn btn-primary w-100">Simpan</button></div>
</form></div>
<div class="mb-3 d-flex gap-2"><?php foreach ([''=>'Semua','user'=>'User','mitra'=>'Mitra','admin'=>'Admin'] as $k=>$l): ?><a href="?role=<?= $k ?>" class="btn btn-sm <?= $role===$k?'btn-primary':'btn-outline-success' ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>Nama</th><th>Username &amp; Email</th><th>HP</th><th>Role</th><th>Booking</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($users as $u): ?>
<tr>
  <td><strong><?= e($u['full_name']) ?></strong></td>
  <td class="small"><?= e($u['username']) ?><div class="text-muted"><?= e($u['email'] ?? '-') ?></div></td>
  <td class="small"><?= e($u['phone'] ?? '-') ?></td>
  <td><span class="badge bg-info text-dark"><?= e($u['role']) ?></span></td>
  <td><?= (int)$u['trx_count'] ?>x</td>
  <td><?= badge($u['status']) ?></td>
  <td class="text-nowrap"><a class="btn btn-sm btn-outline-success" href="?edit=<?= (int)$u['id'] ?>">Edit</a>
  <?php if ((int)$u['id'] !== (int)$_SESSION['uid']): ?>
    <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
      <button name="action" value="toggle" class="btn btn-sm btn-outline-warning"><?= $u['status']==='active'?'Blokir':'Aktifkan' ?></button>
      <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus pengguna ini?')">Hapus</button></form>
  <?php endif; ?></td>
</tr>
<?php endforeach; ?></table></div></div>
<?php include 'includes/footer.php'; ?>
