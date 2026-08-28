<?php
requireLogin();
$isEdit = !empty($invoice);
$pageTitle = $isEdit ? 'Edit Invoice ' . $invoice['invoice_number'] : 'New Invoice';
$d = $isEdit ? $invoice : $defaults;
$currency = $d['currency'] ?? setting('default_currency','AED');
?>

<script>
window.TAXES = <?= json_encode($taxes) ?>;
window.EXISTING_ITEMS = <?= json_encode($items ?? []) ?>;
</script>

<div class="page-header">
  <div>
    <div class="page-title"><?= $isEdit ? 'Edit Invoice' : 'New Invoice' ?></div>
    <div class="page-subtitle"><?= $isEdit ? e($invoice['invoice_number']) : 'Create a new tax invoice' ?></div>
  </div>
  <div class="page-actions">
    <a href="/invoices" class="btn btn-secondary">Cancel</a>
  </div>
</div>

<?php if (!empty($errors)): ?>
<div class="errors-list">
  <ul><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="POST" action="<?= $isEdit ? '/invoices/'.$invoice['id'].'/edit' : '/invoices/create' ?>">
<?= csrfField() ?>

<!-- Header Row -->
<div class="grid-2 mb-4">
  <!-- Left: Invoice meta -->
  <div class="card">
    <div class="card-header"><span class="card-title">Invoice Details</span></div>
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label>Invoice Number <span class="required">*</span></label>
          <input type="text" name="invoice_number" value="<?= e($d['invoice_number']??'') ?>" required>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status">
            <?php foreach (['draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial Paid','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $s=>$l): ?>
              <option value="<?= $s ?>" <?= ($d['status']??'draft')===$s?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Invoice Date <span class="required">*</span></label>
          <input type="date" name="invoice_date" value="<?= e($d['invoice_date']??date('Y-m-d')) ?>" required>
        </div>
        <div class="form-group">
          <label>Due Date</label>
          <input type="date" name="due_date" value="<?= e($d['due_date']??'') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Salesperson</label>
          <input type="text" name="salesperson_name" value="<?= e($d['salesperson_name']??currentUser()['name']) ?>">
        </div>
        <div class="form-group">
          <label>Customer PO No.</label>
          <input type="text" name="po_number" value="<?= e($d['po_number']??'') ?>" placeholder="LPO-xxxx">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Currency</label>
          <select name="currency">
            <?php foreach (['AED','USD','EUR','GBP','SAR','QAR','KWD','BHD','OMR'] as $c): ?>
              <option value="<?= $c ?>" <?= ($d['currency']??'AED')===$c?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Template</label>
          <select name="template_id">
            <option value="1" <?= ($d['template_id']??1)==1?'selected':'' ?>>Classic Tax Invoice</option>
            <option value="2" <?= ($d['template_id']??1)==2?'selected':'' ?>>Modern</option>
            <option value="3" <?= ($d['template_id']??1)==3?'selected':'' ?>>Minimal</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <!-- Right: Customer -->
  <div class="card">
    <div class="card-header"><span class="card-title">Bill To</span></div>
    <div class="card-body">
      <div class="form-group">
        <label>Customer <span class="required">*</span></label>
        <select name="customer_id" id="customer_id" required>
          <option value="">— Select Customer —</option>
          <?php foreach ($customers as $c): ?>
            <option value="<?= $c['id'] ?>"
              data-email="<?= e($c['email']??'') ?>"
              data-trn="<?= e($c['trn_number']??'') ?>"
              <?= ($d['customer_id']??'')==$c['id']?'selected':'' ?>>
              <?= e($c['company_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div id="customer_trn_display" class="form-hint" style="color:var(--primary);font-weight:600"></div>
      </div>
      <div class="form-group">
        <label>Internal Comments</label>
        <textarea name="internal_comments" rows="3" placeholder="Internal notes (not shown on invoice)"><?= e($d['internal_comments']??'') ?></textarea>
      </div>
    </div>
  </div>
</div>

<!-- Line Items -->
<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">Line Items</span>
    <button type="button" id="add-item-btn" class="btn btn-sm btn-secondary">
      <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
      Add Item
    </button>
  </div>
  <div class="card-body" style="padding:0;overflow-x:auto">
    <table class="items-table" style="min-width:900px">
      <thead>
        <tr>
          <th style="width:60px">Qty</th>
          <th style="width:140px">Item / SKU</th>
          <th>Description</th>
          <th style="width:120px">Unit Price</th>
          <th style="width:150px">Tax</th>
          <th style="width:100px">VAT Amt</th>
          <th style="width:120px">Line Total</th>
          <th style="width:40px"></th>
        </tr>
      </thead>
      <tbody id="invoice-items-body"></tbody>
    </table>
  </div>

  <!-- Totals -->
  <div style="padding:16px 20px;border-top:1px solid #f3f4f6">
    <div style="display:flex;gap:20px;flex-wrap:wrap;justify-content:flex-end">
      <div class="form-group" style="max-width:200px;margin:0">
        <label>Discount Amount</label>
        <input type="number" name="discount_amount" id="discount_amount" value="<?= e($d['discount_amount']??'0') ?>" min="0" step="0.01" placeholder="0.00">
      </div>
    </div>
    <div class="invoice-totals">
      <div class="total-row">
        <span>Subtotal</span>
        <span><?= e($currency) ?> <span id="subtotal-display"><?= number_format((float)($d['subtotal']??0),2) ?></span></span>
      </div>
      <div class="total-row">
        <span>VAT / Tax</span>
        <span><?= e($currency) ?> <span id="tax-total-display"><?= number_format((float)($d['tax_total']??0),2) ?></span></span>
      </div>
      <div class="total-row grand">
        <span>Total</span>
        <span><?= e($currency) ?> <span id="total-display"><?= number_format((float)($d['total']??0),2) ?></span></span>
      </div>
      <div class="total-row balance">
        <span>Balance Due</span>
        <span><?= e($currency) ?> <span id="balance-due-display"><?= number_format((float)($d['amount_due']??0),2) ?></span></span>
      </div>
      <?php if ($isEdit && (float)($invoice['amount_paid']??0) > 0): ?>
      <div class="total-row" style="color:#16a34a">
        <span>Amount Paid</span>
        <span id="amount_paid_display"><?= number_format((float)$invoice['amount_paid'],2) ?></span>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Notes, Terms, Bank Details -->
<div class="grid-2 mb-4">
  <div class="card">
    <div class="card-header"><span class="card-title">Notes & Terms</span></div>
    <div class="card-body">
      <div class="form-group">
        <label>Notes (shown on invoice)</label>
        <textarea name="notes" rows="3" placeholder="e.g. Invoice for the month of September 2026"><?= e($d['notes']??setting('invoice_notes','')) ?></textarea>
      </div>
      <div class="form-group">
        <label>Terms & Conditions</label>
        <textarea name="terms" rows="3"><?= e($d['terms']??setting('invoice_terms','')) ?></textarea>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title">Bank Details</span></div>
    <div class="card-body">
      <div class="form-group">
        <label>Bank Details (shown on invoice)</label>
        <textarea name="bank_details" rows="6"><?= e($d['bank_details']??setting('bank_details','')) ?></textarea>
      </div>
    </div>
  </div>
</div>

<!-- Recurring -->
<?php if (!hasRole('finance_manager')): ?>
<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">Recurring Invoice</span>
    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin:0;font-weight:normal">
      <input type="checkbox" id="recurring_active" name="recurring_active" value="1" <?= !empty($d['recurring_active'])?'checked':'' ?>>
      Enable Recurring
    </label>
  </div>
  <div id="recurring-fields" style="display:none">
    <div class="card-body">
      <div class="form-row">
        <div class="form-group">
          <label>Repeat Every</label>
          <select name="recurring_type">
            <option value="monthly" <?= ($d['recurring_type']??'')==='monthly'?'selected':'' ?>>Monthly</option>
            <option value="quarterly" <?= ($d['recurring_type']??'')==='quarterly'?'selected':'' ?>>Quarterly</option>
            <option value="yearly" <?= ($d['recurring_type']??'')==='yearly'?'selected':'' ?>>Yearly</option>
          </select>
        </div>
        <div class="form-group">
          <label>Recurring End Date</label>
          <input type="date" name="recurring_end_date" value="<?= e($d['recurring_end_date']??'') ?>">
          <div class="form-hint">Leave blank for indefinite recurring</div>
        </div>
      </div>
      <div class="form-hint" style="background:#eff6ff;padding:10px 12px;border-radius:6px;color:#1d4ed8">
        ℹ️ System will auto-create a new invoice and email it to the customer on the scheduled date.
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Save buttons -->
<div style="display:flex;gap:12px;justify-content:flex-end">
  <a href="/invoices" class="btn btn-secondary">Cancel</a>
  <button type="submit" name="status" value="draft" class="btn btn-secondary">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/></svg>
    Save as Draft
  </button>
  <button type="submit" class="btn btn-primary">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
    <?= $isEdit ? 'Update Invoice' : 'Create Invoice' ?>
  </button>
</div>

</form>
