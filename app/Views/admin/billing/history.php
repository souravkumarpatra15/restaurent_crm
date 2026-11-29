<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
    <div>
      <h1 style="font-size:1.25rem;font-weight:800">Billing History</h1>
      <div style="font-size:.8rem;color:var(--text-muted)">Total paid: <strong style="color:var(--success)">₹<?= number_format($revenue ?? 0, 2) ?></strong></div>
    </div>
    <a href="<?= base_url('admin/billing') ?>" class="btn btn-sm btn-outline"><i class="fa fa-arrow-left"></i> Back to Subscription</a>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger" style="margin-bottom:1rem"><i class="fa fa-circle-exclamation"></i> <?= session()->getFlashdata('error') ?></div>
  <?php endif; ?>

  <!-- Pending Payments Quick View -->
  <?php if (!empty($pendingPayments)): ?>
  <div class="card" style="margin-bottom:1.5rem;border-left:4px solid #F59E0B">
    <div class="card-header"><span class="card-title"><i class="fa fa-clock" style="color:var(--warning)"></i> Pending Payments</span></div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <thead><tr><th>Plan</th><th>Amount</th><th>Cycle</th><th>Due Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($pendingPayments as $pp): ?>
          <tr>
            <td><strong><?= esc($pp['plan_name'] ?? 'N/A') ?></strong></td>
            <td style="font-weight:700;color:var(--primary)"><?= esc($pp['currency_symbol'] ?? '₹') ?><?= number_format($pp['amount'], 2) ?></td>
            <td style="text-transform:capitalize"><?= esc($pp['billing_cycle']) ?></td>
            <td><?= $pp['due_date'] ? date('d M Y', strtotime($pp['due_date'])) : '—' ?></td>
            <td>
              <button onclick="openPayment(<?= $pp['id'] ?>)" class="btn btn-sm btn-primary">
                <i class="fa fa-lock"></i> Pay Now
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Filters -->
  <form method="GET" style="display:flex;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;align-items:flex-end">
    <div>
      <label class="form-label" style="font-size:.7rem">Status</label>
      <select name="status" class="form-control" style="font-size:.8rem;min-width:130px">
        <option value="">All Statuses</option>
        <?php foreach (['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $k => $v): ?>
        <option value="<?= $k ?>" <?= ($filters['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">From</label>
      <input type="date" name="date_from" class="form-control" value="<?= esc($filters['date_from'] ?? '') ?>" style="font-size:.8rem">
    </div>
    <div>
      <label class="form-label" style="font-size:.7rem">To</label>
      <input type="date" name="date_to" class="form-control" value="<?= esc($filters['date_to'] ?? '') ?>" style="font-size:.8rem">
    </div>
    <div style="display:flex;gap:.4rem">
      <button type="submit" class="btn btn-primary btn-sm" style="height:38px"><i class="fa fa-filter"></i> Filter</button>
      <a href="<?= base_url('admin/billing/history') ?>" class="btn btn-outline btn-sm" style="height:38px"><i class="fa fa-rotate-left"></i> Reset</a>
    </div>
  </form>

  <!-- Payment History Table -->
  <div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center">
      <span class="card-title"><i class="fa fa-history" style="color:var(--primary)"></i> All Payments (<?= $total ?? count($paymentHistory) ?>)</span>
    </div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <thead>
          <tr>
            <th>Invoice</th><th>Transaction ID</th><th>Plan</th><th>Amount</th><th>Currency</th>
            <th>Payment Date</th><th>Method</th><th>Status</th><th style="width:150px">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($paymentHistory)): ?>
          <tr><td colspan="9"><div class="empty-state" style="padding:2rem"><i class="fa fa-inbox"></i><p>No payment history found</p></div></td></tr>
          <?php else: foreach ($paymentHistory as $ph):
            $inv = 'INV-' . str_pad($ph['id'], 6, '0', STR_PAD_LEFT);
            $badge = ['paid' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'refunded' => 'gray'][$ph['status']] ?? 'gray';
          ?>
          <tr>
            <td style="font-family:monospace;font-size:.72rem"><?= $inv ?></td>
            <td style="color:var(--text-muted);font-size:.7rem;font-family:monospace"><?= esc($ph['payment_reference'] ?? '—') ?></td>
            <td><?= esc($ph['plan_name'] ?? '—') ?></td>
            <td style="font-weight:700;color:var(--success)"><?= esc($ph['currency_symbol'] ?? '₹') ?><?= number_format($ph['amount'], 2) ?></td>
            <td style="font-size:.72rem">INR</td>
            <td style="font-size:.75rem"><?= $ph['paid_at'] ? date('d M Y', strtotime($ph['paid_at'])) : date('d M Y', strtotime($ph['created_at'])) ?></td>
            <td style="text-transform:capitalize;font-size:.75rem"><?= esc(str_replace('_', ' ', $ph['payment_method'] ?? '—')) ?></td>
            <td><span class="badge-pill badge-<?= $badge ?>" style="font-size:.65rem"><?= ucfirst($ph['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:.3rem">
                <a href="<?= base_url('admin/billing/transaction/' . $ph['id']) ?>" class="btn btn-sm btn-outline" title="Details"><i class="fa fa-eye"></i></a>
                <?php if ($ph['status'] === 'paid'): ?>
                <a href="<?= base_url('admin/billing/invoice/' . $ph['id']) ?>" class="btn btn-sm btn-outline" title="Invoice"><i class="fa fa-file-invoice"></i></a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?php if (($totalPages ?? 1) > 1): ?>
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

<!-- Payment Modal -->
<div class="modal-overlay" id="paymentModal">
  <div class="modal" style="max-width:500px">
    <div class="modal-header">
      <span class="modal-title"><i class="fa fa-lock" style="color:var(--primary)"></i> Secure Payment</span>
      <button class="modal-close" onclick="closeModal('paymentModal')"><i class="fa fa-times"></i></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="pmPaymentId">
      <div id="paymentDetails" style="text-align:center;padding:1rem">
        <div class="spinner" style="margin:0 auto 1rem"></div>
        <p style="color:var(--text-muted)">Loading payment details...</p>
      </div>
    </div>
  </div>
</div>

<style>
.spinner { width:32px;height:32px;border:3px solid rgba(253,90,1,.2);border-top-color:var(--primary);border-radius:50%;animation:spin 1s linear infinite }
@keyframes spin { to { transform: rotate(360deg) } }
</style>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const BASE = '<?= base_url() ?>';

async function openPayment(paymentId) {
  document.getElementById('pmPaymentId').value = paymentId;
  document.getElementById('paymentDetails').innerHTML = `
    <div class="spinner" style="margin:0 auto 1rem"></div>
    <p style="color:var(--text-muted)">Loading payment details...</p>
  `;
  openModal('paymentModal');

  try {
    const response = await fetch(BASE + 'admin/billing/pay/' + paymentId, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
      }
    });
    const data = await response.json();
    if (!data.success) throw new Error(data.error || 'Failed to load payment');
    openRazorpayCheckout(data);
  } catch (error) {
    document.getElementById('paymentDetails').innerHTML = `
      <div style="color:var(--danger);text-align:center;padding:1rem">
        <i class="fa fa-triangle-exclamation fa-2x"></i>
        <p style="margin-top:.5rem">${error.message}</p>
      </div>
    `;
  }
}

function openRazorpayCheckout(data) {
  document.getElementById('paymentDetails').innerHTML = `
    <div style="text-align:center;padding:1rem">
      <i class="fa fa-spinner fa-spin fa-2x" style="color:var(--primary)"></i>
      <p style="margin-top:.5rem">Opening secure checkout...</p>
    </div>
  `;

  if (typeof Razorpay === 'undefined') {
    document.getElementById('paymentDetails').innerHTML =
      '<div style="color:var(--danger);text-align:center;padding:1rem">Razorpay checkout could not load. Check your internet connection or ad blocker, then retry.</div>';
    return;
  }
  if (!data.key_id) {
    document.getElementById('paymentDetails').innerHTML =
      '<div style="color:var(--danger);text-align:center;padding:1rem">Razorpay is not configured on the server. Add razorpay.key_id and razorpay.key_secret to .env.</div>';
    return;
  }

  const options = {
    key: data.key_id,
    amount: data.amount,
    currency: data.currency,
    name: 'DinoviX',
    description: 'Subscription Payment',
    order_id: data.order_id,
    prefill: data.prefill,
    notes: data.notes,
    theme: { color: '#FD5A01' },
    modal: { ondismiss: function() { closeModal('paymentModal'); } },
    handler: function(response) {
      closeModal('paymentModal');
      showToast('Payment successful! Verifying...', 'success');
      setTimeout(() => location.reload(), 2500);
    }
  };

  const rzp = new Razorpay(options);
  rzp.on('payment.failed', function(response) {
    document.getElementById('paymentDetails').innerHTML = `
      <div style="color:var(--danger);text-align:center;padding:1rem">
        <i class="fa fa-triangle-exclamation fa-2x"></i>
        <p style="margin-top:.5rem">Payment failed: ${response.error?.description || 'Please try again'}</p>
        <button class="btn btn-primary" onclick="openPayment(${document.getElementById('pmPaymentId').value})" style="margin-top:1rem">Try Again</button>
      </div>
    `;
  });
  rzp.open();
}
</script>
<?php $this->endSection(); ?>