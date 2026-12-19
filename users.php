<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_owner();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid.');
        header('Location: users.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_user') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? 'cashier');

        if (!in_array($role, ['owner', 'cashier'], true)) {
            $role = 'cashier';
        }

        if ($name === '' || $username === '' || strlen($password) < 6) {
            set_flash('error', 'Nama, username, dan password (min. 6 karakter) wajib diisi.');
            header('Location: users.php');
            exit;
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
            set_flash('success', "Akun {$username} berhasil dibuat.");
        } catch (PDOException $e) {
            set_flash('error', str_contains($e->getMessage(), 'Duplicate') ? 'Username sudah digunakan.' : 'Gagal membuat akun.');
        }

        header('Location: users.php');
        exit;
    }

    if ($action === 'toggle_user') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        $next = ((int) ($_POST['next_status'] ?? 0)) === 1 ? 1 : 0;

        if ($targetId === (int) $user['id']) {
            set_flash('error', 'Tidak dapat menonaktifkan akun sendiri.');
        } else {
            $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$next, $targetId]);
            set_flash('success', $next === 1 ? 'Akun staf diaktifkan.' : 'Akun staf dinonaktifkan.');
        }
        header('Location: users.php');
        exit;
    }
}

$users = $pdo->query('SELECT id, name, username, role, is_active, created_at FROM users ORDER BY role ASC, id ASC')->fetchAll();

render_header('Kelola Staf', 'users', $user);
?>

<section class="page-head">
  <div>
    <h1>Kelola Staf &amp; Hak Akses</h1>
    <p class="muted">Khusus Pemilik: tambahkan akun kasir baru atau nonaktifkan akses staf.</p>
  </div>
</section>

<section class="report-grid">
  <div class="panel">
    <div class="panel-head">
      <h2>Tambah Akun Staf</h2>
    </div>
    <form method="post" class="stack-md">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_user">

      <div class="field">
        <label for="staff_name">Nama Lengkap</label>
        <input id="staff_name" name="name" type="text" required maxlength="80" placeholder="Rina (Kasir Sore)">
      </div>

      <div class="field">
        <label for="staff_username">Username Login</label>
        <input id="staff_username" name="username" type="text" required maxlength="40" placeholder="rina">
      </div>

      <div class="field">
        <label for="staff_password">Password Awal (min. 6 karakter)</label>
        <input id="staff_password" name="password" type="password" required minlength="6">
      </div>

      <div class="field">
        <label for="staff_role">Peran</label>
        <select id="staff_role" name="role">
          <option value="cashier">Kasir (Hanya Kasir &amp; Riwayat Sendiri)</option>
          <option value="owner">Pemilik (Akses Penuh)</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary">Simpan Akun</button>
    </form>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Daftar Pengguna</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Username</th>
            <th>Peran</th>
            <th>Status</th>
            <th class="num">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u):
            $active = (int) $u['is_active'] === 1;
            $isSelf = (int) $u['id'] === (int) $user['id'];
          ?>
            <tr>
              <td><strong><?= e($u['name']) ?></strong></td>
              <td class="mono"><?= e($u['username']) ?></td>
              <td><?= $u['role'] === 'owner' ? 'Pemilik' : 'Kasir' ?></td>
              <td><span class="status-dot<?= $active ? ' is-on' : '' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td class="num">
                <?php if ($isSelf): ?>
                  <span class="small muted">Akun Anda</span>
                <?php else: ?>
                  <form method="post" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle_user">
                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                    <input type="hidden" name="next_status" value="<?= $active ? 0 : 1 ?>">
                    <button type="submit" class="btn btn-ghost btn-sm"><?= $active ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php render_footer(); ?>
