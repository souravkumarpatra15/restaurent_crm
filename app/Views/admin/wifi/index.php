<?php $this->extend('layouts/main'); $this->section('content'); ?>
<?php
$capMap = $caps->toArray()['capabilities'];
$fmtBytes = function (int $bytes): string {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)    return number_format($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)       return number_format($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
};
$maxDaily = 0;
foreach ($stats['daily'] as $d) { $maxDaily = max($maxDaily, (int) $d['connections']); }
?>
<div style="padding:0 1rem">

  <!-- Header -->
  <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;margin-bottom:1rem;flex-wrap:wrap">
    <div>
      <div style="font-size:.8rem;color:var(--text-muted)">
        Provider: <strong><?= esc($providerLabel) ?></strong>
        <?php if (!empty($settings['ssid'])): ?> · SSID <strong><?= esc($settings['ssid']) ?></strong><?php endif; ?>
      </div>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
      <a href="<?= base_url('admin/wifi/settings') ?>" class="btn btn-outline"><i class="fa fa-gear"></i> Settings</a>
      <button class="btn btn-outline" onclick="testConnection()"><i class="fa fa-plug-circle-check"></i> Test connection</button>
      <button class="btn btn-outline" onclick="postAction('<?= base_url('admin/wifi/reconcile') ?>')"><i class="fa fa-rotate"></i> Reconcile</button>
      <button class="btn btn-outline" onclick="postAction('<?= base_url('admin/wifi/expire') ?>')"><i class="fa fa-clock"></i> Expire due</button>
    </div>
  </div>

  <!-- Controller / provider status -->
  <div class="card" style="margin-bottom:1rem">
    <div class="card-body" style="display:flex;gap:1rem;align-items:flex-start;flex-wrap:wrap">
      <div style="flex:1;min-width:240px">
        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.35rem">
          <span class="badge" style="background:<?= $health['status'] === 'up' ? '#DCFCE7' : ($health['status'] === 'down' ? '#FEF2F2' : '#F1F5F9') ?>;color:<?= $health['status'] === 'up' ? '#15803D' : ($health['status'] === 'down' ? '#B91C1C' : '#64748B') ?>">
            <?= $health['status'] === 'up' ? 'CONTROLLER ONLINE' : ($health['status'] === 'down' ? 'CONTROLLER UNREACHABLE' : 'NOT MONITORED') ?>
          </span>
          <?php if (!empty($health['latency_ms'])): ?><span style="font-size:.72rem;color:var(--text-muted)"><?= (int) $health['latency_ms'] ?> ms</span><?php endif; ?>
        </div>
        <div style="font-size:.8rem;color:var(--text-muted)"><?= esc($health['message'] ?: 'No health information available.') ?></div>
        <?php if (!empty($health['checked_at'])): ?>
        <div style="font-size:.7rem;color:var(--text-muted);margin-top:.25rem">Checked <?= esc($health['checked_at']) ?></div>
        <?php endif; ?>
      </div>
      <div style="min-width:220px">
        <div style="font-size:.72rem;font-weight:800;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem">Provider capabilities</div>
        <div style="display:flex;flex-wrap:wrap;gap:.3rem">
          <?php foreach (\App\Libraries\Wifi\WifiCapability::cases() as $cap): ?>
          <span class="badge" style="background:<?= $capMap[$cap->value] ? '#F0FDF4' : '#F8FAFC' ?>;color:<?= $capMap[$cap->value] ? '#15803D' : '#94A3B8' ?>;text-decoration:<?= $capMap[$cap->value] ? 'none' : 'line-through' ?>"><?= esc($cap->label()) ?></span>
          <?php endforeach; ?>
        </div>
        <?php foreach ($caps->notes as $note): ?>
        <div style="font-size:.7rem;color:var(--text-muted);margin-top:.4rem"><?= esc($note) ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats-grid" style="margin-bottom:1rem">
    <div class="stat-card blue">
      <div class="stat-icon blue"><i class="fa fa-wifi"></i></div>
      <div class="stat-value"><?= (int) $stats['connected'] ?></div>
      <div class="stat-label">Connected now</div>
    </div>
    <div class="stat-card green">
      <div class="stat-icon green"><i class="fa fa-user-check"></i></div>
      <div class="stat-value"><?= (int) $stats['total_connections'] ?></div>
      <div class="stat-label">Connections (<?= esc($from) ?> → <?= esc($to) ?>)</div>
    </div>
    <div class="stat-card orange">
      <div class="stat-icon orange"><i class="fa fa-clock-rotate-left"></i></div>
      <div class="stat-value"><?= (int) $stats['expired_sessions'] ?></div>
      <div class="stat-label">Expired sessions</div>
    </div>
    <div class="stat-card red">
      <div class="stat-icon red"><i class="fa fa-ban"></i></div>
      <div class="stat-value"><?= (int) $stats['blocked_devices'] ?></div>
      <div class="stat-label">Blocked devices</div>
    </div>
  </div>

  <!-- Usage + daily chart -->
  <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:1rem;margin-bottom:1rem" class="wifi-two">
    <div class="card">
      <div class="card-header"><span class="card-title"><i class="fa fa-chart-simple" style="color:var(--primary)"></i> Data recorded</span></div>
      <div class="card-body">
        <div style="display:flex;justify-content:space-between;padding:.35rem 0"><span style="color:var(--text-muted);font-size:.82rem">Download</span><strong><?= $fmtBytes((int) $stats['bytes_in']) ?></strong></div>
        <div style="display:flex;justify-content:space-between;padding:.35rem 0"><span style="color:var(--text-muted);font-size:.82rem">Upload</span><strong><?= $fmtBytes((int) $stats['bytes_out']) ?></strong></div>
        <div style="font-size:.7rem;color:var(--text-muted);margin-top:.5rem">
          <?= $capMap['usage_statistics'] ? 'Totals are read from sessions and provider accounting events.' : 'This provider does not expose usage statistics. Only locally recorded figures are shown.' ?>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><span class="card-title"><i class="fa fa-chart-column" style="color:var(--primary)"></i> Connections · last 7 days</span></div>
      <div class="card-body">
        <?php if (empty($stats['daily'])): ?>
        <div style="font-size:.8rem;color:var(--text-muted);padding:.5rem 0">No connections recorded yet.</div>
        <?php else: ?>
        <div style="display:flex;align-items:flex-end;gap:.5rem;height:110px">
          <?php foreach ($stats['daily'] as $d): $h = $maxDaily > 0 ? max(4, (int) round(((int) $d['connections'] / $maxDaily) * 100)) : 4; ?>
          <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:.25rem" title="<?= esc($d['day']) ?>: <?= (int) $d['connections'] ?>">
            <div style="font-size:.65rem;font-weight:800;color:var(--text-muted)"><?= (int) $d['connections'] ?></div>
            <div style="width:100%;height:<?= $h ?>px;background:var(--primary);border-radius:5px 5px 0 0;opacity:.85"></div>
            <div style="font-size:.6rem;color:var(--text-muted)"><?= esc(date('D', strtotime($d['day']))) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Filters -->
  <div class="card" style="margin-bottom:1rem">
    <div class="card-body">
      <form method="GET" action="<?= base_url('admin/wifi') ?>" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="margin:0"><label class="form-label">From</label><input type="date" class="form-control" name="from" value="<?= esc($from) ?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">To</label><input type="date" class="form-control" name="to" value="<?= esc($to) ?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Status</label>
          <select class="form-control" name="status">
            <option value="">All</option>
            <?php foreach (['pending','active','expired','disconnected','blocked','failed','unavailable'] as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin:0;flex:1;min-width:180px"><label class="form-label">Search</label><input type="text" class="form-control" name="search" value="<?= esc($search) ?>" placeholder="MAC, guest, table, session"></div>
        <button class="btn btn-primary" type="submit"><i class="fa fa-filter"></i> Apply</button>
        <a class="btn btn-outline" href="<?= base_url('admin/wifi/export?from=' . urlencode($from) . '&to=' . urlencode($to) . '&status=' . urlencode($statusFilter) . '&search=' . urlencode($search)) ?>"><i class="fa fa-download"></i> CSV</a>
      </form>
    </div>
  </div>

  <!-- Sessions -->
  <div class="card" style="margin-bottom:1rem">
    <div class="card-header">
      <span class="card-title"><i class="fa fa-users" style="color:var(--primary)"></i> Sessions</span>
      <span style="font-size:.75rem;color:var(--text-muted)"><?= count($stats['sessions']) ?> shown</span>
    </div>
    <div class="table-wrap">
      <?php if (empty($stats['sessions'])): ?>
      <div class="empty-state" style="padding:2rem"><i class="fa fa-wifi"></i><p>No sessions in this period.</p></div>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>Session</th><th>Guest / device</th><th>Table</th><th>Status</th><th>Started</th><th>Expires</th><th>Data</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($stats['sessions'] as $s): ?>
          <tr>
            <td style="font-size:.72rem"><code><?= esc($s['session_ref']) ?></code><div style="color:var(--text-muted)"><?= esc($s['auth_method']) ?></div></td>
            <td style="font-size:.78rem">
              <div style="font-weight:700"><?= esc($s['guest_name'] ?: ($s['device_name'] ?: 'Guest')) ?></div>
              <div style="color:var(--text-muted);font-size:.7rem"><?= esc($s['device_mac'] ?: 'MAC not reported') ?><?= $s['device_ip'] ? ' · ' . esc($s['device_ip']) : '' ?></div>
            </td>
            <td style="font-size:.78rem"><?= $s['table_number'] ? 'Table ' . esc($s['table_number']) : '—' ?></td>
            <td>
              <?php $sc = ['active'=>'#DCFCE7/#15803D','expired'=>'#F1F5F9/#64748B','blocked'=>'#FEF2F2/#B91C1C','failed'=>'#FEF2F2/#B91C1C','pending'=>'#FFFBEB/#92400E']; [$bg,$fg] = explode('/', $sc[$s['status']] ?? '#F1F5F9/#64748B'); ?>
              <span class="badge" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= ucfirst(esc($s['status'])) ?></span>
            </td>
            <td style="font-size:.72rem;color:var(--text-muted)"><?= esc($s['started_at'] ?: '—') ?></td>
            <td style="font-size:.72rem;color:var(--text-muted)"><?= esc($s['expires_at'] ?: '—') ?></td>
            <td style="font-size:.72rem"><?= $fmtBytes((int) $s['bytes_in']) ?> / <?= $fmtBytes((int) $s['bytes_out']) ?></td>
            <td style="white-space:nowrap">
              <?php if ($s['status'] === 'active' && $capMap['disconnect']): ?>
              <form method="POST" action="<?= base_url('admin/wifi/disconnect/' . (int) $s['id']) ?>" style="display:inline" onsubmit="return confirm('Disconnect this device?')">
                <?= csrf_field() ?><button class="btn btn-sm btn-outline" type="submit"><i class="fa fa-plug"></i></button>
              </form>
              <?php endif; ?>
              <?php if (!empty($s['device_mac']) && $capMap['block']): ?>
              <form method="POST" action="<?= base_url('admin/wifi/block') ?>" style="display:inline" onsubmit="return confirm('Block this device on the network?')">
                <?= csrf_field() ?>
                <input type="hidden" name="device_mac" value="<?= esc($s['device_mac']) ?>">
                <input type="hidden" name="reason" value="Blocked from dashboard">
                <button class="btn btn-sm btn-outline" type="submit" style="color:#B91C1C"><i class="fa fa-ban"></i></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Blocked devices -->
  <div class="card" style="margin-bottom:1rem">
    <div class="card-header"><span class="card-title"><i class="fa fa-ban" style="color:#B91C1C"></i> Blocked devices</span></div>
    <div class="table-wrap">
      <?php if (empty($blocked)): ?>
      <div style="padding:1rem;font-size:.8rem;color:var(--text-muted)">No blocked devices.</div>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>MAC</th><th>Reason</th><th>Blocked at</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($blocked as $b): ?>
          <tr>
            <td><code><?= esc($b['device_mac']) ?></code></td>
            <td style="font-size:.78rem"><?= esc($b['reason'] ?: '—') ?></td>
            <td style="font-size:.72rem;color:var(--text-muted)"><?= esc($b['blocked_at']) ?></td>
            <td>
              <?php if ($capMap['unblock']): ?>
              <form method="POST" action="<?= base_url('admin/wifi/unblock') ?>">
                <?= csrf_field() ?><input type="hidden" name="device_mac" value="<?= esc($b['device_mac']) ?>">
                <button class="btn btn-sm btn-outline" type="submit"><i class="fa fa-unlock"></i> Unblock</button>
              </form>
              <?php else: ?>
              <span style="font-size:.72rem;color:var(--text-muted)">Unsupported by provider</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Vouchers -->
  <div class="card" style="margin-bottom:1rem">
    <div class="card-header">
      <span class="card-title"><i class="fa fa-ticket" style="color:var(--primary)"></i> Vouchers</span>
      <button class="btn btn-sm btn-primary" onclick="openModal('voucherModal')"><i class="fa fa-plus"></i> New voucher</button>
    </div>
    <div class="table-wrap">
      <?php if (empty($vouchers)): ?>
      <div style="padding:1rem;font-size:.8rem;color:var(--text-muted)">No vouchers yet. Create one and hand it to a guest.</div>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>Prefix</th><th>Uses</th><th>Duration</th><th>Expires</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($vouchers as $v): ?>
          <tr>
            <td><code><?= esc($v['code_prefix']) ?>••••</code></td>
            <td style="font-size:.78rem"><?= (int) $v['used_count'] ?> / <?= (int) $v['max_uses'] ?></td>
            <td style="font-size:.78rem"><?= $v['duration_min'] ? (int) $v['duration_min'] . ' min' : 'Branch default' ?></td>
            <td style="font-size:.72rem;color:var(--text-muted)"><?= esc($v['expires_at'] ?: 'No expiry') ?></td>
            <td><span class="badge" style="background:<?= (int) $v['is_active'] ? '#DCFCE7' : '#F1F5F9' ?>;color:<?= (int) $v['is_active'] ? '#15803D' : '#64748B' ?>"><?= (int) $v['is_active'] ? 'Active' : 'Revoked' ?></span></td>
            <td>
              <?php if ((int) $v['is_active']): ?>
              <form method="POST" action="<?= base_url('admin/wifi/vouchers/revoke/' . (int) $v['id']) ?>" onsubmit="return confirm('Revoke this voucher?')">
                <?= csrf_field() ?><button class="btn btn-sm btn-outline" type="submit"><i class="fa fa-ban"></i></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Table service requests -->
  <div class="card" style="margin-bottom:1rem">
    <div class="card-header"><span class="card-title"><i class="fa fa-bell" style="color:var(--primary)"></i> Table service requests</span></div>
    <div class="table-wrap">
      <?php if (empty($serviceRequests)): ?>
      <div style="padding:1rem;font-size:.8rem;color:var(--text-muted)">No open requests. Guests can call a waiter, ask for water or the bill from the table QR.</div>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>Table</th><th>Type</th><th>Note</th><th>Requested</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($serviceRequests as $r): ?>
          <tr>
            <td style="font-weight:700">Table <?= esc($r['table_number'] ?: '—') ?></td>
            <td><span class="badge" style="background:#EFF6FF;color:#1D4ED8"><?= ucfirst(esc($r['type'])) ?></span></td>
            <td style="font-size:.78rem"><?= esc($r['note'] ?: '—') ?></td>
            <td style="font-size:.72rem;color:var(--text-muted)"><?= esc($r['requested_at']) ?></td>
            <td style="white-space:nowrap">
              <form method="POST" action="<?= base_url('admin/wifi/service/' . (int) $r['id']) ?>" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="status" value="acknowledged">
                <button class="btn btn-sm btn-outline" type="submit">Ack</button>
              </form>
              <form method="POST" action="<?= base_url('admin/wifi/service/' . (int) $r['id']) ?>" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="status" value="completed">
                <button class="btn btn-sm btn-primary" type="submit">Done</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Connectors -->
  <div class="card" style="margin-bottom:2rem">
    <div class="card-header">
      <span class="card-title"><i class="fa fa-server" style="color:var(--primary)"></i> Edge connectors</span>
      <button class="btn btn-sm btn-primary" onclick="openModal('connectorModal')"><i class="fa fa-plus"></i> Register connector</button>
    </div>
    <div class="card-body" style="font-size:.75rem;color:var(--text-muted);padding-bottom:.5rem">
      Connectors run inside the restaurant network and only make outbound HTTPS calls. No router port is exposed to the internet.
    </div>
    <div class="table-wrap">
      <?php if (empty($connectors)): ?>
      <div style="padding:1rem;font-size:.8rem;color:var(--text-muted)">No connector registered for this branch.</div>
      <?php else: ?>
      <table class="table">
        <thead><tr><th>Name</th><th>UID</th><th>Version</th><th>Last heartbeat</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($connectors as $c): $online = !empty($c['last_heartbeat_at']) && strtotime($c['last_heartbeat_at']) >= time() - (int) config('Wifi')->connectorHeartbeatGraceSeconds; ?>
          <tr>
            <td style="font-weight:700"><?= esc($c['name']) ?></td>
            <td style="font-size:.72rem"><code><?= esc($c['connector_uid']) ?></code></td>
            <td style="font-size:.72rem"><?= esc($c['version'] ?: '—') ?></td>
            <td style="font-size:.72rem;color:var(--text-muted)"><?= esc($c['last_heartbeat_at'] ?: 'Never') ?></td>
            <td><span class="badge" style="background:<?= $c['status'] === 'active' ? ($online ? '#DCFCE7' : '#FFFBEB') : '#F1F5F9' ?>;color:<?= $c['status'] === 'active' ? ($online ? '#15803D' : '#92400E') : '#64748B' ?>"><?= $c['status'] !== 'active' ? 'Revoked' : ($online ? 'Online' : 'Offline') ?></span></td>
            <td>
              <?php if ($c['status'] === 'active'): ?>
              <form method="POST" action="<?= base_url('admin/wifi/connectors/revoke/' . (int) $c['id']) ?>" onsubmit="return confirm('Revoke this connector? It will stop working immediately.')">
                <?= csrf_field() ?><button class="btn btn-sm btn-outline" type="submit"><i class="fa fa-ban"></i></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Voucher modal -->
<div class="modal-overlay" id="voucherModal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header"><span class="modal-title">Create voucher</span><button class="modal-close" onclick="closeModal('voucherModal')"><i class="fa fa-times"></i></button></div>
    <form method="POST" action="<?= base_url('admin/wifi/vouchers') ?>">
      <?= csrf_field() ?>
      <div class="modal-body">
        <div class="form-row cols-2">
          <div class="form-group"><label class="form-label">Max uses</label><input type="number" class="form-control" name="max_uses" value="1" min="1"></div>
          <div class="form-group"><label class="form-label">Duration (min)</label><input type="number" class="form-control" name="duration_min" placeholder="Branch default" min="1"></div>
        </div>
        <div class="form-group"><label class="form-label">Expires at (optional)</label><input type="datetime-local" class="form-control" name="expires_at"></div>
        <div style="font-size:.75rem;color:var(--text-muted)">The code is shown once after creation and stored encrypted.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('voucherModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Create</button>
      </div>
    </form>
  </div>
</div>

<!-- Connector modal -->
<div class="modal-overlay" id="connectorModal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header"><span class="modal-title">Register edge connector</span><button class="modal-close" onclick="closeModal('connectorModal')"><i class="fa fa-times"></i></button></div>
    <form method="POST" action="<?= base_url('admin/wifi/connectors/register') ?>">
      <?= csrf_field() ?>
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Connector name</label><input type="text" class="form-control" name="name" placeholder="e.g. Main router connector" maxlength="150" required></div>
        <div class="form-group"><label class="form-label">Version (optional)</label><input type="text" class="form-control" name="version" placeholder="1.0.0" maxlength="30"></div>
        <div style="font-size:.75rem;color:var(--text-muted)">The secret is shown once. Install it on the connector host; it is stored hashed and encrypted.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('connectorModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Register</button>
      </div>
    </form>
  </div>
</div>

<script>
function postAction(url) {
  const f = document.createElement('form');
  f.method = 'POST';
  f.action = url;
  const t = document.createElement('input');
  t.type = 'hidden'; t.name = '<?= csrf_token() ?>'; t.value = '<?= csrf_hash() ?>';
  f.appendChild(t);
  document.body.appendChild(f);
  f.submit();
}

async function testConnection() {
  const btn = event.target.closest('button');
  if (btn) btn.disabled = true;
  try {
    const body = new URLSearchParams();
    body.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
    const res = await fetch('<?= base_url('admin/wifi/test-connection') ?>', {method: 'POST', body});
    const data = await res.json();
    alert((data.health && data.health.message) || (data.success ? 'Controller reachable.' : 'Controller unreachable.'));
  } catch (e) {
    alert('Could not run the connection test.');
  } finally {
    if (btn) btn.disabled = false;
  }
}
</script>

<style>
@media(max-width:900px){.wifi-two{grid-template-columns:1fr !important}}
</style>
<?php $this->endSection(); ?>
