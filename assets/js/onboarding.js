(() => {
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('./sw.js').catch(() => {});
    });
  }

  let deferredPrompt = null;
  const installBtn = document.getElementById('installAppBtn');
  const installModal = document.getElementById('installGuideModal');
  const closeInstallBtn = document.getElementById('closeInstallGuideBtn');

  if (installBtn && /Electron/i.test(navigator.userAgent)) {
    installBtn.hidden = true;
  }

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    if (installBtn) installBtn.hidden = false;
  });

  if (installBtn) {
    installBtn.addEventListener('click', async () => {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        installBtn.hidden = true;
      } else if (installModal) {
        installModal.hidden = false;
      }
    });
  }

  if (closeInstallBtn && installModal) {
    closeInstallBtn.addEventListener('click', () => {
      installModal.hidden = true;
    });
  }

  // Interactive Step-by-Step Onboarding Tour
  const tourModal = document.getElementById('onboardingModal');
  const openTourBtn = document.getElementById('openTourBtn');
  if (!tourModal) return;

  const role = tourModal.dataset.role || 'cashier';
  const storageKey = `solvapos_tour_seen_${role}_v1`;

  const steps = role === 'owner'
    ? [
        {
          badge: 'LANGKAH 1 / 4',
          title: 'Selamat Datang di SolvaPOS (Mode Pemilik)',
          desc: 'Sebagai Pemilik, kamu memiliki kontrol penuh atas omzet harian, estimasi laba kotor, stok bahan/menu, dan akun kasir.',
          tip: 'Menu Dashboard menampilkan grafik tren omzet 7 hari terakhir serta daftar stok yang perlu segera direstok.',
        },
        {
          badge: 'LANGKAH 2 / 4',
          title: 'Kelola Menu, Harga Modal & Restok',
          desc: 'Buka tab Produk & Stok untuk menambah menu baru, mengatur foto produk, dan mencatat restok barang masuk.',
          tip: 'Setiap penjualan kasir otomatis memotong stok dan terekam rapi di Riwayat Mutasi Stok.',
        },
        {
          badge: 'LANGKAH 3 / 4',
          title: 'Atur Akun Kasir & Keamanan RBAC',
          desc: 'Di tab Staf, kamu bisa membuat akun kasir baru atau menonaktifkan akses staf kapan saja.',
          tip: 'Akun Kasir hanya bisa mengakses layar kasir dan riwayat shift-nya sendiri — harga modal & laba tetap aman.',
        },
        {
          badge: 'LANGKAH 4 / 4',
          title: 'Install di Windows & Laporan CSV',
          desc: 'Klik tombol Install App di pojok kanan atas untuk memasang SolvaPOS sebagai aplikasi desktop Windows standalone.',
          tip: 'Di tab Laporan, kamu juga bisa mengekspor rekap transaksi ke file CSV untuk pembukuan bulanan.',
        },
      ]
    : [
        {
          badge: 'LANGKAH 1 / 4',
          title: 'Selamat Datang di Layar Kasir SolvaPOS',
          desc: 'Gunakan tab kategori di kiri atas atau tekan tombol "/" di keyboard untuk mencari menu atau kode SKU dengan cepat.',
          tip: 'Setiap kartu menampilkan foto menu, harga, dan sisa stok secara langsung.',
        },
        {
          badge: 'LANGKAH 2 / 4',
          title: 'Tambah Pesanan Langsung dari Kartu',
          desc: 'Ketuk kartu menu atau tombol "+" untuk memasukkan item ke keranjang pesanan di sebelah kanan.',
          tip: 'Kamu tidak bisa menjual melebihi stok tersisa — sistem otomatis mencegah stok minus.',
        },
        {
          badge: 'LANGKAH 3 / 4',
          title: 'Pilih Dine In / Take Away & Metode Bayar',
          desc: 'Atur nama pelanggan/meja, pilih Tunai, QRIS, atau Transfer, lalu gunakan tombol nominal cepat (Pas / 20rb / 50rb / 100rb).',
          tip: 'Kembalian dihitung otomatis sebelum kamu menekan tombol Bayar & Cetak Nota.',
        },
        {
          badge: 'LANGKAH 4 / 4',
          title: 'Cetak Struk & Cek Riwayat Shift',
          desc: 'Setelah transaksi tersimpan, struk siap cetak (58mm/80mm) langsung tersedia dan tercatat di tab Riwayat Saya.',
          tip: 'Kamu bisa mengulang panduan ini kapan saja lewat tombol Panduan di bagian atas.',
        },
      ];

  let current = 0;
  const badgeEl = document.getElementById('tourStepBadge');
  const titleEl = document.getElementById('tourStepTitle');
  const descEl = document.getElementById('tourStepDesc');
  const tipEl = document.getElementById('tourStepTip');
  const dotsEl = document.getElementById('tourDots');
  const prevBtn = document.getElementById('tourPrevBtn');
  const nextBtn = document.getElementById('tourNextBtn');
  const skipBtn = document.getElementById('tourSkipBtn');

  const renderStep = () => {
    const s = steps[current];
    badgeEl.textContent = s.badge;
    titleEl.textContent = s.title;
    descEl.textContent = s.desc;
    tipEl.textContent = s.tip;

    dotsEl.innerHTML = '';
    steps.forEach((_, idx) => {
      const dot = document.createElement('span');
      dot.className = `tour-dot${idx === current ? ' is-active' : ''}`;
      dotsEl.appendChild(dot);
    });

    prevBtn.disabled = current === 0;
    nextBtn.textContent = current === steps.length - 1 ? 'Mulai Sekarang' : 'Lanjut';
  };

  const closeTour = () => {
    tourModal.hidden = true;
    localStorage.setItem(storageKey, '1');
  };

  const openTour = () => {
    current = 0;
    renderStep();
    tourModal.hidden = false;
  };

  prevBtn.addEventListener('click', () => {
    if (current > 0) {
      current--;
      renderStep();
    }
  });

  nextBtn.addEventListener('click', () => {
    if (current < steps.length - 1) {
      current++;
      renderStep();
    } else {
      closeTour();
    }
  });

  skipBtn.addEventListener('click', closeTour);

  if (openTourBtn) {
    openTourBtn.addEventListener('click', openTour);
  }

  if (!localStorage.getItem(storageKey)) {
    openTour();
  }
})();
