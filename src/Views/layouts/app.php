<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= e(setting('company_name','InvoicePro')) ?></title>
<meta name="csrf-token" content="<?= csrfToken() ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="/css/app.css" rel="stylesheet">
<style>
:root {
  --primary: <?= setting('invoice_primary_color','#1a56db') ?>;
  --primary-dark: #1648c0;
  --font: '<?= setting('invoice_font','Inter') ?>', Inter, system-ui, sans-serif;
}
body { font-family: var(--font); }
</style>
</head>
<body class="bg-gray-50 text-gray-800">

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <?php $logo = setting('company_logo',''); ?>
    <?php if ($logo): ?>
      <img src="<?= e($logo) ?>" alt="Logo" class="sidebar-logo">
    <?php else: ?>
      <div class="sidebar-logo-text"><?= e(substr(setting('company_name','IP'),0,2)) ?></div>
    <?php endif; ?>
    <span class="sidebar-company"><?= e(setting('company_name','InvoicePro')) ?></span>
  </div>

  <nav class="sidebar-nav">
    <a href="/dashboard" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/dashboard')||$_SERVER['REQUEST_URI']==='/'?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      Dashboard
    </a>
    <a href="/invoices" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/invoices')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM16 18H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
      Invoices
    </a>
    <a href="/customers" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/customers')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      Customers
    </a>
    <a href="/taxes" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/taxes')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
      Tax Management
    </a>
    <a href="/reports" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/reports')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/></svg>
      Reports
    </a>

    <?php if (hasRole('admin','finance_manager')): ?>
    <div class="nav-section">Admin</div>
    <?php endif; ?>

    <?php if (isAdmin()): ?>
    <a href="/admin/users" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/admin/users')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      Users
    </a>
    <a href="/admin/settings" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/admin/settings')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.07.62-.07.94s.02.64.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z"/></svg>
      Settings
    </a>
    <a href="/admin/templates" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/admin/templates')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8 12.5v-9l6 4.5-6 4.5z"/></svg>
      Invoice Templates
    </a>
    <a href="/admin/email-templates" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/admin/email')?'active':'' ?>">
      <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
      Email Templates
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="/profile" class="sidebar-user">
      <?php $u = currentUser(); ?>
      <?php if (!empty($u['avatar'])): ?>
        <img src="<?= e($u['avatar']) ?>" class="user-avatar" alt="">
      <?php else: ?>
        <div class="user-avatar-placeholder"><?= strtoupper(substr($u['name']??'U',0,1)) ?></div>
      <?php endif; ?>
      <div class="user-info">
        <div class="user-name"><?= e($u['name']??'') ?></div>
        <div class="user-role"><?= ucfirst(str_replace('_',' ',$u['role']??'')) ?></div>
      </div>
    </a>
    <a href="/auth/logout" class="logout-btn" title="Logout">
      <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
    </a>
  </div>
</div>

<!-- Main -->
<div class="main-wrap">
  <!-- Topbar -->
  <header class="topbar">
    <button class="sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">
      <svg viewBox="0 0 24 24" width="22" height="22"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
    </button>
    <div class="topbar-right">
      <a href="/notifications" class="notif-bell" title="Notifications">
        <svg viewBox="0 0 24 24" width="22" height="22"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
        <?php $nc = unreadNotificationCount(); if ($nc > 0): ?>
          <span class="notif-badge"><?= $nc ?></span>
        <?php endif; ?>
      </a>
      <a href="/invoices/create" class="btn-primary-sm">
        <svg viewBox="0 0 24 24" width="16" height="16"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
        New Invoice
      </a>
    </div>
  </header>

  <!-- Flash messages -->
  <div class="flash-container">
    <?php
    $flashKeys = ['success','error','warning','info'];
    foreach ($flashKeys as $fk) {
        $fm = flash($fk);
        if ($fm): ?>
        <div class="flash flash-<?= $fm['type'] ?>" onclick="this.remove()">
          <?= e($fm['message']) ?>
          <button onclick="this.parentElement.remove()" class="flash-close">&times;</button>
        </div>
    <?php endif; } ?>
  </div>

  <!-- Content -->
  <main class="main-content">
    <?= $content ?>
  </main>
</div>

<script src="/js/app.js"></script>
</body>
</html>
