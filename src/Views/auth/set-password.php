<?php $pageTitle = 'Activate Account'; ?>
<div class="auth-body-inner">
  <?php if ($f = flash('error')): ?><div class="flash flash-error" style="margin-bottom:16px"><?= e($f['message']) ?></div><?php endif; ?>
  <h2 style="font-size:17px;font-weight:700;margin-bottom:6px">Welcome, <?= e($user['name']??'') ?>!</h2>
  <p style="font-size:13px;color:#6b7280;margin-bottom:20px">Set a password to activate your account.</p>
  <form method="POST" action="/auth/invite">
    <?= csrfField() ?>
    <input type="hidden" name="token" value="<?= e($token??'') ?>">
    <div class="form-group">
      <label>Email</label>
      <input type="email" value="<?= e($user['email']??'') ?>" disabled style="background:#f9fafb;color:#6b7280">
    </div>
    <div class="form-group">
      <label>Password <span class="required">*</span></label>
      <input type="password" name="password" required minlength="8" autofocus placeholder="Min 8 characters">
    </div>
    <div class="form-group">
      <label>Confirm Password <span class="required">*</span></label>
      <input type="password" name="confirm_password" required placeholder="Repeat password">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Activate Account</button>
  </form>
</div>
