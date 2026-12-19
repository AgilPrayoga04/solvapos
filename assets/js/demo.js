(() => {
  const SEED_PRODUCTS = [
    { id: 1, category: 'Minuman', sku: 'MNM-001', name: 'Kopi Susu Gula Aren', unit: 'cup', cost: 8000, price: 18000, stock: 35, min: 10, image: 'assets/img/menu/mnm-001.jpg' },
    { id: 2, category: 'Minuman', sku: 'MNM-002', name: 'Americano Dingin', unit: 'cup', cost: 6000, price: 15000, stock: 28, min: 8, image: 'assets/img/menu/mnm-002.jpg' },
    { id: 3, category: 'Minuman', sku: 'MNM-003', name: 'Iced Lemon Tea', unit: 'cup', cost: 2500, price: 8000, stock: 42, min: 10, image: 'assets/img/menu/mnm-003.jpg' },
    { id: 4, category: 'Minuman', sku: 'MNM-004', name: 'Matcha Latte', unit: 'cup', cost: 10000, price: 22000, stock: 4, min: 8, image: 'assets/img/menu/mnm-004.jpg' },
    { id: 5, category: 'Makanan', sku: 'MKN-001', name: 'Nasi Goreng Kampung', unit: 'porsi', cost: 12000, price: 22000, stock: 18, min: 5, image: 'assets/img/menu/mkn-001.jpg' },
    { id: 6, category: 'Makanan', sku: 'MKN-002', name: 'Mie Tek-Tek Pedas', unit: 'porsi', cost: 10000, price: 18000, stock: 14, min: 5, image: 'assets/img/menu/mkn-002.jpg' },
    { id: 7, category: 'Makanan', sku: 'MKN-003', name: 'French Toast Caramel', unit: 'porsi', cost: 8000, price: 24000, stock: 3, min: 6, image: 'assets/img/menu/mkn-003.jpg' },
    { id: 8, category: 'Snack', sku: 'SNK-001', name: 'Truffle Parmesan Fries', unit: 'porsi', cost: 7000, price: 18000, stock: 22, min: 6, image: 'assets/img/menu/snk-001.jpg' },
    { id: 9, category: 'Snack', sku: 'SNK-002', name: 'Butter Croissant', unit: 'pcs', cost: 9000, price: 20000, stock: 16, min: 5, image: 'assets/img/menu/snk-002.jpg' },
    { id: 10, category: 'Bahan Tambahan', sku: 'BHN-001', name: 'Extra Shot Espresso', unit: 'shot', cost: 3000, price: 6000, stock: 50, min: 10, image: 'assets/img/menu/bhn-001.jpg' },
  ];

  const STORE_KEY = 'solvapos_demo_state_v1';
  const loadState = () => {
    try {
      const saved = JSON.parse(localStorage.getItem(STORE_KEY) || 'null');
      if (saved && Array.isArray(saved.products) && Array.isArray(saved.sales)) return saved;
    } catch (_e) {}
    return { products: SEED_PRODUCTS.map((p) => ({ ...p })), sales: [] };
  };

  let state = loadState();
  const saveState = () => localStorage.setItem(STORE_KEY, JSON.stringify(state));

  let role = 'owner';
  let activeCat = 'Semua';
  let orderType = 'Dine In';
  let payMethod = 'cash';
  const cart = new Map();

  const fmt = (n) => 'Rp ' + Math.max(0, Math.round(n)).toLocaleString('id-ID');
  const toastStack = document.getElementById('toastStack');
  const toast = (msg) => {
    const el = document.createElement('div');
    el.className = 'toast';
    el.textContent = msg;
    toastStack.appendChild(el);
    setTimeout(() => el.remove(), 2000);
  };

  const catBar = document.getElementById('demoCategoryBar');
  const grid = document.getElementById('demoProductGrid');
  const searchInput = document.getElementById('demoSearch');
  const emptyNote = document.getElementById('demoCatalogEmpty');
  const cartItemsEl = document.getElementById('demoCartItems');
  const cartPanel = document.getElementById('demoCartPanel');
  const discountEl = document.getElementById('demoDiscount');
  const paidEl = document.getElementById('demoPaid');
  const paidWrap = document.getElementById('demoPaidWrap');
  const quickCash = document.getElementById('demoQuickCash');
  const customerEl = document.getElementById('demoCustomer');
  const submitBtn = document.getElementById('demoSubmitBtn');

  const categories = ['Semua', 'Minuman', 'Makanan', 'Snack', 'Bahan Tambahan'];

  const renderCategories = () => {
    catBar.innerHTML = '';
    categories.forEach((cat) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = `cat-pill-btn${activeCat === cat ? ' is-active' : ''}`;
      btn.textContent = cat;
      btn.addEventListener('click', () => {
        activeCat = cat;
        renderCategories();
        renderGrid();
      });
      catBar.appendChild(btn);
    });
  };

  const calcTotals = () => {
    let subtotal = 0;
    let totalQty = 0;
    cart.forEach((qty, id) => {
      const p = state.products.find((x) => x.id === id);
      if (p) {
        subtotal += p.price * qty;
        totalQty += qty;
      }
    });
    const discount = Math.min(Math.max(0, Number(discountEl.value || 0)), subtotal);
    const total = subtotal - discount;
    const paid = payMethod === 'cash' ? Math.max(0, Number(paidEl.value || 0)) : total;
    const change = Math.max(0, paid - total);
    return { subtotal, discount, total, paid, change, totalQty };
  };

  const changeQty = (id, delta) => {
    const p = state.products.find((x) => x.id === id);
    if (!p) return;
    const cur = cart.get(id) || 0;
    const next = cur + delta;
    if (next <= 0) {
      cart.delete(id);
    } else if (next > p.stock) {
      toast(`Stok ${p.name} tersisa ${p.stock}`);
      return;
    } else {
      cart.set(id, next);
      if (cur === 0) toast(`${p.name} masuk pesanan`);
    }
    if (payMethod === 'cash' && Number(paidEl.value || 0) === 0 && cart.size > 0) {
      paidEl.value = String(calcTotals().total);
    }
    renderAll();
  };

  const renderGrid = () => {
    const q = (searchInput.value || '').trim().toLowerCase();
    grid.innerHTML = '';
    let count = 0;
    let lowCount = 0;

    state.products.forEach((p) => {
      if (p.stock <= p.min) lowCount++;
      const okCat = activeCat === 'Semua' || p.category === activeCat;
      const okQ = q === '' || `${p.name} ${p.sku}`.toLowerCase().includes(q);
      if (!okCat || !okQ) return;
      count++;

      const qty = cart.get(p.id) || 0;
      const isOut = p.stock <= 0;
      const isLow = !isOut && p.stock <= p.min;

      const card = document.createElement('article');
      card.className = `menu-card${isOut ? ' is-out' : ''}${qty > 0 ? ' in-cart' : ''}`;
      card.innerHTML = `
        <div class="menu-card-media-wrap">
          <div class="menu-card-media">
            <img src="${p.image}" alt="${p.name}" loading="lazy">
            ${isOut || isLow ? `<span class="media-stock-pill ${isOut ? 'is-out' : 'is-low'}">${isOut ? 'Habis' : 'Sisa ' + p.stock}</span>` : ''}
          </div>
        </div>
        <div class="menu-card-body">
          <h3 class="menu-card-title">${p.name}</h3>
          <div class="menu-card-meta"><span>${p.category}</span><span class="dot-sep">·</span><span>${isOut ? 'Habis' : 'Stok ' + p.stock}</span></div>
          <div class="menu-card-foot">
            <span class="menu-card-price num-sans">${fmt(p.price)}</span>
            <div class="card-stepper">
              <button type="button" class="step-circle" data-dec ${qty <= 0 ? 'disabled' : ''}>-</button>
              <span class="step-num num-sans">${qty}</span>
              <button type="button" class="step-circle step-plus" data-inc ${isOut || qty >= p.stock ? 'disabled' : ''}>+</button>
            </div>
          </div>
        </div>`;

      card.querySelector('.menu-card-media-wrap').addEventListener('click', () => !isOut && changeQty(p.id, 1));
      card.querySelector('.menu-card-title').addEventListener('click', () => !isOut && changeQty(p.id, 1));
      card.querySelector('[data-inc]').addEventListener('click', () => changeQty(p.id, 1));
      card.querySelector('[data-dec]').addEventListener('click', () => changeQty(p.id, -1));
      grid.appendChild(card);
    });

    emptyNote.hidden = count > 0;
    const lowBadge = document.getElementById('demoLowBadge');
    lowBadge.hidden = lowCount === 0;
    lowBadge.textContent = `${lowCount} stok menipis`;
  };

  const renderCart = () => {
    cartItemsEl.innerHTML = '';
    if (cart.size === 0) {
      cartItemsEl.innerHTML = '<div class="cart-empty"><p>Pilih menu di kiri untuk mulai mencoba transaksi.</p></div>';
    } else {
      cart.forEach((qty, id) => {
        const p = state.products.find((x) => x.id === id);
        if (!p) return;
        const row = document.createElement('div');
        row.className = 'cart-row';
        row.innerHTML = `
          <img class="cart-thumb" src="${p.image}" alt="${p.name}">
          <div class="cart-row-main">
            <div class="cart-row-top"><span>${p.name}</span><span class="num-sans">${fmt(p.price * qty)}</span></div>
            <div class="cart-row-bottom">
              <span class="small muted">${fmt(p.price)}</span>
              <div class="qty-control">
                <button type="button" class="qty-btn" data-dec>-</button>
                <span class="qty-val">${qty}</span>
                <button type="button" class="qty-btn" data-inc>+</button>
              </div>
            </div>
          </div>`;
        row.querySelector('[data-dec]').addEventListener('click', () => changeQty(id, -1));
        row.querySelector('[data-inc]').addEventListener('click', () => changeQty(id, 1));
        cartItemsEl.appendChild(row);
      });
    }

    const t = calcTotals();
    document.getElementById('demoCartCount').textContent = `${t.totalQty} item`;
    document.getElementById('demoMobileCount').textContent = `${t.totalQty} item`;
    document.getElementById('demoMobileTotal').textContent = fmt(t.total);
    document.getElementById('demoSubtotal').textContent = fmt(t.subtotal);
    document.getElementById('demoTotal').textContent = fmt(t.total);
    document.getElementById('demoChange').textContent = fmt(t.change);

    paidWrap.hidden = payMethod !== 'cash';
    quickCash.hidden = payMethod !== 'cash';
    submitBtn.disabled = cart.size === 0 || (payMethod === 'cash' && t.paid < t.total);
  };

  const renderStatsAndTabs = () => {
    const rev = state.sales.reduce((s, x) => s + x.total, 0);
    const profit = state.sales.reduce((s, x) => s + x.profit, 0);
    const low = state.products.filter((p) => p.stock <= p.min).length;

    document.getElementById('demoTodayRev').textContent = fmt(rev);
    document.getElementById('demoTodayTx').textContent = String(state.sales.length);

    document.getElementById('demoMetricStrip').innerHTML = `
      <div class="metric-card"><span class="metric-label">Omzet Demo</span><strong class="metric-value num-sans text-accent">${fmt(rev)}</strong></div>
      <div class="metric-card"><span class="metric-label">Estimasi Laba Kotor</span><strong class="metric-value num-sans">${fmt(profit)}</strong></div>
      <div class="metric-card"><span class="metric-label">Jumlah Nota</span><strong class="metric-value num-sans">${state.sales.length} nota</strong></div>
      <div class="metric-card"><span class="metric-label">Perlu Restok</span><strong class="metric-value num-sans${low > 0 ? ' text-warn' : ''}">${low} SKU</strong></div>
    `;

    const stockTbody = document.getElementById('demoStockTbody');
    stockTbody.innerHTML = '';
    state.products.forEach((p) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><div class="table-product-cell"><img src="${p.image}" class="table-thumb" alt="${p.name}"><strong>${p.name}</strong></div></td>
        <td>${p.category}</td>
        <td class="num num-sans">${fmt(p.price)}</td>
        <td class="num"><span class="stock-tag${p.stock <= 0 ? ' is-out' : p.stock <= p.min ? ' is-low' : ''}">${p.stock} ${p.unit}</span></td>
        <td class="num"><button type="button" class="btn btn-ghost btn-sm" data-restock>+10 Stok</button></td>`;
      tr.querySelector('[data-restock]').addEventListener('click', () => {
        p.stock += 10;
        saveState();
        toast(`Stok ${p.name} ditambah +10`);
        renderAll();
      });
      stockTbody.appendChild(tr);
    });

    const histTbody = document.getElementById('demoHistoryTbody');
    histTbody.innerHTML = state.sales.length === 0
      ? '<tr><td colspan="7" class="muted">Belum ada transaksi demo. Coba buat pesanan di tab Kasir.</td></tr>'
      : '';
    state.sales.slice().reverse().forEach((s) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="mono">${s.code}</td>
        <td class="mono small">${s.time}</td>
        <td>${s.customer}</td>
        <td>${s.orderType}</td>
        <td>${s.payLabel}</td>
        <td class="num num-sans">${fmt(s.total)}</td>
        <td class="num"><button type="button" class="btn btn-ghost btn-sm">Lihat</button></td>`;
      tr.querySelector('button').addEventListener('click', () => openReceipt(s));
      histTbody.appendChild(tr);
    });
  };

  const openReceipt = (sale) => {
    const body = document.getElementById('demoReceiptBody');
    body.innerHTML = `
      <div class="receipt-head"><h1>SolvaPOS · Demo Kafe</h1><p>Palembang, Sumatera Selatan</p></div>
      <div class="receipt-meta mono">
        <div><span>Nota</span><span>${sale.code}</span></div>
        <div><span>Waktu</span><span>${sale.time}</span></div>
        <div><span>Pelanggan</span><span>${sale.customer} (${sale.orderType})</span></div>
      </div>
      <hr class="receipt-sep">
      <div class="receipt-items mono">
        ${sale.items.map((it) => `<div class="receipt-item"><div class="receipt-item-name">${it.name}</div><div class="receipt-item-calc"><span>${it.qty} x ${fmt(it.price)}</span><span>${fmt(it.qty * it.price)}</span></div></div>`).join('')}
      </div>
      <hr class="receipt-sep">
      <div class="receipt-totals mono">
        <div class="receipt-grand"><span>TOTAL</span><span>${fmt(sale.total)}</span></div>
        <div><span>Bayar (${sale.payLabel})</span><span>${fmt(sale.paid)}</span></div>
        <div><span>Kembali</span><span>${fmt(sale.change)}</span></div>
      </div>`;
    document.getElementById('demoReceiptModal').hidden = false;
  };

  const renderAll = () => {
    renderGrid();
    renderCart();
    renderStatsAndTabs();
  };

  // Tabs
  const tabs = document.querySelectorAll('[data-demo-tab]');
  const views = {
    pos: document.getElementById('viewPos'),
    dashboard: document.getElementById('viewDashboard'),
    history: document.getElementById('viewHistory'),
  };
  const setTab = (key) => {
    tabs.forEach((b) => b.classList.toggle('is-active', b.dataset.demoTab === key));
    Object.entries(views).forEach(([k, el]) => { el.hidden = k !== key; });
  };
  tabs.forEach((b) => b.addEventListener('click', () => setTab(b.dataset.demoTab)));

  // Role switcher
  const roleBtn = document.getElementById('demoRoleToggle');
  const dashTabBtn = document.getElementById('tabDashboardBtn');
  roleBtn.addEventListener('click', () => {
    role = role === 'owner' ? 'cashier' : 'owner';
    roleBtn.textContent = role === 'owner' ? 'Peran: Pemilik' : 'Peran: Kasir';
    dashTabBtn.hidden = role !== 'owner';
    if (role !== 'owner' && !views.dashboard.hidden) setTab('pos');
    toast(`Beralih ke mode ${role === 'owner' ? 'Pemilik' : 'Kasir'}`);
  });

  // Order type & payment
  document.querySelectorAll('[data-demo-otype]').forEach((b) => {
    b.addEventListener('click', () => {
      orderType = b.dataset.demoOtype;
      document.querySelectorAll('[data-demo-otype]').forEach((x) => x.classList.toggle('is-active', x === b));
    });
  });

  document.querySelectorAll('[data-demo-pay]').forEach((b) => {
    b.addEventListener('click', () => {
      payMethod = b.dataset.demoPay;
      document.querySelectorAll('[data-demo-pay]').forEach((x) => x.classList.toggle('is-active', x === b));
      renderCart();
    });
  });

  quickCash.querySelectorAll('button').forEach((b) => {
    b.addEventListener('click', () => {
      paidEl.value = String(b.dataset.cash === 'exact' ? calcTotals().total : Number(b.dataset.cash));
      renderCart();
    });
  });

  [discountEl, paidEl].forEach((el) => el.addEventListener('input', renderCart));
  searchInput.addEventListener('input', renderGrid);

  document.getElementById('demoClearCart').addEventListener('click', () => {
    cart.clear();
    discountEl.value = '0';
    paidEl.value = '0';
    renderAll();
  });

  document.getElementById('demoOpenCart').addEventListener('click', () => cartPanel.classList.add('is-open'));
  document.getElementById('demoCloseCart').addEventListener('click', () => cartPanel.classList.remove('is-open'));
  document.getElementById('demoCloseReceipt').addEventListener('click', () => {
    document.getElementById('demoReceiptModal').hidden = true;
  });

  document.getElementById('resetDemoBtn').addEventListener('click', () => {
    localStorage.removeItem(STORE_KEY);
    state = loadState();
    cart.clear();
    toast('Data demo direset ke awal');
    renderAll();
  });

  document.getElementById('demoCheckoutForm').addEventListener('submit', (e) => {
    e.preventDefault();
    if (cart.size === 0) return;
    const t = calcTotals();
    if (payMethod === 'cash' && t.paid < t.total) return;

    const items = [];
    let profit = 0;
    cart.forEach((qty, id) => {
      const p = state.products.find((x) => x.id === id);
      if (!p) return;
      p.stock = Math.max(0, p.stock - qty);
      items.push({ name: p.name, qty, price: p.price });
      profit += (p.price - p.cost) * qty;
    });

    const payMap = { cash: 'Tunai', qris: 'QRIS', transfer: 'Transfer' };
    const now = new Date();
    const sale = {
      code: `DEMO-${String(state.sales.length + 1).padStart(4, '0')}`,
      time: `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`,
      customer: (customerEl.value || 'Umum').trim(),
      orderType,
      payLabel: payMap[payMethod] || payMethod,
      total: t.total,
      paid: t.paid,
      change: t.change,
      profit,
      items,
    };

    state.sales.push(sale);
    saveState();
    cart.clear();
    discountEl.value = '0';
    paidEl.value = '0';
    customerEl.value = '';
    cartPanel.classList.remove('is-open');
    renderAll();
    openReceipt(sale);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === '/' && document.activeElement?.tagName !== 'INPUT') {
      e.preventDefault();
      searchInput.focus();
    }
  });

  renderCategories();
  renderAll();
})();
