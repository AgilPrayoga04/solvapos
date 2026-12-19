<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($existing = current_user()) {
    header('Location: ' . (($existing['role'] ?? '') === 'owner' ? 'dashboard.php' : 'index.php'));
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = db()->prepare('SELECT id, name, username, password_hash, role, is_active FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                ];
                header('Location: ' . ($user['role'] === 'owner' ? 'dashboard.php' : 'index.php'));
                exit;
            }
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#2D9D78">
  <title>Masuk — SolvaPOS</title>
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="icon" type="image/jpeg" href="assets/img/brand/solvapos-logo.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/app.css') ?>">
</head>
<body class="auth-body">
  <main class="auth-split">
    <section class="auth-showcase" aria-label="Ringkasan SolvaPOS">
      <div class="auth-showcase-top">
        <div class="brand brand-light">
          <span class="brand-logo-wrap brand-logo-lg" aria-hidden="true">
            <img src="assets/img/brand/solvapos-logo.jpg" alt="" class="brand-logo-img">
          </span>
          <span class="brand-copy">
            <span class="brand-name">SolvaPOS</span>
            <span class="brand-sub brand-sub-light">Kasir &amp; Inventori UMKM</span>
          </span>
        </div>
        <span class="mono auth-tag">v1.0 · PALEMBANG</span>
      </div>

      <div class="auth-showcase-bottom">
        <div class="auth-glass-callout">
          <h1>Catat transaksi cepat, stok otomatis terjaga.</h1>
          <p>Satu aplikasi ringan untuk meja kasir kedai &amp; UMKM: pesanan cepat, potong stok atomik, struk thermal, dan laporan omzet harian.</p>

          <div class="auth-pill-features">
            <span>Kasir Responsif</span>
            <span>Kartu Stok Real-Time</span>
            <span>RBAC Pemilik &amp; Kasir</span>
          </div>
        </div>
      </div>
    </section>

    <section class="auth-form-pane">
      <div class="auth-form-inner">
        <div class="auth-card-brand">
          <span class="brand-logo-wrap brand-logo-lg" aria-hidden="true">
            <img src="assets/img/brand/solvapos-logo.jpg" alt="" class="brand-logo-img">
          </span>
          <div>
            <h2>Masuk ke SolvaPOS</h2>
            <p class="muted small">Pilih shift Pemilik atau Kasir untuk melanjutkan.</p>
          </div>
        </div>

        <?php if ($error !== ''): ?>
          <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="stack-md" id="loginForm" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

          <div class="field">
            <label for="username">Username</label>
            <input
              id="username"
              name="username"
              type="text"
              autocomplete="username"
              value="<?= e($username) ?>"
              placeholder="owner atau kasir"
              required
              autofocus
            >
          </div>

          <div class="field">
            <label for="password">Password</label>
            <div class="password-wrap">
              <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                placeholder="Masukkan password"
                required
              >
              <button type="button" class="toggle-pass-btn" id="togglePassBtn" aria-label="Tampilkan password">Lihat</button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk ke Aplikasi</button>
        </form>

        <div class="auth-hint">
          <p class="hint-title">Isi cepat akun demo lokal:</p>
          <div class="demo-fill-row">
            <button type="button" class="demo-pill" data-fill-user="owner" data-fill-pass="admin123">
              <strong>Pemilik</strong>
              <span class="mono">owner / admin123</span>
            </button>
            <button type="button" class="demo-pill" data-fill-user="kasir" data-fill-pass="kasir123">
              <strong>Kasir</strong>
              <span class="mono">kasir / kasir123</span>
            </button>
          </div>
          <a href="demo.html" class="demo-preview-link">Coba Interactive Demo tanpa database &rarr;</a>
        </div>
      </div>
    </section>
  </main>

  <script>
    document.querySelectorAll('[data-fill-user]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById('username').value = btn.dataset.fillUser;
        document.getElementById('password').value = btn.dataset.fillPass;
        document.getElementById('username').focus();
      });
    });

    const passInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePassBtn');
    if (passInput && toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        const show = passInput.type === 'password';
        passInput.type = show ? 'text' : 'password';
        toggleBtn.textContent = show ? 'Tutup' : 'Lihat';
      });
    }
  </script>
</body>
</html>
