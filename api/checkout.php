<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'message' => 'Sesi login berakhir. Silakan masuk kembali.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
if (!is_array($payload)) {
    json_response(['ok' => false, 'message' => 'Format data tidak valid.'], 400);
}

if (!verify_csrf($payload['csrf_token'] ?? null)) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
}

$items = $payload['items'] ?? [];
if (!is_array($items) || count($items) === 0) {
    json_response(['ok' => false, 'message' => 'Keranjang masih kosong.'], 422);
}

$paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
if (!in_array($paymentMethod, ['cash', 'qris', 'transfer'], true)) {
    json_response(['ok' => false, 'message' => 'Metode pembayaran tidak dikenali.'], 422);
}

$customerName = trim((string) ($payload['customer_name'] ?? 'Umum'));
if ($customerName === '') {
    $customerName = 'Umum';
}
$customerName = mb_substr($customerName, 0, 80);

$orderType = (string) ($payload['order_type'] ?? 'Dine In');
if (!in_array($orderType, ['Dine In', 'Take Away'], true)) {
    $orderType = 'Dine In';
}

$discount = max(0, (int) ($payload['discount'] ?? 0));
$paidInput = max(0, (int) ($payload['paid_amount'] ?? 0));

$mergedItems = [];
foreach ($items as $row) {
    $pid = (int) ($row['product_id'] ?? 0);
    $qty = (int) ($row['qty'] ?? 0);
    if ($pid <= 0 || $qty <= 0) {
        json_response(['ok' => false, 'message' => 'Jumlah produk tidak valid.'], 422);
    }
    $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + $qty;
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $lockStmt = $pdo->prepare(
        'SELECT id, name, cost_price, sell_price, stock, is_active
         FROM products
         WHERE id = ?
         FOR UPDATE'
    );

    $subtotal = 0;
    $resolvedItems = [];
    $updatedStocks = [];

    foreach ($mergedItems as $pid => $qty) {
        $lockStmt->execute([$pid]);
        $product = $lockStmt->fetch();

        if (!$product || (int) $product['is_active'] !== 1) {
            throw new RuntimeException('Produk tidak ditemukan atau sudah dinonaktifkan.');
        }

        $currentStock = (int) $product['stock'];
        if ($currentStock < $qty) {
            throw new RuntimeException(
                sprintf('Stok "%s" tidak mencukupi (tersisa %d).', $product['name'], $currentStock)
            );
        }

        $unitPrice = (int) $product['sell_price'];
        $lineTotal = $unitPrice * $qty;
        $subtotal += $lineTotal;

        $resolvedItems[] = [
            'product_id' => $pid,
            'name' => $product['name'],
            'unit_price' => $unitPrice,
            'unit_cost' => (int) $product['cost_price'],
            'qty' => $qty,
            'line_total' => $lineTotal,
            'stock_after' => $currentStock - $qty,
        ];
    }

    if ($discount > $subtotal) {
        $discount = $subtotal;
    }

    $total = $subtotal - $discount;
    $paidAmount = $paymentMethod === 'cash' ? $paidInput : $total;

    if ($paidAmount < $total) {
        throw new RuntimeException('Nominal uang diterima kurang dari total belanja.');
    }

    $changeAmount = $paidAmount - $total;
    $invoiceCode = generate_invoice_code($pdo);

    $saleStmt = $pdo->prepare(
        'INSERT INTO sales (invoice_code, user_id, customer_name, payment_method, subtotal, discount, total, paid_amount, change_amount, note)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $saleStmt->execute([
        $invoiceCode,
        (int) $user['id'],
        $customerName,
        $paymentMethod,
        $subtotal,
        $discount,
        $total,
        $paidAmount,
        $changeAmount,
        $orderType,
    ]);
    $saleId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO sale_items (sale_id, product_id, product_name_snapshot, unit_price, unit_cost, qty, line_total)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stockUpdateStmt = $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?');
    $movementStmt = $pdo->prepare(
        'INSERT INTO stock_movements (product_id, user_id, type, qty_change, stock_after, reference_code, note)
         VALUES (?, ?, "sale", ?, ?, ?, ?)'
    );

    foreach ($resolvedItems as $item) {
        $itemStmt->execute([
            $saleId,
            $item['product_id'],
            $item['name'],
            $item['unit_price'],
            $item['unit_cost'],
            $item['qty'],
            $item['line_total'],
        ]);

        $stockUpdateStmt->execute([$item['stock_after'], $item['product_id']]);

        $movementStmt->execute([
            $item['product_id'],
            (int) $user['id'],
            -$item['qty'],
            $item['stock_after'],
            $invoiceCode,
            'Penjualan kasir',
        ]);

        $updatedStocks[(string) $item['product_id']] = $item['stock_after'];
    }

    $pdo->commit();

    json_response([
        'ok' => true,
        'sale_id' => $saleId,
        'invoice_code' => $invoiceCode,
        'total' => $total,
        'change_amount' => $changeAmount,
        'updated_stocks' => $updatedStocks,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $status = $e instanceof RuntimeException ? 422 : 500;
    $msg = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyimpan transaksi.';
    json_response(['ok' => false, 'message' => $msg], $status);
}
