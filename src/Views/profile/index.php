<?php requireLogin(); $pageTitle = 'My Profile'; ?>
<div class="page-header">
  <div><div class="page-title">My Profile</div><div class="page-subtitle">Update your personal details</div></div>
</div>
<?php if (!empty($errors)): ?><div class="errors-list"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($f = $success): ?><div class="flash flash-success" style="margin-bottom:16px;display:flex"><?= e($f['message']) ?></div><?php endif; ?>

<form method="POST" action="/profile" enctype="multipart/form-data">
  <?= csrfField() ?>
  <div class="grid-2 mb-4">
    <div class="card">
      <div class="card-header"><span class="card-title">Personal Information</span></div>
      <div class="card-body">
        <!-- Avatar -->
        <div class="form-group" style="text-align:center">
          <?php if (!empty($user['avatar'])): ?>
            <img src="<?= e($user['avatar']) ?>" style="width:80px;height:80px;border-radius:50%;object-fit:cover;margin-bottom:10px;border:3px solid #e5e7eb">
          <?php else: ?>
            <div style="width:80px;height:80px;border-radius:50%;background:var(--primary);color:#fff;font-size:28px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 10px"><?= strtoupper(substr($user['name'],0,1)) ?></div>
          <?php endif; ?>
          <label class="btn btn-sm btn-secondary" style="cursor:pointer;display:inline-flex">
            Change Photo
            <input type="file" name="avatar" accept="image/*" style="display:none">
          </label>
        </div>
        <hr class="divider">
        <div class="form-group"><label>Full Name <span class="required">*</span></label><input type="text" name="name" value="<?= e($user['name']) ?>" required></div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" value="<?= e($user['email']) ?>" disabled style="background:#f9fafb;color:#6b7280">
          <div class="form-hint">Email can only be changed by an administrator.</div>
        </div>
        <div class="form-group"><label>Phone Number</label><input type="text" name="phone" value="<?= e($user['phone']??'') ?>"></div>
        <div class="form-group"><label>Company Name</label><input type="text" name="company_name" value="<?= e($user['company_name']??'') ?>"></div>
        <div class="form-row">
          <div class="form-group"><label>City</label><input type="text" name="city" value="<?= e($user['city']??'') ?>"></div>
          <div class="form-group"><label>Country</label><input type="text" name="country" value="<?= e($user['country']??'') ?>"></div>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><span class="card-title">Change Password</span></div>
      <div class="card-body">
        <div class="form-group"><label>Current Password</label><input type="password" name="current_password" autocomplete="current-password"></div>
        <div class="form-group"><label>New Password</label><input type="password" name="new_password" minlength="8" autocomplete="new-password" placeholder="Min 8 characters"></div>
        <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" autocomplete="new-password"></div>
        <div class="form-hint" style="background:#fffbeb;padding:10px 12px;border-radius:6px">Leave blank to keep your current password.</div>

        <hr class="divider">
        <div style="font-size:13px;color:#6b7280">
          <div><strong>Role:</strong> <?= ucwords(str_replace('_',' ',$user['role'])) ?></div>
          <div style="margin-top:6px"><strong>Last Login:</strong> <?= $user['last_login_at'] ? date('j M Y H:i', strtotime($user['last_login_at'])) : 'N/A' ?></div>
          <div style="margin-top:6px"><strong>Member Since:</strong> <?= date('j M Y', strtotime($user['created_at'])) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div style="display:flex;gap:10px;justify-content:flex-end">
    <button type="submit" class="btn btn-primary">Save Profile</button>
  </div>
</form>
