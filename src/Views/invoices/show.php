<?php requireLogin(); $pageTitle = 'Invoice ' . $invoice['invoice_number']; ?>

<div class="page-header">
  <div>
    <div class="page-title"><?= e($invoice['invoice_number']) ?></div>
    <div class="page-subtitle">
      <span class="badge badge-<?= $invoice['status'] ?>"><?= ucfirst($invoice['status']) ?></span>
      &nbsp;<?= e($invoice['customer_name']) ?> &middot; <?= formatDate($invoice['invoice_date']) ?>
    </div>
  </div>
  <div class="page-actions">
    <a href="/invoices" class="btn btn-secondary">← Back</a>
    <a href="/invoices/<?= $invoice['id'] ?>/pdf" target="_blank" class="btn btn-secondary">
      <svg viewBox="0 0 24 24"><path d="M20 2H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8.5 7.5c0 .83-.67 1.5-1.5 1.5H9v2H7.5V7H10c.83 0 1.5.67 1.5 1.5v1zm5 2c0 .83-.67 1.5-1.5 1.5h-2.5V7H15c.83 0 1.5.67 1.5 1.5v3zm4-3H19v1h1.5V11H19v2h-1.5V7h3v1.5z"/></svg>
      Download PDF
    </a>
    <a href="/invoices/<?= $invoice['id'] ?>/print" target="_blank" class="btn btn-secondary">Print</a>
    <?php if (!hasRole('finance_manager')): ?>
    <?php if (in_array($invoice['status'],['draft','sent']) || isAdmin()): ?>
    <a href="/invoices/<?= $invoice['id'] ?>/edit" class="btn btn-secondary">Edit</a>
    <?php endif; ?>
    <button id="send-invoice-btn" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
      Send Invoice
    </button>
    <?php if (!in_array($invoice['status'],['paid'])): ?>
    <button id="record-payment-btn" class="btn btn-success">
      <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
      Record Payment
    </button>
    <?php endif; ?>
    <form method="POST" action="/invoices/<?= $invoice['id'] ?>/duplicate" style="display:inline">
      <?= csrfField() ?>
      <button type="submit" class="btn btn-secondary" title="Duplicate as draft">↷ Duplicate</button>
    </form>
    <?php if (isAdmin()): ?>
    <form method="POST" action="/invoices/<?= $invoice['id'] ?>/delete" style="display:inline">
      <?= csrfField() ?>
      <button type="submit" class="btn btn-danger" data-confirm="Delete this invoice? This cannot be undone.">Delete</button>
    </form>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2 mb-4">
  <!-- Invoice preview info -->
  <div class="card">
    <div class="card-header"><span class="card-title">Invoice Information</span></div>
    <div class="card-body">
      <table style="width:100%;font-size:13.5px;border-collapse:collapse">
        <tr><td style="color:#6b7280;padding:6px 0;width:40%">Invoice #</td><td class="fw-600"><?= e($invoice['invoice_number']) ?></td></tr>
        <tr><td style="color:#6b7280;padding:6px 0">Date</td><td><?= formatDate($invoice['invoice_date']) ?></td></tr>
        <tr><td style="color:#6b7280;padding:6px 0">Due Date</td><td><?= $invoice['due_date'] ? formatDate($invoice['due_date']) : '—' ?></td></tr>
        <tr><td style="color:#6b7280;padding:6px 0">Salesperson</td><td><?= e($invoice['salesperson_name']??'—') ?></td></tr>
        <tr><td style="color:#6b7280;padding:6px 0">PO Number</td><td><?= e($invoice['po_number']??'—') ?></td></tr>
        <tr><td style="color:#6b7280;padding:6px 0">Currency</td><td><?= e($invoice['currency']) ?></td></tr>
        <tr><td style="color:#6b7280;padding:6px 0">Template</td><td><?= $invoice['template_id']==1?'Classic Tax Invoice':($invoice['template_id']==2?'Modern':'Minimal') ?></td></tr>
        <?php if ($invoice['recurring_active']): ?>
        <tr><td style="color:#6b7280;padding:6px 0">Recurring</td><td style="color:#16a34a;font-weight:600">↻ <?= ucfirst($invoice['recurring_type']) ?><?= $invoice['recurring_next_date']?' (next: '.formatDate($invoice['recurring_next_date']).')':'' ?></td></tr>
        <?php endif; ?>
        <?php if ($invoice['sent_at']): ?>
        <tr><td style="color:#6b7280;padding:6px 0">Sent</td><td><?= date('j M Y H:i', strtotime($invoice['sent_at'])) ?></td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <!-- Customer -->
  <div class="card">
    <div class="card-header"><span class="card-title">Bill To</span></div>
    <div class="card-body">
      <div style="font-size:14px;line-height:1.8">
        <div class="fw-600" style="font-size:15px"><?= e($customer['company_name']??'') ?></div>
        <?php if (!empty($customer['trn_number'])): ?><div style="color:#6b7280">TRN # <?= e($customer['trn_number']) ?></div><?php endif; ?>
        <?php if (!empty($customer['contact_person'])): ?><div><?= e($customer['contact_person']) ?></div><?php endif; ?>
        <?php if (!empty($customer['address_line1'])): ?><div><?= e($customer['address_line1']) ?></div><?php endif; ?>
        <?php if (!empty($customer['address_line2'])): ?><div><?= e($customer['address_line2']) ?></div><?php endif; ?>
        <?php if (!empty($customer['city'])): ?><div><?= e($customer['city']) ?><?= !empty($customer['country'])?', '.e($customer['country']):'' ?></div><?php endif; ?>
        <?php if (!empty($customer['email'])): ?><div style="color:#6b7280"><?= e($customer['email']) ?></div><?php endif; ?>
        <?php if (!empty($customer['phone'])): ?><div style="color:#6b7280"><?= e($customer['phone']) ?></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Line Items -->
<div class="card mb-4">
  <div class="card-header"><span class="card-title">Line Items</span></div>
  <div class="table-wrap">
    <table class="data-table" style="min-width:800px">
      <thead>
        <tr>
          <th style="width:55px">Qty</th>
          <th style="width:140px">Item</th>
          <th>Description</th>
          <th class="text-right">Unit Price</th>
          <th class="text-right">VAT</th>
          <th class="text-center">TAX %</th>
          <th class="text-right">Total</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td class="text-center"><?= $item['quantity']+0 ?></td>
          <td class="fw-600" style="font-size:12.5px"><?= e($item['sku']??'') ?></td>
          <td style="white-space:pre-line"><?= e($item['description']) ?></td>
          <td class="text-right"><?= e($invoice['currency']) ?><?= number_format((float)$item['unit_price'],2) ?></td>
          <td class="text-right"><?= e($invoice['currency']) ?><?= number_format((float)$item['tax_amount'],2) ?></td>
          <td class="text-center"><?= number_format((float)$item['tax_rate'],0) ?>%</td>
          <td class="text-right fw-600"><?= e($invoice['currency']) ?><?= number_format((float)$item['line_total'],2) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Totals -->
  <div style="padding:16px 20px;display:flex;justify-content:flex-end">
    <div class="invoice-totals" style="width:300px">
      <div class="total-row"><span>Subtotal</span><span><?= e($invoice['currency']) ?><?= number_format((float)$invoice['subtotal'],2) ?></span></div>
      <div class="total-row"><span>VAT</span><span><?= e($invoice['currency']) ?><?= number_format((float)$invoice['tax_total'],2) ?></span></div>
      <?php if ((float)($invoice['discount_amount']??0) > 0): ?>
      <div class="total-row"><span>Discount</span><span style="color:#dc2626">-<?= e($invoice['currency']) ?><?= number_format((float)$invoice['discount_amount'],2) ?></span></div>
      <?php endif; ?>
      <div class="total-row grand"><span>Total</span><span><?= e($invoice['currency']) ?><?= number_format((float)$invoice['total'],2) ?></span></div>
      <?php if ((float)($invoice['amount_paid']??0) > 0): ?>
      <div class="total-row" style="color:#16a34a"><span>Amount Paid</span><span><?= e($invoice['currency']) ?><?= number_format((float)$invoice['amount_paid'],2) ?></span></div>
      <?php endif; ?>
      <div class="total-row balance"><span>Balance Due</span><span><?= e($invoice['currency']) ?><?= number_format((float)$invoice['amount_due'],2) ?></span></div>
    </div>
  </div>
</div>

<!-- Notes -->
<?php if (!empty($invoice['notes']) || !empty($invoice['bank_details'])): ?>
<div class="grid-2 mb-4">
  <?php if (!empty($invoice['notes'])): ?>
  <div class="card">
    <div class="card-header"><span class="card-title">Notes</span></div>
    <div class="card-body" style="font-size:13.5px;line-height:1.7;white-space:pre-line"><?= e($invoice['notes']) ?></div>
  </div>
  <?php endif; ?>
  <?php if (!empty($invoice['bank_details'])): ?>
  <div class="card">
    <div class="card-header"><span class="card-title">Bank Details</span></div>
    <div class="card-body" style="font-size:13px;line-height:1.8;white-space:pre-line"><?= e($invoice['bank_details']) ?></div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- Payments -->
<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">Payment History</span>
  </div>
  <?php if (empty($payments)): ?>
    <div class="card-body" style="color:#9ca3af;text-align:center;padding:30px">No payments recorded yet.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Mode</th><th>Reference</th><th>Notes</th><th class="text-right">Amount</th><th>Receipt</th><?php if (isAdmin()): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td><?= formatDate($p['payment_date']) ?></td>
          <td><?= ucwords(str_replace('_',' ',$p['payment_mode'])) ?></td>
          <td><?= e($p['reference_number']??'—') ?></td>
          <td><?= e($p['notes']??'') ?></td>
          <td class="text-right fw-600"><?= e($invoice['currency']) ?><?= number_format((float)$p['amount'],2) ?></td>
          <td>
            <a href="/payments/<?= $p['id'] ?>/receipt" target="_blank" class="btn btn-xs btn-secondary">View</a>
            <a href="/payments/<?= $p['id'] ?>/receipt-pdf" class="btn btn-xs btn-secondary">PDF</a>
          </td>
          <?php if (isAdmin()): ?>
          <td>
            <form method="POST" action="/payments/<?= $p['id'] ?>/delete" style="display:inline">
              <?= csrfField() ?>
              <button type="submit" class="btn btn-xs btn-danger" data-confirm="Delete this payment record?">Delete</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- Record Payment Modal -->
<div class="modal-overlay" id="payment-modal">
  <div class="modal" style="max-width:460px">
    <div class="modal-header">
      <span class="modal-title">Record Payment</span>
      <button class="modal-close" onclick="closeModal('payment-modal')">&times;</button>
    </div>
    <form id="payment-form" data-invoice-id="<?= $invoice['id'] ?>">
      <?= csrfField() ?>
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label>Amount <span class="required">*</span></label>
            <input type="number" name="amount" value="<?= number_format((float)$invoice['amount_due'],2,'.','') ?>" min="0.01" step="0.01" required>
          </div>
          <div class="form-group">
            <label>Payment Date <span class="required">*</span></label>
            <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label>Payment Mode <span class="required">*</span></label>
          <select name="payment_mode" required>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="cash">Cash</option>
            <option value="cheque">Cheque</option>
            <option value="credit_card">Credit Card</option>
            <option value="online">Online / Portal</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label>Reference Number</label>
          <input type="text" name="reference_number" placeholder="Transaction / Cheque number">
        </div>
        <div class="form-group">
          <label>Notes</label>
          <textarea name="notes" rows="2" placeholder="Optional payment notes"></textarea>
        </div>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:normal;margin-bottom:0">
          <input type="checkbox" name="send_receipt" value="1" checked>
          Send payment receipt to customer by email
        </label>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('payment-modal')">Cancel</button>
        <button type="submit" class="btn btn-success">Record Payment</button>
      </div>
    </form>
  </div>
</div>

<!-- Send Invoice Modal -->
<div class="modal-overlay" id="send-modal">
  <div class="modal" style="max-width:460px">
    <div class="modal-header">
      <span class="modal-title">Send Invoice</span>
      <button class="modal-close" onclick="closeModal('send-modal')">&times;</button>
    </div>
    <form id="send-form" data-invoice-id="<?= $invoice['id'] ?>">
      <?= csrfField() ?>
      <div class="modal-body">
        <div class="form-group">
          <label>To (Customer Email)</label>
          <input type="email" value="<?= e($customer['email']??'') ?>" disabled style="background:#f9fafb">
        </div>
        <div class="form-group">
          <label>CC Emails</label>
          <input type="text" name="extra_cc" value="<?= e($customer['cc_emails']??'') ?>" placeholder="email1@example.com, email2@example.com">
          <div class="form-hint">Comma-separated. Customer's saved CC emails are pre-filled.</div>
        </div>
        <div style="background:#eff6ff;padding:10px 12px;border-radius:6px;font-size:13px;color:#1d4ed8">
          📎 Invoice PDF will be attached automatically.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('send-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Send Invoice</button>
      </div>
    </form>
  </div>
</div>
