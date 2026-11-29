<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem;max-width:820px">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
    <div>
      <h1 style="font-size:1.25rem;font-weight:800">Transaction Details</h1>
      <div style="font-size:.8rem;color:var(--text-muted)">INV-<?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?></div>
    </div>
    <div style="display:flex;gap:.5rem">
      <a href="<?= base_url('admin/billing/history') ?>" class="btn btn-sm btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
      <?php if ($payment['status'] === 'paid'): ?>
      <a href="<?= base_url('admin/billing/invoice/' . $payment['id']) ?>" class="btn btn-sm btn-primary" target="_blank"><i class="fa fa-file-invoice"></i> Invoice</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="stats-grid" style="margin-bottom:1.5rem">
    <div class="stat-card green"><div class="stat-icon green"><i class="fa fa-indian-rupee-sign"></i></div>
      <div><div class="stat-value"><?= esc($payment['currency_symbol'] ?? '₹') ?><?= number_format($payment['amount'], 2) ?></div><div class="stat-label">Amount</div></div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa fa-layer-group"></i></div>
      <div><div class="stat-value"><?= esc($payment['plan_name'] ?? '—') ?></div><div class="stat-label">Plan</div></div></div>
    <div class="stat-card <?= $payment['status'] === 'paid' ? 'green' : ($payment['status'] === 'failed' ? 'red' : 'orange') ?>">
      <div class="stat-icon"><i class="fa fa-circle-check"></i></div>
      <div><div class="stat-value"><?= ucfirst($payment['status']) ?></div><div class="stat-label">Status</div></div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fa fa-calendar"></i></div>
      <div><div class="stat-value"><?= ucfirst($payment['billing_cycle'] ?? 'monthly') ?></div><div class="stat-label">Billing Cycle</div></div></div>
  </div>

  <div class="card" style="margin-bottom:1.5rem">
    <div class="card-header"><span class="card-title">Transaction Information</span></div>
    <div class="table-wrap">
      <table class="table" style="font-size:.8rem">
        <tbody>
          <tr><th style="width:200px">Invoice Number</th><td style="font-family:monospace">INV-<?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?></td></tr>
          <tr><th>Transaction ID</th><td style="font-family:monospace;font-size:.75rem"><?= esc($payment['payment_reference'] ?? '—') ?></td></tr>
          <tr><th>Payment Method</th><td style="text-transform:capitalize"><?= esc(str_replace('_', ' ', $payment['payment_method'] ?? '—')) ?></td></tr>
          <tr><th>Payment Date</th><td><?= $payment['paid_at'] ? date('d M Y H:i', strtotime($payment['paid_at'])) : '—' ?></td></tr>
          <tr><th>Billing Period</th><td><?= $payment['period_start'] ? date('d M Y', strtotime($payment['period_start'])) . ' — ' . date('d M Y', strtotime($payment['period_end'])) : '—' ?></td></tr>
          <tr><th>Restaurant</th><td><?= esc($payment['restaurant_name'] ?? '—') ?></td></tr>
          <?php if (!empty($request)): ?>
          <tr><th>Payment Request</th><td>PR-<?= str_pad($request['id'], 6, '0', STR_PAD_LEFT) ?> (<?= ucfirst($request['status']) ?>)</td></tr>
          <tr><th>Razorpay Order ID</th><td style="font-family:monospace;font-size:.72rem"><?= esc($request['razorpay_order_id'] ?? '—') ?></td></tr>
          <?php endif; ?>
          <?php if (!empty($payment['notes'])): ?>
          <tr><th>Notes</th><td style="white-space:pre-wrap"><?= esc($payment['notes']) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="alert alert-info">
    <i class="fa fa-shield-alt"></i> This transaction is part of your DinoviX SaaS subscription billing and is separate from your restaurant's customer order payments.
  </div>
</div>
<?php $this->endSection(); ?>