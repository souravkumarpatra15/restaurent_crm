<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem;max-width:800px">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
    <div>
      <h1 style="font-size:1.25rem;font-weight:800">Invoice #<?= $payment['id'] ?></h1>
      <div style="font-size:.8rem;color:var(--text-muted)"><?= date('d M Y', strtotime($payment['paid_at'] ?? $payment['created_at'])) ?></div>
    </div>
    <div style="display:flex;gap:.5rem">
      <a href="<?= base_url('admin/billing/history') ?>" class="btn btn-sm btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
      <button onclick="window.print()" class="btn btn-sm btn-primary"><i class="fa fa-print"></i> Print</button>
    </div>
  </div>

  <div class="card" style="border:1px solid var(--border)">
    <div style="padding:2rem">
      <!-- Header -->
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:2rem;padding-bottom:1.5rem;border-bottom:1px solid var(--border)">
        <div>
          <div style="font-size:1.5rem;font-weight:800;color:var(--primary)">DinoviX</div>
          <div style="font-size:.75rem;color:var(--text-muted);margin-top:.25rem">Restaurant Management Platform</div>
        </div>
        <div style="text-align:right">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:.25rem">Invoice Number</div>
          <div style="font-size:1rem;font-weight:800;font-family:monospace">INV-<?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?></div>
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-top:.5rem">Date</div>
          <div style="font-size:.85rem;font-weight:600"><?= date('d M Y', strtotime($payment['paid_at'] ?? $payment['created_at'])) ?></div>
        </div>
      </div>

      <!-- From / To -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-bottom:2rem">
        <div>
          <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:.5rem">Billed To</div>
          <div style="font-weight:700"><?= esc($payment['restaurant_name']) ?></div>
          <div style="font-size:.8rem;color:var(--text-muted);margin-top:.25rem"><?= esc($payment['restaurant_email']) ?></div>
          <?php if (!empty($payment['address'])): ?>
          <div style="font-size:.8rem;color:var(--text-muted);margin-top:.25rem"><?= esc($payment['address']) ?></div>
          <?php endif; ?>
          <?php if (!empty($payment['gst_number'])): ?>
          <div style="font-size:.75rem;color:var(--text-muted);margin-top:.25rem">GSTIN: <?= esc($payment['gst_number']) ?></div>
          <?php endif; ?>
        </div>
        <div style="text-align:right">
          <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:.5rem">Billed From</div>
          <div style="font-weight:700">DinoviX Technologies</div>
          <div style="font-size:.8rem;color:var(--text-muted);margin-top:.25rem">support@dinovix.com</div>
          <div style="font-size:.8rem;color:var(--text-muted);margin-top:.25rem">www.dinovix.com</div>
        </div>
      </div>

      <!-- Invoice Items -->
      <div style="margin-bottom:1.5rem">
        <table style="width:100%;border-collapse:collapse;font-size:.85rem">
          <thead>
            <tr style="border-bottom:2px solid var(--border)">
              <th style="text-align:left;padding:.5rem 0;font-weight:700;color:var(--text-muted)">Description</th>
              <th style="text-align:center;padding:.5rem 0;font-weight:700;color:var(--text-muted)">Period</th>
              <th style="text-align:right;padding:.5rem 0;font-weight:700;color:var(--text-muted)">Amount</th>
            </tr>
          </thead>
          <tbody>
            <tr style="border-bottom:1px solid var(--border)">
              <td style="padding:.75rem 0">
                <div style="font-weight:600"><?= esc($payment['plan_name']) ?> Subscription</div>
                <div style="font-size:.75rem;color:var(--text-muted)"><?= ucfirst($payment['billing_cycle']) ?> billing</div>
              </td>
              <td style="text-align:center;padding:.75rem 0;font-size:.8rem">
                <?= $payment['period_start'] ? date('d M Y', strtotime($payment['period_start'])) : '—' ?> - <?= $payment['period_end'] ? date('d M Y', strtotime($payment['period_end'])) : '—' ?>
              </td>
              <td style="text-align:right;padding:.75rem 0;font-weight:700"><?= $payment['currency_symbol'] ?? '₹' ?><?= number_format($payment['amount'], 2) ?></td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Totals -->
      <div style="text-align:right;padding-top:1rem;border-top:2px solid var(--border)">
        <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:.5rem">
          <span style="font-size:.85rem;color:var(--text-muted)">Subtotal</span>
          <span style="font-weight:700;font-size:1rem"><?= $payment['currency_symbol'] ?? '₹' ?><?= number_format($payment['amount'], 2) ?></span>
        </div>
        <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:.5rem;color:var(--success)">
          <span style="font-size:.85rem">Tax (Inclusive)</span>
          <span style="font-weight:700;font-size:1rem">Included</span>
        </div>
        <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;padding-top:.75rem;border-top:1px solid var(--border);font-size:1.1rem;font-weight:800">
          <span>Total</span>
          <span style="color:var(--primary)"><?= $payment['currency_symbol'] ?? '₹' ?><?= number_format($payment['amount'], 2) ?></span>
        </div>
      </div>

      <!-- Payment Info -->
      <div style="margin-top:2rem;padding:1rem;background:#F8FAFC;border-radius:8px;font-size:.8rem">
        <div style="font-weight:700;margin-bottom:.5rem">Payment Details</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <div><strong>Method:</strong> <?= ucfirst(str_replace('_', ' ', $payment['payment_method'])) ?></div>
          <div><strong>Reference:</strong> <?= esc($payment['payment_reference'] ?? '—') ?></div>
          <div><strong>Status:</strong> <span style="color:var(--success)">Paid</span></div>
          <div><strong>Date:</strong> <?= date('d M Y H:i', strtotime($payment['paid_at'] ?? $payment['created_at'])) ?></div>
        </div>
      </div>

      <!-- Footer -->
      <div style="margin-top:2rem;text-align:center;font-size:.7rem;color:var(--text-muted);border-top:1px solid var(--border);padding-top:1rem">
        <p>Thank you for choosing DinoviX!</p>
        <p>This is a computer-generated invoice. No signature required.</p>
        <p>For support, contact <a href="mailto:support@dinovix.com" style="color:var(--primary)">support@dinovix.com</a></p>
      </div>
    </div>
  </div>
</div>

<style>
@media print {
  .btn, .card-header, nav, header, footer { display: none !important; }
  .card { border: none !important; box-shadow: none !important; }
  body { background: white !important; padding: 0 !important; }
}
</style>
<?php $this->endSection(); ?>