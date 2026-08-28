<?php requireLogin(); $isEdit = !empty($customer); $pageTitle = $isEdit ? 'Edit Customer' : 'Add Customer'; ?>
<div class="page-header">
  <div><div class="page-title"><?= $isEdit?'Edit Customer':'Add Customer' ?></div></div>
  <div class="page-actions"><a href="/customers" class="btn btn-secondary">Cancel</a></div>
</div>
<?php if (!empty($errors)): ?><div class="errors-list"><ul><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" action="<?= $isEdit?'/customers/'.$customer['id'].'/edit':'/customers/create' ?>">
  <?= csrfField() ?>
  <div class="grid-2 mb-4">
    <div class="card">
      <div class="card-header"><span class="card-title">Company Information</span></div>
      <div class="card-body">
        <div class="form-group"><label>Company Name <span class="required">*</span></label><input type="text" name="company_name" value="<?= e($customer['company_name']??'') ?>" required autofocus></div>
        <div class="form-group"><label>Contact Person</label><input type="text" name="contact_person" value="<?= e($customer['contact_person']??'') ?>"></div>
        <div class="form-group"><label>Email Address</label><input type="email" name="email" value="<?= e($customer['email']??'') ?>"></div>
        <div class="form-group"><label>CC Emails <span class="form-hint" style="display:inline">(comma-separated)</span></label><input type="text" name="cc_emails" value="<?= e($customer['cc_emails']??'') ?>" placeholder="cc1@example.com, cc2@example.com"></div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= e($customer['phone']??'') ?>"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><span class="card-title">Tax & Registration</span></div>
      <div class="card-body">
        <div class="form-group"><label>TRN Number</label><input type="text" name="trn_number" value="<?= e($customer['trn_number']??'') ?>" placeholder="100XXXXXXXXX0003"></div>
        <div class="form-group"><label>VAT Registration Number</label><input type="text" name="vat_registration_number" value="<?= e($customer['vat_registration_number']??'') ?>"></div>
        <?php if (isAdmin()): ?>
        <div class="form-group">
          <label>Assigned Finance Consultant</label>
          <select name="assigned_to">
            <option value="">— None —</option>
            <?php foreach ($consultants as $con): ?>
              <option value="<?= $con['id'] ?>" <?= ($customer['assigned_to']??'')==$con['id']?'selected':'' ?>><?= e($con['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="card mb-4">
    <div class="card-header"><span class="card-title">Address</span></div>
    <div class="card-body">
      <div class="form-row">
        <div class="form-group"><label>Address Line 1</label><input type="text" name="address_line1" value="<?= e($customer['address_line1']??'') ?>"></div>
        <div class="form-group"><label>Address Line 2</label><input type="text" name="address_line2" value="<?= e($customer['address_line2']??'') ?>"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>City</label><input type="text" name="city" value="<?= e($customer['city']??'') ?>"></div>
        <div class="form-group"><label>State/Emirate</label><input type="text" name="state" value="<?= e($customer['state']??'') ?>"></div>
        <div class="form-group"><label>Country</label><input type="text" name="country" value="<?= e($customer['country']??'UAE') ?>"></div>
        <div class="form-group"><label>Postal Code</label><input type="text" name="postal_code" value="<?= e($customer['postal_code']??'') ?>"></div>
      </div>
      <div class="form-group"><label>Notes</label><textarea name="notes" rows="2"><?= e($customer['notes']??'') ?></textarea></div>
    </div>
  </div>
  <div style="display:flex;gap:10px;justify-content:flex-end">
    <a href="/customers" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><?= $isEdit?'Update Customer':'Save Customer' ?></button>
  </div>
</form>
