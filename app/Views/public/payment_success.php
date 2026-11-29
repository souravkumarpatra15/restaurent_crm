<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($pageTitle) ?> — DinoviX</title>
  <meta name="theme-color" content="#10B981">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="<?= base_url('images/favicon.png') ?>">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0 }
    :root { --primary: #FF6B35; --success: #10B981; --sidebar: #1A202C; --border: #E2E8F0; --radius: 14px; --font: 'Plus Jakarta Sans', sans-serif }
    body {
      font-family: var(--font);
      min-height: 100vh;
      background: linear-gradient(160deg, #ECFDF5 0%, #D1FAE5 100%);
      display: flex; align-items: center; justify-content: center;
      padding: 2rem 1rem; overflow-x: hidden; color: #0F172A;
    }
    .card {
      width: 100%; max-width: 480px;
      background: #fff; border-radius: var(--radius);
      padding: 2.5rem 1.5rem; box-shadow: 0 20px 50px rgba(0,0,0,.15);
      text-align: center;
    }
    .success-icon { width: 80px; height: 80px; border-radius: 50%; background: var(--success); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; animation: scaleIn .5s ease-out }
    @keyframes scaleIn { from { transform: scale(0) } to { transform: scale(1) } }
    .success-icon i { font-size: 2.5rem; color: #fff }
    h1 { font-size: 1.5rem; font-weight: 800; color: #065F46; margin-bottom: .5rem }
    .subtitle { font-size: 1rem; color: #64748B; margin-bottom: 2rem }
    .details { background: #F8FAFC; border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.5rem; text-align: left }
    .detail-row { display: flex; justify-content: space-between; padding: .5rem 0; border-bottom: 1px solid var(--border) }
    .detail-row:last-child { border-bottom: none }
    .detail-label { font-size: .8rem; color: #64748B }
    .detail-value { font-size: .85rem; font-weight: 700; color: #1E293B }
    .btn { width: 100%; padding: .85rem; border: none; border-radius: 10px; background: var(--success); color: #fff; font: 800 1rem var(--font); cursor: pointer; transition: filter .15s }
    .btn:hover { filter: brightness(1.05) }
    .footer { margin-top: 1.5rem; font-size: .75rem; color: #94A3B8 }
    .footer a { color: var(--primary); text-decoration: none; font-weight: 600 }
  </style>
</head>
<body>
  <div class="card">
    <div class="success-icon"><i class="fa fa-check"></i></div>
    <h1>Payment Successful!</h1>
    <p class="subtitle">Your subscription payment has been received and your subscription is now active.</p>

    <div class="details">
      <div class="detail-row">
        <span class="detail-label">Restaurant</span>
        <span class="detail-value"><?= esc($request['restaurant_name'] ?? 'N/A') ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Plan</span>
        <span class="detail-value"><?= esc($payment['plan_name'] ?? $request['plan_name'] ?? 'N/A') ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Amount Paid</span>
        <span class="detail-value" style="color: var(--success)"><?= esc($request['currency_symbol'] ?? '₹') ?><?= number_format($request['amount'], 2) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Billing Cycle</span>
        <span class="detail-value"><?= esc(ucfirst($request['billing_cycle'])) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Subscription Valid Until</span>
        <span class="detail-value"><?= date('d M Y', strtotime($payment['period_end'] ?? $request['period_end'] ?? date('Y-m-d', strtotime('+1 month')))) ?></span>
      </div>
      <?php if (!empty($payment['payment_reference'])): ?>
      <div class="detail-row">
        <span class="detail-label">Transaction ID</span>
        <span class="detail-value" style="font-family:monospace;font-size:.75rem"><?= esc($payment['payment_reference']) ?></span>
      </div>
      <?php endif; ?>
    </div>

    <a href="<?= base_url('login') ?>" class="btn" target="_blank">
      <i class="fa fa-rocket"></i> Go to Dashboard
    </a>

    <div class="footer">
      <p>You will receive a confirmation on WhatsApp/Email shortly.</p>
      <p><a href="<?= base_url() ?>" target="_blank">DinoviX Restaurant Platform</a></p>
    </div>
  </div>

  <script>
    // Auto-redirect to login after 5 seconds
    setTimeout(() => {
      window.location.href = '<?= base_url('login') ?>';
    }, 5000);
  </script>
</body>
</html>