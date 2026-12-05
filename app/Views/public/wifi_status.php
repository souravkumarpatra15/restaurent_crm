<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<title>Wi-Fi status — <?= esc($table['restaurant_name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--p:<?= esc($table['theme_color'] ?? '#FF6B35') ?>;--font:'Plus Jakarta Sans',system-ui,sans-serif;--border:#E8EDF2}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font);background:#F8FAFC;color:#0F172A;min-height:100vh;-webkit-font-smoothing:antialiased}
.wrap{max-width:460px;margin:0 auto;padding:1.25rem 1rem 3rem}
.brand{display:flex;align-items:center;gap:.75rem;margin-bottom:1.25rem}
.brand-logo{width:46px;height:46px;border-radius:13px;background:var(--p);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.25rem;flex-shrink:0}
.brand-name{font-weight:900;font-size:1.05rem;line-height:1.2}
.brand-sub{font-size:.72rem;color:#94A3B8;margin-top:.15rem}
.card{background:#fff;border:1.5px solid var(--border);border-radius:16px;padding:1.15rem;margin-bottom:1rem}
.status-hero{text-align:center;padding:1.5rem 1.15rem}
.ring{width:92px;height:92px;border-radius:50%;margin:0 auto .85rem;display:flex;align-items:center;justify-content:center;font-size:2.1rem;background:#F1F5F9;color:#94A3B8;transition:all .3s}
.ring.active{background:#F0FDF4;color:#15803D;box-shadow:0 0 0 8px #DCFCE7}
.ring.expired,.ring.disconnected,.ring.blocked,.ring.failed,.ring.unavailable{background:#FEF2F2;color:#B91C1C}
h1{font-size:1.15rem;font-weight:900}
.sub{font-size:.78rem;color:#64748B;margin-top:.35rem;line-height:1.5}
.timer{font-size:2rem;font-weight:900;letter-spacing:-.02em;margin:.85rem 0 .15rem;font-variant-numeric:tabular-nums}
.timer-label{font-size:.68rem;font-weight:800;color:#94A3B8;text-transform:uppercase;letter-spacing:.08em}
.note{display:flex;gap:.55rem;align-items:flex-start;font-size:.76rem;line-height:1.5;border-radius:11px;padding:.75rem .85rem;margin-top:1rem}
.note.info{background:#EFF6FF;color:#1D4ED8}
.note.warn{background:#FFFBEB;color:#92400E}
.note.err{background:#FEF2F2;color:#B91C1C}
.note.ok{background:#F0FDF4;color:#15803D}
.note i{margin-top:.15rem}
.row{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.6rem 0;border-bottom:1px solid #F1F5F9;font-size:.8rem}
.row:last-child{border-bottom:none}
.row .k{color:#94A3B8;font-weight:700}
.row .v{font-weight:800;text-align:right;word-break:break-all}
.badge{display:inline-flex;align-items:center;gap:.3rem;font-size:.68rem;font-weight:900;padding:.22rem .6rem;border-radius:20px;text-transform:uppercase;letter-spacing:.04em}
.badge.active{background:#DCFCE7;color:#15803D}
.badge.down{background:#FEF2F2;color:#B91C1C}
.badge.unknown{background:#F1F5F9;color:#64748B}
.btn{display:flex;align-items:center;justify-content:center;gap:.5rem;width:100%;padding:.85rem 1.25rem;border-radius:12px;border:none;font-family:var(--font);font-weight:800;font-size:.9rem;cursor:pointer;text-decoration:none;margin-top:.75rem}
.btn-primary{background:var(--p);color:#fff}
.btn-outline{background:#fff;color:#64748B;border:1.5px solid var(--border)}
.btn-danger{background:#FEF2F2;color:#B91C1C;border:1.5px solid #FECACA}
.muted{font-size:.7rem;color:#94A3B8;text-align:center;margin-top:1rem;line-height:1.5}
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

  <div class="card status-hero">
    <div class="ring <?= esc($session['status']) ?>" id="ring">
      <i class="fa <?= $session['status'] === 'active' ? 'fa-wifi' : 'fa-circle-xmark' ?>"></i>
    </div>
    <h1 id="statusTitle"><?= $session['status'] === 'active' ? 'You are authorised' : 'Session ended' ?></h1>
    <p class="sub" id="statusSub">
      <?= $session['status'] === 'active'
            ? 'Your guest Wi-Fi access is active.'
            : 'This Wi-Fi session is no longer active. Scan the table QR again or ask staff for a new voucher.' ?>
    </p>

    <?php if ($session['status'] === 'active'): ?>
    <div class="timer" id="timer">--:--</div>
    <div class="timer-label">Time remaining</div>
    <?php endif; ?>

    <div class="note info" id="networkNote" style="text-align:left">
      <i class="fa fa-circle-info"></i>
      <span id="networkNoteText">Authorised. If your phone is not online yet, join the Wi-Fi network and complete the network sign-in page if prompted.</span>
    </div>
  </div>

  <div class="card">
    <div class="row"><span class="k">Network</span><span class="v"><?= esc($settings['ssid'] ?: 'Guest Wi-Fi') ?></span></div>
    <div class="row"><span class="k">Session</span><span class="v"><?= esc($session['session_ref']) ?></span></div>
    <div class="row"><span class="k">Started</span><span class="v"><?= esc($session['started_at'] ?: '—') ?></span></div>
    <div class="row"><span class="k">Expires</span><span class="v" id="expiresAt"><?= esc($session['expires_at'] ?: '—') ?></span></div>
    <div class="row">
      <span class="k">Controller</span>
      <span class="v"><span class="badge unknown" id="ctrlBadge">checking…</span></span>
    </div>
  </div>

  <?php if ($session['status'] === 'active'): ?>
  <form method="POST" action="<?= base_url('wifi/table/' . $token . '/session/' . $ref . '/disconnect') ?>">
    <?= csrf_field() ?>
    <button class="btn btn-danger" type="submit"><i class="fa fa-right-from-bracket"></i> End my Wi-Fi session</button>
  </form>
  <?php endif; ?>

  <a class="btn btn-primary" href="<?= base_url('menu/table/' . $token) ?>"><i class="fa fa-utensils"></i> Back to menu &amp; order</a>
  <p class="muted">This page refreshes automatically. Closing the page does not end your session.</p>
</div>

<script>
const STATUS_URL = '<?= base_url('wifi/table/' . $token . '/session/' . $ref . '/status') ?>';
const POLL_MS = <?= (int) (config('Wifi')->sessionPollSeconds) * 1000 ?>;
let remaining = <?= $session['status'] === 'active' && $session['expires_at'] ? max(0, strtotime($session['expires_at']) - time()) : 0 ?>;
let ended = <?= $session['status'] === 'active' ? 'false' : 'true' ?>;

function fmt(sec) {
  sec = Math.max(0, sec);
  const h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
  return (h > 0 ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
}

function paint() {
  const t = document.getElementById('timer');
  if (t && !ended) t.textContent = fmt(remaining);
}

function markEnded(message) {
  ended = true;
  const ring = document.getElementById('ring');
  if (ring) { ring.className = 'ring expired'; ring.innerHTML = '<i class="fa fa-circle-xmark"></i>'; }
  const title = document.getElementById('statusTitle');
  if (title) title.textContent = 'Session ended';
  const sub = document.getElementById('statusSub');
  if (sub) sub.textContent = message || 'This Wi-Fi session is no longer active. Scan the table QR again or ask staff for a new voucher.';
  const timer = document.getElementById('timer');
  if (timer) timer.style.display = 'none';
}

setInterval(() => { if (!ended && remaining > 0) { remaining--; paint(); } }, 1000);
paint();

async function poll() {
  try {
    const res = await fetch(STATUS_URL, {headers: {'Accept': 'application/json'}});
    const data = await res.json();
    if (!data.ok) return;

    if (data.status !== 'active') {
      markEnded(data.network_note);
    } else if (typeof data.remaining_seconds === 'number') {
      remaining = data.remaining_seconds;
      paint();
    }

    const badge = document.getElementById('ctrlBadge');
    if (badge) {
      const state = data.controller_state || 'unknown';
      badge.className = 'badge ' + (state === 'up' ? 'active' : (state === 'down' ? 'down' : 'unknown'));
      badge.textContent = state === 'up' ? 'Online' : (state === 'down' ? 'Unreachable' : 'Not monitored');
    }

    const note = document.getElementById('networkNote');
    const noteText = document.getElementById('networkNoteText');
    if (note && noteText && data.network_note) {
      note.className = 'note ' + (data.controller_state === 'down' ? 'warn' : (data.status === 'active' ? 'info' : 'err'));
      noteText.textContent = data.network_note;
    }

    if (data.expires_at) {
      const el = document.getElementById('expiresAt');
      if (el) el.textContent = data.expires_at;
    }
  } catch (e) {
    /* transient network error — keep showing the last known state */
  }
}

setInterval(poll, POLL_MS);
poll();
</script>
</body>
</html>
