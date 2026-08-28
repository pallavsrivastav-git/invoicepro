<?php requireLogin(); $pageTitle = 'Tax Management'; ?>
<div class="page-header">
  <div><div class="page-title">Tax Management</div><div class="page-subtitle">Configure tax rates for invoices</div></div>
  <?php if (isAdmin()): ?>
  <div class="page-actions">
    <button class="btn btn-primary" onclick="openModal('add-tax-modal')">
      <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
      Add Tax Rate
    </button>
  </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Tax Name</th><th>Rate (%)</th><th>Description</th><th>Default</th><th>Status</th><?php if(isAdmin()): ?><th>Actions</th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($taxes as $tax): ?>
        <tr>
          <td class="fw-600"><?= e($tax['name']) ?></td>
          <td><?= number_format((float)$tax['rate'],3) ?>%</td>
          <td style="color:#6b7280"><?= e($tax['description']??'') ?></td>
          <td><?= $tax['is_default'] ? '<span class="badge badge-paid">Default</span>' : '' ?></td>
          <td><span class="badge <?= $tax['is_active'] ? 'badge-paid' : 'badge-cancelled' ?>"><?= $tax['is_active']?'Active':'Inactive' ?></span></td>
          <?php if (isAdmin()): ?>
          <td>
            <button class="btn btn-xs btn-secondary" onclick="openEditTax(<?= htmlspecialchars(json_encode($tax)) ?>)">Edit</button>
            <form method="POST" action="/taxes/<?= $tax['id'] ?>/delete" style="display:inline">
              <?= csrfField() ?><button type="submit" class="btn btn-xs btn-danger" data-confirm="Deactivate this tax rate?">Deactivate</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($taxes)): ?>
        <tr><td colspan="6" class="text-center text-muted" style="padding:24px">No tax rates configured.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Tax Modal -->
<div class="modal-overlay" id="add-tax-modal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header"><span class="modal-title">Add Tax Rate</span><button class="modal-close" onclick="closeModal('add-tax-modal')">&times;</button></div>
    <form method="POST" action="/taxes/create">
      <?= csrfField() ?>
      <div class="modal-body">
        <div class="form-group"><label>Tax Name <span class="required">*</span></label><input type="text" name="name" placeholder="e.g. VAT 5%" required></div>
        <div class="form-group"><label>Rate (%) <span class="required">*</span></label><input type="number" name="rate" step="0.001" min="0" max="100" placeholder="5.000" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="2" placeholder="Optional description"></textarea></div>
        <label style="display:flex;gap:8px;align-items:center;cursor:pointer;font-weight:normal"><input type="checkbox" name="is_default" value="1"> Set as default tax</label>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('add-tax-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Tax Rate</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Tax Modal -->
<div class="modal-overlay" id="edit-tax-modal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header"><span class="modal-title">Edit Tax Rate</span><button class="modal-close" onclick="closeModal('edit-tax-modal')">&times;</button></div>
    <form method="POST" id="edit-tax-form" action="">
      <?= csrfField() ?>
      <div class="modal-body">
        <div class="form-group"><label>Tax Name <span class="required">*</span></label><input type="text" name="name" id="edit-tax-name" required></div>
        <div class="form-group"><label>Rate (%) <span class="required">*</span></label><input type="number" name="rate" id="edit-tax-rate" step="0.001" min="0" max="100" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" id="edit-tax-desc" rows="2"></textarea></div>
        <div class="form-group" style="display:flex;gap:16px">
          <label style="display:flex;gap:8px;align-items:center;cursor:pointer;font-weight:normal"><input type="checkbox" name="is_default" id="edit-tax-default" value="1"> Default</label>
          <label style="display:flex;gap:8px;align-items:center;cursor:pointer;font-weight:normal"><input type="checkbox" name="is_active" id="edit-tax-active" value="1" checked> Active</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('edit-tax-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Tax Rate</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditTax(tax) {
  document.getElementById('edit-tax-form').action = '/taxes/' + tax.id + '/edit';
  document.getElementById('edit-tax-name').value  = tax.name;
  document.getElementById('edit-tax-rate').value  = tax.rate;
  document.getElementById('edit-tax-desc').value  = tax.description || '';
  document.getElementById('edit-tax-default').checked = tax.is_default == 1;
  document.getElementById('edit-tax-active').checked  = tax.is_active == 1;
  openModal('edit-tax-modal');
}
</script>
