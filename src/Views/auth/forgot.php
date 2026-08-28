<?php /* forgot.php */ $pageTitle = 'Forgot Password'; ?>
<div class="auth-body-inner">
  <?php if ($f = flash('success')): ?><div class="flash flash-success" style="margin-bottom:16px"><?= e($f['message']) ?></div><?php endif; ?>
  <?php if ($f = flash('error')): ?><div class="flash flash-error" style="margin-bottom:16px"><?= e($f['message']) ?></div><?php endif; ?>
  <h2 style="font-size:17px;font-weight:700;margin-bottom:6px">Reset Password</h2>
  <p style="font-size:13px;color:#6b7280;margin-bottom:20px">Enter your email and we'll send a reset link.</p>
  <form method="POST" action="/auth/forgot">
    <?= csrfField() ?>
    <div class="form-group">
      <label>Email Address</label>
      <input type="email" name="email" required autofocus placeholder="you@example.com">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Send Reset Link</button>
    <p style="text-align:center;margin-top:14px;font-size:13px"><a href="/auth/login">← Back to Login</a></p>
  </form>
</div>
