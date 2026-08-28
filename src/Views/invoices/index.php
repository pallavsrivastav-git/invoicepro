<?php requireLogin(); $pageTitle = 'Invoices'; ?>

<div class="page-header">
  <div>
    <div class="page-title">Invoices</div>
    <div class="page-subtitle"><?= count($invoices) ?> invoice<?= count($invoices)!=1?'s':'' ?></div>
  </div>
  <div class="page-actions">
    <?php if (!hasRole('finance_manager')): ?>
    <a href="/invoices/create" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
      New Invoice
    </a>
    <?php endif; ?>
  </div>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1;min-width:180px">
        <label style="margin-bottom:4px">Search</label>
        <input type="text" name="search" value="<?= e($search??'') ?>" placeholder="Invoice # or customer…">
      </div>
      <div style="min-width:140px">
        <label style="margin-bottom:4px">Status</label>
        <select name="status">
          <option value="">All Statuses</option>
          <?php foreach (['draft','sent','paid','partial','overdue','cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= ($status??'')===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-secondary">Filter</button>
      <?php if (!empty($search)||!empty($status)): ?>
        <a href="/invoices" class="btn btn-secondary">Clear</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Invoice #</th>
          <th>Customer</th>
          <th>Date</th>
          <th>Due Date</th>
          <th class="text-right">Amount</th>
          <th class="text-right">Balance Due</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($invoices)): ?>
        <tr><td colspan="8">
          <div class="empty-state">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z"/></svg>
            <h3>No invoices found</h3>
            <p>Create your first invoice to get started.</p>
            <?php if (!hasRole('finance_manager')): ?>
            <a href="/invoices/create" class="btn btn-primary" style="margin-top:12px">Create Invoice</a>
            <?php endif; ?>
          </div>
        </td></tr>
      <?php else: ?>
        <?php foreach ($invoices as $inv): ?>
        <tr>
          <td>
            <a href="/invoices/<?= $inv['id'] ?>" class="fw-600" style="color:var(--primary)"><?= e($inv['invoice_number']) ?></a>
            <?php if ($inv['recurring_active']): ?>
              <span class="tag" style="background:#f0fdf4;color:#16a34a;margin-left:4px" title="Recurring">↻</span>
            <?php endif; ?>
          </td>
          <td><?= e($inv['customer_name']) ?></td>
          <td><?= formatDate($inv['invoice_date']) ?></td>
          <td><?= $inv['due_date'] ? formatDate($inv['due_date']) : '—' ?></td>
          <td class="text-right fw-600"><?= e($inv['currency']) ?><?= number_format((float)$inv['total'],2) ?></td>
          <td class="text-right <?= (float)$inv['amount_due']>0&&$inv['status']!=='paid'?'':'fw-600' ?>"
              style="color:<?= (float)$inv['amount_due']>0&&!in_array($inv['status'],['draft','cancelled'])?'#dc2626':'inherit' ?>">
            <?= e($inv['currency']) ?><?= number_format((float)$inv['amount_due'],2) ?>
          </td>
          <td><span class="badge badge-<?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span></td>
          <td>
            <div class="actions">
              <a href="/invoices/<?= $inv['id'] ?>" class="btn btn-xs btn-secondary">View</a>
              <?php if (!hasRole('finance_manager') && $inv['created_by_name'] && ($inv['status']==='draft'||isAdmin())): ?>
              <a href="/invoices/<?= $inv['id'] ?>/edit" class="btn btn-xs btn-secondary">Edit</a>
              <?php endif; ?>
              <a href="/invoices/<?= $inv['id'] ?>/pdf" target="_blank" class="btn btn-xs btn-secondary">PDF</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
