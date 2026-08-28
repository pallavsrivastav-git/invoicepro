<?php requireLogin(); $pageTitle = e($customer['company_name']); ?>
<div class="page-header">
  <div><div class="page-title"><?= e($customer['company_name']) ?></div><div class="page-subtitle">Customer Detail</div></div>
  <div class="page-actions">
    <a href="/customers" class="btn btn-secondary">← Back</a>
    <a href="/customers/<?= $customer['id'] ?>/edit" class="btn btn-secondary">Edit</a>
    <?php if (!hasRole('finance_manager')): ?>
    <a href="/invoices/create?customer_id=<?= $customer['id'] ?>" class="btn btn-primary">New Invoice</a>
    <?php endif; ?>
  </div>
</div>
<div class="grid-2 mb-4">
  <div class="card">
    <div class="card-header"><span class="card-title">Company Details</span></div>
    <div class="card-body">
      <table style="width:100%;font-size:13.5px;border-collapse:collapse">
        <?php $rows = [['Company','company_name'],['Contact','contact_person'],['Email','email'],['Phone','phone'],['TRN','trn_number'],['VAT Reg.','vat_registration_number'],['City','city'],['Country','country'],['Assigned To','assigned_to_name']]; ?>
        <?php foreach ($rows as [$l,$k]): if (empty($customer[$k])) continue; ?>
        <tr><td style="color:#6b7280;padding:7px 0;width:38%"><?= $l ?></td><td class="fw-600"><?= e($customer[$k]) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!empty($customer['cc_emails'])): ?>
        <tr><td style="color:#6b7280;padding:7px 0">CC Emails</td><td style="font-size:12.5px"><?= e($customer['cc_emails']) ?></td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title">Address</span></div>
    <div class="card-body" style="font-size:13.5px;line-height:1.8">
      <?= e($customer['address_line1']??'') ?><?= !empty($customer['address_line2'])?'<br>'.e($customer['address_line2']):'' ?>
      <?= !empty($customer['city'])?'<br>'.e($customer['city']):''; ?>
      <?= !empty($customer['country'])?', '.e($customer['country']):''; ?>
      <?= !empty($customer['postal_code'])?'<br>'.e($customer['postal_code']):''; ?>
      <?php if (!empty($customer['notes'])): ?><hr class="divider"><div style="color:#6b7280"><?= nl2br(e($customer['notes'])) ?></div><?php endif; ?>
    </div>
  </div>
</div>
<div class="card">
  <div class="card-header"><span class="card-title">Invoices</span></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>#</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (empty($invoices)): ?>
        <tr><td colspan="7" class="text-center text-muted" style="padding:24px">No invoices for this customer yet.</td></tr>
      <?php else: foreach ($invoices as $inv): ?>
        <tr>
          <td><a href="/invoices/<?= $inv['id'] ?>" class="fw-600"><?= e($inv['invoice_number']) ?></a></td>
          <td><?= formatDate($inv['invoice_date']) ?></td>
          <td><?= e($inv['currency']) ?><?= number_format((float)$inv['total'],2) ?></td>
          <td style="color:#16a34a"><?= e($inv['currency']) ?><?= number_format((float)$inv['amount_paid'],2) ?></td>
          <td style="color:#dc2626"><?= e($inv['currency']) ?><?= number_format((float)$inv['amount_due'],2) ?></td>
          <td><span class="badge badge-<?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span></td>
          <td><a href="/invoices/<?= $inv['id'] ?>" class="btn btn-xs btn-secondary">View</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
