<?php requireRole('admin'); $pageTitle = 'Email Templates'; ?>
<div class="page-header">
  <div><div class="page-title">Email Templates</div><div class="page-subtitle">Customise the emails sent to customers</div></div>
</div>
<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:12px 16px;font-size:13px;color:#1e40af;margin-bottom:20px">
  📧 All emails are sent from <strong><?= e(setting('email_from_name','Nee-Swarth FZE')) ?> &lt;helpdesk@neeswarth.ae&gt;</strong>
  &nbsp;| Available variables: <code>{{customer_name}}</code> <code>{{invoice_number}}</code> <code>{{currency}}</code> <code>{{total}}</code> <code>{{due_date}}</code> <code>{{company_name}}</code> <code>{{receipt_number}}</code> <code>{{amount}}</code> <code>{{payment_date}}</code>
</div>

<form method="POST" action="/admin/email-templates">
  <?= csrfField() ?>

  <?php
  $sections = [
    'Invoice Email'   => ['email_subject_invoice',  'email_template_invoice'],
    'Receipt Email'   => ['email_subject_receipt',   'email_template_receipt'],
    'Reminder Email'  => ['email_subject_reminder',  'email_template_reminder'],
  ];
  foreach ($sections as $title => [$subjectKey, $bodyKey]):
  ?>
  <div class="card mb-4">
    <div class="card-header"><span class="card-title"><?= $title ?></span></div>
    <div class="card-body">
      <div class="form-group">
        <label>Subject Line</label>
        <input type="text" name="<?= $subjectKey ?>" value="<?= e($emailSettings[$subjectKey]['setting_value']??'') ?>" placeholder="Email subject…">
      </div>
      <div class="form-group">
        <label>Email Body (HTML)</label>
        <textarea name="<?= $bodyKey ?>" rows="10" style="font-family:monospace;font-size:12.5px"><?= htmlspecialchars($emailSettings[$bodyKey]['setting_value']??'') ?></textarea>
        <div class="form-hint">You can use basic HTML tags for formatting.</div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <div class="card mb-4">
    <div class="card-header"><span class="card-title">Sender Identity</span></div>
    <div class="card-body">
      <div class="form-group">
        <label>From Name</label>
        <input type="text" name="email_from_name" value="<?= e($emailSettings['email_from_name']['setting_value']??'') ?>">
        <div class="form-hint">The "From" display name. The email address is always helpdesk@neeswarth.ae</div>
      </div>
    </div>
  </div>

  <div style="display:flex;justify-content:flex-end">
    <button type="submit" class="btn btn-primary" style="padding:11px 28px">Save Email Templates</button>
  </div>
</form>
