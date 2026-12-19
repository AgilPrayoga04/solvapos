<?php
declare(strict_types=1);

function nav_icon(string $key): string
{
    return match ($key) {
        'dashboard' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
        'pos' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M7 20h10"/><path d="M9 16v4"/><path d="M15 16v4"/></svg>',
        'products' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>',
        'reports' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>',
        'users' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        default => '',
    };
}

function render_header(string $title, string $activeNav, array $user): void
{
    $flash = consume_flash();
    $isOwner = ($user['role'] ?? '') === 'owner';
    $navItems = $isOwner
        ? [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'dashboard.php'],
            ['key' => 'pos', 'label' => 'Kasir', 'href' => 'index.php'],
            ['key' => 'products', 'label' => 'Produk & Stok', 'href' => 'products.php'],
            ['key' => 'reports', 'label' => 'Laporan', 'href' => 'reports.php'],
            ['key' => 'users', 'label' => 'Staf', 'href' => 'users.php'],
        ]
        : [
            ['key' => 'pos', 'label' => 'Kasir', 'href' => 'index.php'],
            ['key' => 'reports', 'label' => 'Riwayat Saya', 'href' => 'reports.php'],
        ];
    $homeHref = $isOwner ? 'dashboard.php' : 'index.php';
    $initials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', (string) $user['name']) ?: 'SP', 0, 2));
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#2D9D78">
  <title><?= e($title) ?> — SolvaPOS</title>
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="icon" type="image/jpeg" href="assets/img/brand/solvapos-logo.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/app.css') ?>">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a href="<?= e($homeHref) ?>" class="brand">
        <span class="brand-logo-wrap" aria-hidden="true">
          <img src="assets/img/brand/solvapos-logo.jpg" alt="" class="brand-logo-img">
        </span>
        <span class="brand-copy">
          <span class="brand-name">SolvaPOS</span>
          <span class="brand-sub">Kasir UMKM</span>
        </span>
      </a>

      <nav class="main-nav" aria-label="Navigasi utama">
        <?php foreach ($navItems as $item): ?>
          <a
            href="<?= e($item['href']) ?>"
            class="nav-item<?= $activeNav === $item['key'] ? ' is-active' : '' ?>"
            <?= $activeNav === $item['key'] ? 'aria-current="page"' : '' ?>
          >
            <?= nav_icon($item['key']) ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="user-bar">
        <button type="button" class="btn btn-ghost btn-sm" id="openTourBtn" title="Buka panduan langkah awal">Panduan</button>
        <button type="button" class="btn btn-ghost btn-sm" id="installAppBtn" title="Install sebagai aplikasi Windows / HP">Install App</button>
        <span class="live-clock mono" id="liveClock" aria-label="Waktu sekarang"><?= e(date('H:i')) ?> WIB</span>
        <div class="user-pill">
          <span class="user-avatar" aria-hidden="true"><?= e($initials) ?></span>
          <div class="user-meta">
            <span class="user-name"><?= e($user['name']) ?></span>
            <span class="user-role"><?= $isOwner ? 'Pemilik' : 'Kasir' ?></span>
          </div>
        </div>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn btn-ghost btn-sm" title="Keluar dari akun">Keluar</button>
        </form>
      </div>
    </div>
  </header>

  <main class="page-shell">
    <?php if ($flash !== null): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" role="status">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>
    <?php
}

function render_footer(array $scripts = []): void
{
    ?>
  </main>

  <?php $tourRole = (current_user()['role'] ?? 'cashier') === 'owner' ? 'owner' : 'cashier'; ?>
  <div class="modal-backdrop" id="onboardingModal" data-role="<?= e($tourRole) ?>" hidden>
    <div class="modal-card tour-card" role="dialog" aria-modal="true" aria-labelledby="tourStepTitle">
      <div class="tour-head">
        <span class="tour-badge mono" id="tourStepBadge">LANGKAH 1 / 4</span>
        <button type="button" class="btn-link" id="tourSkipBtn">Lewati</button>
      </div>
      <h2 id="tourStepTitle">Selamat Datang di SolvaPOS</h2>
      <p class="tour-desc" id="tourStepDesc"></p>
      <div class="tour-tip" id="tourStepTip"></div>
      <div class="tour-foot">
        <div class="tour-dots" id="tourDots"></div>
        <div class="tour-nav">
          <button type="button" class="btn btn-ghost btn-sm" id="tourPrevBtn">Kembali</button>
          <button type="button" class="btn btn-primary btn-sm" id="tourNextBtn">Lanjut</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal-backdrop" id="installGuideModal" hidden>
    <div class="modal-card tour-card" role="dialog" aria-modal="true" aria-labelledby="installGuideTitle">
      <div class="tour-head">
        <span class="tour-badge mono">INSTALL APP · WINDOWS &amp; HP</span>
        <button type="button" class="btn-link" id="closeInstallGuideBtn">Tutup</button>
      </div>
      <h2 id="installGuideTitle">Pasang SolvaPOS di Desktop Windows</h2>
      <p class="tour-desc">SolvaPOS mendukung PWA sehingga bisa dijalankan seperti aplikasi desktop Windows mandiri (tanpa bar browser) dengan ikon sendiri di Start Menu.</p>
      <ol class="install-steps">
        <li>Buka SolvaPOS lewat <strong>Google Chrome</strong> atau <strong>Microsoft Edge</strong>.</li>
        <li>Klik ikon <strong>Install / Komputer + Panah</strong> di pojok kanan address bar (atau menu titik tiga &rarr; <em>Cast, save, and share</em> &rarr; <em>Install SolvaPOS</em>).</li>
        <li>Klik <strong>Install</strong> &mdash; pintasan SolvaPOS otomatis muncul di Desktop Windows &amp; Start Menu.</li>
      </ol>
    </div>
  </div>

  <script>
    (() => {
      const el = document.getElementById('liveClock');
      if (!el) return;
      const tick = () => {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        el.textContent = `${hh}:${mm} WIB`;
      };
      tick();
      setInterval(tick, 15000);
    })();
  </script>
  <script src="assets/js/onboarding.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/onboarding.js') ?>" defer></script>
  <?php foreach ($scripts as $src): ?>
    <script src="<?= e($src) ?>?v=<?= (int) @filemtime(__DIR__ . '/../' . $src) ?>" defer></script>
  <?php endforeach; ?>
</body>
</html>
    <?php
}
