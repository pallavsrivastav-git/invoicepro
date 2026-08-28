<?php requireLogin(); $pageTitle = 'Reports'; ?>
<div class="page-header">
  <div><div class="page-title">Reports</div><div class="page-subtitle">Generate and export invoice reports</div></div>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div class="card-header"><span class="card-title">Report Filters</span></div>
  <div class="card-body">
    <div class="form-row">
      <div class="form-group">
        <label>Date From</label>
        <input type="date" id="f-date-from" value="<?= date('Y-m-01') ?>">
      </div>
      <div class="form-group">
        <label>Date To</label>
        <input type="date" id="f-date-to" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="form-group">
        <label>Status</label>
        <select id="f-status">
          <option value="">All Statuses</option>
          <?php foreach (['draft','sent','paid','partial','overdue','cancelled'] as $s): ?>
            <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Customer</label>
        <select id="f-customer">
          <option value="">All Customers</option>
          <?php foreach ($customers as $c): ?>
            <option value="<?= $c['id'] ?>"><?= e($c['company_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Currency</label>
        <select id="f-currency">
          <option value="">All</option>
          <?php foreach (['AED','USD','EUR','GBP','SAR','QAR'] as $c): ?>
            <option value="<?= $c ?>"><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
      <button class="btn btn-primary" onclick="generateReport()">
        <svg viewBox="0 0 24 24"><path d="M9 11H7v2h2v-2zm4 0h-2v2h2v-2zm4 0h-2v2h2v-2zm2-7h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V9h14v11z"/></svg>
        Generate Report
      </button>
      <button class="btn btn-secondary" onclick="exportReport('excel')" id="export-excel-btn" disabled>
        <svg viewBox="0 0 24 24"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
        Export Excel
      </button>
      <button class="btn btn-secondary" onclick="exportReport('pdf')" id="export-pdf-btn" disabled>
        <svg viewBox="0 0 24 24"><path d="M20 2H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8.5 7.5c0 .83-.67 1.5-1.5 1.5H9v2H7.5V7H10c.83 0 1.5.67 1.5 1.5v1zm5 2c0 .83-.67 1.5-1.5 1.5h-2.5V7H15c.83 0 1.5.67 1.5 1.5v3zm4-3H19v1h1.5V11H19v2h-1.5V7h3v1.5z"/></svg>
        Export PDF
      </button>
    </div>
  </div>
</div>

<!-- Column selector -->
<div class="card mb-4" id="column-selector" style="display:none">
  <div class="card-header"><span class="card-title">Customize Columns</span><span style="font-size:12px;color:#6b7280">Select columns to include in report</span></div>
  <div class="card-body" style="display:flex;flex-wrap:wrap;gap:12px">
    <?php
    $allCols = [
      'invoice_number'=>'Invoice #','invoice_date'=>'Date','due_date'=>'Due Date',
      'customer_name'=>'Customer','customer_trn'=>'Customer TRN','status'=>'Status',
      'currency'=>'Currency','subtotal'=>'Subtotal','tax_total'=>'VAT/Tax',
      'discount_amount'=>'Discount','total'=>'Total','amount_paid'=>'Paid',
      'amount_due'=>'Balance Due','po_number'=>'PO Number',
      'salesperson_name'=>'Salesperson','created_by_name'=>'Created By','recurring_type'=>'Recurring'
    ];
    $defaultCols = ['invoice_number','invoice_date','customer_name','status','subtotal','tax_total','total','amount_paid','amount_due'];
    foreach ($allCols as $key => $label):
    ?>
    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:normal;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#f9fafb">
      <input type="checkbox" class="col-checkbox" data-col="<?= $key ?>" <?= in_array($key,$defaultCols)?'checked':'' ?>>
      <?= $label ?>
    </label>
    <?php endforeach; ?>
  </div>
</div>

<!-- Summary Cards -->
<div id="summary-cards" style="display:none" class="stats-grid mb-4">
  <div class="stat-card"><div class="stat-label">Total Invoices</div><div class="stat-value" id="s-total-inv">0</div></div>
  <div class="stat-card"><div class="stat-label">Total Revenue</div><div class="stat-value" id="s-revenue">0.00</div></div>
  <div class="stat-card"><div class="stat-label">Total Collected</div><div class="stat-value" id="s-paid">0.00</div></div>
  <div class="stat-card"><div class="stat-label">Outstanding</div><div class="stat-value" id="s-outstanding">0.00</div></div>
</div>

<!-- Results -->
<div class="card" id="results-card" style="display:none">
  <div class="card-header">
    <span class="card-title">Results <span id="results-count" style="color:#6b7280;font-size:13px"></span></span>
  </div>
  <div class="table-wrap">
    <table class="data-table" id="results-table">
      <thead id="results-thead"><tr></tr></thead>
      <tbody id="results-tbody"></tbody>
    </table>
  </div>
</div>

<div id="report-loading" style="display:none;text-align:center;padding:40px;color:#6b7280">
  <div style="font-size:32px;margin-bottom:8px">⏳</div>
  Generating report…
</div>

<script>
const REPORT_COLS = <?= json_encode($allCols) ?>;
let lastResults = null;

function getFilters() {
  return {
    date_from:   document.getElementById('f-date-from').value,
    date_to:     document.getElementById('f-date-to').value,
    status:      document.getElementById('f-status').value,
    customer_id: document.getElementById('f-customer').value,
    currency:    document.getElementById('f-currency').value,
  };
}

function getSelectedCols() {
  return [...document.querySelectorAll('.col-checkbox:checked')].map(cb => cb.dataset.col);
}

async function generateReport() {
  document.getElementById('report-loading').style.display = 'block';
  document.getElementById('results-card').style.display = 'none';
  document.getElementById('summary-cards').style.display = 'none';

  const fd = new FormData();
  fd.append('_token', CSRF);
  Object.entries(getFilters()).forEach(([k,v]) => fd.append(k,v));

  const res  = await fetch('/reports/generate', { method:'POST', body: fd });
  const data = await res.json();
  lastResults = data;

  document.getElementById('report-loading').style.display = 'none';
  document.getElementById('column-selector').style.display = 'block';
  document.getElementById('summary-cards').style.display = 'grid';

  // Update summary
  const cur = document.getElementById('f-currency').value || 'AED';
  document.getElementById('s-total-inv').textContent    = data.summary.total_invoices;
  document.getElementById('s-revenue').textContent      = cur + ' ' + Number(data.summary.total_revenue).toFixed(2);
  document.getElementById('s-paid').textContent         = cur + ' ' + Number(data.summary.total_paid).toFixed(2);
  document.getElementById('s-outstanding').textContent  = cur + ' ' + Number(data.summary.total_outstanding).toFixed(2);

  renderTable(data.rows, getSelectedCols());

  document.getElementById('export-excel-btn').disabled = false;
  document.getElementById('export-pdf-btn').disabled   = false;
}

function renderTable(rows, cols) {
  const thead = document.getElementById('results-thead');
  const tbody = document.getElementById('results-tbody');
  thead.innerHTML = '<tr>' + cols.map(c => `<th>${REPORT_COLS[c]||c}</th>`).join('') + '</tr>';
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="' + cols.length + '" class="text-center text-muted" style="padding:30px">No records found for the selected filters.</td></tr>';
  } else {
    const moneyC = ['total','subtotal','tax_total','amount_paid','amount_due','discount_amount'];
    tbody.innerHTML = rows.map(r => {
      return '<tr>' + cols.map(c => {
        let v = r[c] ?? '';
        if (c === 'status') v = `<span class="badge badge-${v}">${v.charAt(0).toUpperCase()+v.slice(1)}</span>`;
        else if (moneyC.includes(c)) v = (r.currency||'AED') + ' ' + Number(v).toFixed(2);
        else if (c === 'invoice_number') v = `<a href="/invoices/${r.id}">${v}</a>`;
        return `<td class="${moneyC.includes(c)?'text-right':''} report-col-${c}">${v}</td>`;
      }).join('') + '</tr>';
    }).join('');
  }
  document.getElementById('results-count').textContent = `(${rows.length} records)`;
  document.getElementById('results-card').style.display = 'block';
}

// Re-render on column change
document.querySelectorAll('.col-checkbox').forEach(cb => {
  cb.addEventListener('change', () => {
    if (lastResults) renderTable(lastResults.rows, getSelectedCols());
  });
});

async function exportReport(format) {
  const fd = new FormData();
  fd.append('_token', CSRF);
  fd.append('format', format);
  Object.entries(getFilters()).forEach(([k,v]) => fd.append(k,v));
  getSelectedCols().forEach(c => fd.append('columns[]', c));

  // Create hidden form and submit for file download
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '/reports/export';
  form.style.display = 'none';
  for (const [k,v] of fd.entries()) {
    const i = document.createElement('input');
    i.type='hidden'; i.name=k; i.value=v;
    form.appendChild(i);
  }
  document.body.appendChild(form);
  form.submit();
  setTimeout(() => form.remove(), 1000);
}
</script>
