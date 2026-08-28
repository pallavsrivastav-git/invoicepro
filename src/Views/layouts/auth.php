<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= e(setting('company_name','InvoicePro')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="/css/app.css" rel="stylesheet">
<style>
:root { --primary: <?= setting('invoice_primary_color','#1a56db') ?>; }
</style>
</head>
<body class="auth-body">
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-header">
      <?php $logo = setting('company_logo',''); ?>
      <?php if ($logo): ?>
        <img src="<?= e($logo) ?>" alt="Logo" style="height:60px;margin-bottom:12px">
      <?php else: ?>
        <div class="auth-logo-circle"><?= strtoupper(substr(setting('company_name','IP'),0,2)) ?></div>
      <?php endif; ?>
      <h1 class="auth-company"><?= e(setting('company_name','InvoicePro')) ?></h1>
      <p class="auth-subtitle">Invoice Management System</p>
    </div>
    <?= $content ?>
  </div>
  <p class="auth-footer">&copy; <?= date('Y') ?> <?= e(setting('company_name','InvoicePro')) ?>. All rights reserved.</p>
</div>
</body>
</html>
