/* InvoicePro App JS */

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// ── Generic fetch helper ─────────────────────────────────────────────────────
async function api(url, method = 'GET', body = null) {
  const opts = { method, headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } };
  if (body) {
    if (body instanceof FormData) { opts.body = body; }
    else { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
  }
  const res = await fetch(url, opts);
  return res.json();
}

// ── Auto-dismiss flash ───────────────────────────────────────────────────────
document.querySelectorAll('.flash').forEach(el => {
  setTimeout(() => el.style.opacity = '0', 5000);
  el.addEventListener('transitionend', () => el.remove());
  el.style.transition = 'opacity .5s';
});

// ── Modal helpers ────────────────────────────────────────────────────────────
function openModal(id) {
  document.getElementById(id)?.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
  document.body.style.overflow = '';
}
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(overlay.id); });
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m.id));
});

// ── Invoice Form ─────────────────────────────────────────────────────────────
const itemsBody = document.getElementById('invoice-items-body');
const addItemBtn = document.getElementById('add-item-btn');
let itemIndex = 0;

function addItemRow(data = {}) {
  const idx = itemIndex++;
  const taxes = window.TAXES || [];
  let taxOptions = '<option value="">No Tax</option>';
  taxes.forEach(t => {
    const sel = String(t.id) === String(data.tax_id) ? 'selected' : '';
    taxOptions += `<option value="${t.id}" data-rate="${t.rate}" ${sel}>${escHtml(t.name)} (${t.rate}%)</option>`;
  });

  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td style="min-width:50px">
      <input type="number" name="items[${idx}][quantity]" value="${escHtml(data.quantity||'1')}" min="0.001" step="any" class="qty-input" required>
    </td>
    <td style="min-width:130px;position:relative">
      <input type="text" name="items[${idx}][sku]" value="${escHtml(data.sku||'')}" placeholder="Item code" class="sku-input" autocomplete="off">
      <div class="autocomplete-list" style="display:none"></div>
    </td>
    <td style="min-width:200px">
      <textarea name="items[${idx}][description]" rows="2" placeholder="Description" required style="min-height:50px">${escHtml(data.description||'')}</textarea>
      <input type="hidden" name="items[${idx}][product_id]" value="${data.product_id||''}">
    </td>
    <td style="min-width:110px">
      <input type="number" name="items[${idx}][unit_price]" value="${data.unit_price||''}" min="0" step="0.01" placeholder="0.00" class="price-input" required>
    </td>
    <td style="min-width:130px">
      <select name="items[${idx}][tax_id]" class="tax-select">
        ${taxOptions}
      </select>
      <input type="hidden" name="items[${idx}][tax_rate]" value="${data.tax_rate||'0'}" class="tax-rate-hidden">
    </td>
    <td style="min-width:80px">
      <span class="tax-amount-display">0.00</span>
    </td>
    <td style="min-width:100px">
      <span class="line-total-display fw-600">0.00</span>
    </td>
    <td>
      <button type="button" class="item-remove" title="Remove">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
      </button>
    </td>`;

  itemsBody?.appendChild(tr);

  // Wire events
  const qtyInput   = tr.querySelector('.qty-input');
  const priceInput = tr.querySelector('.price-input');
  const taxSel     = tr.querySelector('.tax-select');
  const taxHidden  = tr.querySelector('.tax-rate-hidden');
  const taxDisp    = tr.querySelector('.tax-amount-display');
  const totalDisp  = tr.querySelector('.line-total-display');
  const removeBtn  = tr.querySelector('.item-remove');
  const skuInput   = tr.querySelector('.sku-input');
  const acList     = tr.querySelector('.autocomplete-list');

  function recalcRow() {
    const qty      = parseFloat(qtyInput.value) || 0;
    const price    = parseFloat(priceInput.value) || 0;
    const rate     = parseFloat(taxHidden.value) || 0;
    const lineSub  = qty * price;
    const taxAmt   = lineSub * rate / 100;
    const lineTotal= lineSub + taxAmt;
    taxDisp.textContent  = taxAmt.toFixed(2);
    totalDisp.textContent= lineTotal.toFixed(2);
    recalcTotals();
  }

  taxSel.addEventListener('change', () => {
    const opt = taxSel.selectedOptions[0];
    taxHidden.value = opt?.dataset.rate || '0';
    recalcRow();
  });
  // Init tax rate from selected
  const initOpt = taxSel.selectedOptions[0];
  if (initOpt?.dataset.rate) { taxHidden.value = initOpt.dataset.rate; }
  recalcRow();

  qtyInput.addEventListener('input', recalcRow);
  priceInput.addEventListener('input', recalcRow);
  removeBtn.addEventListener('click', () => { tr.remove(); recalcTotals(); });

  // SKU autocomplete
  let acTimeout;
  skuInput.addEventListener('input', () => {
    clearTimeout(acTimeout);
    const q = skuInput.value.trim();
    if (!q) { acList.style.display='none'; return; }
    acTimeout = setTimeout(async () => {
      const items = await fetch(`/api/products/search?q=${encodeURIComponent(q)}`).then(r=>r.json());
      if (!items.length) { acList.style.display='none'; return; }
      acList.innerHTML = items.map(p =>
        `<div class="autocomplete-item" data-id="${p.id}" data-sku="${escHtml(p.sku||'')}"
              data-desc="${escHtml(p.description||p.name||'')}"
              data-price="${p.unit_price}" data-tax="${p.default_tax_id||''}">
          <div class="sku">${escHtml(p.sku||p.name)}</div>
          <div class="desc">${escHtml(p.description||'')}</div>
        </div>`
      ).join('');
      acList.style.display = 'block';
      acList.querySelectorAll('.autocomplete-item').forEach(item => {
        item.addEventListener('click', () => {
          skuInput.value = item.dataset.sku;
          tr.querySelector(`[name="items[${idx}][description]"]`).value = item.dataset.desc;
          priceInput.value = item.dataset.price;
          tr.querySelector(`[name="items[${idx}][product_id]"]`).value = item.dataset.id;
          // Set tax
          if (item.dataset.tax) {
            for (let opt of taxSel.options) { if (opt.value === item.dataset.tax) { taxSel.value = opt.value; taxSel.dispatchEvent(new Event('change')); break; } }
          }
          recalcRow();
          acList.style.display = 'none';
        });
      });
    }, 250);
  });
  document.addEventListener('click', e => { if (!tr.contains(e.target)) acList.style.display='none'; });
}

function recalcTotals() {
  let subtotal = 0, taxTotal = 0;
  document.querySelectorAll('#invoice-items-body tr').forEach(tr => {
    const qty   = parseFloat(tr.querySelector('.qty-input')?.value) || 0;
    const price = parseFloat(tr.querySelector('.price-input')?.value) || 0;
    const rate  = parseFloat(tr.querySelector('.tax-rate-hidden')?.value) || 0;
    const sub   = qty * price;
    const tax   = sub * rate / 100;
    subtotal   += sub;
    taxTotal   += tax;
  });
  const discount = parseFloat(document.getElementById('discount_amount')?.value) || 0;
  const total    = subtotal + taxTotal - discount;
  const amountPaid = parseFloat(document.getElementById('amount_paid_display')?.textContent) || 0;
  const balanceDue = Math.max(0, total - amountPaid);

  setText('subtotal-display',  subtotal.toFixed(2));
  setText('tax-total-display', taxTotal.toFixed(2));
  setText('total-display',     total.toFixed(2));
  setText('balance-due-display', balanceDue.toFixed(2));
}

function setText(id, val) { const el = document.getElementById(id); if (el) el.textContent = val; }

if (addItemBtn) {
  addItemBtn.addEventListener('click', () => addItemRow());
  // Load existing items if editing
  if (window.EXISTING_ITEMS?.length) {
    window.EXISTING_ITEMS.forEach(item => addItemRow(item));
  } else {
    addItemRow(); // start with one blank row
  }
  document.getElementById('discount_amount')?.addEventListener('input', recalcTotals);
}

// ── Customer select → autofill ───────────────────────────────────────────────
const customerSel = document.getElementById('customer_id');
if (customerSel) {
  customerSel.addEventListener('change', () => {
    const opt = customerSel.selectedOptions[0];
    if (!opt) return;
    const trn = document.getElementById('customer_trn_display');
    if (trn) trn.textContent = opt.dataset.trn ? 'TRN: ' + opt.dataset.trn : '';
  });
}

// ── Payment modal ────────────────────────────────────────────────────────────
document.getElementById('record-payment-btn')?.addEventListener('click', () => openModal('payment-modal'));

document.getElementById('payment-form')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  const invoiceId = this.dataset.invoiceId;
  const btn = this.querySelector('[type=submit]');
  btn.disabled = true;
  btn.textContent = 'Recording…';
  try {
    const res = await fetch(`/invoices/${invoiceId}/payment`, { method:'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF } });
    const data = await res.json();
    if (data.success) {
      closeModal('payment-modal');
      showToast(data.message, 'success');
      setTimeout(() => location.reload(), 1200);
    } else {
      showToast(data.message || 'Error recording payment.', 'error');
    }
  } finally {
    btn.disabled = false; btn.textContent = 'Record Payment';
  }
});

// ── Send invoice modal ───────────────────────────────────────────────────────
document.getElementById('send-invoice-btn')?.addEventListener('click', () => openModal('send-modal'));

document.getElementById('send-form')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  const invoiceId = this.dataset.invoiceId;
  const btn = this.querySelector('[type=submit]');
  btn.disabled = true; btn.textContent = 'Sending…';
  try {
    const res = await fetch(`/invoices/${invoiceId}/send`, { method:'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF } });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) { closeModal('send-modal'); setTimeout(() => location.reload(), 1200); }
  } finally { btn.disabled = false; btn.textContent = 'Send Invoice'; }
});

// ── Report column toggle ─────────────────────────────────────────────────────
document.querySelectorAll('.col-checkbox').forEach(cb => {
  cb.addEventListener('change', () => {
    const col = cb.dataset.col;
    document.querySelectorAll(`.report-col-${col}`).forEach(el => {
      el.style.display = cb.checked ? '' : 'none';
    });
  });
});

// ── Toast helper ─────────────────────────────────────────────────────────────
function showToast(msg, type = 'success') {
  const container = document.querySelector('.flash-container') || (() => {
    const c = document.createElement('div'); c.className = 'flash-container'; document.body.appendChild(c); return c;
  })();
  const el = document.createElement('div');
  el.className = `flash flash-${type}`;
  el.innerHTML = `${escHtml(msg)}<button class="flash-close" onclick="this.parentElement.remove()">&times;</button>`;
  container.appendChild(el);
  setTimeout(() => { el.style.opacity='0'; el.style.transition='opacity .5s'; setTimeout(()=>el.remove(),500); }, 5000);
}

function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Confirm delete ────────────────────────────────────────────────────────────
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
  });
});

// ── Admin: invite user modal ─────────────────────────────────────────────────
document.getElementById('invite-user-btn')?.addEventListener('click', () => openModal('invite-modal'));

// ── Admin: reset password ────────────────────────────────────────────────────
document.querySelectorAll('.reset-pwd-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    if (!confirm('Send password reset email to this user?')) return;
    const userId = btn.dataset.userId;
    const fd = new FormData(); fd.append('_token', CSRF);
    const res = await fetch(`/admin/users/${userId}/reset-password`, { method:'POST', body: fd });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
  });
});

// ── Admin: toggle user active ────────────────────────────────────────────────
document.querySelectorAll('.toggle-user-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const userId = btn.dataset.userId;
    const fd = new FormData(); fd.append('_token', CSRF);
    const res = await fetch(`/admin/users/${userId}/toggle`, { method:'POST', body: fd });
    const data = await res.json();
    if (data.success) {
      btn.textContent = data.active ? 'Deactivate' : 'Activate';
      btn.className   = data.active ? 'btn btn-xs btn-danger toggle-user-btn' : 'btn btn-xs btn-success toggle-user-btn';
      btn.closest('tr')?.querySelector('.user-status-badge')?.classList.toggle('badge-paid', !!data.active);
      showToast(data.active ? 'User activated.' : 'User deactivated.', 'success');
    }
  });
});

// ── Logo upload ──────────────────────────────────────────────────────────────
document.getElementById('logo-upload')?.addEventListener('change', async function() {
  const fd = new FormData();
  fd.append('logo', this.files[0]);
  fd.append('_token', CSRF);
  const res  = await fetch('/admin/settings/logo', { method:'POST', body: fd });
  const data = await res.json();
  if (data.success) {
    const preview = document.getElementById('logo-preview');
    if (preview) { preview.src = data.path; preview.style.display='block'; }
    showToast('Logo uploaded.', 'success');
  } else { showToast(data.message || 'Upload failed.', 'error'); }
});

// ── Recurring invoice toggle ─────────────────────────────────────────────────
const recurringCheck = document.getElementById('recurring_active');
const recurringFields = document.getElementById('recurring-fields');
if (recurringCheck && recurringFields) {
  function toggleRecurring() { recurringFields.style.display = recurringCheck.checked ? 'block' : 'none'; }
  recurringCheck.addEventListener('change', toggleRecurring);
  toggleRecurring();
}
