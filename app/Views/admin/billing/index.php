<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem">

  <!-- Subscription Status Card -->
  <div class="card" style="margin-bottom:1.5rem;border-left:4px solid <?= $isTrial ? '#F59E0B' : ($daysLeft !== null && $daysLeft <= 0 ? '#EF4444' : '#22C55E') ?>">
    <div class="card-body" style="padding:1.25rem 1.5rem">
      <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;justify-content:space-between">
        <div style="display:flex;gap:.75rem;align-items:center;min-width:220px">
          <div style="width:44px;height:44px;border-radius:12px;background:#F1F5F9;display:flex;align-items:center;justify-content:center">
            <i class="fa fa-<?= $isTrial ? 'clock' : 'crown' ?>" style="color:var(--primary);font-size:1.2rem"></i>
          </div>
          <div>
            <div style="font-weight:800;font-size:.95rem">Current Plan: <strong><?= esc($plan['name'] ?? 'Unknown') ?></strong></div>
            <div style="font-size:.75rem;color:#64748B;margin-top:.15rem">
              Status: <strong style="text-transform:none;color:<?= $isTrial ? '#F59E0B' : ($daysLeft !== null && $daysLeft <= 0 ? '#EF4444' : '#22C55E') ?>">
                <?= $isTrial ? 'Free Trial' : ucfirst($restaurant['subscription_status']) ?>
              </strong>
              <?php if ($isTrial && $trialDaysLeft !== null): ?>
                · <strong><?= $trialDaysLeft > 0 ? $trialDaysLeft . ' day(s) left' : 'Expired' ?></strong>
              <?php elseif (!$isTrial && $daysLeft !== null): ?>
                · <strong><?= $daysLeft > 0 ? $daysLeft . ' day(s) left' : ($daysLeft === 0 ? 'Expires today' : 'Expired ' . abs($daysLeft) . ' day(s) ago') ?></strong>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
          <div style="background:#F8FAFC;border:1px solid var(--border);border-radius:10px;padding:.75rem 1rem;min-width:140px;text-align:center">
            <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase">Amount Paid</div>
            <div style="font-size:.85rem;font-weight:800;color:var(--success);margin-top:.2rem">₹<?= number_format($amountPaid ?? 0, 2) ?></div>
          </div>
          <div style="background:#F8FAFC;border:1px solid var(--border);border-radius:10px;padding:.75rem 1rem;min-width:140px;text-align:center">
            <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase">Billing Cycle</div>
            <div style="font-size:.85rem;font-weight:800;color:var(--primary);margin-top:.2rem"><?= ucfirst($restaurant['billing_cycle']) ?></div>
          </div>
          <div style="background:#F8FAFC;border:1px solid var(--border);border-radius:10px;padding:.75rem 1rem;min-width:140px;text-align:center">
            <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase">Next Billing</div>
            <div style="font-size:.85rem;font-weight:800;margin-top:.2rem">
              <?= $renewalDaysLeft !== null && $renewalDaysLeft > 0 ? date('d M Y', strtotime($restaurant['next_billing_date'])) : ($renewalDaysLeft === 0 ? 'Today' : '—') ?>
            </div>
          </div>
          <?php if (!$isTrial && in_array($restaurant['subscription_status'], ['active', 'trial', 'expired'])): ?>
          <a href="<?= base_url('admin/billing/history') ?>" class="btn btn-sm btn-outline" style="display:flex;align-items:center;gap:.4rem;height:38px">
            <i class="fa fa-history"></i> History
          </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Pending Payments -->
  <?php if (!empty($pendingPayments)): ?>
  <div class="card" style="margin-bottom:1.5rem;border-left:4px solid #F59E0B">
    <div class="card-header" style="display:flex;align-items:center;justify-content:space-between">
      <span class="card-title"><i class="fa fa-clock" style="color:var(--warning)"></i> Pending Payments (<?= count($pendingPayments) ?>)</span>
    </div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <thead>
          <tr><th>Plan</th><th>Amount</th><th>Cycle</th><th>Due Date</th><th>Status</th><th style="width:140px">Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($pendingPayments as $pp):
            $daysUntilDue = $pp['due_date'] ? ceil((strtotime($pp['due_date']) - time()) / 86400) : null;
            $isOverdue = $daysUntilDue !== null && $daysUntilDue < 0;
          ?>
          <tr style="<?= $isOverdue ? 'background:#FEF2F2' : '' ?>">
            <td><strong><?= esc($pp['plan_name'] ?? 'N/A') ?></strong></td>
            <td style="font-weight:700;color:var(--primary)"><?= esc($pp['currency_symbol'] ?? '₹') ?><?= number_format($pp['amount'], 2) ?></td>
            <td style="text-transform:capitalize"><?= esc($pp['billing_cycle']) ?></td>
            <td style="<?= $isOverdue ? 'color:var(--danger);font-weight:600' : '' ?>">
              <?= $pp['due_date'] ? date('d M Y', strtotime($pp['due_date'])) : '—' ?>
              <?php if ($daysUntilDue !== null && $daysUntilDue <= 3 && $daysUntilDue >= 0): ?>
              <span class="badge-pill badge-<?= $daysUntilDue === 0 ? 'danger' : 'warning' ?>" style="font-size:.6rem;margin-left:.3rem"><?= $daysUntilDue === 0 ? 'Today' : $daysUntilDue . 'd' ?></span>
              <?php elseif ($isOverdue): ?>
              <span class="badge-pill badge-danger" style="font-size:.6rem;margin-left:.3rem">Overdue</span>
              <?php endif; ?>
            </td>
            <td><span class="badge-pill badge-warning"><?= ucfirst(str_replace('_', ' ', $pp['status'])) ?></span></td>
            <td>
              <button onclick="openPayment(<?= $pp['id'] ?>)" class="btn btn-sm btn-primary" style="width:100%">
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

  <!-- Renewal Alert -->
  <?php if (!$isTrial && $renewalDaysLeft !== null && $renewalDaysLeft <= 7 && $renewalDaysLeft >= 0): ?>
  <div class="alert alert-warning" style="margin-bottom:1.5rem;display:flex;flex-wrap:wrap;gap:.5rem;align-items:center">
    <span><i class="fa fa-triangle-exclamation"></i> <strong>Subscription renews in <?= $renewalDaysLeft ?> day(s)</strong> on <?= date('d M Y', strtotime($restaurant['next_billing_date'])) ?>.</span>
    <a href="<?= base_url('admin/billing/history') ?>" class="btn btn-sm btn-outline" style="flex-shrink:0">View History</a>
  </div>
  <?php endif; ?>

  <!-- Payment History -->
  <div class="card">
    <div class="card-header" style="display:flex;align-items:center;justify-content:space-between">
      <span class="card-title"><i class="fa fa-history" style="color:var(--primary)"></i> Recent Payment History</span>
      <a href="<?= base_url('admin/billing/history') ?>" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <thead>
          <tr><th>Date</th><th>Plan</th><th>Cycle</th><th>Method</th><th>Reference</th><th>Amount</th><th>Period</th><th style="width:110px">Invoice</th></tr>
        </thead>
        <tbody>
          <?php if (empty($paymentHistory)): ?>
          <tr><td colspan="8"><div class="empty-state" style="padding:2rem"><i class="fa fa-inbox"></i><p>No payment history yet</p></div></td></tr>
          <?php else: foreach (array_slice($paymentHistory, 0, 10) as $ph): ?>
          <tr>
            <td><?= $ph['paid_at'] ? date('d M Y', strtotime($ph['paid_at'])) : date('d M Y', strtotime($ph['created_at'])) ?></td>
            <td><?= esc($ph['plan_name'] ?? '—') ?></td>
            <td style="text-transform:capitalize"><?= esc($ph['billing_cycle'] ?? 'monthly') ?></td>
            <td style="text-transform:capitalize"><?= esc(str_replace('_', ' ', $ph['payment_method'])) ?></td>
            <td style="color:var(--text-muted);font-size:.7rem"><?= esc($ph['payment_reference'] ?? '—') ?></td>
            <td style="font-weight:700;color:var(--success)">₹<?= number_format($ph['amount'], 2) ?></td>
            <td style="font-size:.75rem"><?= $ph['period_start'] ? date('d M', strtotime($ph['period_start'])) . ' - ' . date('d M', strtotime($ph['period_end'])) : '—' ?></td>
            <td>
              <div style="display:flex;gap:.3rem">
                <a href="<?= base_url('admin/billing/transaction/' . $ph['id']) ?>" class="btn btn-sm btn-outline" style="font-size:.7rem;padding:.25rem .5rem" title="Details"><i class="fa fa-eye"></i></a>
                <?php if ($ph['status'] === 'paid'): ?>
                <a href="<?= base_url('admin/billing/invoice/' . $ph['id']) ?>" class="btn btn-sm btn-outline" style="font-size:.7rem;padding:.25rem .5rem" title="Invoice"><i class="fa fa-file-invoice"></i></a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Plan Limits -->
  <?php if (!empty($plan)): ?>
  <div class="card" style="margin-top:1.5rem">
    <div class="card-header"><span class="card-title"><i class="fa fa-cubes" style="color:var(--primary)"></i> Plan Features & Limits</span></div>
    <div style="padding:1rem;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem">
      <div style="background:#F8FAFC;border-radius:8px;padding:.75rem">
        <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase">Branches</div>
        <div style="font-size:1.2rem;font-weight:800"><?= $plan['max_branches'] < 0 ? '∞' : $plan['max_branches'] ?></div>
      </div>
      <div style="background:#F8FAFC;border-radius:8px;padding:.75rem">
        <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase">Staff Users</div>
        <div style="font-size:1.2rem;font-weight:800"><?= $plan['max_users'] < 0 ? '∞' : $plan['max_users'] ?></div>
      </div>
      <div style="background:#F8FAFC;border-radius:8px;padding:.75rem">
        <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase">Menu Items</div>
        <div style="font-size:1.2rem;font-weight:800"><?= $plan['max_menu_items'] < 0 ? '∞' : $plan['max_menu_items'] ?></div>
      </div>
      <div style="background:#F8FAFC;border-radius:8px;padding:.75rem">
        <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase">Tables</div>
        <div style="font-size:1.2rem;font-weight:800"><?= $plan['max_tables'] < 0 ? '∞' : $plan['max_tables'] ?></div>
      </div>
      <div style="background:#F8FAFC;border-radius:8px;padding:.75rem;grid-column:1/-1">
        <div style="font-size:.65rem;color:#64748B;font-weight:700;text-transform:uppercase;margin-bottom:.5rem">Enabled Features</div>
        <div style="display:flex;flex-wrap:wrap;gap:.4rem">
          <?php
          $features = [
              'allow_thermal_print' => 'Thermal Print',
              'allow_kot_print' => 'KOT Print',
              'allow_kitchen_display' => 'Kitchen Display',
              'allow_staff_mgmt' => 'Staff Mgmt',
              'allow_advanced_billing' => 'Adv. Billing',
              'allow_upi_qr' => 'UPI QR',
              'allow_online_ordering' => 'Online Ordering',
              'allow_loyalty' => 'Loyalty',
              'allow_reports_advanced' => 'Adv. Reports',
              'allow_api_access' => 'API Access',
              'allow_whitelabel' => 'White Label',
              'allow_custom_domain' => 'Custom Domain',
          ];
          foreach ($features as $key => $label):
            if (!empty($plan[$key])):
          ?>
          <span class="badge-pill badge-primary" style="font-size:.7rem"><?= $label ?></span>
          <?php endif; endforeach; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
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
.spinner { width:32px;height:32px;border:3px solid rgba(255,107,53,.2);border-top-color:var(--primary);border-radius:50%;animation:spin 1s linear infinite }
@keyframes spin { to { transform: rotate(360deg) } }
</style>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const BASE = '<?= base_url() ?>';
const RAZORPAY_KEY_ID = '<?= esc($razorpayKeyId) ?>';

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

    if (!data.success) {
      throw new Error(data.error || 'Failed to load payment');
    }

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
    theme: { color: '#FF6B35' },
    modal: {
      ondismiss: function() {
        closeModal('paymentModal');
      }
    },
    handler: function(response) {
      closeModal('paymentModal');
      showToast('Payment successful! Verifying...', 'success');
      setTimeout(() => location.reload(), 2000);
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