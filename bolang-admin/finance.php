<?php
require 'includes/auth.php';
checkCsrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete_exp') {
        $pdo->prepare("DELETE FROM expenses WHERE id=?")->execute([(int)$_POST['id']]);
        flash('Data pengeluaran dihapus.');
    } else {
        $pdo->prepare("INSERT INTO expenses (expense_date, category, description, amount, created_by) VALUES (?,?,?,?,?)")
            ->execute([$_POST['expense_date'], trim($_POST['category']), trim($_POST['description']), (int)$_POST['amount'], $_SESSION['uid']]);
        flash('Pengeluaran operasional dicatat.');
    }
    header('Location: finance.php'); exit;
}
$from = $_GET['from'] ?? date('Y-m-01', strtotime('-2 months'));
$to   = $_GET['to']   ?? date('Y-m-t');

$revQ = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status='Berhasil' AND booking_date BETWEEN ? AND ?");
$revQ->execute([$from, $to]);
$totalRev = (float)$revQ->fetchColumn();

$expQ = $pdo->prepare("SELECT * FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC");
$expQ->execute([$from, $to]);
$expenses = $expQ->fetchAll();
$totalExp = array_sum(array_map(fn($x) => (float)$x['amount'], $expenses));
$netProfit = $totalRev - $totalExp;

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-keuangan-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Periode', "$from s/d $to"]);
    fputcsv($o, ['Total Pendapatan (Berhasil)', $totalRev]);
    fputcsv($o, ['Total Pengeluaran Operasional', $totalExp]);
    fputcsv($o, ['Laba / Rugi Bersih', $netProfit]);
    fputcsv($o, []);
    fputcsv($o, ['Tanggal', 'Kategori', 'Deskripsi', 'Nominal']);
    foreach ($expenses as $ex) fputcsv($o, [$ex['expense_date'], $ex['category'], $ex['description'], $ex['amount']]);
    exit;
}

$title = 'Laporan Keuangan (Laba / Rugi)';
include 'includes/header.php';
?>
<form method="get" class="row g-2 mb-4 align-items-end">
  <div class="col-md-3"><label class="form-label small text-muted">Dari Tanggal</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
  <div class="col-md-3"><label class="form-label small text-muted">Sampai Tanggal</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
  <div class="col-md-6 d-flex gap-2">
    <button class="btn btn-primary">Terapkan Periode</button>
    <a href="?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&export=1" class="btn btn-outline-success">Export CSV</a>
    <button type="button" onclick="window.print()" class="btn btn-outline-light">Cetak Laporan</button>
  </div>
</form>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card stat p-3"><div class="text-muted small">Total Pendapatan (Berhasil)</div><div class="v"><?= rp($totalRev) ?></div></div></div>
  <div class="col-md-4"><div class="card stat p-3"><div class="text-muted small">Total Pengeluaran Operasional</div><div class="v text-danger"><?= rp($totalExp) ?></div></div></div>
  <div class="col-md-4"><div class="card stat p-3"><div class="text-muted small">Laba / Rugi Bersih</div><div class="v <?= $netProfit>=0?'text-success':'text-danger' ?>"><?= rp($netProfit) ?></div></div></div>
</div>

<div class="card p-3 mb-4"><h6>Catat Pengeluaran Operasional Baru</h6>
<form method="post" class="row g-2">
  <input type="hidden" name="csrf" value="<?= csrf() ?>">
  <div class="col-md-2"><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control" required></div>
  <div class="col-md-2"><select name="category" class="form-select"><option>Utilitas</option><option>Perawatan</option><option>Operasional</option><option>Gaji Staf</option><option>Pemasaran</option></select></div>
  <div class="col-md-4"><input name="description" class="form-control" placeholder="Keterangan pengeluaran" required></div>
  <div class="col-md-2"><input name="amount" type="number" min="1" class="form-control" placeholder="Nominal (Rp)" required></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Catat</button></div>
</form></div>

<div class="card p-3"><h6 class="mb-3">Rincian Pengeluaran Periode <?= e($from) ?> s/d <?= e($to) ?></h6>
<div class="table-responsive"><table class="table align-middle mb-0">
<tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Nominal</th><th></th></tr>
<?php foreach ($expenses as $ex): ?>
<tr>
  <td><?= e($ex['expense_date']) ?></td>
  <td><span class="badge bg-secondary"><?= e($ex['category']) ?></span></td>
  <td><?= e($ex['description']) ?></td>
  <td class="text-danger fw-semibold"><?= rp($ex['amount']) ?></td>
  <td><form method="post" onsubmit="return confirm('Hapus pengeluaran?')"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= (int)$ex['id'] ?>"><button name="action" value="delete_exp" class="btn btn-sm btn-outline-danger">Hapus</button></form></td>
</tr>
<?php endforeach; if (!$expenses): ?><tr><td colspan="5" class="text-center text-muted">Belum ada catatan pengeluaran pada periode ini.</td></tr><?php endif; ?>
</table></div></div>
<?php include 'includes/footer.php'; ?>
