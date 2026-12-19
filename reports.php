<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$isOwner = ($user['role'] ?? '') === 'owner';
$pdo = db();

$today = date('Y-m-d');
$start = (string) ($_GET['start'] ?? $today);
$end = (string) ($_GET['end'] ?? $today);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
    $start = $today;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
    $end = $today;
}
if ($start > $end) {
    [$start, $end] = [$end, $start];
}

$startTs = $start . ' 00:00:00';
$endTs = $end . ' 23:59:59';
$scopeSql = $isOwner ? '' : ' AND s.user_id = ?';
$scopeParams = $isOwner ? [$startTs, $endTs] : [$startTs, $endTs, (int) $user['id']];

$statsStmt = $pdo->prepare(
    "SELECT
       COUNT(*) AS tx_count,
       COALESCE(SUM(total), 0) AS revenue,
       COALESCE(SUM(discount), 0) AS total_discount
     FROM sales s
     WHERE s.created_at BETWEEN ? AND ?{$scopeSql}"
);
$statsStmt->execute($scopeParams);
$stats = $statsStmt->fetch();

$itemStatsStmt = $pdo->prepare(
    "SELECT
       COALESCE(SUM(si.qty), 0) AS items_sold,
       COALESCE(SUM((si.unit_price - si.unit_cost) * si.qty), 0) AS gross_profit
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.created_at BETWEEN ? AND ?{$scopeSql}"
);
$itemStatsStmt->execute($scopeParams);
$itemStats = $itemStatsStmt->fetch();

$topStmt = $pdo->prepare(
    "SELECT
       si.product_name_snapshot AS product_name,
       SUM(si.qty) AS total_qty,
       SUM(si.line_total) AS total_sales
     FROM sale_items si
     JOIN sales s ON s.id = si.sale_id
     WHERE s.created_at BETWEEN ? AND ?{$scopeSql}
     GROUP BY si.product_id, si.product_name_snapshot
     ORDER BY total_qty DESC
     LIMIT 8"
);
$topStmt->execute($scopeParams);
$topProducts = $topStmt->fetchAll();

$salesStmt = $pdo->prepare(
    "SELECT s.*, u.name AS cashier_name
     FROM sales s
     JOIN users u ON u.id = s.user_id
     WHERE s.created_at BETWEEN ? AND ?{$scopeSql}
     ORDER BY s.id DESC
     LIMIT 100"
);
$salesStmt->execute($scopeParams);
$sales = $salesStmt->fetchAll();

$payStmt = $pdo->prepare(
    "SELECT payment_method, COUNT(*) AS tx_count, COALESCE(SUM(total), 0) AS total_amount
     FROM sales s
     WHERE s.created_at BETWEEN ? AND ?{$scopeSql}
     GROUP BY payment_method"
);
$payStmt->execute($scopeParams);
$paymentSplit = [];
foreach ($payStmt->fetchAll() as $row) {
    $paymentSplit[$row['payment_method']] = [
        'count' => (int) $row['tx_count'],
        'total' => (int) $row['total_amount'],
    ];
}

$dailyStmt = $pdo->prepare(
    'SELECT DATE(created_at) AS sale_day, COALESCE(SUM(total), 0) AS day_total
     FROM sales
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at)
     ORDER BY sale_day ASC'
);
$dailyStmt->execute();
$dailyMap = [];
foreach ($dailyStmt->fetchAll() as $d) {
    $dailyMap[$d['sale_day']] = (int) $d['day_total'];
}

$dailyBars = [];
$maxDayTotal = 1;
for ($i = 6; $i >= 0; $i--) {
    $dKey = date('Y-m-d', strtotime("-{$i} days"));
    $val = $dailyMap[$dKey] ?? 0;
    if ($val > $maxDayTotal) {
        $maxDayTotal = $val;
    }
    $dailyBars[] = [
        'label' => date('d/m', strtotime($dKey)),
        'total' => $val,
        'is_today' => $dKey === $today,
    ];
}

$weekAgo = date('Y-m-d', strtotime('-6 days'));
$monthStart = date('Y-m-01');
$paymentLabels = ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];

render_header($isOwner ? 'Laporan Penjualan' : 'Riwayat Shift Saya', 'reports', $user);
?>

<section class="page-head">
  <div>
    <h1><?= $isOwner ? 'Laporan &amp; Riwayat Transaksi' : 'Riwayat Transaksi Shift Saya' ?></h1>
    <p class="muted"><?= $isOwner ? 'Rekap omzet seluruh kasir, estimasi laba kotor, produk terlaris, dan ekspor CSV.' : 'Ringkasan transaksi yang dicatat oleh akun kasir kamu sendiri.' ?></p>
  </div>
  <div class="head-filters">
    <a href="reports.php?start=<?= e($today) ?>&end=<?= e($today) ?>" class="chip<?= ($start === $today && $end === $today) ? ' is-active' : '' ?>">Hari Ini</a>
    <a href="reports.php?start=<?= e($weekAgo) ?>&end=<?= e($today) ?>" class="chip<?= ($start === $weekAgo && $end === $today) ? ' is-active' : '' ?>">7 Hari</a>
    <a href="reports.php?start=<?= e($monthStart) ?>&end=<?= e($today) ?>" class="chip<?= ($start === $monthStart && $end === $today) ? ' is-active' : '' ?>">Bulan Ini</a>
  </div>
</section>

<section class="panel filter-bar-panel">
  <form method="get" class="date-filter-form">
    <div class="field">
      <label for="start">Dari Tanggal</label>
      <input id="start" name="start" type="date" value="<?= e($start) ?>">
    </div>
    <div class="field">
      <label for="end">Sampai Tanggal</label>
      <input id="end" name="end" type="date" value="<?= e($end) ?>">
    </div>
    <button type="submit" class="btn btn-primary">Terapkan</button>
    <?php if ($isOwner): ?>
      <a href="export_report.php?start=<?= e($start) ?>&end=<?= e($end) ?>" class="btn btn-ghost">Ekspor CSV</a>
    <?php endif; ?>
  </form>
</section>

<section class="metric-strip">
  <div class="metric-card">
    <span class="metric-label">Omzet Periode</span>
    <strong class="metric-value mono text-accent"><?= rupiah((int) ($stats['revenue'] ?? 0)) ?></strong>
  </div>
  <div class="metric-card">
    <span class="metric-label">Jumlah Transaksi</span>
    <strong class="metric-value mono"><?= (int) ($stats['tx_count'] ?? 0) ?></strong>
  </div>
  <div class="metric-card">
    <span class="metric-label">Item Terjual</span>
    <strong class="metric-value mono"><?= (int) ($itemStats['items_sold'] ?? 0) ?></strong>
  </div>
  <?php if ($isOwner): ?>
    <div class="metric-card">
      <span class="metric-label">Estimasi Laba Kotor</span>
      <strong class="metric-value mono"><?= rupiah((int) ($itemStats['gross_profit'] ?? 0)) ?></strong>
    </div>
  <?php endif; ?>
</section>

<?php if ($isOwner): ?>
<section class="analytics-grid">
  <div class="panel">
    <div class="panel-head">
      <h2>Tren Omzet 7 Hari Terakhir</h2>
      <span class="small muted">Data langsung dari transaksi</span>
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
      <h2>Komposisi Metode Bayar</h2>
      <span class="small muted">Periode terpilih</span>
    </div>
    <div class="pay-split-list">
      <?php
        $totalRev = max(1, (int) ($stats['revenue'] ?? 0));
        foreach (['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'] as $key => $label):
          $pData = $paymentSplit[$key] ?? ['count' => 0, 'total' => 0];
          $pct = (int) ($stats['revenue'] ?? 0) > 0 ? (int) round(($pData['total'] / $totalRev) * 100) : 0;
      ?>
        <div class="pay-split-item">
          <div class="pay-split-top">
            <span><strong><?= e($label) ?></strong> <span class="muted small">(<?= $pData['count'] ?> nota)</span></span>
            <span class="mono"><?= rupiah($pData['total']) ?> · <?= $pct ?>%</span>
          </div>
          <div class="pay-bar-track">
            <div class="pay-bar-fill" style="width: <?= $pct ?>%;"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="report-grid">
  <div class="panel">
    <div class="panel-head">
      <h2>Produk Terlaris</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Produk</th>
            <th class="num">Terjual</th>
            <th class="num">Total</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($topProducts) === 0): ?>
            <tr><td colspan="3" class="muted">Belum ada transaksi pada periode ini.</td></tr>
          <?php endif; ?>
          <?php foreach ($topProducts as $tp): ?>
            <tr>
              <td><?= e($tp['product_name']) ?></td>
              <td class="num mono"><?= (int) $tp['total_qty'] ?></td>
              <td class="num mono"><?= rupiah((int) $tp['total_sales']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Riwayat Transaksi</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>No. Nota</th>
            <th>Waktu</th>
            <th>Pelanggan</th>
            <th>Bayar</th>
            <th class="num">Total</th>
            <th class="num">Struk</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($sales) === 0): ?>
            <tr><td colspan="6" class="muted">Belum ada transaksi tercatat pada rentang tanggal ini.</td></tr>
          <?php endif; ?>
          <?php foreach ($sales as $s): ?>
            <tr>
              <td class="mono"><?= e($s['invoice_code']) ?></td>
              <td class="mono small"><?= e(date('d/m H:i', strtotime($s['created_at']))) ?></td>
              <td><?= e($s['customer_name']) ?></td>
              <td><?= e($paymentLabels[$s['payment_method']] ?? $s['payment_method']) ?></td>
              <td class="num mono"><?= rupiah((int) $s['total']) ?></td>
              <td class="num">
                <a href="receipt.php?id=<?= (int) $s['id'] ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener">Lihat</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php render_footer(); ?>
