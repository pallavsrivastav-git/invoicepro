<?php $pageTitle = 'Login'; ?>
<div class="auth-body-inner">
  <?php if ($f = flash('success')): ?>
    <div class="flash flash-success" style="margin-bottom:16px"><?= e($f['message']) ?></div>
  <?php endif; ?>
  <?php if ($f = flash('error')): ?>
    <div class="flash flash-error" style="margin-bottom:16px"><?= e($f['message']) ?></div>
  <?php endif; ?>

  <form method="POST" action="/auth/login">
    <?= csrfField() ?>
    <div class="form-group">
      <label>Email Address <span class="required">*</span></label>
      <input type="email" name="email" required autofocus placeholder="you@example.com">
    </div>
    <div class="form-group">
      <label>Password <span class="required">*</span></label>
      <input type="password" name="password" required placeholder="••••••••">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
      Sign In
    </button>
    <p style="text-align:center;margin-top:16px;font-size:13px">
      <a href="/auth/forgot">Forgot your password?</a>
    </p>
  </form>
</div>
