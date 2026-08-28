<?php requireRole('admin'); $pageTitle = 'System Settings'; ?>
<div class="page-header">
  <div><div class="page-title">System Settings</div><div class="page-subtitle">Configure company details and invoice defaults</div></div>
</div>

<form method="POST" action="/admin/settings">
  <?= csrfField() ?>

  <!-- Company -->
  <div class="card mb-4">
    <div class="card-header"><span class="card-title">Company Information</span></div>
    <div class="card-body">
      <!-- Logo Upload -->
      <div class="form-group">
        <label>Company Logo</label>
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
          <?php $logo = setting('company_logo',''); ?>
          <?php if ($logo): ?>
            <img id="logo-preview" src="<?= e($logo) ?>" style="height:70px;width:auto;border:1px solid #e5e7eb;border-radius:6px;padding:4px">
          <?php else: ?>
            <img id="logo-preview" src="" style="display:none;height:70px;width:auto;border:1px solid #e5e7eb;border-radius:6px;padding:4px">
          <?php endif; ?>
          <div>
            <label class="btn btn-secondary" style="cursor:pointer;margin:0">
              <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
              Upload Logo
              <input type="file" id="logo-upload" accept="image/*" style="display:none">
            </label>
            <div class="form-hint">PNG, JPG, SVG — max 5MB</div>
          </div>
        </div>
      </div>
      <hr class="divider">
      <div class="form-row">
        <?php foreach ($settings['company'] ?? [] as $key => $s): if ($key==='company_logo') continue; ?>
        <div class="form-group">
          <label><?= e($s['label']) ?></label>
          <?php if ($key === 'company_address'): ?>
            <textarea name="<?= e($key) ?>" rows="3"><?= e($s['setting_value']??'') ?></textarea>
          <?php else: ?>
            <input type="text" name="<?= e($key) ?>" value="<?= e($s['setting_value']??'') ?>">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Bank Details -->
  <div class="card mb-4">
    <div class="card-header"><span class="card-title">Bank Details</span></div>
    <div class="card-body">
      <div class="form-group">
        <label>Bank Details Text (displayed on every invoice)</label>
        <textarea name="bank_details" rows="6"><?= e(setting('bank_details','')) ?></textarea>
        <div class="form-hint">This appears in the Bank Details section of the invoice PDF.</div>
      </div>
    </div>
  </div>

  <!-- Invoice Defaults -->
  <div class="card mb-4">
    <div class="card-header"><span class="card-title">Invoice Defaults</span></div>
    <div class="card-body">
      <div class="form-row">
        <?php foreach ($settings['invoice'] ?? [] as $key => $s): ?>
        <div class="form-group">
          <label><?= e($s['label']) ?></label>
          <?php if (in_array($key,['invoice_notes','invoice_terms'])): ?>
            <textarea name="<?= e($key) ?>" rows="3"><?= e($s['setting_value']??'') ?></textarea>
          <?php else: ?>
            <input type="<?= $s['setting_type']==='number'?'number':'text' ?>" name="<?= e($key) ?>" value="<?= e($s['setting_value']??'') ?>">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Design -->
  <div class="card mb-4">
    <div class="card-header"><span class="card-title">Invoice Design</span></div>
    <div class="card-body">
      <div class="form-row">
        <?php foreach ($settings['design'] ?? [] as $key => $s): ?>
        <div class="form-group">
          <label><?= e($s['label']) ?></label>
          <?php if ($key === 'invoice_font'): ?>
            <select name="<?= e($key) ?>">
              <?php foreach (['Inter','Arial','Georgia','Times New Roman','Courier New','Verdana','Trebuchet MS','Tahoma'] as $f): ?>
                <option value="<?= $f ?>" <?= setting($key)===$f?'selected':'' ?>><?= $f ?></option>
              <?php endforeach; ?>
            </select>
          <?php elseif ($s['setting_type']==='color'): ?>
            <div style="display:flex;align-items:center;gap:10px">
              <input type="color" name="<?= e($key) ?>" value="<?= e($s['setting_value']??'#1a56db') ?>" style="width:50px;height:38px;padding:2px">
              <input type="text" value="<?= e($s['setting_value']??'#1a56db') ?>" style="width:120px" oninput="document.querySelector('[name=<?= $key ?>][type=color]').value=this.value">
            </div>
          <?php else: ?>
            <input type="text" name="<?= e($key) ?>" value="<?= e($s['setting_value']??'') ?>">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div style="display:flex;justify-content:flex-end">
    <button type="submit" class="btn btn-primary" style="padding:11px 28px">Save All Settings</button>
  </div>
</form>
