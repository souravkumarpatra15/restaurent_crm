<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem;max-width:800px">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
    <h1 style="font-size:1.25rem;font-weight:800">Create Payment Request</h1>
    <a href="<?= base_url('super/payments') ?>" class="btn btn-sm btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
  </div>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" style="margin-bottom:1rem"><i class="fa fa-circle-exclamation"></i> <?= session()->getFlashdata('error') ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= base_url('super/payments/store') ?>">
    <?= csrf_field() ?>

    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title">Payment Details</span></div>
      <div style="padding:1.5rem">
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Restaurant <span class="req">*</span></label>
            <select class="form-control" name="restaurant_id" required onchange="updateCustomerInfo()">
              <option value="">Select Restaurant</option>
              <?php foreach ($restaurants as $r): ?>
              <option value="<?= $r['id'] ?>" <?= ($selectedRestaurant && $selectedRestaurant['id'] == $r['id']) ? 'selected' : '' ?>
                data-email="<?= esc($r['email']) ?>" data-whatsapp="<?= esc($r['whatsapp'] ?? $r['phone']) ?>" data-name="<?= esc($r['name']) ?>">
                <?= esc($r['name']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Plan <span class="req">*</span></label>
            <select class="form-control" name="plan_id" required id="planSelect" onchange="updateAmount()">
              <option value="">Select Plan</option>
              <?php foreach ($plans as $p): ?>
              <option value="<?= $p['id'] ?>" data-monthly="<?= $p['price_monthly'] ?>" data-yearly="<?= $p['price_yearly'] ?>">
                <?= esc($p['name']) ?> (₹<?= number_format($p['price_monthly']) ?>/mo · ₹<?= number_format($p['price_yearly']) ?>/yr)
              </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Billing Cycle <span class="req">*</span></label>
            <select class="form-control" name="billing_cycle" id="billingCycle" required onchange="updateAmount()">
              <option value="monthly">Monthly</option>
              <option value="quarterly">Quarterly</option>
              <option value="yearly">Yearly</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Amount (₹) <span class="req">*</span></label>
            <input type="number" class="form-control" name="amount" id="amount" step="0.01" min="0" required style="font-size:1.1rem;font-weight:700" placeholder="0.00">
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Due Date <span class="req">*</span></label>
            <input type="date" class="form-control" name="due_date" id="dueDate" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Currency</label>
            <input type="text" class="form-control" value="INR" readonly style="background:var(--bg)">
          </div>
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title">Customer Information</span></div>
      <div style="padding:1.5rem">
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Customer Name <span class="req">*</span></label>
            <input type="text" class="form-control" name="customer_name" id="customerName" required placeholder="Auto-filled from restaurant">
          </div>
          <div class="form-group">
            <label class="form-label">Customer Email</label>
            <input type="email" class="form-control" name="customer_email" id="customerEmail" placeholder="Auto-filled from restaurant">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Customer WhatsApp</label>
          <input type="tel" class="form-control" name="customer_whatsapp" id="customerWhatsApp" placeholder="Auto-filled from restaurant (for WhatsApp reminders)">
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title">Description & Notes</span></div>
      <div style="padding:1.5rem">
        <div class="form-group">
          <label class="form-label">Payment Description</label>
          <textarea class="form-control" name="description" rows="2" placeholder="e.g. Monthly subscription for Premium plan"></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Internal Note (Admin only)</label>
          <textarea class="form-control" name="internal_note" rows="2" placeholder="Internal notes for your team"></textarea>
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title">Notification</span></div>
      <div style="padding:1.5rem">
        <label class="checkbox-wrapper">
          <input type="checkbox" name="send_notification" value="1" id="sendNotification" checked>
          <span class="checkmark"></span>
          Send WhatsApp / Email payment link notification to customer
        </label>
        <p style="font-size:.75rem;color:var(--text-muted);margin-top:.5rem">Requires MSG91 WhatsApp or SMTP email to be configured. The link is always shown after creation, so you can share it manually if sending fails.</p>
        <label class="checkbox-wrapper" style="margin-top:.75rem">
          <input type="checkbox" name="force_new" value="1">
          <span class="checkmark"></span>
          Create a new request even if an active one already exists
        </label>
      </div>
    </div>

    <div style="display:flex;gap:.75rem;justify-content:flex-end">
      <a href="<?= base_url('super/payments') ?>" class="btn btn-outline"><i class="fa fa-times"></i> Cancel</a>
      <button type="submit" class="btn btn-success"><i class="fa fa-paper-plane"></i> Create & Send</button>
    </div>
  </form>
</div>

<style>
.checkbox-wrapper { display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.85rem }
.checkbox-wrapper input { position:absolute;opacity:0 }
.checkmark { width:20px;height:20px;border:1.5px solid var(--border);border-radius:6px;background:#F8FAFC;position:relative;transition:all .15s }
.checkbox-wrapper input:checked + .checkmark { background:var(--primary);border-color:var(--primary) }
.checkbox-wrapper input:checked + .checkmark::after { content:'\f00c';font-family:"Font Awesome 6 Free";font-weight:900;color:#fff;position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-size:.7rem }
</style>

<script>
function updateCustomerInfo() {
  const select = document.querySelector('select[name="restaurant_id"]');
  const option = select.options[select.selectedIndex];
  if (option && option.value) {
    document.getElementById('customerName').value = option.dataset.name || '';
    document.getElementById('customerEmail').value = option.dataset.email || '';
    document.getElementById('customerWhatsApp').value = option.dataset.whatsapp || '';
  }
}

function updateAmount() {
  const planSelect = document.getElementById('planSelect');
  const cycleSelect = document.getElementById('billingCycle');
  const amountInput = document.getElementById('amount');

  const option = planSelect.options[planSelect.selectedIndex];
  if (option && option.value) {
    let price = cycleSelect.value === 'yearly' ? option.dataset.yearly : option.dataset.monthly;
    if (cycleSelect.value === 'quarterly') price = parseFloat(price) * 3;
    amountInput.value = parseFloat(price).toFixed(2);
  }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
  updateCustomerInfo();
  updateAmount();
});
</script>
<?php $this->endSection(); ?>