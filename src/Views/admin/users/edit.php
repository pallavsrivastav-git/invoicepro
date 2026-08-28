<?php requireRole('admin'); $pageTitle = 'Edit User: ' . e($user['name']); ?>
<div class="page-header">
  <div><div class="page-title">Edit User</div><div class="page-subtitle"><?= e($user['email']) ?></div></div>
  <div class="page-actions"><a href="/admin/users" class="btn btn-secondary">← Back</a></div>
</div>
<form method="POST" action="/admin/users/<?= $user['id'] ?>/edit">
  <?= csrfField() ?>
  <div class="grid-2 mb-4">
    <div class="card">
      <div class="card-header"><span class="card-title">User Information</span></div>
      <div class="card-body">
        <div class="form-group"><label>Full Name <span class="required">*</span></label><input type="text" name="name" value="<?= e($user['name']) ?>" required></div>
        <div class="form-group"><label>Email Address <span class="required">*</span></label><input type="email" name="email" value="<?= e($user['email']) ?>" required></div>
        <div class="form-group"><label>Role <span class="required">*</span></label>
          <select name="role_id" required>
            <?php foreach ($roles as $r): ?>
              <option value="<?= $r['id'] ?>" <?= $user['role_id']==$r['id']?'selected':'' ?>><?= ucwords(str_replace('_',' ',$r['name'])) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= e($user['phone']??'') ?>"></div>
        <div class="form-group"><label>Company Name</label><input type="text" name="company_name" value="<?= e($user['company_name']??'') ?>"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><span class="card-title">Location & Status</span></div>
      <div class="card-body">
        <div class="form-group"><label>City</label><input type="text" name="city" value="<?= e($user['city']??'') ?>"></div>
        <div class="form-group"><label>Country</label><input type="text" name="country" value="<?= e($user['country']??'UAE') ?>"></div>
        <div class="form-group">
          <label>Account Status</label>
          <div style="display:flex;gap:16px;margin-top:8px">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:normal">
              <input type="radio" name="is_active" value="1" <?= $user['is_active']?'checked':'' ?>> Active
            </label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:normal">
              <input type="radio" name="is_active" value="0" <?= !$user['is_active']?'checked':'' ?>> Inactive
            </label>
          </div>
        </div>
        <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:14px;font-size:13px">
          <div style="color:#6b7280;margin-bottom:6px">Account Info</div>
          <div>Last Login: <strong><?= $user['last_login_at'] ? date('j M Y H:i', strtotime($user['last_login_at'])) : 'Never' ?></strong></div>
          <div>Verified: <strong><?= $user['email_verified_at'] ? 'Yes' : 'Pending' ?></strong></div>
        </div>
      </div>
    </div>
  </div>
  <div style="display:flex;gap:10px;justify-content:flex-end">
    <a href="/admin/users" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Save Changes</button>
  </div>
</form>
