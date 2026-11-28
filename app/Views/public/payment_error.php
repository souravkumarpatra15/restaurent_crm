<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($pageTitle) ?> — DinoviX</title>
  <meta name="theme-color" content="#EF4444">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="<?= base_url('images/favicon.png') ?>">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0 }
    :root { --primary: #FF6B35; --danger: #EF4444; --sidebar: #1A202C; --border: #E2E8F0; --radius: 14px; --font: 'Plus Jakarta Sans', sans-serif }
    body {
      font-family: var(--font);
      min-height: 100vh;
      background: linear-gradient(160deg, #FEF2F2 0%, #FECACA 100%);
      display: flex; align-items: center; justify-content: center;
      padding: 2rem 1rem; overflow-x: hidden; color: #0F172A;
    }
    .card {
      width: 100%; max-width: 480px;
      background: #fff; border-radius: var(--radius);
      padding: 2.5rem 1.5rem; box-shadow: 0 20px 50px rgba(0,0,0,.15);
      text-align: center;
    }
    .error-icon { width: 80px; height: 80px; border-radius: 50%; background: #FEF2F2; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem }
    .error-icon i { font-size: 2rem; color: var(--danger) }
    h1 { font-size: 1.5rem; font-weight: 800; color: #B91C1C; margin-bottom: .5rem }
    .message { font-size: 1rem; color: #64748B; margin-bottom: 2rem; line-height: 1.6 }
    .btn { width: 100%; padding: .85rem; border: none; border-radius: 10px; background: var(--primary); color: #fff; font: 800 1rem var(--font); cursor: pointer; transition: filter .15s }
    .btn:hover { filter: brightness(1.05) }
    .btn-secondary { background: #E2E8F0; color: #475569; margin-top: .75rem }
    .footer { margin-top: 1.5rem; font-size: .75rem; color: #94A3B8 }
    .footer a { color: var(--primary); text-decoration: none; font-weight: 600 }
  </style>
</head>
<body>
  <div class="card">
    <div class="error-icon"><i class="fa fa-triangle-exclamation"></i></div>
    <h1>Payment Link Error</h1>
    <p class="message"><?= esc($message) ?></p>

    <button class="btn" onclick="history.back()">
      <i class="fa fa-arrow-left"></i> Go Back
    </button>
    <button class="btn btn-secondary" onclick="window.location.href='<?= base_url('login') ?>'">
      <i class="fa fa-sign-in"></i> Login to Dashboard
    </button>

    <div class="footer">
      <p>Need help? Contact <a href="https://wa.me/919593026451" target="_blank">DinoviX Support on WhatsApp</a></p>
      <p><a href="<?= base_url() ?>" target="_blank">DinoviX Restaurant Platform</a></p>
    </div>
  </div>
</body>
</html>