<?php requireRole('admin'); $pageTitle = 'User Management'; ?>
<div class="page-header">
  <div><div class="page-title">User Management</div><div class="page-subtitle">Invite and manage system users</div></div>
  <div class="page-actions">
    <button class="btn btn-primary" id="invite-user-btn">
      <svg viewBox="0 0 24 24"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
      Invite User
    </button>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <?php if (!empty($u['avatar'])): ?>
                <img src="<?= e($u['avatar']) ?>" class="user-avatar" style="width:32px;height:32px">
              <?php else: ?>
                <div class="user-avatar-placeholder" style="width:32px;height:32px;font-size:13px;background:var(--primary)"><?= strtoupper(substr($u['name'],0,1)) ?></div>
              <?php endif; ?>
              <div>
                <div class="fw-600"><?= e($u['name']) ?></div>
                <?php if ($u['company_name']): ?><div style="font-size:12px;color:#6b7280"><?= e($u['company_name']) ?></div><?php endif; ?>
              </div>
            </div>
          </td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge badge-<?= $u['role']==='admin'?'sent':($u['role']==='finance_manager'?'partial':'draft') ?>"><?= ucwords(str_replace('_',' ',$u['role'])) ?></span></td>
          <td>
            <span class="badge user-status-badge <?= $u['is_active']?'badge-paid':'badge-cancelled' ?>">
              <?= $u['is_active']?'Active':'Inactive' ?>
            </span>
            <?php if (empty($u['email_verified_at'])): ?>
              <span class="badge badge-overdue" style="margin-left:4px">Invite Pending</span>
            <?php endif; ?>
          </td>
          <td style="font-size:12.5px;color:#6b7280"><?= $u['last_login_at'] ? date('j M Y H:i', strtotime($u['last_login_at'])) : 'Never' ?></td>
          <td>
            <div class="actions">
              <a href="/admin/users/<?= $u['id'] ?>/edit" class="btn btn-xs btn-secondary">Edit</a>
              <button class="btn btn-xs btn-secondary reset-pwd-btn" data-user-id="<?= $u['id'] ?>">Reset Pwd</button>
              <?php if ($u['id'] != currentUser()['id']): ?>
              <button class="btn btn-xs <?= $u['is_active']?'btn-danger':'btn-success' ?> toggle-user-btn" data-user-id="<?= $u['id'] ?>">
                <?= $u['is_active']?'Deactivate':'Activate' ?>
              </button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Invite Modal -->
<div class="modal-overlay" id="invite-modal">
  <div class="modal" style="max-width:440px">
    <div class="modal-header"><span class="modal-title">Invite New User</span><button class="modal-close" onclick="closeModal('invite-modal')">&times;</button></div>
    <form method="POST" action="/admin/users/invite">
      <?= csrfField() ?>
      <div class="modal-body">
        <div class="form-group"><label>Full Name <span class="required">*</span></label><input type="text" name="name" required></div>
        <div class="form-group"><label>Email Address <span class="required">*</span></label><input type="email" name="email" required></div>
        <div class="form-group">
          <label>Role <span class="required">*</span></label>
          <select name="role_id" required>
            <?php foreach ($roles as $r): ?>
              <option value="<?= $r['id'] ?>"><?= ucwords(str_replace('_',' ',$r['name'])) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="background:#eff6ff;padding:10px 12px;border-radius:6px;font-size:13px;color:#1d4ed8">
          📧 An invitation email will be sent to the user. They must use the link to set their password and activate their account. No signup page is available.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('invite-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Send Invitation</button>
      </div>
    </form>
  </div>
</div>

<!-- Assign Customers Section -->
<div class="card mt-6">
  <div class="card-header"><span class="card-title">Customer Assignments</span><span style="font-size:12px;color:#6b7280">Assign customers to Finance Consultants</span></div>
  <div class="card-body">
    <?php
    $consultants = array_filter($users, fn($u) => $u['role'] === 'finance_consultant');
    if (empty($consultants)):
    ?>
      <p class="text-muted">No Finance Consultants found.</p>
    <?php else: foreach ($consultants as $con): ?>
    <div style="border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px">
      <form method="POST" action="/admin/users/<?= $con['id'] ?>/assign-customers">
        <?= csrfField() ?>
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap">
          <div style="font-weight:600;font-size:14px"><?= e($con['name']) ?> <span style="color:#6b7280;font-size:12px">(Finance Consultant)</span></div>
          <button type="submit" class="btn btn-sm btn-primary">Save Assignments</button>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px">
          <?php foreach ($customers as $cust): ?>
          <label style="display:flex;align-items:center;gap:6px;cursor:pointer;padding:6px 10px;border:1px solid #e5e7eb;border-radius:6px;background:#f9fafb;font-weight:normal;font-size:13px">
            <input type="checkbox" name="customer_ids[]" value="<?= $cust['id'] ?>"
              <?= ($cust['assigned_to']??null)==$con['id']?'checked':'' ?>>
            <?= e($cust['company_name']) ?>
          </label>
          <?php endforeach; ?>
        </div>
      </form>
    </div>
    <?php endforeach; endif; ?>
  </div>
</div>
