<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_owner();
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

$stmt = $pdo->prepare(
    'SELECT s.invoice_code, s.created_at, u.name AS cashier_name, s.customer_name, s.payment_method,
            s.subtotal, s.discount, s.total, s.paid_amount, s.change_amount
     FROM sales s
     JOIN users u ON u.id = s.user_id
     WHERE s.created_at BETWEEN ? AND ?
     ORDER BY s.id ASC'
);
$stmt->execute([$start . ' 00:00:00', $end . ' 23:59:59']);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header(sprintf('Content-Disposition: attachment; filename="solvapos-laporan-%s-sd-%s.csv"', $start, $end));

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['No. Nota', 'Waktu', 'Kasir', 'Pelanggan', 'Metode', 'Subtotal', 'Diskon', 'Total', 'Dibayar', 'Kembalian']);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['invoice_code'],
        $r['created_at'],
        $r['cashier_name'],
        $r['customer_name'],
        strtoupper($r['payment_method']),
        $r['subtotal'],
        $r['discount'],
        $r['total'],
        $r['paid_amount'],
        $r['change_amount'],
    ]);
}

fclose($out);
exit;
