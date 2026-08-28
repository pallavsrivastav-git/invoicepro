<?php requireLogin(); $pageTitle = 'Notifications'; ?>
<div class="page-header">
  <div><div class="page-title">Notifications</div></div>
  <div class="page-actions">
    <button class="btn btn-secondary" onclick="markAllRead()">Mark All Read</button>
  </div>
</div>
<div class="card">
  <?php if (empty($notifications)): ?>
    <div class="empty-state"><div style="font-size:48px;margin-bottom:12px">🔔</div><h3>No notifications</h3><p>You're all caught up!</p></div>
  <?php else: ?>
    <?php foreach ($notifications as $n): ?>
    <div style="display:flex;align-items:flex-start;gap:14px;padding:16px 20px;border-bottom:1px solid #f3f4f6;<?= empty($n['read_at'])?'background:#fafbff':'' ?>">
      <div style="width:10px;height:10px;border-radius:50%;background:<?= empty($n['read_at'])?'var(--primary)':'#d1d5db' ?>;flex-shrink:0;margin-top:5px"></div>
      <div style="flex:1">
        <div class="fw-600" style="font-size:13.5px"><?= e($n['title']) ?></div>
        <div style="font-size:13px;color:#6b7280;margin-top:3px"><?= e($n['message']) ?></div>
        <?php if (!empty($n['link'])): ?><a href="<?= e($n['link']) ?>" style="font-size:12.5px;margin-top:4px;display:inline-block">View →</a><?php endif; ?>
      </div>
      <div style="font-size:11.5px;color:#9ca3af;white-space:nowrap"><?= date('j M, H:i', strtotime($n['created_at'])) ?></div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<script>
async function markAllRead() {
  const fd = new FormData(); fd.append('_token', CSRF);
  await fetch('/notifications/read', { method:'POST', body: fd });
  document.querySelectorAll('[style*="background:#fafbff"]').forEach(el => el.style.background='');
  document.querySelectorAll('[style*="var(--primary)"]').forEach(el => el.style.background='#d1d5db');
  document.querySelector('.notif-badge')?.remove();
}
</script>
