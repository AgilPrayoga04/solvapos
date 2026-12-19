<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_owner();
$pdo = db();

$today = date('Y-m-d');
$todayStart = $today . ' 00:00:00';
$todayEnd = $today . ' 23:59:59';

$todayStmt = $pdo->prepare(
    'SELECT COUNT(*) AS tx_count, COALESCE(SUM(total), 0) AS revenue
     FROM sales
     WHERE created_at BETWEEN ? AND ?'
);
$todayStmt->execute([$todayStart, $todayEnd]);
$todaySales = $todayStmt->fetch();

$profitStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(si.qty), 0) AS items_sold,
            COALESCE(SUM((si.unit_price - si.unit_cost) * si.qty), 0) AS gross_profit
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.created_at BETWEEN ? AND ?'
);
$profitStmt->execute([$todayStart, $todayEnd]);
$todayProfit = $profitStmt->fetch();

$lowProducts = $pdo->query(
    'SELECT p.id, p.sku, p.name, p.stock, p.min_stock, p.unit, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.stock <= p.min_stock
     ORDER BY p.stock ASC
     LIMIT 6'
)->fetchAll();

$cashierPerf = $pdo->prepare(
    'SELECT u.name, u.role, COUNT(s.id) AS tx_count, COALESCE(SUM(s.total), 0) AS revenue
     FROM users u
     LEFT JOIN sales s ON s.user_id = u.id AND s.created_at BETWEEN ? AND ?
     WHERE u.is_active = 1
     GROUP BY u.id, u.name, u.role
     ORDER BY revenue DESC, u.id ASC'
);
$cashierPerf->execute([$todayStart, $todayEnd]);
$staffRows = $cashierPerf->fetchAll();

$dailyStmt = $pdo->query(
    'SELECT DATE(created_at) AS sale_day, COALESCE(SUM(total), 0) AS day_total
     FROM sales
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at)
     ORDER BY sale_day ASC'
);
$dailyMap = [];
foreach ($dailyStmt->fetchAll() as $d) {
    $dailyMap[$d['sale_day']] = (int) $d['day_total'];
}

$dailyBars = [];
$maxDayTotal = 1;
for ($i = 6; $i >= 0; $i--) {
    $dKey = date('Y-m-d', strtotime("-{$i} days"));
    $val = $dailyMap[$dKey] ?? 0;
    if ($val > $maxDayTotal) $maxDayTotal = $val;
    $dailyBars[] = [
        'label' => date('d/m', strtotime($dKey)),
        'total' => $val,
        'is_today' => $dKey === $today,
    ];
}

render_header('Dashboard Pemilik', 'dashboard', $user);
?>

<section class="page-head">
  <div>
    <h1>Dashboard Pemilik</h1>
    <p class="muted">Ringkasan omzet, estimasi laba kotor, stok kritis, dan aktivitas kasir hari ini.</p>
  </div>
  <div class="head-filters">
    <a href="index.php" class="btn btn-primary btn-sm">Buka Kasir</a>
    <a href="products.php" class="btn btn-ghost btn-sm">Kelola Produk</a>
    <a href="users.php" class="btn btn-ghost btn-sm">Kelola Staf</a>
  </div>
</section>

<section class="metric-strip">
  <div class="metric-card">
    <span class="metric-label">Omzet Hari Ini</span>
    <strong class="metric-value num-sans text-accent"><?= rupiah((int) ($todaySales['revenue'] ?? 0)) ?></strong>
  </div>
  <div class="metric-card">
    <span class="metric-label">Estimasi Laba Kotor</span>
    <strong class="metric-value num-sans"><?= rupiah((int) ($todayProfit['gross_profit'] ?? 0)) ?></strong>
  </div>
  <div class="metric-card">
    <span class="metric-label">Transaksi &amp; Item</span>
    <strong class="metric-value num-sans"><?= (int) ($todaySales['tx_count'] ?? 0) ?> nota · <?= (int) ($todayProfit['items_sold'] ?? 0) ?> item</strong>
  </div>
  <div class="metric-card">
    <span class="metric-label">Stok Perlu Restok</span>
    <strong class="metric-value num-sans<?= count($lowProducts) > 0 ? ' text-warn' : '' ?>"><?= count($lowProducts) ?> SKU</strong>
  </div>
</section>

<section class="analytics-grid">
  <div class="panel">
    <div class="panel-head">
      <h2>Tren Omzet 7 Hari Terakhir</h2>
      <a href="reports.php" class="btn-link">Lihat laporan lengkap</a>
    </div>
    <div class="bar-chart" role="img" aria-label="Grafik omzet 7 hari terakhir">
      <?php foreach ($dailyBars as $bar):
        $pct = $bar['total'] > 0 ? max(8, (int) round(($bar['total'] / $maxDayTotal) * 100)) : 3;
      ?>
        <div class="bar-col">
          <span class="bar-amount mono"><?= $bar['total'] > 0 ? number_format((int) round($bar['total'] / 1000), 0, ',', '.') . 'rb' : '0' ?></span>
          <div class="bar-track">
            <div class="bar-fill<?= $bar['is_today'] ? ' is-today' : '' ?>" style="height: <?= $pct ?>%;"></div>
          </div>
          <span class="bar-label mono"><?= e($bar['label']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Peringatan Stok Menipis</h2>
      <a href="products.php?filter=low" class="btn-link">Restok sekarang</a>
    </div>
    <?php if (count($lowProducts) === 0): ?>
      <p class="muted small">Semua stok produk aktif berada di atas batas minimum.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Produk</th>
              <th class="num">Stok</th>
              <th class="num">Min</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lowProducts as $lp): ?>
              <tr>
                <td>
                  <strong><?= e($lp['name']) ?></strong>
                  <div class="small muted"><?= e($lp['sku']) ?></div>
                </td>
                <td class="num">
                  <span class="stock-tag<?= (int) $lp['stock'] <= 0 ? ' is-out' : ' is-low' ?>">
                    <?= (int) $lp['stock'] ?> <?= e($lp['unit']) ?>
                  </span>
                </td>
                <td class="num mono"><?= (int) $lp['min_stock'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>Performa Shift Staf Hari Ini</h2>
    <a href="users.php" class="btn-link">Atur akun staf</a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama</th>
          <th>Peran</th>
          <th class="num">Transaksi Hari Ini</th>
          <th class="num">Total Omzet</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($staffRows as $st): ?>
          <tr>
            <td><strong><?= e($st['name']) ?></strong></td>
            <td><?= $st['role'] === 'owner' ? 'Pemilik' : 'Kasir' ?></td>
            <td class="num mono"><?= (int) $st['tx_count'] ?></td>
            <td class="num mono"><?= rupiah((int) $st['revenue']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_footer(); ?>
