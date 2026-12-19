(() => {
  const layout = document.querySelector('.pos-layout');
  if (!layout) return;

  const csrfToken = layout.dataset.csrf || '';
  const searchInput = document.getElementById('posSearch');
  const categoryButtons = Array.from(document.querySelectorAll('.category-pills .cat-pill-btn'));
  const menuCards = Array.from(document.querySelectorAll('.menu-card'));
  const catalogEmpty = document.getElementById('catalogEmpty');

  const cartPanel = document.getElementById('cartPanel');
  const cartItemsEl = document.getElementById('cartItems');
  const cartEmptyEl = document.getElementById('cartEmpty');
  const cartCountLabel = document.getElementById('cartCountLabel');
  const clearCartBtn = document.getElementById('clearCartBtn');
  const openCartBtn = document.getElementById('openCartBtn');
  const closeCartBtn = document.getElementById('closeCartBtn');

  const mobileBarCount = document.getElementById('mobileBarCount');
  const mobileBarTotal = document.getElementById('mobileBarTotal');

  const checkoutForm = document.getElementById('checkoutForm');
  const customerNameInput = document.getElementById('customerName');
  const orderTypeInput = document.getElementById('orderType');
  const orderTypeButtons = Array.from(document.querySelectorAll('[data-order-type]'));
  const paymentMethodInput = document.getElementById('paymentMethod');
  const paymentButtons = Array.from(document.querySelectorAll('[data-pay]'));
  const toastStack = document.getElementById('toastStack');
  const discountInput = document.getElementById('discountInput');
  const paidInput = document.getElementById('paidInput');
  const paidField = document.getElementById('paidField');
  const quickCashRow = document.getElementById('quickCashRow');

  const subtotalDisplay = document.getElementById('subtotalDisplay');
  const discountDisplay = document.getElementById('discountDisplay');
  const discountRow = document.getElementById('discountRow');
  const totalDisplay = document.getElementById('totalDisplay');
  const changeDisplay = document.getElementById('changeDisplay');
  const checkoutError = document.getElementById('checkoutError');
  const submitSaleBtn = document.getElementById('submitSaleBtn');

  const todayRevenueVal = document.getElementById('todayRevenueVal');
  const todayTxVal = document.getElementById('todayTxVal');

  const receiptModal = document.getElementById('receiptModal');
  const receiptSummaryText = document.getElementById('receiptSummaryText');
  const openReceiptLink = document.getElementById('openReceiptLink');
  const newSaleBtn = document.getElementById('newSaleBtn');

  let activeCategory = 'all';
  const cart = new Map();

  const formatRupiah = (amount) =>
    'Rp ' + Math.max(0, Math.round(amount)).toLocaleString('id-ID');

  const getProductMeta = (card) => ({
    id: Number(card.dataset.id),
    name: card.dataset.name || '',
    sku: card.dataset.sku || '',
    price: Number(card.dataset.price || 0),
    stock: Number(card.dataset.stock || 0),
    minStock: Number(card.dataset.minStock || 0),
    unit: card.dataset.unit || 'pcs',
    image: card.dataset.image || '',
  });

  const showToast = (message, tone = 'default') => {
    if (!toastStack) return;
    const el = document.createElement('div');
    el.className = `toast${tone === 'warn' ? ' is-warn' : ''}`;
    el.textContent = message;
    toastStack.appendChild(el);
    setTimeout(() => el.remove(), 2200);
  };

  const showError = (msg) => {
    if (!msg) {
      checkoutError.hidden = true;
      checkoutError.textContent = '';
      return;
    }
    checkoutError.textContent = msg;
    checkoutError.hidden = false;
  };

  const syncCardSteppers = () => {
    menuCards.forEach((card) => {
      const id = Number(card.dataset.id);
      const stock = Number(card.dataset.stock || 0);
      const item = cart.get(id);
      const qty = item ? item.qty : 0;

      card.classList.toggle('in-cart', qty > 0);

      const qtyEl = card.querySelector('[data-card-qty]');
      const decBtn = card.querySelector('[data-step-dec]');
      const incBtn = card.querySelector('[data-step-inc]');

      if (qtyEl) qtyEl.textContent = String(qty);
      if (decBtn) decBtn.disabled = qty <= 0;
      if (incBtn) incBtn.disabled = stock <= 0 || qty >= stock;
    });
  };

  const filterCatalog = () => {
    const keyword = (searchInput.value || '').trim().toLowerCase();
    let visibleCount = 0;

    menuCards.forEach((card) => {
      const matchesCat = activeCategory === 'all' || card.dataset.category === activeCategory;
      const haystack = `${card.dataset.name || ''} ${card.dataset.sku || ''}`.toLowerCase();
      const matchesSearch = keyword === '' || haystack.includes(keyword);
      const show = matchesCat && matchesSearch;
      card.hidden = !show;
      if (show) visibleCount++;
    });

    catalogEmpty.hidden = visibleCount > 0;
  };

  const calculateTotals = () => {
    let subtotal = 0;
    let totalQty = 0;
    cart.forEach((item) => {
      subtotal += item.price * item.qty;
      totalQty += item.qty;
    });

    const rawDiscount = Math.max(0, Number(discountInput.value || 0));
    const discount = Math.min(rawDiscount, subtotal);
    const total = subtotal - discount;
    const isCash = paymentMethodInput.value === 'cash';
    const paid = isCash ? Math.max(0, Number(paidInput.value || 0)) : total;
    const change = Math.max(0, paid - total);

    return { subtotal, discount, total, paid, change, totalQty, isCash };
  };

  const renderCart = () => {
    cartItemsEl.querySelectorAll('.cart-row').forEach((node) => node.remove());
    cartEmptyEl.hidden = cart.size > 0;

    cart.forEach((item) => {
      const row = document.createElement('div');
      row.className = 'cart-row';

      if (item.image) {
        const thumb = document.createElement('img');
        thumb.className = 'cart-thumb';
        thumb.src = item.image;
        thumb.alt = item.name;
        row.appendChild(thumb);
      }

      const main = document.createElement('div');
      main.className = 'cart-row-main';

      const top = document.createElement('div');
      top.className = 'cart-row-top';
      const nameSpan = document.createElement('span');
      nameSpan.textContent = item.name;
      const lineTotalSpan = document.createElement('span');
      lineTotalSpan.className = 'mono';
      lineTotalSpan.textContent = formatRupiah(item.price * item.qty);
      top.append(nameSpan, lineTotalSpan);

      const bottom = document.createElement('div');
      bottom.className = 'cart-row-bottom';

      const unitInfo = document.createElement('span');
      unitInfo.className = 'small muted mono';
      unitInfo.textContent = `${formatRupiah(item.price)}`;

      const qtyWrap = document.createElement('div');
      qtyWrap.className = 'qty-control';

      const decBtn = document.createElement('button');
      decBtn.type = 'button';
      decBtn.className = 'qty-btn';
      decBtn.textContent = '-';
      decBtn.setAttribute('aria-label', `Kurangi ${item.name}`);
      decBtn.addEventListener('click', () => updateQty(item.id, -1));

      const qtyVal = document.createElement('span');
      qtyVal.className = 'qty-val';
      qtyVal.textContent = String(item.qty);

      const incBtn = document.createElement('button');
      incBtn.type = 'button';
      incBtn.className = 'qty-btn';
      incBtn.textContent = '+';
      incBtn.setAttribute('aria-label', `Tambah ${item.name}`);
      incBtn.addEventListener('click', () => updateQty(item.id, 1));

      qtyWrap.append(decBtn, qtyVal, incBtn);
      bottom.append(unitInfo, qtyWrap);
      main.append(top, bottom);
      row.appendChild(main);
      cartItemsEl.appendChild(row);
    });

    const totals = calculateTotals();
    cartCountLabel.textContent = `${totals.totalQty} item`;
    mobileBarCount.textContent = `${totals.totalQty} item`;
    mobileBarTotal.textContent = formatRupiah(totals.total);

    subtotalDisplay.textContent = formatRupiah(totals.subtotal);
    discountDisplay.textContent = `-${formatRupiah(totals.discount)}`;
    if (discountRow) discountRow.hidden = totals.discount <= 0;
    totalDisplay.textContent = formatRupiah(totals.total);
    changeDisplay.textContent = formatRupiah(totals.change);

    paidField.hidden = !totals.isCash;
    quickCashRow.hidden = !totals.isCash;

    const canSubmit = cart.size > 0 && (!totals.isCash || totals.paid >= totals.total);
    submitSaleBtn.disabled = !canSubmit;
    syncCardSteppers();
  };

  const updateQty = (productId, delta) => {
    const item = cart.get(productId);
    if (!item) return;

    const nextQty = item.qty + delta;
    if (nextQty <= 0) {
      cart.delete(productId);
      showError('');
      renderCart();
      return;
    }

    if (nextQty > item.stock) {
      const msg = `Stok "${item.name}" tersisa ${item.stock}.`;
      showError(msg);
      showToast(msg, 'warn');
      return;
    }

    item.qty = nextQty;
    showError('');
    renderCart();
  };

  const addFromCard = (card) => {
    const meta = getProductMeta(card);
    if (meta.stock <= 0) return;

    const existing = cart.get(meta.id);
    if (existing) {
      if (existing.qty >= meta.stock) {
        const msg = `Stok "${meta.name}" hanya tersisa ${meta.stock}.`;
        showError(msg);
        showToast(msg, 'warn');
        return;
      }
      existing.qty += 1;
    } else {
      cart.set(meta.id, { ...meta, qty: 1 });
      showToast(`${meta.name} masuk pesanan`);
    }

    showError('');
    if (paymentMethodInput.value === 'cash' && Number(paidInput.value || 0) === 0) {
      const { total } = calculateTotals();
      paidInput.value = String(total);
    }
    renderCart();
  };

  const applyStockUpdates = (updatedStocks) => {
    if (!updatedStocks) return;
    menuCards.forEach((card) => {
      const idKey = card.dataset.id;
      if (!(idKey in updatedStocks)) return;

      const nextStock = Number(updatedStocks[idKey]);
      const minStock = Number(card.dataset.minStock || 0);
      card.dataset.stock = String(nextStock);

      const tag = card.querySelector('[data-stock-label]');
      const metaStock = card.querySelector('[data-meta-stock]');
      if (metaStock) {
        metaStock.textContent = nextStock <= 0 ? 'Habis' : `Stok ${nextStock}`;
      }
      if (tag) {
        tag.classList.remove('is-low', 'is-out');
        if (nextStock <= 0) {
          tag.textContent = 'Habis';
          tag.classList.add('is-out');
          tag.hidden = false;
        } else if (nextStock <= minStock) {
          tag.textContent = `Sisa ${nextStock}`;
          tag.classList.add('is-low');
          tag.hidden = false;
        } else {
          tag.hidden = true;
        }
      }

      if (nextStock <= 0) {
        card.classList.add('is-out');
      }
    });
  };

  const bumpTodayStats = (addedTotal) => {
    if (todayRevenueVal) {
      const nextRev = Number(todayRevenueVal.dataset.base || 0) + Number(addedTotal || 0);
      todayRevenueVal.dataset.base = String(nextRev);
      todayRevenueVal.textContent = formatRupiah(nextRev);
    }
    if (todayTxVal) {
      const nextTx = Number(todayTxVal.dataset.base || 0) + 1;
      todayTxVal.dataset.base = String(nextTx);
      todayTxVal.textContent = String(nextTx);
    }
  };

  menuCards.forEach((card) => {
    const id = Number(card.dataset.id);
    const incBtn = card.querySelector('[data-step-inc]');
    const decBtn = card.querySelector('[data-step-dec]');

    if (incBtn) {
      incBtn.addEventListener('click', () => addFromCard(card));
    }
    if (decBtn) {
      decBtn.addEventListener('click', () => updateQty(id, -1));
    }
    card.querySelectorAll('[data-card-add]').forEach((el) => {
      el.addEventListener('click', () => addFromCard(card));
    });
  });

  categoryButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      activeCategory = btn.dataset.category || 'all';
      categoryButtons.forEach((item) => {
        const active = item === btn;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      filterCatalog();
    });
  });

  paymentButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      paymentMethodInput.value = btn.dataset.pay || 'cash';
      paymentButtons.forEach((item) => {
        const active = item === btn;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      showError('');
      renderCart();
    });
  });

  orderTypeButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (orderTypeInput) orderTypeInput.value = btn.dataset.orderType || 'Dine In';
      orderTypeButtons.forEach((item) => {
        const active = item === btn;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === '/' && document.activeElement?.tagName !== 'INPUT' && document.activeElement?.tagName !== 'TEXTAREA') {
      e.preventDefault();
      searchInput.focus();
    } else if (e.key === 'Escape' && !receiptModal.hidden) {
      receiptModal.hidden = true;
    }
  });

  searchInput.addEventListener('input', filterCatalog);

  clearCartBtn.addEventListener('click', () => {
    cart.clear();
    discountInput.value = '0';
    paidInput.value = '0';
    showError('');
    renderCart();
  });

  if (openCartBtn) {
    openCartBtn.addEventListener('click', () => cartPanel.classList.add('is-open'));
  }
  if (closeCartBtn) {
    closeCartBtn.addEventListener('click', () => cartPanel.classList.remove('is-open'));
  }

  [discountInput, paidInput].forEach((el) => {
    el.addEventListener('input', () => {
      showError('');
      renderCart();
    });
  });

  quickCashRow.querySelectorAll('button').forEach((btn) => {
    btn.addEventListener('click', () => {
      const { total } = calculateTotals();
      const val = btn.dataset.cash === 'exact' ? total : Number(btn.dataset.cash || 0);
      paidInput.value = String(val);
      showError('');
      renderCart();
    });
  });

  checkoutForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (cart.size === 0) return;

    const totals = calculateTotals();
    if (totals.isCash && totals.paid < totals.total) {
      showError('Uang diterima kurang dari total pembayaran.');
      return;
    }

    submitSaleBtn.disabled = true;
    submitSaleBtn.textContent = 'Menyimpan...';
    showError('');

    const payload = {
      csrf_token: csrfToken,
      customer_name: (customerNameInput.value || 'Umum').trim(),
      order_type: orderTypeInput ? orderTypeInput.value : 'Dine In',
      payment_method: paymentMethodInput.value,
      discount: totals.discount,
      paid_amount: totals.paid,
      items: Array.from(cart.values()).map((item) => ({
        product_id: item.id,
        qty: item.qty,
      })),
    };

    try {
      const res = await fetch('api/checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await res.json();

      if (!res.ok || !data.ok) {
        showError(data.message || 'Gagal menyimpan transaksi.');
        submitSaleBtn.textContent = 'Bayar & Cetak Nota';
        renderCart();
        return;
      }

      applyStockUpdates(data.updated_stocks);
      bumpTodayStats(data.total);
      cart.clear();
      discountInput.value = '0';
      paidInput.value = '0';
      customerNameInput.value = '';
      cartPanel.classList.remove('is-open');
      renderCart();

      receiptSummaryText.textContent =
        `Nota ${data.invoice_code} berhasil disimpan. Total ${formatRupiah(data.total)} · Kembalian ${formatRupiah(data.change_amount)}.`;
      openReceiptLink.href = `receipt.php?id=${data.sale_id}`;
      receiptModal.hidden = false;
    } catch (_err) {
      showError('Koneksi ke server terputus. Periksa Laragon lalu coba lagi.');
    } finally {
      submitSaleBtn.textContent = 'Bayar & Cetak Nota';
      renderCart();
    }
  });

  newSaleBtn.addEventListener('click', () => {
    receiptModal.hidden = true;
    searchInput.focus();
  });

  renderCart();
})();
