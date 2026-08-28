<?php requireLogin(); $pageTitle = 'Dashboard'; $currency = setting('default_currency','AED'); ?>

<div class="page-header">
  <div>
    <div class="page-title">Dashboard</div>
    <div class="page-subtitle">Welcome back, <?= e(currentUser()['name']) ?>!</div>
  </div>
  <?php if (!isFinanceManager() && !hasRole('finance_manager')): ?>
  <div class="page-actions">
    <a href="/invoices/create" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
      New Invoice
    </a>
  </div>
  <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:#eff6ff;color:#1d4ed8;float:right">
      <svg viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
    </div>
    <div class="stat-label">Total Revenue</div>
    <div class="stat-value"><?= $currency ?><?= number_format((float)($rev['total_revenue']??0),2) ?></div>
    <div class="stat-sub"><?= (int)($rev['total_invoices']??0) ?> invoices total</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#f0fdf4;color:#16a34a;float:right">
      <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
    </div>
    <div class="stat-label">Total Collected</div>
    <div class="stat-value"><?= $currency ?><?= number_format((float)($rev['total_paid']??0),2) ?></div>
    <div class="stat-sub">Payments received</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fef3c7;color:#d97706;float:right">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
    </div>
    <div class="stat-label">Outstanding</div>
    <div class="stat-value"><?= $currency ?><?= number_format((float)($rev['total_outstanding']??0),2) ?></div>
    <div class="stat-sub">Balance due</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fef2f2;color:#dc2626;float:right">
      <svg viewBox="0 0 24 24"><path d="M11 15h2v2h-2zm0-8h2v6h-2zm.99-5C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8z"/></svg>
    </div>
    <div class="stat-label">Overdue</div>
    <div class="stat-value"><?= (int)($overdue['cnt']??0) ?></div>
    <div class="stat-sub"><?= $currency ?><?= number_format((float)($overdue['total']??0),2) ?> overdue</div>
  </div>
</div>

<!-- Status breakdown -->
<div class="grid-2 mb-6">
  <div class="card">
    <div class="card-header"><span class="card-title">Invoice Status Breakdown</span></div>
    <div class="card-body" style="padding:16px">
      <?php
      $statusLabels = ['draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial','overdue'=>'Overdue','cancelled'=>'Cancelled'];
      foreach ($statusLabels as $s => $label):
        $cnt   = (int)($statusMap[$s]['cnt']??0);
        $total = (float)($statusMap[$s]['total']??0);
        if (!$cnt) continue;
      ?>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f3f4f6">
        <div style="display:flex;align-items:center;gap:8px">
          <span class="badge badge-<?= $s ?>"><?= $label ?></span>
          <span style="font-size:13px;color:#6b7280"><?= $cnt ?> invoice<?= $cnt!==1?'s':'' ?></span>
        </div>
        <span style="font-weight:600;font-size:13px"><?= $currency ?><?= number_format($total,2) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (hasRole('admin','finance_manager') && !empty($topCustomers)): ?>
  <div class="card">
    <div class="card-header"><span class="card-title">Top Customers by Revenue</span></div>
    <div class="card-body" style="padding:0">
      <table class="data-table">
        <thead><tr><th>Customer</th><th class="text-right">Revenue</th><th class="text-right">Invoices</th></tr></thead>
        <tbody>
        <?php foreach ($topCustomers as $i => $c): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div style="width:24px;height:24px;border-radius:50%;background:var(--primary);color:#fff;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center"><?= $i+1 ?></div>
                <?= e($c['company_name']) ?>
              </div>
            </td>
            <td class="text-right fw-600"><?= $currency ?><?= number_format((float)$c['total'],2) ?></td>
            <td class="text-right"><?= $c['invoice_count'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Monthly Revenue Chart -->
<?php if (!empty($monthly)): ?>
<div class="card mb-6">
  <div class="card-header"><span class="card-title">Monthly Revenue (Last 12 Months)</span></div>
  <div class="card-body">
    <canvas id="revenueChart" height="80"></canvas>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
const monthlyData = <?= json_encode(array_values($monthly)) ?>;
new Chart(document.getElementById('revenueChart'), {
  type: 'bar',
  data: {
    labels: monthlyData.map(d => d.month),
    datasets: [{
      label: 'Revenue (<?= $currency ?>)',
      data: monthlyData.map(d => parseFloat(d.total)),
      backgroundColor: 'rgba(26,86,219,0.8)',
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => '<?= $currency ?>' + v.toLocaleString() } } }
  }
});
</script>
<?php endif; ?>

<!-- Recent Invoices -->
<div class="card mb-6">
  <div class="card-header">
    <span class="card-title">Recent Invoices</span>
    <a href="/invoices" class="btn btn-sm btn-secondary">View All</a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>#</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (empty($recent)): ?>
        <tr><td colspan="6" class="text-center text-muted" style="padding:30px">No invoices yet.</td></tr>
      <?php else: ?>
        <?php foreach ($recent as $inv): ?>
        <tr>
          <td><a href="/invoices/<?= $inv['id'] ?>" class="fw-600"><?= e($inv['invoice_number']) ?></a></td>
          <td><?= e($inv['customer_name']) ?></td>
          <td><?= formatDate($inv['invoice_date']) ?></td>
          <td class="fw-600"><?= e($inv['currency']) ?><?= number_format((float)$inv['total'],2) ?></td>
          <td><span class="badge badge-<?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span></td>
          <td><a href="/invoices/<?= $inv['id'] ?>" class="btn btn-xs btn-secondary">View</a></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!empty($recentPay)): ?>
<div class="card">
  <div class="card-header"><span class="card-title">Recent Payments</span></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Mode</th><th>Amount</th><th>Receipt</th></tr></thead>
      <tbody>
      <?php foreach ($recentPay as $p): ?>
        <tr>
          <td><?= e($p['invoice_number']) ?></td>
          <td><?= e($p['customer_name']) ?></td>
          <td><?= formatDate($p['payment_date']) ?></td>
          <td><?= ucwords(str_replace('_',' ',$p['payment_mode'])) ?></td>
          <td class="fw-600">AED<?= number_format((float)$p['amount'],2) ?></td>
          <td><a href="/payments/<?= $p['id'] ?>/receipt" target="_blank" class="btn btn-xs btn-secondary">Receipt</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
