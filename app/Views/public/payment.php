<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($pageTitle) ?> — DinoviX</title>
  <meta name="theme-color" content="#0B1E3D">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="<?= base_url('images/favicon.png') ?>">
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0 }
    :root { --primary: #FD5A01; --navy: #0B1E3D; --success: #10B981; --danger: #EF4444; --warning: #F59E0B; --border: #E2E8F0; --radius: 14px; --font: 'Plus Jakarta Sans', sans-serif }
    body {
      font-family: var(--font);
      min-height: 100vh;
      background: linear-gradient(160deg, #F8FAFC 0%, #E2E8F0 100%);
      display: flex; align-items: center; justify-content: center;
      padding: 2rem 1rem; overflow-x: hidden; color: #0F172A;
    }
    .card { width: 100%; max-width: 520px; background: #fff; border-radius: var(--radius); padding: 2rem 1.5rem; box-shadow: 0 20px 50px rgba(0,0,0,.15) }
    .logo { text-align: center; margin-bottom: 1.5rem }
    .logo i { font-size: 2.5rem; color: var(--primary) }
    .logo h1 { font-size: 1.4rem; font-weight: 800; margin-top: .5rem; color: var(--navy) }
    .logo p { font-size: .9rem; color: #64748B; margin-top: .25rem }
    .restaurant-info { background: #F8FAFC; border: 1px solid var(--border); border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; text-align: center }
    .restaurant-name { font-size: 1.1rem; font-weight: 700; color: var(--navy); margin-bottom: .25rem }
    .restaurant-meta { font-size: .75rem; color: #64748B; display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap }
    .plan-card { border: 1.5px solid var(--border); border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; background: #F8FAFC }
    .plan-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: .5rem }
    .plan-name { font-size: 1rem; font-weight: 700; color: var(--navy) }
    .plan-cycle { font-size: .7rem; font-weight: 700; text-transform: uppercase; color: var(--primary); background: #FFF4EF; padding: .15rem .5rem; border-radius: 20px }
    .plan-details { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; font-size: .8rem; color: #475569 }
    .plan-details div { display: flex; flex-direction: column }
    .plan-details label { font-size: .65rem; font-weight: 700; text-transform: uppercase; color: #94A3B8; margin-bottom: .15rem }
    .amount-display { text-align: center; padding: 1.25rem; background: linear-gradient(135deg, #FFF4EF 0%, #FFE8E0 100%); border-radius: 12px; margin-bottom: 1.5rem }
    .amount-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; color: var(--primary); margin-bottom: .35rem }
    .amount-value { font-size: 2.5rem; font-weight: 800; color: var(--navy) }
    .due-date { font-size: .85rem; color: #64748B; text-align: center; margin-bottom: 1.5rem }
    .due-date.warning { color: var(--warning); font-weight: 600 }
    .due-date.danger { color: var(--danger); font-weight: 700 }
    .btn { width: 100%; padding: .85rem; border: none; border-radius: 10px; background: var(--primary); color: #fff; font: 800 1rem var(--font); cursor: pointer; transition: transform .1s, filter .15s, background .15s; display: flex; align-items: center; justify-content: center; gap: .5rem }
    .btn:hover:not(:disabled) { filter: brightness(1.08) }
    .btn:active:not(:disabled) { transform: scale(.985) }
    .btn:disabled { opacity: .6; cursor: not-allowed }
    .btn-secondary { background: #E2E8F0; color: #475569 }
    .btn-secondary:hover:not(:disabled) { background: #CBD5E1 }
    .security { text-align: center; margin-top: 1.5rem; font-size: .7rem; color: #94A3B8 }
    .security i { color: var(--success) }
    .footer { text-align: center; margin-top: 1.5rem; font-size: .75rem; color: #94A3B8 }
    .footer a { color: var(--primary); text-decoration: none; font-weight: 600 }
    .loading { display: none; align-items: center; justify-content: center; gap: .5rem }
    .spinner { width: 20px; height: 20px; border: 2px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: spin 1s linear infinite }
    @keyframes spin { to { transform: rotate(360deg) } }
    .alert { padding: .75rem 1rem; border-radius: 10px; font-size: .8rem; margin-bottom: 1rem; display: none }
    .alert.error { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; display: block }
    .ref { font-family: monospace; font-size: .7rem; color: #94A3B8; text-align: center; margin-top: .75rem; word-break: break-all }
    @media (max-width: 480px) { .card { padding: 1.5rem 1rem } .amount-value { font-size: 2rem } }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">
      <i class="fa fa-utensils"></i>
      <h1>DinoviX</h1>
      <p>Restaurant Management Platform</p>
    </div>

    <div class="alert error" id="errorBox"></div>

    <div class="restaurant-info">
      <div class="restaurant-name"><?= esc($restaurant['name'] ?? 'Restaurant') ?></div>
      <div class="restaurant-meta">
        <span><i class="fa fa-building"></i> <?= esc($request['restaurant_name'] ?? '') ?></span>
        <span><i class="fa fa-calendar"></i> <?= esc(ucfirst($request['billing_cycle'])) ?></span>
      </div>
    </div>

    <div class="plan-card">
      <div class="plan-header">
        <span class="plan-name"><?= esc($plan['name'] ?? $request['plan_name'] ?? 'Subscription Plan') ?></span>
        <span class="plan-cycle"><?= esc(ucfirst($request['billing_cycle'])) ?></span>
      </div>
      <div class="plan-details">
        <div>
          <label>Billing Duration</label>
          <span><?= esc(ucfirst($request['billing_cycle'])) ?> subscription</span>
        </div>
        <div>
          <label>Due Date</label>
          <span><?= $request['due_date'] ? date('d M Y', strtotime($request['due_date'])) : '—' ?></span>
        </div>
      </div>
    </div>

    <div class="amount-display">
      <div class="amount-label">Amount Payable</div>
      <div class="amount-value"><?= esc($currencySymbol) ?><?= number_format($request['amount'], 2) ?></div>
    </div>

    <?php
    $daysLeft = $request['due_date'] ? ceil((strtotime($request['due_date']) - time()) / 86400) : null;
    $dueClass = ''; $dueText = '';
    if ($daysLeft !== null) {
        if ($daysLeft < 0) { $dueClass = 'danger'; $dueText = 'Overdue by ' . abs($daysLeft) . ' day(s)'; }
        elseif ($daysLeft === 0) { $dueClass = 'danger'; $dueText = 'Payment due today!'; }
        elseif ($daysLeft <= 3) { $dueClass = 'warning'; $dueText = 'Payment due in ' . $daysLeft . ' day(s)'; }
        else { $dueText = 'Payment due on ' . date('d M Y', strtotime($request['due_date'])); }
    }
    ?>
    <div class="due-date <?= $dueClass ?>"><?= esc($dueText) ?></div>

    <?php if (empty($razorpayReady)): ?>
      <div class="alert error" style="display:block">
        <i class="fa fa-triangle-exclamation"></i>
        Online payment is temporarily unavailable. Please contact DinoviX support or try again later.
      </div>
    <?php endif; ?>

    <button class="btn" id="payBtn" onclick="initiatePayment()" <?= empty($razorpayReady) ? 'disabled' : '' ?>>
      <i class="fa fa-lock"></i> Pay Securely with Razorpay
    </button>

    <div class="security">
      <i class="fa fa-shield-alt"></i> Your payment is secured by Razorpay. We don't store your card details.
    </div>

    <?php if (!empty($request['id'])): ?>
    <div class="ref">Payment reference: PR-<?= str_pad($request['id'], 6, '0', STR_PAD_LEFT) ?></div>
    <?php endif; ?>

    <div class="footer">
      Powered by <strong>DinoviX</strong> — Restaurant SaaS Platform
    </div>
  </div>

  <script>
    const PAYMENT_TOKEN = '<?= esc($token ?? '') ?>';
    const BASE_URL = '<?= base_url() ?>';
    const RAZORPAY_KEY_ID = '<?= esc($razorpayKeyId) ?>';

    function showError(msg) {
      const box = document.getElementById('errorBox');
      box.textContent = msg;
      box.className = 'alert error';
      const btn = document.getElementById('payBtn');
      if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-lock"></i> Pay Securely with Razorpay'; }
    }

    async function initiatePayment() {
      const btn = document.getElementById('payBtn');
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner"></span> Loading checkout...';

      try {
        const response = await fetch(BASE_URL + 'payment/' + PAYMENT_TOKEN + '/checkout', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await response.json();
        if (!data.success) throw new Error(data.error || 'Failed to initiate payment');
        openRazorpayCheckout(data);
      } catch (error) {
        showError(error.message);
      }
    }

    function openRazorpayCheckout(data) {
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
        modal: {
          ondismiss: function() {
            window.location.href = BASE_URL + 'payment/' + PAYMENT_TOKEN + '/cancel';
          }
        },
        handler: function(response) {
          // Never trust this alone — the webhook verifies and activates.
          window.location.href = BASE_URL + 'payment/' + PAYMENT_TOKEN + '/success';
        }
      };

      const rzp = new Razorpay(options);
      rzp.on('payment.failed', function(response) {
        showError('Payment failed: ' + (response.error?.description || 'Please try again'));
      });
      rzp.open();
    }
  </script>
</body>
</html>