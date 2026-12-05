<?php $this->extend('layouts/main'); $this->section('content'); ?>
<?php
$credentialFields = [
    'radius' => [
        'db_group'       => ['label' => 'Database group', 'hint' => 'Optional CI4 database group holding the RADIUS schema.'],
        'radcheck_table' => ['label' => 'radcheck table', 'hint' => 'Default: radcheck'],
        'radreply_table' => ['label' => 'radreply table', 'hint' => 'Default: radreply'],
        'radacct_table'  => ['label' => 'radacct table', 'hint' => 'Default: radacct'],
        'username_prefix'=> ['label' => 'Username prefix', 'hint' => 'Default: dnx_'],
    ],
    'mikrotik' => [
        'base_url'       => ['label' => 'Router base URL', 'hint' => 'e.g. https://192.168.88.1 — reachable from this server.'],
        'username'       => ['label' => 'RouterOS username', 'hint' => 'Use a least-privilege API user.'],
        'password'       => ['label' => 'RouterOS password', 'hint' => 'Leave blank to keep the stored password.', 'secret' => true],
        'hotspot_server' => ['label' => 'Hotspot server (optional)', 'hint' => 'Only if you run more than one hotspot server.'],
        'hotspot_profile'=> ['label' => 'Hotspot profile (optional)', 'hint' => 'Default: default'],
        'verify_tls'     => ['label' => 'Verify TLS certificate', 'hint' => 'Disable only for a router with a self-signed certificate.', 'bool' => true],
    ],
    'unifi' => [
        'base_url'       => ['label' => 'Controller base URL', 'hint' => 'e.g. https://unifi.local:8443'],
        'api_key'        => ['label' => 'API key', 'hint' => 'Preferred for UniFi OS. Leave blank to use username/password.', 'secret' => true],
        'username'       => ['label' => 'Username', 'hint' => 'Local controller admin account.'],
        'password'       => ['label' => 'Password', 'hint' => 'Leave blank to keep the stored password.', 'secret' => true],
        'site'           => ['label' => 'Site', 'hint' => 'Default: default'],
        'verify_tls'     => ['label' => 'Verify TLS certificate', 'hint' => '', 'bool' => true],
    ],
    'omada' => [
        'base_url'       => ['label' => 'Controller base URL', 'hint' => 'e.g. https://omada.local:8043'],
        'username'       => ['label' => 'Username', 'hint' => 'Omada controller admin account.'],
        'password'       => ['label' => 'Password', 'hint' => 'Leave blank to keep the stored password.', 'secret' => true],
        'site_id'        => ['label' => 'Site ID', 'hint' => 'The Omada site identifier.'],
        'controller_id'  => ['label' => 'Controller ID (optional)', 'hint' => 'Sent as the OmadacId header when required.'],
        'verify_tls'     => ['label' => 'Verify TLS certificate', 'hint' => '', 'bool' => true],
    ],
];
$selected = $settings['provider_code'] ?? 'voucher';
?>
<div style="padding:0 1rem;max-width:920px">
  <form method="POST" action="<?= base_url('admin/wifi/settings/save') ?>">
    <?= csrf_field() ?>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;margin-bottom:1rem;flex-wrap:wrap">
      <div style="font-size:.8rem;color:var(--text-muted)">Changes apply to this branch only.</div>
      <div style="display:flex;gap:.5rem">
        <a href="<?= base_url('admin/wifi') ?>" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save settings</button>
      </div>
    </div>

    <div class="card" style="margin-bottom:1rem">
      <div class="card-header"><span class="card-title"><i class="fa fa-wifi" style="color:var(--primary)"></i> Guest Wi-Fi</span></div>
      <div class="card-body">
        <label style="display:flex;align-items:center;gap:.6rem;padding:.6rem;border:1.5px solid var(--border);border-radius:10px;cursor:pointer;font-size:.85rem;font-weight:700;margin-bottom:1rem">
          <input type="checkbox" name="is_enabled" value="1" <?= (int) $settings['is_enabled'] ? 'checked' : '' ?> style="accent-color:var(--primary)">
          Enable guest Wi-Fi at this branch
        </label>

        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Network name (SSID)</label>
            <input type="text" class="form-control" name="ssid" value="<?= esc($settings['ssid'] ?? '') ?>" maxlength="100" placeholder="e.g. Cafe_Guest">
            <div style="font-size:.7rem;color:var(--text-muted);margin-top:.25rem">Shown to guests. It does not change the router SSID.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Provider</label>
            <select class="form-control" name="provider_code" id="providerSelect" onchange="switchProvider(this.value)">
              <?php foreach ($providers as $p): ?>
              <option value="<?= esc($p['code']) ?>" <?= $selected === $p['code'] ? 'selected' : '' ?>><?= esc($p['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Sign-in method</label>
            <select class="form-control" name="auth_type">
              <?php foreach (['voucher' => 'Voucher code', 'radius' => 'RADIUS credentials', 'click_through' => 'Click-through (terms only)', 'provider_managed' => 'Provider portal (managed on controller)'] as $k => $v): ?>
              <option value="<?= $k ?>" <?= ($settings['auth_type'] ?? 'voucher') === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Voucher policy</label>
            <select class="form-control" name="voucher_policy">
              <?php foreach (['one_time' => 'One-time use', 'multi_use' => 'Multi-use', 'time_limited' => 'Time limited'] as $k => $v): ?>
              <option value="<?= $k ?>" <?= ($settings['voucher_policy'] ?? 'one_time') === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Session duration (minutes)</label>
            <input type="number" class="form-control" name="session_duration_min" value="<?= (int) $settings['session_duration_min'] ?>" min="1" max="1440">
          </div>
          <div class="form-group">
            <label class="form-label">Max concurrent connections</label>
            <input type="number" class="form-control" name="max_concurrent_connections" value="<?= (int) $settings['max_concurrent_connections'] ?>" min="1" max="10000">
          </div>
        </div>

        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Sessions per device</label>
            <input type="number" class="form-control" name="per_device_limit" value="<?= (int) $settings['per_device_limit'] ?>" min="1" max="20">
          </div>
          <div class="form-group">
            <label class="form-label">Reconnection policy</label>
            <select class="form-control" name="reconnection_policy">
              <?php foreach (['limited' => 'Allow with normal limits', 'allow' => 'Always allow', 'deny' => 'Deny reconnection today'] as $k => $v): ?>
              <option value="<?= $k ?>" <?= ($settings['reconnection_policy'] ?? 'limited') === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row cols-3">
          <div class="form-group">
            <label class="form-label">Download limit (kbps)</label>
            <input type="number" class="form-control" name="speed_limit_down_kbps" value="<?= $settings['speed_limit_down_kbps'] ?? '' ?>" min="1" placeholder="Unlimited">
          </div>
          <div class="form-group">
            <label class="form-label">Upload limit (kbps)</label>
            <input type="number" class="form-control" name="speed_limit_up_kbps" value="<?= $settings['speed_limit_up_kbps'] ?? '' ?>" min="1" placeholder="Unlimited">
          </div>
          <div class="form-group">
            <label class="form-label">Daily time limit (min)</label>
            <input type="number" class="form-control" name="daily_time_limit_min" value="<?= $settings['daily_time_limit_min'] ?? '' ?>" min="1" placeholder="Unlimited">
          </div>
        </div>

        <label style="display:flex;align-items:center;gap:.6rem;font-size:.82rem;margin-top:.25rem">
          <input type="checkbox" name="auto_expire" value="1" <?= (int) $settings['auto_expire'] ? 'checked' : '' ?> style="accent-color:var(--primary)">
          Automatically expire sessions when their time is up
        </label>
      </div>
    </div>

    <div class="card" style="margin-bottom:1rem">
      <div class="card-header"><span class="card-title"><i class="fa fa-file-lines" style="color:var(--primary)"></i> Guest terms &amp; privacy</span></div>
      <div class="card-body">
        <div class="form-group">
          <label class="form-label">Terms of use</label>
          <textarea class="form-control" name="terms_text" rows="4" placeholder="Shown on the guest Wi-Fi page before they connect."><?= esc($settings['terms_text'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Privacy notice</label>
          <textarea class="form-control" name="privacy_text" rows="4" placeholder="Explain what guest data you collect and why."><?= esc($settings['privacy_text'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:1rem">
      <div class="card-header">
        <span class="card-title"><i class="fa fa-key" style="color:var(--primary)"></i> Provider credentials</span>
      </div>
      <div class="card-body">
        <div style="font-size:.75rem;color:var(--text-muted);margin-bottom:.85rem">Credentials are encrypted at rest and never shown again. Leave a secret field blank to keep the current value.</div>

        <?php foreach ($providers as $p): $code = $p['code']; if (!isset($credentialFields[$code])) continue; ?>
        <div class="cred-section" data-provider="<?= esc($code) ?>" style="display:<?= $selected === $code ? 'block' : 'none' ?>;border-top:1px solid var(--border);padding-top:.85rem;margin-top:.85rem">
          <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.6rem;flex-wrap:wrap">
            <strong style="font-size:.85rem"><?= esc($p['label']) ?></strong>
            <?php $st = $credentialStatus[$code] ?? null; ?>
            <?php if ($st): ?>
            <span class="badge" style="background:<?= $st['status'] === 'ok' ? '#DCFCE7' : ($st['status'] === 'failed' ? '#FEF2F2' : '#F1F5F9') ?>;color:<?= $st['status'] === 'ok' ? '#15803D' : ($st['status'] === 'failed' ? '#B91C1C' : '#64748B') ?>">
              <?= $st['status'] === 'ok' ? 'Last test OK' : ($st['status'] === 'failed' ? 'Last test failed' : 'Not tested') ?>
            </span>
            <?php if (!empty($st['tested_at'])): ?><span style="font-size:.7rem;color:var(--text-muted)"><?= esc($st['tested_at']) ?></span><?php endif; ?>
            <?php endif; ?>
          </div>
          <?php if ($st && !empty($st['message'])): ?>
          <div style="font-size:.72rem;color:var(--text-muted);margin-bottom:.6rem"><?= esc($st['message']) ?></div>
          <?php endif; ?>

          <div class="form-row cols-2">
            <?php foreach ($credentialFields[$code] as $field => $meta): ?>
            <div class="form-group">
              <?php if (!empty($meta['bool'])): ?>
              <label style="display:flex;align-items:center;gap:.5rem;font-size:.82rem;margin-top:1.4rem">
                <input type="checkbox" name="cred_<?= esc($field) ?>" value="1" class="cred-input" <?= $selected === $code ? '' : 'disabled' ?> style="accent-color:var(--primary)">
                <?= esc($meta['label']) ?>
              </label>
              <?php else: ?>
              <label class="form-label"><?= esc($meta['label']) ?></label>
              <input type="<?= !empty($meta['secret']) ? 'password' : 'text' ?>" class="form-control cred-input" name="cred_<?= esc($field) ?>" <?= $selected === $code ? '' : 'disabled' ?> autocomplete="new-password" placeholder="<?= !empty($meta['secret']) ? 'Leave blank to keep current' : '' ?>">
              <?php endif; ?>
              <?php if (!empty($meta['hint'])): ?><div style="font-size:.68rem;color:var(--text-muted);margin-top:.2rem"><?= esc($meta['hint']) ?></div><?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>

        <?php if ($selected === 'voucher'): ?>
        <div style="font-size:.8rem;color:var(--text-muted)">The DinoviX voucher provider needs no controller credentials. It authorises guests locally and does not control the router.</div>
        <?php endif; ?>
      </div>
    </div>

    <div style="display:flex;gap:.5rem;padding-bottom:2rem">
      <a href="<?= base_url('admin/wifi') ?>" class="btn btn-outline"><i class="fa fa-times"></i> Cancel</a>
      <button type="submit" class="btn btn-primary" style="flex:1"><i class="fa fa-save"></i> Save settings</button>
    </div>
  </form>
</div>

<script>
function switchProvider(code) {
  document.querySelectorAll('.cred-section').forEach(sec => {
    const active = sec.dataset.provider === code;
    sec.style.display = active ? 'block' : 'none';
    sec.querySelectorAll('.cred-input').forEach(input => { input.disabled = !active; });
  });
}
</script>
<?php $this->endSection(); ?>
