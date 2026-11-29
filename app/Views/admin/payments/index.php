<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem">

  <!-- Stats row -->
  <div class="stats-grid" style="margin-bottom:1rem">
    <div class="stat-card green"><div class="stat-icon green"><i class="fa fa-sack-dollar"></i></div>
      <div><div class="stat-value">₹<?= number_format($revenue ?? 0, 0) ?></div><div class="stat-label">Total Revenue</div></div></div>
    <div class="stat-card orange"><div class="stat-icon orange"><i class="fa fa-clock"></i></div>
      <div><div class="stat-value">₹<?= number_format($pendingAmount ?? 0, 0) ?></div><div class="stat-label">Pending</div></div></div>
    <div class="stat-card red"><div class="stat-icon red"><i class="fa fa-exclamation-triangle"></i></div>
      <div><div class="stat-value">₹<?= number_format($overdueAmount ?? 0, 0) ?></div><div class="stat-label">Overdue</div></div></div>
    <div class="stat-card red"><div class="stat-icon red"><i class="fa fa-circle-xmark"></i></div>
      <div><div class="stat-value">₹<?= number_format($failedAmount ?? 0, 0) ?></div><div class="stat-label">Failed</div></div></div>
    <div class="stat-card green"><div class="stat-icon green"><i class="fa fa-crown"></i></div>
      <div><div class="stat-value"><?= $activeSubs ?? 0 ?></div><div class="stat-label">Active Subscriptions</div></div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa fa-hourglass-end"></i></div>
      <div><div class="stat-value"><?= $expiredSubs ?? 0 ?></div><div class="stat-label">Expired Subscriptions</div></div></div>
  </div>

  <!-- Flash messages -->
  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" style="margin-bottom:1rem"><i class="fa fa-check-circle"></i> <?= session()->getFlashdata('success') ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" style="margin-bottom:1rem"><i class="fa fa-circle-exclamation"></i> <?= session()->getFlashdata('error') ?></div>
  <?php endif; ?>

  <!-- Tab navigation -->
  <div style="display:flex;gap:.4rem;margin-bottom:1rem;overflow-x:auto;scrollbar-width:none;border-bottom:1px solid var(--border);padding-bottom:.5rem">
    <?php
    $tabs = [
        'all'       => ['All', $stats['all'] ?? 0],
        'pending'   => ['Pending', $stats['pending'] ?? 0],
        'paid'      => ['Paid', $stats['paid'] ?? 0],
        'failed'    => ['Failed', $stats['failed'] ?? 0],
        'overdue'   => ['Overdue', $stats['overdue'] ?? 0],
        'expired'   => ['Expired', $stats['expired'] ?? 0],
        'draft'     => ['Draft', $stats['draft'] ?? 0],
        'cancelled' => ['Cancelled', $stats['cancelled'] ?? 0],
    ];
    foreach ($tabs as $key => [$label, $count]):
    ?>
    <a href="<?= base_url('super/payments?tab=' . $key) ?>" class="btn btn-sm <?= $tab===$key?'btn-primary':'btn-outline' ?>" style="flex-shrink:0;white-space:nowrap">
      <?= $label ?> <span class="badge"><?= $count ?></span>
    </a>
    <?php endforeach; ?>
    <a href="<?= base_url('super/payments/create') ?>" class="btn btn-sm btn-success ml-auto" style="flex-shrink:0"><i class="fa fa-plus"></i> New Payment Request</a>
  </div>

  <!-- Filters -->
  <form method="GET" style="display:flex;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;align-items:flex-end" id="filterForm">
    <input type="hidden" name="tab" value="<?= esc($tab) ?>">
    <div style="flex:1;min-width:200px">
      <label class="form-label" style="font-size:.7rem">Search</label>
      <input type="text" name="search" class="form-control" placeholder="Restaurant, customer, email..." value="<?= esc($filters['search'] ?? '') ?>" style="font-size:.8rem">
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">Restaurant</label>
      <select name="restaurant_id" class="form-control" style="font-size:.8rem;min-width:180px">
        <option value="">All Restaurants</option>
        <?php foreach ($restaurants as $r): ?>
        <option value="<?= $r['id'] ?>" <?= ($filters['restaurant_id'] ?? '') == $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">Plan</label>
      <select name="plan_id" class="form-control" style="font-size:.8rem;min-width:150px">
        <option value="">All Plans</option>
        <?php foreach ($plans as $p): ?>
        <option value="<?= $p['id'] ?>" <?= ($filters['plan_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">Created From</label>
      <input type="date" name="date_from" class="form-control" value="<?= esc($filters['date_from'] ?? '') ?>" style="font-size:.8rem">
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">Created To</label>
      <input type="date" name="date_to" class="form-control" value="<?= esc($filters['date_to'] ?? '') ?>" style="font-size:.8rem">
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">Due From</label>
      <input type="date" name="due_from" class="form-control" value="<?= esc($filters['due_from'] ?? '') ?>" style="font-size:.8rem">
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">Due To</label>
      <input type="date" name="due_to" class="form-control" value="<?= esc($filters['due_to'] ?? '') ?>" style="font-size:.8rem">
    </div>
    <div style="display:flex;gap:.4rem">
      <button type="submit" class="btn btn-primary btn-sm" style="height:38px"><i class="fa fa-filter"></i> Filter</button>
      <a href="<?= base_url('super/payments?tab=' . $tab) ?>" class="btn btn-outline btn-sm" style="height:38px"><i class="fa fa-rotate-left"></i> Reset</a>
      <a href="<?= base_url('super/payments/export?' . http_build_query(array_filter($filters))) ?>" class="btn btn-outline btn-sm" style="height:38px"><i class="fa fa-download"></i> Export</a>
    </div>
  </form>

  <!-- Table -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Payment Requests (<?= $total ?>)</span>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th style="width:60px">ID</th>
            <th>Restaurant / Customer</th>
            <th>Plan</th>
            <th style="width:100px">Amount</th>
            <th style="width:100px">Cycle</th>
            <th style="width:110px">Due Date</th>
            <th style="width:100px">Status</th>
            <th style="width:120px">Last Reminder</th>
            <th style="width:200px">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($payments)): ?>
          <tr><td colspan="9"><div class="empty-state" style="padding:2rem"><i class="fa fa-inbox"></i><p>No payment requests found</p></div></td></tr>
          <?php else: foreach ($payments as $p):
            $statusColors = [
                'draft' => 'gray', 'pending' => 'warning', 'partially_paid' => 'info',
                'paid' => 'success', 'failed' => 'danger', 'expired' => 'gray', 'cancelled' => 'gray'
            ];
            $statusIcons = [
                'draft' => 'fa-file-circle-plus', 'pending' => 'fa-clock', 'partially_paid' => 'fa-coins',
                'paid' => 'fa-check-circle', 'failed' => 'fa-times-circle', 'expired' => 'fa-hourglass-end', 'cancelled' => 'fa-ban'
            ];
            $daysUntilDue = $p['due_date'] ? ceil((strtotime($p['due_date']) - time()) / 86400) : null;
            $isOverdue = $daysUntilDue !== null && $daysUntilDue < 0 && $p['status'] === 'pending';
            $statusClass = $statusColors[$p['status']] ?? 'gray';
            $statusIcon = $statusIcons[$p['status']] ?? 'fa-question';
            $lastReminder = null;
            // We'd need to fetch this from reminder logs
          ?>
          <tr style="<?= $isOverdue ? 'background:#FEF2F2' : '' ?>">
            <td style="font-size:.75rem;color:var(--text-muted)">#<?= $p['id'] ?></td>
            <td>
              <div style="font-weight:600;font-size:.82rem"><?= esc($p['restaurant_name'] ?? 'N/A') ?></div>
              <div style="font-size:.7rem;color:var(--text-muted)"><?= esc($p['customer_name'] ?? '') ?></div>
              <div style="font-size:.65rem;color:var(--text-muted)"><?= esc($p['customer_email'] ?? '') ?></div>
            </td>
            <td><span class="badge-pill badge-primary" style="font-size:.7rem"><?= esc($p['plan_name'] ?? 'N/A') ?></span></td>
            <td style="font-weight:700;font-size:.85rem"><?= esc($p['currency_symbol'] ?? '₹') ?><?= number_format($p['amount'], 2) ?></td>
            <td style="font-size:.75rem;text-transform:capitalize"><?= esc($p['billing_cycle']) ?></td>
            <td style="font-size:.75rem;white-space:nowrap<?= $isOverdue ? ';color:var(--danger);font-weight:600' : '' ?>">
              <?= $p['due_date'] ? date('d M Y', strtotime($p['due_date'])) : '—' ?>
              <?php if ($daysUntilDue !== null && $daysUntilDue <= 3 && $daysUntilDue >= 0 && $p['status'] === 'pending'): ?>
              <span class="badge-pill badge-danger" style="font-size:.6rem;margin-left:.3rem"><?= $daysUntilDue === 0 ? 'Today' : $daysUntilDue . 'd' ?></span>
              <?php elseif ($isOverdue): ?>
              <span class="badge-pill badge-danger" style="font-size:.6rem;margin-left:.3rem">Overdue</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge-pill badge-<?= $statusClass ?>" style="font-size:.7rem">
                <i class="fa <?= $statusIcon ?>"></i> <?= ucfirst(str_replace('_', ' ', $p['status'])) ?>
              </span>
            </td>
            <td style="font-size:.7rem;color:var(--text-muted)"><?= $lastReminder ? date('d M H:i', strtotime($lastReminder)) : '—' ?></td>
            <td>
              <div style="display:flex;gap:.3rem;flex-wrap:wrap">
                <a href="<?= base_url('super/payments/' . $p['id']) ?>" class="btn btn-sm btn-outline" title="View Details"><i class="fa fa-eye"></i></a>
                <?php if (in_array($p['status'], ['draft', 'pending'])): ?>
                <button onclick="sendReminder(<?= $p['id'] ?>)" class="btn btn-sm btn-outline" style="color:var(--info)" title="Send WhatsApp Reminder"><i class="fa fa-bell"></i></button>
                <button onclick="copyLink(<?= $p['id'] ?>)" class="btn btn-sm btn-outline" style="color:var(--primary)" title="Copy Payment Link"><i class="fa fa-link"></i></button>
                <button onclick="resendLink(<?= $p['id'] ?>)" class="btn btn-sm btn-outline" style="color:var(--warning)" title="Regenerate Link"><i class="fa fa-rotate-left"></i></button>
                <button onclick="extendDue(<?= $p['id'] ?>)" class="btn btn-sm btn-outline" title="Extend Due Date"><i class="fa fa-calendar-plus"></i></button>
                <button onclick="cancelPayment(<?= $p['id'] ?>)" class="btn btn-sm btn-outline" style="color:var(--danger)" title="Cancel"><i class="fa fa-ban"></i></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="card-footer" style="display:flex;justify-content:center;gap:.4rem;padding:1rem;border-top:1px solid var(--border)">
      <?php if ($page > 1): ?>
      <a href="?<?= http_build_query(array_merge($filters, ['page' => $page - 1])) ?>" class="btn btn-sm btn-outline"><i class="fa fa-chevron-left"></i> Prev</a>
      <?php endif; ?>
      <span style="display:flex;align-items:center;padding:0 .75rem;font-size:.85rem">Page <?= $page ?> of <?= $totalPages ?></span>
      <?php if ($page < $totalPages): ?>
      <a href="?<?= http_build_query(array_merge($filters, ['page' => $page + 1])) ?>" class="btn btn-sm btn-outline">Next <i class="fa fa-chevron-right"></i></a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Extend Due Date Modal -->
<div class="modal-overlay" id="extendModal">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <span class="modal-title"><i class="fa fa-calendar-plus" style="color:var(--warning)"></i> Extend Due Date</span>
      <button class="modal-close" onclick="closeModal('extendModal')"><i class="fa fa-times"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="extPaymentId">
      <div class="form-group">
        <label class="form-label">New Due Date <span class="req">*</span></label>
        <input type="date" class="form-control" id="extNewDueDate" min="<?= date('Y-m-d') ?>">
      </div>
      <p style="font-size:.75rem;color:var(--text-muted)">Payment link will be extended by 7 days from the new due date.</p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('extendModal')">Cancel</button>
      <button class="btn btn-warning" onclick="saveExtendDue()"><i class="fa fa-save"></i> Extend</button>
    </div>
  </div>
</div>

<script>
const CSRF_N = '<?= csrf_token() ?>';
const CSRF_V = '<?= csrf_hash() ?>';
const BASE   = '<?= base_url() ?>';

function sendReminder(id) {
  if (!confirm('Send WhatsApp payment reminder?')) return;
  fetch(BASE + 'super/payments/' + id + '/send-reminder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams({ [CSRF_N]: CSRF_V })
  }).then(r => r.json()).then(d => {
    if (d.success) showToast('Reminder sent', 'success');
    else showToast(d.error || 'Failed', 'error');
  });
}

function copyLink(id) {
  // The raw token is only available on the detail page right after creation
  // or after Regenerate. Send the admin there to copy a working link.
  window.location.href = BASE + 'super/payments/' + id;
}

function resendLink(id) {
  if (!confirm('Regenerate payment link? The old link will be invalidated.')) return;
  fetch(BASE + 'super/payments/' + id + '/resend-link', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams({ [CSRF_N]: CSRF_V })
  }).then(r => r.json()).then(d => {
    if (d.success) {
      navigator.clipboard?.writeText(d.link).catch(()=>{});
      showToast('New link generated & copied: ' + d.link, 'success');
    } else showToast(d.error || 'Failed', 'error');
  });
}

function extendDue(id) {
  document.getElementById('extPaymentId').value = id;
  document.getElementById('extNewDueDate').value = '';
  openModal('extendModal');
}

function saveExtendDue() {
  const id = document.getElementById('extPaymentId').value;
  const newDueDate = document.getElementById('extNewDueDate').value;
  if (!newDueDate) { showToast('Select a date', 'error'); return; }

  fetch(BASE + 'super/payments/' + id + '/extend-due', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams({ [CSRF_N]: CSRF_V, new_due_date: newDueDate })
  }).then(r => r.json()).then(d => {
    if (d.success) { showToast(d.message, 'success'); closeModal('extendModal'); setTimeout(() => location.reload(), 800); }
    else showToast(d.error || 'Failed', 'error');
  });
}

function cancelPayment(id) {
  if (!confirm('Cancel this payment request? This cannot be undone.')) return;
  fetch(BASE + 'super/payments/' + id + '/cancel', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams({ [CSRF_N]: CSRF_V })
  }).then(r => r.json()).then(d => {
    if (d.success) { showToast('Cancelled', 'success'); setTimeout(() => location.reload(), 800); }
    else showToast(d.error || 'Failed', 'error');
  });
}

// Auto-submit filter form on Enter
document.getElementById('filterForm')?.addEventListener('keypress', e => {
  if (e.key === 'Enter') { e.preventDefault(); document.getElementById('filterForm').submit(); }
});
</script>
<?php $this->endSection(); ?>