<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem;max-width:1000px">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
    <div>
      <h1 style="font-size:1.25rem;font-weight:800">Payment Request #<?= $payment['id'] ?></h1>
      <div style="font-size:.8rem;color:var(--text-muted)"><?= esc($payment['description'] ?? '') ?></div>
    </div>
    <div style="display:flex;gap:.5rem">
      <a href="<?= base_url('super/payments') ?>" class="btn btn-sm btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
      <?php if (in_array($payment['status'], ['draft', 'pending', 'failed', 'expired'])): ?>
      <button onclick="sendReminder()" class="btn btn-sm btn-outline" style="color:var(--info)"><i class="fa fa-bell"></i> Send Reminder</button>
      <button onclick="cancelPayment()" class="btn btn-sm btn-outline" style="color:var(--danger)"><i class="fa fa-ban"></i> Cancel Request</button>
      <?php endif; ?>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" style="margin-bottom:1rem"><i class="fa fa-check-circle"></i> <?= session()->getFlashdata('success') ?></div>
  <?php endif; ?>

  <!-- Payment Link Card -->
  <div class="card" style="margin-bottom:1.5rem;background:linear-gradient(135deg,#FFF4EF 0%,#FFE8E0 100%);border-color:#FFD8BE">
    <div style="padding:1.5rem">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem">
        <div style="flex:1;min-width:220px">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--primary);margin-bottom:.25rem">Public Payment Link</div>
          <?php if (!empty($paymentLink)): ?>
          <div id="paymentLinkDisplay" style="font-family:monospace;font-size:.85rem;color:#1E293B;word-break:break-all"><?= esc($paymentLink) ?></div>
          <?php else: ?>
          <div id="paymentLinkDisplay" style="font-family:monospace;font-size:.85rem;color:#B91C1C;word-break:break-all">No active link — click Regenerate to mint a fresh working link.</div>
          <?php endif; ?>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
          <?php if (!empty($paymentLink)): ?>
          <button onclick="copyPaymentLink()" class="btn btn-sm btn-success"><i class="fa fa-copy"></i> Copy</button>
          <a href="<?= $paymentLink ?>" target="_blank" class="btn btn-sm btn-outline" style="color:var(--primary)"><i class="fa fa-external-link"></i> Open</a>
          <a href="https://wa.me/?text=<?= rawurlencode('Your DinoviX subscription payment link: ' . $paymentLink) ?>" target="_blank" class="btn btn-sm btn-outline" style="color:#25D366"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
          <a href="mailto:?subject=<?= rawurlencode('DinoviX subscription payment — ' . ($payment['restaurant_name'] ?? '')) ?>&body=<?= rawurlencode('Please pay your DinoviX subscription using this secure link: ' . $paymentLink) ?>" class="btn btn-sm btn-outline"><i class="fa fa-envelope"></i> Email</a>
          <?php endif; ?>
          <?php if (in_array($payment['status'], ['draft', 'pending', 'failed', 'expired'])): ?>
          <button onclick="regenerateLink()" class="btn btn-sm btn-warning"><i class="fa fa-rotate-left"></i> Regenerate</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Details Grid -->
  <div class="stats-grid" style="margin-bottom:1.5rem">
    <div class="stat-card"><div class="stat-icon"><i class="fa fa-building"></i></div>
      <div><div class="stat-value"><?= esc($payment['restaurant_name'] ?? 'N/A') ?></div><div class="stat-label">Restaurant</div></div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa fa-credit-card"></i></div>
      <div><div class="stat-value"><?= esc($payment['plan_name'] ?? 'N/A') ?></div><div class="stat-label">Plan</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#FFF4EF;color:var(--primary)"><i class="fa fa-indian-rupee-sign"></i></div>
      <div><div class="stat-value"><?= esc($payment['currency_symbol'] ?? '₹') ?><?= number_format($payment['amount'], 2) ?></div><div class="stat-label">Amount</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#E0F2FE;color:var(--info)"><i class="fa fa-calendar"></i></div>
      <div><div class="stat-value"><?= ucfirst($payment['billing_cycle']) ?></div><div class="stat-label">Billing Cycle</div></div></div>
    <div class="stat-card <?= $payment['status'] === 'paid' ? 'green' : ($payment['status'] === 'pending' ? 'orange' : ($payment['status'] === 'failed' ? 'red' : '')) ?>">
      <div class="stat-icon" style="<?= $payment['status'] === 'paid' ? 'background:#ECFDF5;color:var(--success)' : ($payment['status'] === 'pending' ? 'background:#FFFBEB;color:var(--warning)' : ($payment['status'] === 'failed' ? 'background:#FEF2F2;color:var(--danger)' : '')) ?>">
        <i class="fa <?= ['paid'=>'fa-check-circle','pending'=>'fa-clock','failed'=>'fa-times-circle','expired'=>'fa-hourglass-end','cancelled'=>'fa-ban','draft'=>'fa-file-circle-plus'][$payment['status']] ?? 'fa-question' ?>"></i>
      </div>
      <div><div class="stat-value"><?= ucfirst(str_replace('_', ' ', $payment['status'])) ?></div><div class="stat-label">Status</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#F3E8FF;color:#8B5CF6"><i class="fa fa-calendar-day"></i></div>
      <div><div class="stat-value"><?= $payment['due_date'] ? date('d M Y', strtotime($payment['due_date'])) : '—' ?></div><div class="stat-label">Due Date</div></div></div>
  </div>

  <!-- Customer Info -->
  <div class="card" style="margin-bottom:1.5rem">
    <div class="card-header"><span class="card-title">Customer Information</span></div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <tbody>
          <tr><th style="width:180px">Customer Name</th><td><?= esc($payment['customer_name'] ?? '—') ?></td></tr>
          <tr><th>Email</th><td><?= esc($payment['customer_email'] ?? '—') ?></td></tr>
          <tr><th>WhatsApp</th><td><?= esc($payment['customer_whatsapp'] ?? '—') ?></td></tr>
          <tr><th>Restaurant Email</th><td><?= esc($payment['restaurant_email'] ?? '—') ?></td></tr>
          <tr><th>Restaurant WhatsApp</th><td><?= esc($payment['restaurant_whatsapp'] ?? '—') ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Payment Details -->
  <div class="card" style="margin-bottom:1.5rem">
    <div class="card-header"><span class="card-title">Payment Details</span></div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <tbody>
          <tr><th style="width:180px">Razorpay Order ID</th><td><?= esc($payment['razorpay_order_id'] ?? '—') ?></td></tr>
          <tr><th>Razorpay Payment ID</th><td><?= esc($payment['razorpay_payment_id'] ?? '—') ?></td></tr>
          <tr><th>Payment Method</th><td><?= esc($payment['payment_method'] ?? '—') ?></td></tr>
          <tr><th>Paid At</th><td><?= $payment['paid_at'] ? date('d M Y H:i', strtotime($payment['paid_at'])) : '—' ?></td></tr>
          <tr><th>Created By</th><td><?= esc($payment['created_by_name'] ?? 'System') ?></td></tr>
          <tr><th>Created At</th><td><?= date('d M Y H:i', strtotime($payment['created_at'])) ?></td></tr>
          <tr><th>Expires At</th><td><?= $payment['expires_at'] ? date('d M Y H:i', strtotime($payment['expires_at'])) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Subscription Payments History -->
  <?php if (!empty($subPayments)): ?>
  <div class="card" style="margin-bottom:1.5rem">
    <div class="card-header"><span class="card-title">Subscription Payment History</span></div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <thead><tr><th>Date</th><th>Plan</th><th>Cycle</th><th>Method</th><th>Reference</th><th>Amount</th><th>Period End</th></tr></thead>
        <tbody>
          <?php foreach ($subPayments as $sp): ?>
          <tr>
            <td><?= $sp['paid_at'] ? date('d M Y', strtotime($sp['paid_at'])) : date('d M Y', strtotime($sp['created_at'])) ?></td>
            <td><?= esc($sp['plan_name'] ?? '—') ?></td>
            <td style="text-transform:capitalize"><?= esc($sp['billing_cycle']) ?></td>
            <td style="text-transform:capitalize"><?= esc(str_replace('_', ' ', $sp['payment_method'])) ?></td>
            <td style="color:var(--text-muted);font-size:.7rem"><?= esc($sp['payment_reference'] ?? '—') ?></td>
            <td style="font-weight:700;color:var(--success)">₹<?= number_format($sp['amount'], 2) ?></td>
            <td style="font-size:.75rem"><?= esc($sp['period_end'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Reminder Logs -->
  <div class="card">
    <div class="card-header"><span class="card-title">WhatsApp Reminder Logs</span></div>
    <div class="table-wrap">
      <?php if (empty($reminders)): ?>
      <div class="empty-state" style="padding:2rem"><i class="fa fa-bell-slash"></i><p>No reminders sent yet</p></div>
      <?php else: ?>
      <table class="table" style="font-size:.8rem">
        <thead><tr><th>Date</th><th>Template</th><th>Recipient</th><th>Status</th><th>Provider ID</th><th>Failure Reason</th></tr></thead>
        <tbody>
          <?php foreach ($reminders as $r): ?>
          <tr>
            <td><?= $r['sent_at'] ? date('d M Y H:i', strtotime($r['sent_at'])) : date('d M Y H:i', strtotime($r['scheduled_at'])) ?></td>
            <td><?= esc($r['template_name']) ?></td>
            <td><?= esc($r['recipient']) ?></td>
            <td>
              <span class="badge-pill badge-<?= [
                  'pending' => 'gray', 'sent' => 'info', 'delivered' => 'success',
                  'read' => 'primary', 'failed' => 'danger', 'bounced' => 'warning'
              ][$r['delivery_status']] ?? 'gray' ?>">
                <?= ucfirst($r['delivery_status']) ?>
              </span>
            </td>
            <td style="font-size:.7rem;color:var(--text-muted)"><?= esc($r['provider_message_id'] ?? '—') ?></td>
            <td style="font-size:.7rem;color:var(--danger)"><?= esc($r['failure_reason'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Internal Notes -->
  <?php if (!empty($payment['internal_note'])): ?>
  <div class="card" style="margin-top:1.5rem">
    <div class="card-header"><span class="card-title">Internal Notes</span></div>
    <div style="padding:1.5rem;font-size:.85rem;white-space:pre-wrap"><?= esc($payment['internal_note']) ?></div>
  </div>
  <?php endif; ?>
</div>

<script>
const CSRF_N = '<?= csrf_token() ?>';
const CSRF_V = '<?= csrf_hash() ?>';
const BASE   = '<?= base_url() ?>';
const PAYMENT_ID = <?= $payment['id'] ?>;

function copyPaymentLink() {
  const el = document.getElementById('paymentLinkDisplay');
  const link = el.textContent.trim();
  if (!link || link.indexOf('No active link') === 0) { showToast('No active link — regenerate first', 'error'); return; }
  navigator.clipboard.writeText(link).then(() => showToast('Link copied', 'success'));
}

function cancelPayment() {
  if (!confirm('Cancel this payment request? The public link will stop working.')) return;
  fetch(BASE + 'super/payments/' + PAYMENT_ID + '/cancel', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams({ [CSRF_N]: CSRF_V })
  }).then(r => r.json()).then(d => {
    if (d.success) { showToast('Payment request cancelled', 'success'); setTimeout(() => location.reload(), 800); }
    else showToast(d.error || 'Failed', 'error');
  });
}

function sendReminder() {
  if (!confirm('Send WhatsApp reminder?')) return;
  fetch(BASE + 'super/payments/' + PAYMENT_ID + '/send-reminder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams({ [CSRF_N]: CSRF_V })
  }).then(r => r.json()).then(d => {
    if (d.success) showToast('Reminder sent', 'success');
    else showToast(d.error || 'Failed', 'error');
  });
}

function regenerateLink() {
  if (!confirm('Regenerate payment link? Old link will be invalidated.')) return;
  fetch(BASE + 'super/payments/' + PAYMENT_ID + '/resend-link', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams({ [CSRF_N]: CSRF_V })
  }).then(r => r.json()).then(d => {
    if (d.success) {
      document.getElementById('paymentLinkDisplay').textContent = d.link;
      showToast('New link generated', 'success');
    } else showToast(d.error || 'Failed', 'error');
  });
}
</script>
<?php $this->endSection(); ?>