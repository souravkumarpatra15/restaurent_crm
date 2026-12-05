<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<title>Guest Wi-Fi — <?= esc($table['restaurant_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--p:<?= esc($table['theme_color'] ?? '#FF6B35') ?>;--p2:<?= esc($table['theme_color'] ?? '#FF6B35') ?>22;--font:'Plus Jakarta Sans',system-ui,sans-serif;--border:#E8EDF2}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font);background:#F8FAFC;color:#0F172A;min-height:100vh;-webkit-font-smoothing:antialiased}
.wrap{max-width:460px;margin:0 auto;padding:1.25rem 1rem 3rem}
.brand{display:flex;align-items:center;gap:.75rem;margin-bottom:1.25rem}
.brand-logo{width:46px;height:46px;border-radius:13px;background:var(--p);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.25rem;flex-shrink:0}
.brand-name{font-weight:900;font-size:1.05rem;line-height:1.2}
.brand-sub{font-size:.72rem;color:#94A3B8;margin-top:.15rem}
.card{background:#fff;border:1.5px solid var(--border);border-radius:16px;padding:1.15rem;margin-bottom:1rem}
.hero-card{background:linear-gradient(135deg,#0F172A,#1E293B);color:#fff;border:none;text-align:center;padding:1.5rem 1.15rem}
.hero-card .ico{width:62px;height:62px;border-radius:50%;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:0 auto .75rem;color:var(--p)}
.hero-card h1{font-size:1.2rem;font-weight:900;letter-spacing:-.01em}
.hero-card p{font-size:.8rem;color:rgba(255,255,255,.65);margin-top:.4rem;line-height:1.5}
.ssid{display:inline-flex;align-items:center;gap:.4rem;background:rgba(255,255,255,.12);padding:.35rem .75rem;border-radius:20px;font-size:.78rem;font-weight:800;margin-top:.75rem}
.note{display:flex;gap:.55rem;align-items:flex-start;font-size:.75rem;line-height:1.5;border-radius:11px;padding:.7rem .8rem;margin-bottom:1rem}
.note.info{background:#EFF6FF;color:#1D4ED8}
.note.warn{background:#FFFBEB;color:#92400E}
.note.err{background:#FEF2F2;color:#B91C1C}
.note.ok{background:#F0FDF4;color:#15803D}
.note i{margin-top:.15rem}
h2{font-size:.78rem;font-weight:900;text-transform:uppercase;letter-spacing:.05em;color:#64748B;margin:0 0 .7rem}
.field{margin-bottom:.85rem}
.label{display:block;font-size:.72rem;font-weight:800;color:#64748B;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.3rem}
.input{width:100%;padding:.7rem .85rem;border:1.5px solid var(--border);border-radius:11px;font-family:var(--font);font-size:.9rem;outline:none;background:#fff;transition:border-color .15s}
.input:focus{border-color:var(--p)}
.input.code{text-transform:uppercase;letter-spacing:.12em;font-weight:800;text-align:center;font-size:1.05rem}
.consent{display:flex;gap:.6rem;align-items:flex-start;font-size:.75rem;color:#64748B;line-height:1.5;margin:.35rem 0 1rem}
.consent input{margin-top:.2rem;accent-color:var(--p);width:16px;height:16px;flex-shrink:0}
.terms{background:#F8FAFC;border-radius:10px;padding:.7rem;font-size:.7rem;color:#64748B;line-height:1.5;max-height:130px;overflow:auto;margin-bottom:.75rem;white-space:pre-wrap}
.btn{display:flex;align-items:center;justify-content:center;gap:.5rem;width:100%;padding:.85rem 1.25rem;border-radius:12px;border:none;font-family:var(--font);font-weight:800;font-size:.9rem;cursor:pointer;text-decoration:none}
.btn-primary{background:var(--p);color:#fff}
.btn-primary:disabled{opacity:.6;cursor:not-allowed}
.btn-outline{background:#fff;color:#64748B;border:1.5px solid var(--border)}
.caps{display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.25rem}
.chip{font-size:.62rem;font-weight:800;padding:.2rem .5rem;border-radius:20px;background:#F1F5F9;color:#64748B}
.chip.on{background:#F0FDF4;color:#15803D}
.chip.off{background:#F8FAFC;color:#CBD5E1;text-decoration:line-through}
.muted{font-size:.72rem;color:#94A3B8;text-align:center;margin-top:1rem;line-height:1.5}
</style>
</head>
<body>
<div class="wrap">

  <div class="brand">
    <div class="brand-logo"><i class="fa fa-wifi"></i></div>
    <div>
      <div class="brand-name"><?= esc($table['restaurant_name']) ?></div>
      <div class="brand-sub"><?= esc($table['branch_name']) ?> · Table <?= esc($table['table_number']) ?></div>
    </div>
  </div>

  <div class="card hero-card">
    <div class="ico"><i class="fa fa-wifi"></i></div>
    <h1>Free guest Wi-Fi</h1>
    <p>Get online while you dine. Your device stays on this network until your session ends.</p>
    <?php if (!empty($settings['ssid'])): ?>
    <div class="ssid"><i class="fa fa-tower-broadcast"></i> <?= esc($settings['ssid']) ?></div>
    <?php endif; ?>
  </div>

  <?php if (!empty($error)): ?>
  <div class="note err"><i class="fa fa-circle-exclamation"></i><span><?= esc($error) ?></span></div>
  <?php endif; ?>

  <?php if (!empty($eligibility) && !$eligibility['allowed']): ?>
  <div class="note warn"><i class="fa fa-triangle-exclamation"></i><span><?= esc($eligibility['reason']) ?></span></div>
  <a class="btn btn-outline" href="<?= base_url('menu/table/' . $token) ?>"><i class="fa fa-arrow-left"></i> Back to menu</a>

  <?php elseif (!$caps->supports(\App\Libraries\Wifi\WifiCapability::AUTHENTICATE)): ?>
  <div class="note info">
    <i class="fa fa-circle-info"></i>
    <span>This network handles sign-in on its own Wi-Fi page. Connect to the network, then complete the sign-in page that appears (or ask staff for the network password).</span>
  </div>
  <a class="btn btn-outline" href="<?= base_url('menu/table/' . $token) ?>"><i class="fa fa-arrow-left"></i> Back to menu</a>

  <?php else: ?>

  <div class="note info">
    <i class="fa fa-circle-info"></i>
    <span>This page authorises your visit. Opening it does <strong>not</strong> connect your phone by itself — join the Wi-Fi network in your phone settings first.</span>
  </div>

  <form class="card" method="POST" action="<?= base_url('wifi/table/' . $token . '/authenticate') ?>">
    <?= csrf_field() ?>

    <?php if (in_array($settings['auth_type'] ?? 'voucher', ['voucher', 'radius'], true)): ?>
    <h2>Voucher code</h2>
    <div class="field">
      <label class="label" for="voucher_code">Enter the code from your receipt or staff</label>
      <input class="input code" id="voucher_code" name="voucher_code" placeholder="DNX-XXXX-XXXX" autocomplete="off" required>
    </div>
    <?php endif; ?>

    <h2>Your details</h2>
    <div class="field">
      <label class="label" for="guest_name">Name (optional)</label>
      <input class="input" id="guest_name" name="guest_name" maxlength="100" placeholder="e.g. Rahul">
    </div>
    <div class="field">
      <label class="label" for="guest_phone">Mobile (optional)</label>
      <input class="input" id="guest_phone" name="guest_phone" maxlength="20" inputmode="tel" placeholder="+91 XXXXX XXXXX">
    </div>

    <?php if (!empty($settings['terms_text']) || !empty($settings['privacy_text'])): ?>
    <div class="terms"><?= esc(trim(($settings['terms_text'] ?? '') . "\n\n" . ($settings['privacy_text'] ?? ''))) ?></div>
    <?php endif; ?>

    <label class="consent">
      <input type="checkbox" name="consent" value="1" required>
      <span>I agree to the terms of use and privacy notice for this guest Wi-Fi.</span>
    </label>

    <button type="submit" class="btn btn-primary">
      <i class="fa fa-bolt"></i> Get Wi-Fi access
    </button>
  </form>

  <div class="card">
    <h2>What this network can do</h2>
    <div class="caps">
      <?php foreach (\App\Libraries\Wifi\WifiCapability::cases() as $cap): ?>
      <span class="chip <?= $caps->supports($cap) ? 'on' : 'off' ?>"><?= esc($cap->label()) ?></span>
      <?php endforeach; ?>
    </div>
    <?php foreach ($caps->notes as $note): ?>
    <p class="muted" style="text-align:left;margin-top:.6rem"><?= esc($note) ?></p>
    <?php endforeach; ?>
    <?php if (!$caps->controllerIntegration): ?>
    <p class="muted" style="text-align:left;margin-top:.6rem">This branch authorises your visit in DinoviX. It does not remotely control the router, so network sign-in may still be required.</p>
    <?php endif; ?>
  </div>

  <?php endif; ?>

  <a class="btn btn-outline" href="<?= base_url('menu/table/' . $token) ?>"><i class="fa fa-utensils"></i> Back to menu &amp; order</a>
  <p class="muted">Need help? Tap the bell on the menu to call a staff member.</p>
</div>
</body>
</html>
