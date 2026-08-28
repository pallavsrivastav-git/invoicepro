<?php $pageTitle = 'Set New Password'; ?>
<div class="auth-body-inner">
  <?php if ($f = flash('error')): ?><div class="flash flash-error" style="margin-bottom:16px"><?= e($f['message']) ?></div><?php endif; ?>
  <h2 style="font-size:17px;font-weight:700;margin-bottom:16px">Set New Password</h2>
  <form method="POST" action="/auth/reset">
    <?= csrfField() ?>
    <input type="hidden" name="token" value="<?= e($token??'') ?>">
    <input type="hidden" name="email" value="<?= e($email??'') ?>">
    <div class="form-group">
      <label>New Password</label>
      <input type="password" name="password" required minlength="8" placeholder="Min 8 characters">
    </div>
    <div class="form-group">
      <label>Confirm Password</label>
      <input type="password" name="confirm_password" required placeholder="Repeat password">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Update Password</button>
  </form>
</div>
