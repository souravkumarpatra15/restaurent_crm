<?php $this->extend('layouts/main'); $this->section('content'); ?>
<div style="padding:0 1rem;max-width:800px">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
    <h1 style="font-size:1.25rem;font-weight:800">Payment Reminder Settings</h1>
    <a href="<?= base_url('super/payments') ?>" class="btn btn-sm btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" style="margin-bottom:1rem"><i class="fa fa-check-circle"></i> <?= session()->getFlashdata('success') ?></div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" style="margin-bottom:1rem"><i class="fa fa-circle-exclamation"></i> <?= session()->getFlashdata('error') ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= base_url('super/settings/reminders/save') ?>">
    <?= csrf_field() ?>

    <!-- General Settings -->
    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title"><i class="fa fa-gear"></i> General Settings</span></div>
      <div style="padding:1.5rem">
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Enable Automatic Reminders</label>
            <label class="checkbox-wrapper">
              <input type="checkbox" name="reminder_enabled" value="1" <?= ($settings['reminder_enabled'] ?? '1') == '1' ? 'checked' : '' ?>>
              <span class="checkmark"></span>
              Enable automatic WhatsApp payment reminders
            </label>
          </div>
          <div class="form-group">
            <label class="form-label">Daily Sending Limit</label>
            <input type="number" class="form-control" name="reminder_daily_limit" value="<?= esc($settings['reminder_daily_limit'] ?? '100') ?>" min="1" max="1000">
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Retry Limit (per reminder)</label>
            <input type="number" class="form-control" name="reminder_retry_limit" value="<?= esc($settings['reminder_retry_limit'] ?? '3') ?>" min="1" max="10">
          </div>
          <div class="form-group">
            <label class="form-label">Timezone</label>
            <input type="text" class="form-control" name="reminder_timezone" value="<?= esc($settings['reminder_timezone'] ?? 'Asia/Kolkata') ?>">
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Quiet Hours Start</label>
            <input type="time" class="form-control" name="reminder_quiet_start" value="<?= esc($settings['reminder_quiet_start'] ?? '22:00') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Quiet Hours End</label>
            <input type="time" class="form-control" name="reminder_quiet_end" value="<?= esc($settings['reminder_quiet_end'] ?? '08:00') ?>">
          </div>
        </div>
        <p style="font-size:.75rem;color:var(--text-muted);margin-top:.5rem">
          Reminders will not be sent during quiet hours. Timezone: <strong><?= esc($settings['reminder_timezone'] ?? 'Asia/Kolkata') ?></strong>
        </p>
      </div>
    </div>

    <!-- Reminder Schedule -->
    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title"><i class="fa fa-calendar-clock"></i> Reminder Schedule</span></div>
      <div style="padding:1.5rem">
        <div class="form-group">
          <label class="form-label">Reminder Intervals (days relative to due date)</label>
          <input type="text" class="form-control" name="reminder_intervals" value="<?= esc($settings['reminder_intervals'] ?? '0,3,1,0,1,3,7') ?>" placeholder="e.g. 0,3,1,0,1,3,7">
          <div style="font-size:.7rem;color:var(--text-muted);margin-top:.4rem">
            <strong>Format:</strong> Comma-separated days relative to due date.<br>
            <strong>Negative</strong> = before due date, <strong>0</strong> = due date, <strong>Positive</strong> = after due date.<br>
            <strong>Default:</strong> <code>0,3,1,0,1,3,7</code> means:<br>
            &nbsp;&nbsp;• <strong>0</strong> = Immediately on creation<br>
            &nbsp;&nbsp;• <strong>-3</strong> = 3 days before due date<br>
            &nbsp;&nbsp;• <strong>-1</strong> = 1 day before due date<br>
            &nbsp;&nbsp;• <strong>0</strong> = On due date<br>
            &nbsp;&nbsp;• <strong>1</strong> = 1 day after due date<br>
            &nbsp;&nbsp;• <strong>3</strong> = 3 days after due date<br>
            &nbsp;&nbsp;• <strong>7</strong> = Every 7 days afterward (if still pending)
          </div>
        </div>
      </div>
    </div>

    <!-- WhatsApp Templates -->
    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title"><i class="fa fa-brands fa-whatsapp"></i> WhatsApp Template Names (MSG91)</span></div>
      <div style="padding:1.5rem">
        <p style="font-size:.75rem;color:var(--text-muted);margin-bottom:1rem">
          Enter the exact template names as approved in your MSG91 dashboard. Templates must be approved by WhatsApp before use.
        </p>
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Payment Link Generated</label>
            <input type="text" class="form-control" name="whatsapp_template_link_generated" value="<?= esc($settings['whatsapp_template_link_generated'] ?? 'payment_link_generated') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Payment Reminder (Before Due)</label>
            <input type="text" class="form-control" name="whatsapp_template_reminder" value="<?= esc($settings['whatsapp_template_reminder'] ?? 'payment_reminder') ?>">
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Due Today</label>
            <input type="text" class="form-control" name="whatsapp_template_due_today" value="<?= esc($settings['whatsapp_template_due_today'] ?? 'payment_due_today') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Overdue Payment</label>
            <input type="text" class="form-control" name="whatsapp_template_overdue" value="<?= esc($settings['whatsapp_template_overdue'] ?? 'payment_overdue') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Payment Successful</label>
          <input type="text" class="form-control" name="whatsapp_template_success" value="<?= esc($settings['whatsapp_template_success'] ?? 'payment_success') ?>">
        </div>
      </div>
    </div>

    <!-- Test Section -->
    <div class="card" style="margin-bottom:1.5rem">
      <div class="card-header"><span class="card-title"><i class="fa fa-flask"></i> Test Configuration</span></div>
      <div style="padding:1.5rem">
        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Test WhatsApp Number</label>
            <input type="tel" class="form-control" id="testWhatsAppNumber" placeholder="+91 98765 43210">
          </div>
          <div class="form-group" style="display:flex;align-items:flex-end">
            <button type="button" class="btn btn-outline" onclick="sendTestMessage()"><i class="fa fa-paper-plane"></i> Send Test</button>
          </div>
        </div>
        <div id="testResult" style="margin-top:1rem;display:none"></div>
      </div>
    </div>

    <div style="display:flex;gap:.75rem;justify-content:flex-end">
      <a href="<?= base_url('super/payments') ?>" class="btn btn-outline"><i class="fa fa-times"></i> Cancel</a>
      <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Save Settings</button>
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
const BASE = '<?= base_url() ?>';

async function sendTestMessage() {
  const number = document.getElementById('testWhatsAppNumber').value.trim();
  const resultDiv = document.getElementById('testResult');

  if (!number) {
    showToast('Enter a WhatsApp number', 'error');
    return;
  }

  const btn = event.target;
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Sending...';
  resultDiv.style.display = 'none';

  try {
    const response = await fetch(BASE + 'super/settings/reminders/test', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({ number, template: 'payment_link_generated' })
    });

    const data = await response.json();
    resultDiv.style.display = 'block';
    resultDiv.className = data.success ? 'alert alert-success' : 'alert alert-danger';
    resultDiv.innerHTML = data.success
      ? '<i class="fa fa-check-circle"></i> Test message sent successfully!'
      : '<i class="fa fa-circle-exclamation"></i> ' + (data.error || 'Failed to send');
  } catch (error) {
    resultDiv.style.display = 'block';
    resultDiv.className = 'alert alert-danger';
    resultDiv.innerHTML = '<i class="fa fa-circle-exclamation"></i> ' + error.message;
  }

  btn.disabled = false;
  btn.innerHTML = '<i class="fa fa-paper-plane"></i> Send Test';
}
</script>
<?php $this->endSection(); ?>