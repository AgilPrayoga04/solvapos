<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();
$pdo = db();
$cfg = app_config();

$saleId = (int) ($_GET['id'] ?? 0);
if ($saleId <= 0) {
    http_response_code(404);
    exit('Struk tidak ditemukan.');
}

$stmt = $pdo->prepare(
    'SELECT s.*, u.name AS cashier_name
     FROM sales s
     JOIN users u ON u.id = s.user_id
     WHERE s.id = ?
     LIMIT 1'
);
$stmt->execute([$saleId]);
$sale = $stmt->fetch();

if (!$sale) {
    http_response_code(404);
    exit('Struk tidak ditemukan.');
}

$itemsStmt = $pdo->prepare('SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id ASC');
$itemsStmt->execute([$saleId]);
$items = $itemsStmt->fetchAll();

$paymentLabels = [
    'cash' => 'Tunai',
    'qris' => 'QRIS',
    'transfer' => 'Transfer',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk <?= e($sale['invoice_code']) ?> — SolvaPOS</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="receipt-body">
  <div class="receipt-actions no-print">
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Struk</button>
    <a href="index.php" class="btn btn-ghost">Kembali ke Kasir</a>
  </div>

  <article class="receipt-paper">
    <header class="receipt-head">
      <h1><?= e($cfg['store_name']) ?></h1>
      <p><?= e($cfg['store_address']) ?></p>
    </header>

    <div class="receipt-meta mono">
      <div><span>No. Nota</span><span><?= e($sale['invoice_code']) ?></span></div>
      <div><span>Waktu</span><span><?= e(date('d/m/Y H:i', strtotime($sale['created_at']))) ?></span></div>
      <div><span>Kasir</span><span><?= e($sale['cashier_name']) ?></span></div>
      <div><span>Pelanggan</span><span><?= e($sale['customer_name']) ?></span></div>
      <?php if (!empty($sale['note'])): ?>
        <div><span>Pesanan</span><span><?= e($sale['note']) ?></span></div>
      <?php endif; ?>
    </div>

    <hr class="receipt-sep">

    <div class="receipt-items mono">
      <?php foreach ($items as $item): ?>
        <div class="receipt-item">
          <div class="receipt-item-name"><?= e($item['product_name_snapshot']) ?></div>
          <div class="receipt-item-calc">
            <span><?= (int) $item['qty'] ?> x <?= rupiah((int) $item['unit_price']) ?></span>
            <span><?= rupiah((int) $item['line_total']) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <hr class="receipt-sep">

    <div class="receipt-totals mono">
      <div><span>Subtotal</span><span><?= rupiah((int) $sale['subtotal']) ?></span></div>
      <?php if ((int) $sale['discount'] > 0): ?>
        <div><span>Diskon</span><span>-<?= rupiah((int) $sale['discount']) ?></span></div>
      <?php endif; ?>
      <div class="receipt-grand"><span>TOTAL</span><span><?= rupiah((int) $sale['total']) ?></span></div>
      <div><span>Bayar (<?= e($paymentLabels[$sale['payment_method']] ?? $sale['payment_method']) ?>)</span><span><?= rupiah((int) $sale['paid_amount']) ?></span></div>
      <div><span>Kembali</span><span><?= rupiah((int) $sale['change_amount']) ?></span></div>
    </div>

    <p class="receipt-foot">Terima kasih telah berbelanja.</p>
  </article>
</body>
</html>
