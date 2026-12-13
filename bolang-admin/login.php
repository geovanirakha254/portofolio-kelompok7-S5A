<?php
session_start();
require 'config/database.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active' LIMIT 1");
    $s->execute([trim($_POST['username'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password']) && in_array($u['role'], ['admin', 'mitra'], true)) {
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int)$u['id'], 'role' => $u['role'], 'name' => $u['full_name']];
        header('Location: index.php');
        exit;
    }
    $err = 'Username/password salah atau akun tidak memiliki hak akses admin/mitra.';
}
?>
<!DOCTYPE html><html lang="id" data-bs-theme="dark"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login Admin - Bolang.com ERP</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/style.css" rel="stylesheet"></head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
<form method="post" class="card p-4" style="width:370px">
  <h4 class="fw-bold text-center mb-1"><span class="text-success">Bo</span>lang Admin ERP</h4>
  <p class="text-muted small text-center mb-3">Masuk dengan akun Administrator atau Mitra</p>
  <?php if ($err): ?><div class="alert alert-danger py-2 small"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <input name="username" class="form-control mb-2" placeholder="Username (contoh: admin)" required autofocus>
  <input name="password" type="password" class="form-control mb-3" placeholder="Password" required>
  <button class="btn btn-primary w-100 fw-semibold">Masuk Dashboard</button>
  <div class="text-center mt-3"><a href="../bolang/index.php" class="small text-muted text-decoration-none">← Kembali ke Storefront Bolang.com</a></div>
</form></body></html>
