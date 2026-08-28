<?php requireRole('admin'); $pageTitle = 'Invoice Templates'; ?>
<div class="page-header">
  <div><div class="page-title">Invoice Templates</div><div class="page-subtitle">Customise layout, fonts and colors for each template</div></div>
</div>

<?php foreach ($templates as $tpl): ?>
<div class="card mb-4">
  <div class="card-header">
    <span class="card-title"><?= e($tpl['name']) ?> <?= $tpl['id']==setting('default_template',1)?'<span class="badge badge-paid" style="margin-left:8px">Default</span>':'' ?></span>
    <span style="font-size:13px;color:#6b7280"><?= e($tpl['description']??'') ?></span>
  </div>
  <div class="card-body">
    <form method="POST" action="/admin/templates/<?= $tpl['id'] ?>">
      <?= csrfField() ?>
      <div class="form-row">
        <div class="form-group"><label>Template Name</label><input type="text" name="name" value="<?= e($tpl['name']) ?>"></div>
        <div class="form-group"><label>Description</label><input type="text" name="description" value="<?= e($tpl['description']??'') ?>"></div>
      </div>
      <?php if ($tpl['id'] == 1): ?>
      <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:12px 14px;font-size:13px;color:#166534;margin-bottom:16px">
        ✅ <strong>Classic Tax Invoice</strong> — This is your exact Nee-Swarth FZE format: TAX Invoice heading, logo + TRN, Qty/Item/Description/Unit Price/VAT/TAX%/Total columns, Subtotal/VAT/Total/Balance Due summary, Notes, and Bank Details footer.
      </div>
      <?php endif; ?>
      <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px">
        <div class="form-group" style="flex:1;min-width:180px">
          <label>Primary Accent Color</label>
          <div style="display:flex;align-items:center;gap:10px">
            <input type="color" name="invoice_primary_color" value="<?= e(setting('invoice_primary_color','#1a56db')) ?>" style="width:48px;height:36px;padding:2px">
            <input type="text" value="<?= e(setting('invoice_primary_color','#1a56db')) ?>" style="width:110px" oninput="this.previousElementSibling.value=this.value">
          </div>
        </div>
        <div class="form-group" style="flex:1;min-width:180px">
          <label>Font Family</label>
          <select name="invoice_font">
            <?php foreach (['Inter','Arial','Georgia','Times New Roman','Courier New','Verdana','Tahoma'] as $f): ?>
              <option value="<?= $f ?>" <?= setting('invoice_font','Inter')===$f?'selected':'' ?>><?= $f ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Custom CSS Overrides (advanced)</label>
        <textarea name="css_overrides" rows="4" placeholder="/* Add custom CSS for this template */"><?= e($tpl['css_overrides']??'') ?></textarea>
        <div class="form-hint">These styles are injected into the PDF only for this template.</div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end">
        <button type="submit" class="btn btn-primary">Save Template</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>
