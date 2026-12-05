<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title><?= $pageTitle ?? 'DinoviX' ?> — <?= $restaurantName ?? session('restaurant_name') ?? 'DinoviX' ?></title>
<meta name="csrf-token" data-name="<?= csrf_token() ?>" content="<?= csrf_hash() ?>">
<meta name="theme-color" content="<?= session('theme_color') ?? '#FF6B35' ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= base_url('css/main.css') ?>">
<link rel="icon" type="image/png" href="<?= base_url('images/favicon.png') ?>">
<?= $styles ?? '' ?>
</head>
<body>
<?php $userRole = session('role_slug') ?? 'guest'; ?>

<!-- Impersonation Bar -->
<?php if (session('impersonating')): ?>
<div style="background:#D69E2E;color:#fff;text-align:center;padding:.5rem 1rem;font-size:.82rem;font-weight:600;position:fixed;top:0;left:0;right:0;z-index:2000;display:flex;align-items:center;justify-content:center;gap:.75rem">
  <i class="fa fa-eye"></i>
  Viewing as: <strong><?= esc(session('restaurant_name')) ?></strong> (Restaurant Admin)
  <a href="<?= base_url('back-to-super') ?>" style="color:#fff;text-decoration:underline;font-weight:700">← Back to Super Admin</a>
</div>
<style>body{padding-top:36px !important}</style>
<?php endif; ?>

<!-- Mobile Header -->
<header class="mobile-header" id="mobileHeader">
  <button class="sidebar-toggle" id="sidebarToggle"><span></span><span></span><span></span></button>
  <div class="mobile-logo">
    <img src="<?= base_url('images/logo2.png') ?>" alt="DinoviX" style="height:28px">
  </div>
  <div class="mobile-actions">
    <?php if (in_array($userRole, ['restaurant_admin','branch_manager','cashier','waiter'])): ?>
    <a href="<?= base_url('pos') ?>" style="width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,.1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.9rem"><i class="fa fa-cash-register"></i></a>
    <?php endif; ?>
    <button class="btn-notif" id="notifBtn" onclick="toggleNotifPanel()">
      <i class="fa fa-bell"></i>
      <span class="badge" id="notifCount" style="display:none">0</span>
    </button>
  </div>
</header>

<!-- Notification Dropdown Panel -->
<div id="notifPanel" style="display:none;position:fixed;top:56px;right:0;width:320px;max-height:420px;background:#fff;border-radius:0 0 12px 12px;box-shadow:var(--shadow-lg);z-index:800;overflow:hidden;flex-direction:column">
  <div style="padding:.75rem 1rem;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
    <span style="font-weight:700;font-size:.875rem">Notifications</span>
    <button onclick="markAllRead()" style="background:none;border:none;color:var(--primary);font-size:.78rem;cursor:pointer;font-weight:600">Mark all read</button>
  </div>
  <div id="notifList" style="overflow-y:auto;max-height:340px">
    <div style="text-align:center;padding:2rem;color:var(--text-muted);font-size:.85rem"><i class="fa fa-bell-slash"></i><br>No notifications</div>
  </div>
</div>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="brand">
      <img src="<?= base_url('images/favicon.png') ?>" alt="" style="width:32px;height:32px;border-radius:8px">
      <div class="brand-text">
        <strong>DinoviX</strong>
        <small><?= esc(session('branch_name') ?? session('restaurant_name') ?? 'Platform') ?></small>
      </div>
    </div>
    <button class="sidebar-close" id="sidebarClose"><i class="fa fa-times"></i></button>
  </div>

  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr(session('user_name') ?? 'U', 0, 1)) ?></div>
    <div>
      <div class="user-name"><?= esc(session('user_name') ?? 'User') ?></div>
      <div class="user-role"><?= ucfirst(str_replace('_',' ', $userRole)) ?></div>
    </div>
  </div>

  <nav class="sidebar-nav">

    <?php if ($userRole === 'super_admin'): ?>
    <!-- ── SUPER ADMIN ── -->
    <div class="nav-section">OVERVIEW</div>
    <a href="<?= base_url('super/dashboard') ?>" class="nav-item <?= active('super/dashboard') ?>">
      <i class="fa fa-gauge-high"></i><span>Dashboard</span>
    </a>
    <div class="nav-section">MANAGEMENT</div>
    <a href="<?= base_url('super/restaurants') ?>" class="nav-item <?= active('super/restaurants*') ?>">
      <i class="fa fa-store"></i><span>Restaurants</span>
    </a>
    <a href="<?= base_url('super/plans') ?>" class="nav-item <?= active('super/plans*') ?>">
      <i class="fa fa-layer-group"></i><span>Plans</span>
    </a>
    <a href="<?= base_url('super/subscriptions') ?>" class="nav-item <?= active('super/subscriptions*') ?>">
      <i class="fa fa-credit-card"></i><span>Subscriptions</span>
    </a>
    <a href="<?= base_url('super/payments') ?>" class="nav-item <?= active('super/payments*') ?>">
      <i class="fa fa-money-bill-transfer"></i><span>Subscription Payments</span>
    </a>
    <div class="nav-section">ANALYTICS</div>
    <a href="<?= base_url('super/fleet-income') ?>" class="nav-item <?= active('super/fleet-income*') ?>">
      <i class="fa fa-wallet"></i><span>DinoviX Income</span>
    </a>
    <a href="<?= base_url('super/reports/revenue') ?>" class="nav-item <?= active('super/reports*') ?>">
      <i class="fa fa-chart-line"></i><span>Revenue</span>
    </a>
    <div class="nav-section">SYSTEM</div>
    <a href="<?= base_url('super/notifications') ?>" class="nav-item <?= active('super/notifications*') ?>">
      <i class="fa fa-bell"></i><span>Notifications</span>
    </a>
    <a href="<?= base_url('super/feedback') ?>" class="nav-item <?= active('super/feedback*') ?>">
      <i class="fa fa-comments"></i><span>Owner Feedback</span>
    </a>
    <a href="<?= base_url('super/settings') ?>" class="nav-item <?= active('super/settings*') ?>">
      <i class="fa fa-gear"></i><span>Settings</span>
    </a>
    <a href="<?= base_url('super/activity-log') ?>" class="nav-item <?= active('super/activity-log') ?>">
      <i class="fa fa-list-check"></i><span>Activity Log</span>
    </a>

    <?php elseif (in_array($userRole, ['restaurant_admin','branch_manager'])): ?>
    <!-- ── RESTAURANT ADMIN ── -->
    <div class="nav-section">OVERVIEW</div>
    <a href="<?= base_url('admin/dashboard') ?>" class="nav-item <?= active('admin/dashboard') ?>">
      <i class="fa fa-gauge-high"></i><span>Dashboard</span>
    </a>
    <?php if (can_access('pos.use')): ?>
    <a href="<?= base_url('pos') ?>" class="nav-item nav-pos">
      <i class="fa fa-cash-register"></i><span>Open POS</span>
      <span class="nav-badge">LIVE</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('branches.manage') || can_access('staff.manage') || can_access('menu.manage') || can_access('tables.manage') || can_access('wifi.manage')): ?>
    <div class="nav-section">SETUP</div>
    <?php endif; ?>
    <?php if (can_access('branches.manage')): ?>
    <a href="<?= base_url('admin/branches') ?>" class="nav-item <?= active('admin/branches*') ?>">
      <i class="fa fa-code-branch"></i><span>Branches</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('staff.manage')): ?>
    <a href="<?= base_url('admin/users') ?>" class="nav-item <?= active('admin/users*') ?>">
      <i class="fa fa-users"></i><span>Staff</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('menu.manage')): ?>
    <a href="<?= base_url('admin/menu/items') ?>" class="nav-item <?= active('admin/menu*') ?>">
      <i class="fa fa-utensils"></i><span>Menu</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('tables.manage')): ?>
    <a href="<?= base_url('admin/tables') ?>" class="nav-item <?= active('admin/tables*') ?>">
      <i class="fa fa-chair"></i><span>Tables</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('wifi.manage')): ?>
    <a href="<?= base_url('admin/wifi') ?>" class="nav-item <?= active('admin/wifi*') ?>">
      <i class="fa fa-wifi"></i><span>Guest Wi-Fi</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('orders.view') || can_access('customers.manage') || can_access('menu.manage') || can_access('reservations.manage')): ?>
    <div class="nav-section">SALES</div>
    <?php endif; ?>
    <?php if (can_access('orders.view')): ?>
    <a href="<?= base_url('admin/orders') ?>" class="nav-item <?= active('admin/orders*') ?>">
      <i class="fa fa-receipt"></i><span>Orders</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('customers.manage')): ?>
    <a href="<?= base_url('admin/customers') ?>" class="nav-item <?= active('admin/customers*') ?>">
      <i class="fa fa-person"></i><span>Customers</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('menu.manage')): ?>
    <a href="<?= base_url('admin/import') ?>" class="nav-item <?= active('admin/import*') ?>">
      <i class="fa fa-file-import"></i><span>Import Data</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('reservations.manage')): ?>
    <a href="<?= base_url('admin/reservations') ?>" class="nav-item <?= active('admin/reservations*') ?>">
      <i class="fa fa-calendar-check"></i><span>Reservations</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('expenses.manage') || can_access('inventory.manage') || can_access('delivery.manage') || can_access('coupons.manage') || can_access('upi.verify')): ?>
    <div class="nav-section">FINANCE</div>
    <?php endif; ?>
    <a href="<?= base_url('admin/billing') ?>" class="nav-item <?= active('admin/billing*') ?>">
      <i class="fa fa-receipt"></i><span>Subscription &amp; Billing</span>
    </a>
    <?php if (can_access('expenses.manage')): ?>
    <a href="<?= base_url('admin/expenses') ?>" class="nav-item <?= active('admin/expenses*') ?>">
      <i class="fa fa-wallet"></i><span>Expenses</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('inventory.manage')): ?>
    <a href="<?= base_url('admin/inventory') ?>" class="nav-item <?= active('admin/inventory*') ?>">
      <i class="fa fa-boxes-stacked"></i><span>Inventory</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('inventory.manage')): ?>
    <a href="<?= base_url('admin/requisitions') ?>" class="nav-item <?= active('admin/requisitions*') ?>">
      <i class="fa fa-clipboard-check"></i><span>Requisitions</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('delivery.manage')): ?>
    <a href="<?= base_url('admin/riders') ?>" class="nav-item <?= active('admin/riders*') ?>">
      <i class="fa fa-motorcycle"></i><span>Delivery Riders</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('coupons.manage')): ?>
    <a href="<?= base_url('admin/coupons') ?>" class="nav-item <?= active('admin/coupons*') ?>">
      <i class="fa fa-ticket"></i><span>Coupons</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('upi.verify')): ?>
    <a href="<?= base_url('pos/upi/pending') ?>" class="nav-item <?= active('pos/upi*') ?>">
      <i class="fa fa-qrcode"></i><span>UPI Payments</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('reports.view') || can_access('orders.view')): ?>
    <div class="nav-section">REPORTS</div>
    <?php endif; ?>
    <?php if (can_access('reports.view')): ?>
    <a href="<?= base_url('admin/reports/sales') ?>" class="nav-item <?= active('admin/reports*') ?>">
      <i class="fa fa-chart-bar"></i><span>Reports</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('reports.view')): ?>
    <a href="<?= base_url('admin/reports/consolidated') ?>" class="nav-item <?= active('admin/reports/consolidated*') ?>">
      <i class="fa fa-sitemap"></i><span>Consolidated</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('reports.view')): ?>
    <a href="<?= base_url('admin/reports/gst') ?>" class="nav-item <?= active('admin/reports/gst*') ?>">
      <i class="fa fa-file-invoice"></i><span>GSTR-1</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('orders.view')): ?>
    <a href="<?= base_url('admin/reports/incomplete') ?>" class="nav-item <?= active('admin/reports/incomplete*') ?>">
      <i class="fa fa-triangle-exclamation"></i><span>Incomplete Orders</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('reservations.manage') || can_access('settings.manage')): ?>
    <div class="nav-section">BOOKINGS</div>
    <?php endif; ?>
    <?php if (can_access('reservations.manage')): ?>
    <a href="<?= base_url('admin/booking') ?>" class="nav-item <?= active('admin/booking') ?>">
      <i class="fa fa-calendar-check"></i><span>Table Bookings</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('settings.manage')): ?>
    <a href="<?= base_url('admin/booking/settings') ?>" class="nav-item <?= active('admin/booking/settings*') ?>">
      <i class="fa fa-sliders"></i><span>Booking Settings</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('reports.advanced') || can_access('reports.view') || can_access('feedback.view') || can_access('expenses.manage') || can_access('billing.day_close')): ?>
    <div class="nav-section">INTELLIGENCE</div>
    <?php endif; ?>
    <?php if (can_access('reports.advanced')): ?>
    <a href="<?= base_url('admin/insights') ?>" class="nav-item <?= active('admin/insights') ?>">
      <i class="fa fa-brain"></i><span>Smart Insights</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('reports.view')): ?>
    <a href="<?= base_url('admin/staff-performance') ?>" class="nav-item <?= active('admin/staff-performance') ?>">
      <i class="fa fa-ranking-star"></i><span>Staff Performance</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('feedback.view')): ?>
    <a href="<?= base_url('admin/feedback') ?>" class="nav-item <?= active('admin/feedback*') ?>">
      <i class="fa fa-star"></i><span>Feedback</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('expenses.manage')): ?>
    <a href="<?= base_url('admin/waste') ?>" class="nav-item <?= active('admin/waste*') ?>">
      <i class="fa fa-trash-can-arrow-up"></i><span>Waste Tracker</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('billing.day_close')): ?>
    <a href="<?= base_url('admin/smart-close') ?>" class="nav-item <?= active('admin/smart-close*') ?>">
      <i class="fa fa-moon"></i><span>Day Close</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('settings.manage') || can_access('feedback.view') || can_access('roles.manage')): ?>
    <div class="nav-section">SETTINGS</div>
    <?php endif; ?>
    <?php if (can_access('settings.manage')): ?>
    <a href="<?= base_url('admin/settings') ?>" class="nav-item <?= active('admin/settings*') ?>">
      <i class="fa fa-gear"></i><span>Settings</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('feedback.view')): ?>
    <a href="<?= base_url('admin/owner-feedback') ?>" class="nav-item <?= active('admin/owner-feedback*') ?>">
      <i class="fa fa-comments"></i><span>Owner Feedback</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('settings.manage')): ?>
    <a href="<?= base_url('admin/upi-settings') ?>" class="nav-item <?= active('admin/upi-settings*') ?>">
      <i class="fa fa-qrcode"></i><span>UPI Payments</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('roles.manage')): ?>
    <a href="<?= base_url('admin/roles') ?>" class="nav-item <?= active('admin/roles*') ?>">
      <i class="fa fa-user-shield"></i><span>Roles &amp; Access</span>
    </a>
    <?php endif; ?>

    <?php else: ?>
    <!-- ── CASHIER / WAITER / KITCHEN ── -->
    <?php if (can_access('pos.use')): ?>
    <div class="nav-section">POS</div>
    <a href="<?= base_url('pos') ?>" class="nav-item nav-pos <?= active('pos') ?>">
      <i class="fa fa-cash-register"></i><span>Table Map</span>
    </a>
    <a href="<?= base_url('pos/new-order/takeaway') ?>" class="nav-item">
      <i class="fa fa-bag-shopping"></i><span>Takeaway</span>
    </a>
    <a href="<?= base_url('pos/new-order/delivery') ?>" class="nav-item">
      <i class="fa fa-motorcycle"></i><span>Delivery</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('upi.verify')): ?>
    <a href="<?= base_url('pos/upi/pending') ?>" class="nav-item <?= active('pos/upi*') ?>">
      <i class="fa fa-qrcode"></i><span>Pending UPI</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('kitchen.view')): ?>
    <div class="nav-section">KITCHEN</div>
    <a href="<?= base_url('pos/kitchen') ?>" class="nav-item <?= active('pos/kitchen') ?>">
      <i class="fa fa-fire-burner"></i><span>Kitchen Display</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('delivery.manage')): ?>
    <div class="nav-section">DELIVERY</div>
    <a href="<?= base_url('pos/delivery') ?>" class="nav-item <?= active('pos/delivery') ?>">
      <i class="fa fa-motorcycle"></i><span>Delivery Board</span>
    </a>
    <?php endif; ?>
    <?php if (can_access('billing.day_close')): ?>
    <div class="nav-section">SHIFT</div>
    <a href="<?= base_url('pos/shift/summary') ?>" class="nav-item <?= active('pos/shift/summary') ?>">
      <i class="fa fa-clock"></i><span>Shift Summary</span>
    </a>
    <?php endif; ?>
    <?php endif; ?>

  </nav>

  <div class="sidebar-footer">
    <a href="<?= base_url('logout') ?>" class="nav-item nav-logout">
      <i class="fa fa-right-from-bracket"></i><span>Logout</span>
    </a>
  </div>
</aside>

<!-- Main Content -->
<main class="main-content" id="mainContent">

  <!-- Subscription banner (every tenant sees plan state) -->
  <?php
    $subState  = session('subscription_state');
    // Anchor + countdown come from AuthFilter: trial tenants watch the trial
    // date, paid tenants watch subscription_ends_at, days computed on the DB
    // clock (DATEDIFF) so a PHP-UTC clock can't skew the IST dates.
    $anchorEnd = session('sub_anchor_at');
    $daysLeft  = session('sub_days_left');
    $daysLeft  = $daysLeft !== null && $daysLeft !== '' ? (int)$daysLeft : null;
  ?>
  <?php if (in_array($subState, ['trial', 'active']) && $anchorEnd && $daysLeft !== null && $daysLeft <= 7): ?>
  <div style="padding:.5rem 1rem 0">
    <div style="background:<?= $daysLeft <= 3 ? '#FEF2F2' : '#FFFBEB' ?>;border:1px solid <?= $daysLeft <= 3 ? '#FECACA' : '#FDE68A' ?>;color:<?= $daysLeft <= 3 ? '#B91C1C' : '#92400E' ?>;border-radius:10px;padding:.5rem .9rem;font-size:.78rem;font-weight:700;display:flex;gap:.6rem;align-items:center">
      <i class="fa fa-hourglass-half"></i>
      <?= $subState === 'trial' ? 'Free trial' : 'Subscription' ?> expires in <strong><?= max(0, $daysLeft) ?> day(s)</strong> (<?= date('d M Y', strtotime($anchorEnd)) ?>) — renew to avoid interruption.
    </div>
  </div>
  <?php endif; ?>

  <!-- Page Header -->
  <?php if (isset($pageTitle)): ?>
  <div class="page-header">
    <div class="page-header-left">
      <?php if (isset($breadcrumbs)): ?>
      <nav class="breadcrumb">
        <?php foreach ($breadcrumbs as $crumb): ?>
          <?php if (isset($crumb['url'])): ?>
            <a href="<?= $crumb['url'] ?>"><?= esc($crumb['label']) ?></a><span>/</span>
          <?php else: ?>
            <span class="active"><?= esc($crumb['label']) ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <h1 class="page-title"><?= $pageTitle ?></h1>
    </div>
    <div class="page-header-right"><?= $headerActions ?? '' ?></div>
  </div>
  <?php endif; ?>

  <!-- Flash Messages -->
  <?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success" style="margin:.5rem 1rem 0"><i class="fa fa-check-circle"></i> <?= session()->getFlashdata('success') ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-error" style="margin:.5rem 1rem 0"><i class="fa fa-circle-exclamation"></i> <?= session()->getFlashdata('error') ?></div>
  <?php endif; ?>

  <div class="page-body"><?= $this->renderSection('content') ?></div>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="<?= base_url('js/main.js') ?>"></script>
<script>
// Notification system
function toggleNotifPanel() {
  const p = document.getElementById('notifPanel');
  const isOpen = p.style.display === 'flex';
  p.style.display = isOpen ? 'none' : 'flex';
  p.style.flexDirection = 'column';
  if (!isOpen) loadNotifications();
}

function loadNotifications() {
  const role = '<?= $userRole ?>';
  const base = role === 'super_admin' ? 'super' : 'admin';
  fetch(`<?= base_url() ?>${base}/notifications/count`)
    .then(r=>r.json()).then(d=>{
      const badge = document.getElementById('notifCount');
      if (d.count > 0) { badge.textContent = d.count > 99 ? '99+' : d.count; badge.style.display=''; }
      else { badge.style.display = 'none'; }
    }).catch(()=>{});
}

function markAllRead() {
  const role = '<?= $userRole ?>';
  const base = role === 'super_admin' ? 'super' : 'admin';
  fetch(`<?= base_url() ?>${base}/notifications/mark-read`,{
    method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'<?= csrf_token() ?>=<?= csrf_hash() ?>'
  }).then(()=>{ document.getElementById('notifCount').style.display='none'; });
}

// Close notification panel on outside click
document.addEventListener('click', e => {
  const panel = document.getElementById('notifPanel');
  const btn   = document.getElementById('notifBtn');
  if (panel && !panel.contains(e.target) && !btn.contains(e.target)) {
    panel.style.display = 'none';
  }
});

// Poll notification count every 60s
loadNotifications();
setInterval(loadNotifications, 60000);
</script>
<?= $scripts ?? '' ?>
</body>
</html>
