<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
    <h1 style="font-size:1.25rem;font-weight:800">Billing History</h1>
    <a href="<?= base_url('admin/billing') ?>" class="btn btn-sm btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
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

  <!-- Payment History Table -->
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fa fa-history" style="color:var(--primary)"></i> All Payments (<?= count($paymentHistory) ?>)</span></div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <thead>
          <tr><th>Date</th><th>Plan</th><th>Cycle</th><th>Method</th><th>Reference</th><th>Amount</th><th>Period</th><th style="width:100px">Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($paymentHistory)): ?>
          <tr><td colspan="8"><div class="empty-state" style="padding:2rem"><i class="fa fa-inbox"></i><p>No payment history found</p></div></td></tr>
          <?php else: foreach ($paymentHistory as $ph): ?>
          <tr>
            <td><?= $ph['paid_at'] ? date('d M Y', strtotime($ph['paid_at'])) : date('d M Y', strtotime($ph['created_at'])) ?></td>
            <td><?= esc($ph['plan_name'] ?? '—') ?></td>
            <td style="text-transform:capitalize"><?= esc($ph['billing_cycle']) ?></td>
            <td style="text-transform:capitalize"><?= esc(str_replace('_', ' ', $ph['payment_method'])) ?></td>
            <td style="color:var(--text-muted);font-size:.7rem"><?= esc($ph['payment_reference'] ?? '—') ?></td>
            <td style="font-weight:700;color:var(--success)">₹<?= number_format($ph['amount'], 2) ?></td>
            <td style="font-size:.75rem"><?= $ph['period_start'] ? date('d M Y', strtotime($ph['period_start'])) . ' - ' . date('d M Y', strtotime($ph['period_end'])) : '—' ?></td>
            <td>
              <div style="display:flex;gap:.3rem">
                <a href="<?= base_url('admin/billing/invoice/' . $ph['id']) ?>" class="btn btn-sm btn-outline" title="Download Invoice"><i class="fa fa-file-invoice"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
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
  .spinner { width:32px;height:32px;border:3px solid rgba(255,107,53,.2);border-top-color:var(--primary);border-radius:50%;animation:spin 1s linear infinite }
  @keyframes spin { to { transform: rotate(360deg) } }
  </style>

  <script>
  const BASE = '<?= base_url() ?>';
  const RAZORPAY_KEY_ID = '<?= env('razorpay.key_id') ?>';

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
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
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