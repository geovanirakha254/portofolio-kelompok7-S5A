<?php
require 'includes/auth.php';

// KPI Utama
$rev   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status='Berhasil'")->fetchColumn();
$exp   = 0;
try { $exp = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn(); } catch (Throwable $e) {}
$profit = $rev - $exp;
$monthCount = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE YEAR(booking_date)=YEAR(CURDATE()) AND MONTH(booking_date)=MONTH(CURDATE())")->fetchColumn();
$pop   = $pdo->query("SELECT c.name FROM bookings b JOIN courts c ON c.id=b.court_id WHERE b.status<>'Dibatalkan' GROUP BY c.id, c.name ORDER BY COUNT(*) DESC LIMIT 1")->fetchColumn() ?: '-';
$users = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='active'")->fetchColumn();
$pendingPay = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='Pending'")->fetchColumn();

// FIX GRAFIK 1: Tren Pendapatan Bulanan (6 bulan terakhir, zero-filled agar tidak pernah kosong)
$monRaw = $pdo->query("SELECT DATE_FORMAT(booking_date,'%Y-%m') AS l, COALESCE(SUM(total_amount),0) AS v
                       FROM bookings
                       WHERE status='Berhasil' AND booking_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                       GROUP BY DATE_FORMAT(booking_date,'%Y-%m')
                       ORDER BY l")->fetchAll(PDO::FETCH_KEY_PAIR);
$mon = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $mon[] = ['l' => date('M Y', strtotime($ym . '-01')), 'v' => (float)($monRaw[$ym] ?? 0)];
}

// FIX GRAFIK 2: Tren Pendapatan Mingguan (8 minggu terakhir, zero-filled)
$wkRaw = $pdo->query("SELECT DATE_FORMAT(booking_date,'%x-W%v') AS l, COALESCE(SUM(total_amount),0) AS v
                      FROM bookings
                      WHERE status='Berhasil' AND booking_date >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
                      GROUP BY DATE_FORMAT(booking_date,'%x-W%v')
                      ORDER BY l")->fetchAll(PDO::FETCH_KEY_PAIR);
$wk = [];
for ($i = 7; $i >= 0; $i--) {
    $ts = strtotime("-$i weeks");
    $key = date('o-\WW', $ts);
    $wk[] = ['l' => $key, 'v' => (float)($wkRaw[$key] ?? 0)];
}

// Top Selling Courts (Analitik Produk Terlaris)
$topCourts = $pdo->query("SELECT c.name, c.type, COUNT(b.id) AS trx, COALESCE(SUM(CASE WHEN b.status='Berhasil' THEN b.total_amount ELSE 0 END),0) AS omzet
                          FROM courts c LEFT JOIN bookings b ON b.court_id=c.id AND b.status<>'Dibatalkan'
                          GROUP BY c.id, c.name, c.type ORDER BY trx DESC, omzet DESC LIMIT 5")->fetchAll();

// 5 Transaksi Terakhir
$last = $pdo->query("SELECT b.*, u.full_name, c.name court
                     FROM bookings b JOIN users u ON u.id=b.user_id JOIN courts c ON c.id=b.court_id
                     ORDER BY b.created_at DESC, b.id DESC LIMIT 5")->fetchAll();

$title = 'Dashboard & Analitik';
include 'includes/header.php';
$stats = [
    ['Total Pendapatan', rp($rev), 'bi-cash-stack'],
    ['Laba Bersih (L/R)', rp($profit), 'bi-graph-up-arrow'],
    ['Pemesanan Bulan Ini', $monthCount . ' Transaksi', 'bi-calendar-event'],
    ['Pengguna Aktif', $users . ' User', 'bi-people'],
];
?>
<div class="row g-3 mb-4">
<?php foreach ($stats as [$l, $v, $ic]): ?>
  <div class="col-6 col-xl-3"><div class="card stat p-3">
    <div class="d-flex justify-content-between align-items-center text-muted small mb-1"><span><?= e($l) ?></span><i class="bi <?= e($ic) ?> text-success"></i></div>
    <div class="v"><?= e($v) ?></div>
  </div></div>
<?php endforeach; ?>
</div>

<?php if ($pendingPay > 0): ?>
<div class="alert alert-warning py-2 d-flex justify-content-between align-items-center mb-4">
  <span><i class="bi bi-exclamation-triangle me-2"></i>Terdapat <strong><?= $pendingPay ?></strong> transaksi menunggu verifikasi pembayaran.</span>
  <a href="payments.php" class="btn btn-sm btn-warning">Verifikasi Sekarang</a>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0">Tren Pendapatan Bulanan (6 Bulan Terakhir)</h6>
        <span class="badge bg-success-subtle text-success">Bar Chart</span>
      </div>
      <div class="chart-wrap" id="wrap-cm"><canvas id="cm"></canvas></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0">Tren Pendapatan Mingguan (8 Minggu Terakhir)</h6>
        <span class="badge bg-success-subtle text-success">Line Chart</span>
      </div>
      <div class="chart-wrap" id="wrap-cw"><canvas id="cw"></canvas></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-5">
    <div class="card p-3 h-100">
      <h6 class="mb-3">Lapangan Terlaris (Top Selling)</h6>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <tr><th>Lapangan</th><th>Tipe</th><th class="text-end">Booking</th><th class="text-end">Omzet</th></tr>
        <?php foreach ($topCourts as $tc): ?>
          <tr><td><?= e($tc['name']) ?></td><td><span class="badge bg-secondary"><?= e($tc['type']) ?></span></td><td class="text-end"><?= (int)$tc['trx'] ?></td><td class="text-end text-success"><?= rp($tc['omzet']) ?></td></tr>
        <?php endforeach; ?>
      </table></div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card p-3 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">5 Transaksi Terakhir</h6>
        <a href="transactions.php" class="btn btn-sm btn-outline-success">Lihat Semua</a>
      </div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <tr><th>ID</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr>
        <?php foreach ($last as $r): ?>
          <tr><td><strong><?= e($r['id']) ?></strong></td><td><?= e($r['full_name']) ?></td><td><?= e($r['court']) ?></td><td><?= e($r['booking_date']) ?></td><td><?= rp($r['total_amount']) ?></td><td><?= badge($r['status']) ?></td></tr>
        <?php endforeach; ?>
      </table></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const monData = <?= json_encode($mon, JSON_UNESCAPED_UNICODE) ?>;
  const wkData  = <?= json_encode($wk, JSON_UNESCAPED_UNICODE) ?>;

  function renderFallbackSvg(wrapId, data) {
    const wrap = document.getElementById(wrapId);
    const maxV = Math.max(1, ...data.map(d => Number(d.v) || 0));
    const bars = data.map((d, i) => {
      const h = Math.round(((Number(d.v) || 0) / maxV) * 160);
      const x = 25 + i * (420 / Math.max(1, data.length));
      return `<rect x="${x}" y="${185 - h}" width="26" height="${h}" rx="4" fill="#28a745"/><text x="${x + 13}" y="205" text-anchor="middle" fill="#9ca3af" font-size="10">${d.l}</text>`;
    }).join('');
    wrap.innerHTML = `<svg viewBox="0 0 460 220" width="100%" height="240">${bars}</svg>`;
  }

  function buildChart(canvasId, wrapId, data, type) {
    if (typeof Chart === 'undefined') {
      renderFallbackSvg(wrapId, data);
      return;
    }
    const ctx = document.getElementById(canvasId).getContext('2d');
    new Chart(ctx, {
      type,
      data: {
        labels: data.map(x => x.l),
        datasets: [{
          label: 'Pendapatan (Rp)',
          data: data.map(x => Number(x.v) || 0),
          borderColor: '#28a745',
          backgroundColor: type === 'line' ? 'rgba(40,167,69,0.22)' : 'rgba(40,167,69,0.72)',
          borderWidth: 2,
          borderRadius: type === 'bar' ? 6 : 0,
          tension: 0.35,
          fill: type === 'line',
          pointRadius: 4,
          pointBackgroundColor: '#4ade80'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { labels: { color: '#d1d5db' } },
          tooltip: {
            callbacks: {
              label: c => 'Rp ' + Number(c.raw || 0).toLocaleString('id-ID')
            }
          }
        },
        scales: {
          x: { ticks: { color: '#9ca3af' }, grid: { color: 'rgba(255,255,255,0.05)' } },
          y: {
            beginAtZero: true,
            ticks: {
              color: '#9ca3af',
              callback: v => 'Rp ' + Number(v).toLocaleString('id-ID')
            },
            grid: { color: 'rgba(255,255,255,0.06)' }
          }
        }
      }
    });
  }

  buildChart('cm', 'wrap-cm', monData, 'bar');
  buildChart('cw', 'wrap-cw', wkData, 'line');
});
</script>
<?php include 'includes/footer.php'; ?>
