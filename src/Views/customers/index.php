<?php requireLogin(); $pageTitle = 'Customers'; ?>
<div class="page-header">
  <div><div class="page-title">Customers</div><div class="page-subtitle"><?= count($customers) ?> customer<?= count($customers)!=1?'s':'' ?></div></div>
  <div class="page-actions">
    <form method="GET" style="display:flex;gap:8px">
      <input type="text" name="search" value="<?= e($search??'') ?>" placeholder="Search customers…" style="width:220px">
      <button type="submit" class="btn btn-secondary">Search</button>
    </form>
    <a href="/customers/create" class="btn btn-primary"><svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg> Add Customer</a>
  </div>
</div>
<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Company</th><th>Contact</th><th>Email</th><th>Phone</th><th>TRN</th><th>Assigned To</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($customers)): ?>
        <tr><td colspan="7"><div class="empty-state"><h3>No customers yet</h3><p>Add your first customer.</p></div></td></tr>
      <?php else: ?>
        <?php foreach ($customers as $c): ?>
        <tr>
          <td><a href="/customers/<?= $c['id'] ?>" class="fw-600" style="color:var(--primary)"><?= e($c['company_name']) ?></a></td>
          <td><?= e($c['contact_person']??'') ?></td>
          <td><?= e($c['email']??'') ?></td>
          <td><?= e($c['phone']??'') ?></td>
          <td style="font-size:12px"><?= e($c['trn_number']??'') ?></td>
          <td><?= e($c['assigned_to_name']??'—') ?></td>
          <td>
            <div class="actions">
              <a href="/customers/<?= $c['id'] ?>/edit" class="btn btn-xs btn-secondary">Edit</a>
              <?php if (isAdmin()): ?>
              <form method="POST" action="/customers/<?= $c['id'] ?>/delete" style="display:inline">
                <?= csrfField() ?><button type="submit" class="btn btn-xs btn-danger" data-confirm="Delete this customer?">Delete</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
