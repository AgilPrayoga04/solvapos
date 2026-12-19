<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$isOwner = ($user['role'] ?? '') === 'owner';
$pdo = db();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id ASC')->fetchAll();

$products = $pdo->query(
    'SELECT p.id, p.category_id, c.name AS category_name, p.sku, p.name, p.unit, p.image_url, p.sell_price, p.stock, p.min_stock
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.category_id ASC, p.id ASC'
)->fetchAll();

$today = date('Y-m-d');
if ($isOwner) {
    $todayStmt = $pdo->prepare(
        'SELECT COUNT(*) AS tx_count, COALESCE(SUM(total), 0) AS revenue
         FROM sales
         WHERE created_at BETWEEN ? AND ?'
    );
    $todayStmt->execute([$today . ' 00:00:00', $today . ' 23:59:59']);
} else {
    $todayStmt = $pdo->prepare(
        'SELECT COUNT(*) AS tx_count, COALESCE(SUM(total), 0) AS revenue
         FROM sales
         WHERE user_id = ? AND created_at BETWEEN ? AND ?'
    );
    $todayStmt->execute([(int) $user['id'], $today . ' 00:00:00', $today . ' 23:59:59']);
}
$todayStats = $todayStmt->fetch();

if ($isOwner) {
    $recentSales = $pdo->query(
        'SELECT s.id, s.invoice_code, s.customer_name, s.total, s.created_at,
                (SELECT COALESCE(SUM(qty), 0) FROM sale_items WHERE sale_id = s.id) AS item_count
         FROM sales s
         ORDER BY s.id DESC
         LIMIT 3'
    )->fetchAll();
} else {
    $recentStmt = $pdo->prepare(
        'SELECT s.id, s.invoice_code, s.customer_name, s.total, s.created_at,
                (SELECT COALESCE(SUM(qty), 0) FROM sale_items WHERE sale_id = s.id) AS item_count
         FROM sales s
         WHERE s.user_id = ?
         ORDER BY s.id DESC
         LIMIT 3'
    );
    $recentStmt->execute([(int) $user['id']]);
    $recentSales = $recentStmt->fetchAll();
}

$bestSellerIds = array_map(
    'intval',
    $pdo->query(
        'SELECT product_id FROM sale_items GROUP BY product_id ORDER BY SUM(qty) DESC LIMIT 3'
    )->fetchAll(PDO::FETCH_COLUMN)
);

$lowStockCount = 0;
foreach ($products as $p) {
    if ((int) $p['stock'] <= (int) $p['min_stock']) {
        $lowStockCount++;
    }
}

function category_icon(string $name): string
{
    $lower = strtolower($name);
    if (str_contains($lower, 'minum')) {
        return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/></svg>';
    }
    if (str_contains($lower, 'makan')) {
        return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>';
    }
    if (str_contains($lower, 'snack')) {
        return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/></svg>';
    }
    if (str_contains($lower, 'bahan') || str_contains($lower, 'extra')) {
        return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>';
    }
    return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>';
}

render_header('Kasir', 'pos', $user);
?>

<section class="pos-layout" data-csrf="<?= e(csrf_token()) ?>">
  <div class="pos-catalog">
    <div class="catalog-top-bar">
      <div class="category-pills" role="tablist" aria-label="Filter kategori">
        <button type="button" class="cat-pill-btn is-active" data-category="all" aria-pressed="true">
          <?= category_icon('all') ?>
          <span>Semua</span>
        </button>
        <?php foreach ($categories as $cat): ?>
          <button
            type="button"
            class="cat-pill-btn"
            data-category="<?= (int) $cat['id'] ?>"
            aria-pressed="false"
          >
            <?= category_icon((string) $cat['name']) ?>
            <span><?= e($cat['name']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="search-wrap">
        <svg class="search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <label for="posSearch" class="sr-only">Cari menu atau SKU</label>
        <input
          id="posSearch"
          type="search"
          placeholder="Cari menu atau SKU (/)..."
          autocomplete="off"
        >
      </div>
    </div>

    <div class="pos-meta-strip">
      <div class="pos-meta-left">
        <span>Omzet hari ini <strong class="num-sans" id="todayRevenueVal" data-base="<?= (int) ($todayStats['revenue'] ?? 0) ?>"><?= rupiah((int) ($todayStats['revenue'] ?? 0)) ?></strong></span>
        <span class="dot-sep" aria-hidden="true">·</span>
        <span><strong class="num-sans" id="todayTxVal" data-base="<?= (int) ($todayStats['tx_count'] ?? 0) ?>"><?= (int) ($todayStats['tx_count'] ?? 0) ?></strong> nota</span>
      </div>
      <?php if ($lowStockCount > 0): ?>
        <?php if ($isOwner): ?>
          <a href="products.php?filter=low" class="low-stock-link">
            <?= $lowStockCount ?> stok menipis
          </a>
        <?php else: ?>
          <span class="low-stock-link"><?= $lowStockCount ?> stok menipis</span>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <?php if (count($recentSales) > 0): ?>
      <div class="recent-orders-row" aria-label="Transaksi terakhir">
        <?php foreach ($recentSales as $rs): ?>
          <a href="receipt.php?id=<?= (int) $rs['id'] ?>" target="_blank" rel="noopener" class="recent-order-card">
            <div class="recent-order-info">
              <strong><?= e($rs['customer_name']) ?></strong>
              <span class="small muted"><?= e($rs['invoice_code']) ?> · <?= (int) $rs['item_count'] ?> item · <strong><?= rupiah((int) $rs['total']) ?></strong></span>
            </div>
            <span class="status-ring" aria-label="Lunas">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="product-grid" id="productGrid">
      <?php foreach ($products as $p):
        $stock = (int) $p['stock'];
        $minStock = (int) $p['min_stock'];
        $isOut = $stock <= 0;
        $isLow = !$isOut && $stock <= $minStock;
        $imgUrl = trim((string) ($p['image_url'] ?? ''));
      ?>
        <article
          class="menu-card<?= $isOut ? ' is-out' : '' ?>"
          data-id="<?= (int) $p['id'] ?>"
          data-category="<?= (int) $p['category_id'] ?>"
          data-name="<?= e($p['name']) ?>"
          data-sku="<?= e($p['sku']) ?>"
          data-price="<?= (int) $p['sell_price'] ?>"
          data-stock="<?= $stock ?>"
          data-min-stock="<?= $minStock ?>"
          data-unit="<?= e($p['unit']) ?>"
          data-image="<?= e($imgUrl) ?>"
        >
          <div class="menu-card-media-wrap" data-card-add>
            <div class="menu-card-media">
              <?php if ($imgUrl !== ''): ?>
                <img
                  src="<?= e($imgUrl) ?>"
                  alt="<?= e($p['name']) ?>"
                  loading="lazy"
                  onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <div class="media-fallback" style="display:none;"><?= e(strtoupper(substr($p['name'], 0, 2))) ?></div>
              <?php else: ?>
                <div class="media-fallback"><?= e(strtoupper(substr($p['name'], 0, 2))) ?></div>
              <?php endif; ?>

              <?php if ($isOut || $isLow): ?>
                <span class="media-stock-pill<?= $isOut ? ' is-out' : ' is-low' ?>" data-stock-label>
                  <?= $isOut ? 'Habis' : 'Sisa ' . $stock ?>
                </span>
              <?php else: ?>
                <span class="media-stock-pill is-hidden-ok" data-stock-label hidden>Stok <?= $stock ?></span>
              <?php endif; ?>
            </div>
          </div>

          <div class="menu-card-body">
            <h3 class="menu-card-title" data-card-add><?= e($p['name']) ?></h3>
            <div class="menu-card-meta">
              <span><?= e($p['category_name']) ?></span>
              <span class="dot-sep" aria-hidden="true">·</span>
              <span data-meta-stock><?= $isOut ? 'Habis' : 'Stok ' . $stock ?></span>
              <?php if (in_array((int) $p['id'], $bestSellerIds, true)): ?>
                <span class="bestseller-pill">Terlaris</span>
              <?php endif; ?>
            </div>

            <div class="menu-card-foot">
              <span class="menu-card-price num-sans"><?= rupiah((int) $p['sell_price']) ?></span>
              <div class="card-stepper">
                <button
                  type="button"
                  class="step-circle"
                  data-step-dec
                  aria-label="Kurangi <?= e($p['name']) ?>"
                  disabled
                >-</button>
                <span class="step-num num-sans" data-card-qty>0</span>
                <button
                  type="button"
                  class="step-circle step-plus"
                  data-step-inc
                  aria-label="Tambah <?= e($p['name']) ?>"
                  <?= $isOut ? 'disabled' : '' ?>
                >+</button>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="empty-note" id="catalogEmpty" hidden>Tidak ada menu yang cocok dengan pencarian.</p>
  </div>

  <aside class="pos-cart" id="cartPanel" aria-label="Keranjang transaksi">
    <div class="cart-head">
      <div class="cart-head-title">
        <h2>Pesanan</h2>
        <span class="cart-count-pill" id="cartCountLabel">0 item</span>
      </div>
      <div class="cart-head-actions">
        <button type="button" class="btn-link" id="clearCartBtn">Reset</button>
        <button type="button" class="btn btn-ghost btn-sm mobile-only" id="closeCartBtn">Tutup</button>
      </div>
    </div>

    <div class="cart-mode-bar">
      <div class="order-type-row" role="group" aria-label="Jenis pesanan">
        <button type="button" class="order-type-btn is-active" data-order-type="Dine In" aria-pressed="true">Dine In</button>
        <button type="button" class="order-type-btn" data-order-type="Take Away" aria-pressed="false">Take Away</button>
        <input type="hidden" id="orderType" value="Dine In">
      </div>
      <div class="field-compact">
        <label for="customerName">Atas Nama / No. Meja</label>
        <input id="customerName" class="compact-input" type="text" value="" maxlength="80" placeholder="Cth: Budi · Meja 04 (default: Umum)">
      </div>
    </div>

    <div class="cart-items" id="cartItems">
      <div class="cart-empty" id="cartEmpty">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
        <p>Pilih menu di kiri untuk mulai mencatat pesanan.</p>
      </div>
    </div>

    <form class="cart-checkout" id="checkoutForm" novalidate>
      <div class="segmented" role="group" aria-label="Metode pembayaran">
        <button type="button" class="seg-btn is-active" data-pay="cash" aria-pressed="true">Tunai</button>
        <button type="button" class="seg-btn" data-pay="qris" aria-pressed="false">QRIS</button>
        <button type="button" class="seg-btn" data-pay="transfer" aria-pressed="false">Transfer</button>
      </div>
      <input type="hidden" id="paymentMethod" value="cash">

      <div class="checkout-row-pair">
        <div class="field-compact">
          <label for="discountInput">Diskon</label>
          <input id="discountInput" type="number" min="0" step="500" value="0" inputmode="numeric">
        </div>
        <div class="field-compact" id="paidField">
          <label for="paidInput">Bayar</label>
          <input id="paidInput" type="number" min="0" step="500" value="0" inputmode="numeric">
        </div>
      </div>

      <div class="quick-cash" id="quickCashRow" aria-label="Nominal cepat">
        <button type="button" class="quick-chip" data-cash="exact">Pas</button>
        <button type="button" class="quick-chip" data-cash="20000">20rb</button>
        <button type="button" class="quick-chip" data-cash="50000">50rb</button>
        <button type="button" class="quick-chip" data-cash="100000">100rb</button>
      </div>

      <div class="summary-card">
        <div class="summary-line small">
          <span class="muted">Subtotal</span>
          <span class="num-sans" id="subtotalDisplay">Rp 0</span>
        </div>
        <div class="summary-line small" id="discountRow" hidden>
          <span class="muted">Diskon</span>
          <span class="num-sans" id="discountDisplay">Rp 0</span>
        </div>
        <div class="summary-line summary-total">
          <span>Total</span>
          <span class="num-sans" id="totalDisplay">Rp 0</span>
        </div>
        <div class="summary-line summary-change small">
          <span>Kembalian</span>
          <span class="num-sans" id="changeDisplay">Rp 0</span>
        </div>
      </div>

      <div class="alert alert-error alert-compact" id="checkoutError" hidden role="alert"></div>

      <button type="submit" class="btn btn-primary btn-block" id="submitSaleBtn" disabled>
        Bayar &amp; Cetak Nota
      </button>
    </form>
  </aside>
</section>

<div class="mobile-cart-bar" id="mobileCartBar">
  <div>
    <div class="small muted" id="mobileBarCount">0 item</div>
    <div class="num-sans mobile-bar-total" id="mobileBarTotal">Rp 0</div>
  </div>
  <button type="button" class="btn btn-primary" id="openCartBtn">Lihat Pesanan</button>
</div>

<div class="modal-backdrop" id="receiptModal" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="receiptModalTitle">
    <div class="modal-check" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
    </div>
    <h2 id="receiptModalTitle">Transaksi Berhasil</h2>
    <p class="muted" id="receiptSummaryText"></p>
    <div class="modal-actions">
      <a href="#" class="btn btn-primary" id="openReceiptLink" target="_blank" rel="noopener">Cetak Struk</a>
      <button type="button" class="btn btn-ghost" id="newSaleBtn">Transaksi Baru</button>
    </div>
  </div>
</div>

<div class="toast-stack" id="toastStack" aria-live="polite"></div>

<?php render_footer(['assets/js/pos.js']); ?>
