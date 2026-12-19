<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_owner();
$isOwner = true;
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isOwner) {
        set_flash('error', 'Hanya Pemilik yang dapat mengubah data produk atau stok.');
        header('Location: products.php');
        exit;
    }

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
        header('Location: products.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_product') {
        $id = (int) ($_POST['id'] ?? 0);
        $sku = strtoupper(trim((string) ($_POST['sku'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $unit = trim((string) ($_POST['unit'] ?? 'pcs')) ?: 'pcs';
        $imageUrl = trim((string) ($_POST['image_url'] ?? '')) ?: null;
        $costPrice = max(0, (int) ($_POST['cost_price'] ?? 0));
        $sellPrice = max(0, (int) ($_POST['sell_price'] ?? 0));
        $minStock = max(0, (int) ($_POST['min_stock'] ?? 5));
        $initialStock = max(0, (int) ($_POST['stock'] ?? 0));

        if ($sku === '' || $name === '' || $categoryId <= 0 || $sellPrice <= 0) {
            set_flash('error', 'SKU, nama produk, kategori, dan harga jual wajib diisi.');
            header('Location: products.php');
            exit;
        }

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE products
                     SET category_id = ?, sku = ?, name = ?, unit = ?, image_url = ?, cost_price = ?, sell_price = ?, min_stock = ?
                     WHERE id = ?'
                );
                $stmt->execute([$categoryId, $sku, $name, $unit, $imageUrl, $costPrice, $sellPrice, $minStock, $id]);
                set_flash('success', 'Data produk berhasil diperbarui.');
            } else {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO products (category_id, sku, name, unit, image_url, cost_price, sell_price, stock, min_stock)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$categoryId, $sku, $name, $unit, $imageUrl, $costPrice, $sellPrice, $initialStock, $minStock]);
                $newId = (int) $pdo->lastInsertId();

                if ($initialStock > 0) {
                    $mv = $pdo->prepare(
                        'INSERT INTO stock_movements (product_id, user_id, type, qty_change, stock_after, reference_code, note)
                         VALUES (?, ?, "restock", ?, ?, "INIT", "Stok awal produk")'
                    );
                    $mv->execute([$newId, (int) $user['id'], $initialStock, $initialStock]);
                }
                $pdo->commit();
                set_flash('success', 'Produk baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = str_contains($e->getMessage(), 'Duplicate') ? 'Kode SKU sudah digunakan produk lain.' : 'Gagal menyimpan produk.';
            set_flash('error', $msg);
        }

        header('Location: products.php');
        exit;
    }

    if ($action === 'restock') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $qtyChange = (int) ($_POST['qty_change'] ?? 0);
        $type = (string) ($_POST['movement_type'] ?? 'restock');
        $note = trim((string) ($_POST['note'] ?? ''));

        if (!in_array($type, ['restock', 'adjustment'], true)) {
            $type = 'restock';
        }

        if ($productId <= 0 || $qtyChange === 0) {
            set_flash('error', 'Pilih produk dan masukkan jumlah perubahan stok (tidak nol).');
            header('Location: products.php');
            exit;
        }

        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? FOR UPDATE');
            $lock->execute([$productId]);
            $prod = $lock->fetch();
            if (!$prod) {
                throw new RuntimeException('Produk tidak ditemukan.');
            }

            $newStock = (int) $prod['stock'] + $qtyChange;
            if ($newStock < 0) {
                throw new RuntimeException('Stok akhir tidak boleh kurang dari 0.');
            }

            $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([$newStock, $productId]);
            $pdo->prepare(
                'INSERT INTO stock_movements (product_id, user_id, type, qty_change, stock_after, reference_code, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $productId,
                (int) $user['id'],
                $type,
                $qtyChange,
                $newStock,
                strtoupper($type) . '-' . date('ymdHi'),
                $note !== '' ? mb_substr($note, 0, 180) : ($type === 'restock' ? 'Restok barang masuk' : 'Penyesuaian stok'),
            ]);
            $pdo->commit();
            set_flash('success', sprintf('Stok "%s" diperbarui menjadi %d.', $prod['name'], $newStock));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memperbarui stok.');
        }

        header('Location: products.php');
        exit;
    }

    if ($action === 'toggle_status') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $nextStatus = ((int) ($_POST['next_status'] ?? 0)) === 1 ? 1 : 0;
        $pdo->prepare('UPDATE products SET is_active = ? WHERE id = ?')->execute([$nextStatus, $productId]);
        set_flash('success', $nextStatus === 1 ? 'Produk diaktifkan kembali.' : 'Produk dinonaktifkan dari kasir.');
        header('Location: products.php');
        exit;
    }
}

$filter = (string) ($_GET['filter'] ?? 'all');
$editId = (int) ($_GET['edit'] ?? 0);
$editProduct = null;

if ($isOwner && $editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch() ?: null;
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$whereSql = $filter === 'low' ? 'WHERE p.is_active = 1 AND p.stock <= p.min_stock' : '';
$products = $pdo->query(
    "SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     $whereSql
     ORDER BY p.is_active DESC, (p.stock <= p.min_stock) DESC, p.name ASC"
)->fetchAll();

$summaryRow = $pdo->query(
    'SELECT
       COUNT(*) AS total_sku,
       SUM(CASE WHEN is_active = 1 AND stock <= min_stock THEN 1 ELSE 0 END) AS low_sku,
       SUM(CASE WHEN is_active = 1 THEN stock ELSE 0 END) AS total_units
     FROM products'
)->fetch();

$movements = $pdo->query(
    'SELECT m.*, p.name AS product_name, p.sku, u.name AS actor_name
     FROM stock_movements m
     JOIN products p ON p.id = m.product_id
     JOIN users u ON u.id = m.user_id
     ORDER BY m.id DESC
     LIMIT 15'
)->fetchAll();

render_header('Produk & Stok', 'products', $user);
?>

<section class="page-head">
  <div>
    <h1>Produk &amp; Inventori</h1>
    <p class="muted">Pantau stok real-time, peringatan batas minimum, dan riwayat mutasi barang.</p>
  </div>
  <div class="head-filters">
    <a href="products.php" class="chip<?= $filter !== 'low' ? ' is-active' : '' ?>">Semua Produk</a>
    <a href="products.php?filter=low" class="chip<?= $filter === 'low' ? ' is-active' : '' ?>">
      Stok Menipis (<?= (int) ($summaryRow['low_sku'] ?? 0) ?>)
    </a>
    <?php if ($isOwner): ?>
      <button type="button" class="btn btn-primary btn-sm" id="toggleProductFormBtn">+ Tambah Produk</button>
      <button type="button" class="btn btn-ghost btn-sm" id="toggleRestockFormBtn">Restok / Mutasi</button>
    <?php endif; ?>
  </div>
</section>

<section class="metric-strip">
  <div class="metric-card">
    <span class="metric-label">Total SKU</span>
    <strong class="metric-value mono"><?= (int) ($summaryRow['total_sku'] ?? 0) ?></strong>
  </div>
  <div class="metric-card">
    <span class="metric-label">Perlu Restok</span>
    <strong class="metric-value mono<?= ((int) ($summaryRow['low_sku'] ?? 0)) > 0 ? ' text-warn' : '' ?>">
      <?= (int) ($summaryRow['low_sku'] ?? 0) ?>
    </strong>
  </div>
  <div class="metric-card">
    <span class="metric-label">Total Unit Aktif</span>
    <strong class="metric-value mono"><?= (int) ($summaryRow['total_units'] ?? 0) ?></strong>
  </div>
</section>

<?php if ($isOwner): ?>
<section class="inventory-forms" id="inventoryFormsWrap"<?= $editProduct ? '' : ' hidden' ?>>
  <div class="panel" id="productFormPanel">
    <div class="panel-head">
      <h2><?= $editProduct ? 'Edit Produk' : 'Tambah Produk Baru' ?></h2>
      <?php if ($editProduct): ?>
        <a href="products.php" class="btn btn-ghost btn-sm">Batal Edit</a>
      <?php endif; ?>
    </div>
    <form method="post" class="form-grid">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_product">
      <input type="hidden" name="id" value="<?= (int) ($editProduct['id'] ?? 0) ?>">

      <div class="field">
        <label for="sku">Kode SKU</label>
        <input id="sku" name="sku" type="text" required maxlength="32" value="<?= e($editProduct['sku'] ?? '') ?>" placeholder="MNM-005">
      </div>

      <div class="field">
        <label for="name">Nama Produk</label>
        <input id="name" name="name" type="text" required maxlength="120" value="<?= e($editProduct['name'] ?? '') ?>" placeholder="Es Kopi Susu">
      </div>

      <div class="field">
        <label for="category_id">Kategori</label>
        <select id="category_id" name="category_id" required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>"<?= ((int) ($editProduct['category_id'] ?? 0)) === (int) $cat['id'] ? ' selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="unit">Satuan</label>
        <input id="unit" name="unit" type="text" maxlength="24" value="<?= e($editProduct['unit'] ?? 'pcs') ?>" placeholder="cup / porsi / pcs">
      </div>

      <div class="field field-full">
        <label for="image_url">URL Foto Menu (Opsional)</label>
        <input id="image_url" name="image_url" type="url" maxlength="500" value="<?= e($editProduct['image_url'] ?? '') ?>" placeholder="https://...">
      </div>

      <div class="field">
        <label for="cost_price">Harga Modal (Rp)</label>
        <input id="cost_price" name="cost_price" type="number" min="0" value="<?= (int) ($editProduct['cost_price'] ?? 0) ?>">
      </div>

      <div class="field">
        <label for="sell_price">Harga Jual (Rp)</label>
        <input id="sell_price" name="sell_price" type="number" min="500" required value="<?= (int) ($editProduct['sell_price'] ?? 0) ?>">
      </div>

      <?php if (!$editProduct): ?>
        <div class="field">
          <label for="stock">Stok Awal</label>
          <input id="stock" name="stock" type="number" min="0" value="10">
        </div>
      <?php endif; ?>

      <div class="field">
        <label for="min_stock">Batas Stok Menipis</label>
        <input id="min_stock" name="min_stock" type="number" min="0" value="<?= (int) ($editProduct['min_stock'] ?? 5) ?>">
      </div>

      <div class="field field-submit">
        <button type="submit" class="btn btn-primary"><?= $editProduct ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
      </div>
    </form>
  </div>

  <div class="panel" id="restockFormPanel">
    <div class="panel-head">
      <h2>Restok / Penyesuaian Stok</h2>
    </div>
    <form method="post" class="stack-md">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="restock">

      <div class="field">
        <label for="restock_product_id">Produk</label>
        <select id="restock_product_id" name="product_id" required>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int) $p['id'] ?>">
              <?= e($p['sku'] . ' — ' . $p['name'] . ' (Stok: ' . $p['stock'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="checkout-row-pair">
        <div class="field">
          <label for="movement_type">Jenis Mutasi</label>
          <select id="movement_type" name="movement_type">
            <option value="restock">Restok (+)</option>
            <option value="adjustment">Penyesuaian (+/-)</option>
          </select>
        </div>
        <div class="field">
          <label for="qty_change">Jumlah Perubahan</label>
          <input id="qty_change" name="qty_change" type="number" required placeholder="cth: 20 atau -2">
        </div>
      </div>

      <div class="field">
        <label for="note">Catatan</label>
        <input id="note" name="note" type="text" maxlength="180" placeholder="Restok pagi dari supplier">
      </div>

      <button type="submit" class="btn btn-primary">Catat Mutasi Stok</button>
    </form>
  </div>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <h2>Daftar Produk</h2>
    <div class="search-wrap search-wrap-sm">
      <svg class="search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <label for="invSearch" class="sr-only">Cari produk inventori</label>
      <input id="invSearch" type="search" placeholder="Filter nama atau SKU...">
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table" id="inventoryTable">
      <thead>
        <tr>
          <th>Menu</th>
          <th>SKU</th>
          <th>Kategori</th>
          <th class="num">Modal</th>
          <th class="num">Harga Jual</th>
          <th class="num">Stok</th>
          <th>Status</th>
          <?php if ($isOwner): ?>
            <th class="num">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (count($products) === 0): ?>
          <tr><td colspan="<?= $isOwner ? 8 : 7 ?>" class="muted">Belum ada produk pada filter ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $p):
          $stock = (int) $p['stock'];
          $min = (int) $p['min_stock'];
          $active = (int) $p['is_active'] === 1;
          $thumb = trim((string) ($p['image_url'] ?? ''));
        ?>
          <tr data-inv-row="<?= e(strtolower($p['name'] . ' ' . $p['sku'] . ' ' . $p['category_name'])) ?>">
            <td>
              <div class="table-product-cell">
                <?php if ($thumb !== ''): ?>
                  <img src="<?= e($thumb) ?>" alt="<?= e($p['name']) ?>" class="table-thumb" loading="lazy">
                <?php else: ?>
                  <span class="table-thumb table-thumb-fallback"><?= e(strtoupper(substr($p['name'], 0, 2))) ?></span>
                <?php endif; ?>
                <div>
                  <strong><?= e($p['name']) ?></strong>
                  <div class="muted small">per <?= e($p['unit']) ?></div>
                </div>
              </div>
            </td>
            <td class="mono"><?= e($p['sku']) ?></td>
            <td><?= e($p['category_name']) ?></td>
            <td class="num mono"><?= rupiah((int) $p['cost_price']) ?></td>
            <td class="num mono"><?= rupiah((int) $p['sell_price']) ?></td>
            <td class="num mono">
              <span class="stock-tag<?= $stock <= 0 ? ' is-out' : ($stock <= $min ? ' is-low' : '') ?>">
                <?= $stock ?> / min <?= $min ?>
              </span>
            </td>
            <td>
              <span class="status-dot<?= $active ? ' is-on' : '' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span>
            </td>
            <?php if ($isOwner): ?>
              <td class="num actions-cell">
                <a href="products.php?edit=<?= (int) $p['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                <form method="post" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                  <input type="hidden" name="next_status" value="<?= $active ? 0 : 1 ?>">
                  <button type="submit" class="btn btn-ghost btn-sm">
                    <?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>Riwayat Mutasi Stok Terbaru</h2>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Produk</th>
          <th>Jenis</th>
          <th class="num">Perubahan</th>
          <th class="num">Stok Akhir</th>
          <th>Referensi</th>
          <th>Oleh</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($movements) === 0): ?>
          <tr><td colspan="7" class="muted">Belum ada catatan mutasi stok.</td></tr>
        <?php endif; ?>
        <?php foreach ($movements as $m):
          $delta = (int) $m['qty_change'];
        ?>
          <tr>
            <td class="mono small"><?= e(date('d/m H:i', strtotime($m['created_at']))) ?></td>
            <td><?= e($m['product_name']) ?></td>
            <td><?= e(ucfirst($m['type'])) ?></td>
            <td class="num mono<?= $delta < 0 ? ' text-danger' : ' text-accent' ?>">
              <?= $delta > 0 ? '+' . $delta : $delta ?>
            </td>
            <td class="num mono"><?= (int) $m['stock_after'] ?></td>
            <td class="mono small"><?= e($m['reference_code'] ?: '-') ?></td>
            <td><?= e($m['actor_name']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  (() => {
    const wrap = document.getElementById('inventoryFormsWrap');
    const prodBtn = document.getElementById('toggleProductFormBtn');
    const restockBtn = document.getElementById('toggleRestockFormBtn');
    const prodPanel = document.getElementById('productFormPanel');
    const restockPanel = document.getElementById('restockFormPanel');

    const openPanel = (focusEl) => {
      if (!wrap) return;
      wrap.hidden = false;
      focusEl?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    if (prodBtn) {
      prodBtn.addEventListener('click', () => {
        if (!wrap.hidden && prodPanel) {
          wrap.hidden = true;
          return;
        }
        openPanel(prodPanel);
        document.getElementById('sku')?.focus();
      });
    }

    if (restockBtn) {
      restockBtn.addEventListener('click', () => {
        openPanel(restockPanel);
        document.getElementById('qty_change')?.focus();
      });
    }

    const search = document.getElementById('invSearch');
    const rows = Array.from(document.querySelectorAll('[data-inv-row]'));
    if (search) {
      search.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        rows.forEach((tr) => {
          tr.hidden = q !== '' && !tr.dataset.invRow.includes(q);
        });
      });
    }
  })();
</script>

<?php render_footer(); ?>
