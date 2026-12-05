<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Libraries\Wifi\ProviderRegistry;
use App\Libraries\Wifi\WifiCapability;
use App\Services\Wifi\ConnectorService;
use App\Services\Wifi\VoucherService;
use App\Services\Wifi\WifiAudit;
use App\Services\Wifi\WifiSessionService;
use App\Services\Wifi\WifiSettingsService;

/**
 * Restaurant owner / branch manager Wi-Fi dashboard and settings.
 *
 * Every query is scoped by session restaurant_id and branch_id. Unsupported
 * provider operations are returned as unsupported — never as a fake success.
 */
class WifiController extends BaseController
{
    private WifiSessionService $wifi;
    private WifiSettingsService $settingsService;
    private ProviderRegistry $registry;
    private VoucherService $vouchers;
    private ConnectorService $connectors;
    private WifiAudit $audit;

    public function __construct()
    {
        $this->wifi            = new WifiSessionService();
        $this->settingsService = new WifiSettingsService();
        $this->registry        = new ProviderRegistry();
        $this->vouchers        = new VoucherService();
        $this->connectors      = new ConnectorService();
        $this->audit           = new WifiAudit();
    }

    public function index()
    {
        if (!$this->getPlanFeature('allow_guest_wifi')) {
            return $this->featureLocked('Guest Wi-Fi', 'fa-wifi', 'Upgrade your plan to offer free guest Wi-Fi from the table QR.', base_url('admin/billing'));
        }

        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');

        $from = $this->validDate($this->request->getGet('from')) ?: date('Y-m-d', strtotime('-6 days'));
        $to   = $this->validDate($this->request->getGet('to')) ?: date('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $settings = $this->wifi->settings($rid, $bid);
        $caps     = $this->wifi->capabilities($settings, $rid, $bid);
        $stats    = $this->wifi->stats($rid, $bid, $from, $to, [
            'status' => $this->request->getGet('status'),
            'search' => $this->request->getGet('search'),
        ]);

        $db = \Config\Database::connect();

        $blocked = $db->table('wifi_blocked_devices')
            ->where('restaurant_id', $rid)->where('branch_id', $bid)
            ->where('is_active', 1)->orderBy('id', 'DESC')->limit(100)
            ->get()->getResultArray();

        $serviceRequests = $db->table('table_service_requests r')
            ->select('r.*, t.table_number')
            ->join('tables t', 't.id = r.table_id', 'left')
            ->where('r.restaurant_id', $rid)->where('r.branch_id', $bid)
            ->whereIn('r.status', ['pending', 'acknowledged'])
            ->orderBy('r.id', 'DESC')->limit(50)
            ->get()->getResultArray();

        $connectors = $db->table('wifi_connector_devices')
            ->where('restaurant_id', $rid)->where('branch_id', $bid)
            ->orderBy('id', 'DESC')->get()->getResultArray();

        $providerMeta = [];
        foreach ($this->registry->describe() as $p) {
            $providerMeta[$p['code']] = $p['label'];
        }

        return view('admin/wifi/index', [
            'pageTitle'       => 'Guest Wi-Fi',
            'settings'        => $settings,
            'caps'            => $caps,
            'health'          => $this->cachedHealth($settings, $rid, $bid),
            'stats'           => $stats,
            'blocked'         => $blocked,
            'vouchers'        => $this->vouchers->listForBranch($rid, $bid, 50),
            'serviceRequests' => $serviceRequests,
            'connectors'      => $connectors,
            'providerLabel'   => $providerMeta[$settings['provider_code']] ?? $settings['provider_code'],
            'from'            => $from,
            'to'              => $to,
            'statusFilter'    => (string) $this->request->getGet('status'),
            'search'          => (string) $this->request->getGet('search'),
            'userName'        => session('user_name'),
            'userRole'        => session('role_slug'),
        ]);
    }

    public function settings()
    {
        if (!$this->getPlanFeature('allow_guest_wifi')) {
            return $this->featureLocked('Guest Wi-Fi', 'fa-wifi', 'Upgrade your plan to configure guest Wi-Fi.', base_url('admin/billing'));
        }

        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $settings = $this->settingsService->get($rid, $bid);

        $db = \Config\Database::connect();
        $credentialRows = $db->table('wifi_credentials')
            ->where('restaurant_id', $rid)->where('branch_id', $bid)
            ->get()->getResultArray();
        $credentialStatus = [];
        foreach ($credentialRows as $row) {
            $credentialStatus[$row['provider_code']] = [
                'label'      => $row['label'],
                'status'     => $row['last_test_status'],
                'message'    => $row['last_test_message'],
                'tested_at'  => $row['last_tested_at'],
            ];
        }

        return view('admin/wifi/settings', [
            'pageTitle'        => 'Wi-Fi Settings',
            'settings'         => $settings,
            'providers'        => $this->registry->describe(),
            'credentialStatus' => $credentialStatus,
            'userName'         => session('user_name'),
            'userRole'         => session('role_slug'),
        ]);
    }

    public function saveSettings()
    {
        if (!$this->getPlanFeature('allow_guest_wifi')) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Guest Wi-Fi is not included in your plan.']);
        }

        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');

        $providerCode = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $this->request->getPost('provider_code')));
        if (!$this->registry->exists($providerCode)) {
            return redirect()->back()->with('error', 'Select a valid Wi-Fi provider.');
        }

        $settings = $this->settingsService->save($rid, $bid, $this->request->getPost());

        $credentials = $this->credentialsFromPost($providerCode);
        if ($credentials !== []) {
            $existing = $this->settingsService->credentials($rid, $bid, $providerCode);
            $merged   = array_merge($existing, $credentials);
            $this->settingsService->saveCredentials($rid, $bid, $providerCode, $merged);
        }

        $this->audit->log($rid, $bid, 'settings.saved', [
            'provider_code' => $providerCode,
            'is_enabled'    => $settings['is_enabled'],
        ]);

        return redirect()->to(base_url('admin/wifi/settings'))->with('success', 'Wi-Fi settings saved.');
    }

    public function testConnection()
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $settings = $this->settingsService->get($rid, $bid);

        $health = $this->wifi->health($settings, $rid, $bid);
        $this->settingsService->markCredentialTest(
            $rid,
            $bid,
            (string) $settings['provider_code'],
            $health->reachable === true,
            $health->message
        );
        $this->audit->log($rid, $bid, 'provider.tested', [
            'provider_code' => $settings['provider_code'],
            'reachable'     => $health->reachable,
            'message'       => $health->message,
        ]);

        return $this->response->setJSON([
            'success' => $health->reachable === true,
            'health'  => $health->toArray(),
        ]);
    }

    public function disconnect($id)
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $session = \Config\Database::connect()->table('wifi_access_sessions')
            ->where('id', (int) $id)->where('restaurant_id', $rid)->where('branch_id', $bid)
            ->get()->getRowArray();

        if (!$session) {
            return redirect()->back()->with('error', 'Session not found.');
        }

        $result = $this->wifi->disconnect($rid, $bid, $session, (int) session('user_id'));
        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function block()
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $mac = (string) $this->request->getPost('device_mac');
        $reason = (string) $this->request->getPost('reason');

        $result = $this->wifi->block($rid, $bid, $mac, $reason, (int) session('user_id'));
        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function unblock()
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $mac = (string) $this->request->getPost('device_mac');

        $result = $this->wifi->unblock($rid, $bid, $mac, (int) session('user_id'));
        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function expireNow()
    {
        $count = $this->wifi->expireDue((int) session('branch_id'));
        return redirect()->back()->with('success', $count . ' expired session(s) closed.');
    }

    public function reconcileNow()
    {
        $result = $this->wifi->reconcile((int) session('restaurant_id'), (int) session('branch_id'));
        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message'] ?? 'Reconciled.');
    }

    public function createVoucher()
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');

        $voucher = $this->vouchers->create($rid, $bid, [
            'max_uses'     => max(1, (int) $this->request->getPost('max_uses')),
            'duration_min' => $this->request->getPost('duration_min') ?: null,
            'expires_at'   => $this->request->getPost('expires_at') ?: null,
        ], (int) session('user_id'));

        $this->audit->log($rid, $bid, 'voucher.created', ['voucher_id' => $voucher['id']], 'wifi_voucher', $voucher['id']);

        return redirect()->back()->with('success', 'Voucher created: ' . $voucher['code'] . ' (shown once)');
    }

    public function revokeVoucher($id)
    {
        $ok = $this->vouchers->revoke((int) $id, (int) session('restaurant_id'), (int) session('branch_id'));
        return redirect()->back()->with($ok ? 'success' : 'error', $ok ? 'Voucher revoked.' : 'Voucher not found.');
    }

    public function serviceAction($id)
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $status = (string) $this->request->getPost('status');
        if (!in_array($status, ['acknowledged', 'completed', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $db = \Config\Database::connect();
        $db->table('table_service_requests')
            ->where('id', (int) $id)->where('restaurant_id', $rid)->where('branch_id', $bid)
            ->update([
                'status'     => $status,
                'handled_by' => (int) session('user_id'),
                'handled_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->back()->with('success', 'Request updated.');
    }

    public function registerConnector()
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $name = trim((string) $this->request->getPost('name')) ?: 'Branch connector';

        $result = $this->connectors->register($rid, $bid, $name, (string) $this->request->getPost('version'), (int) session('user_id'));

        return redirect()->back()->with('success', 'Connector registered. UID: ' . $result['connector']['connector_uid'] . ' — secret (shown once): ' . $result['secret']);
    }

    public function revokeConnector($id)
    {
        $ok = $this->connectors->revoke((int) $id, (int) session('restaurant_id'), (int) session('branch_id'), (int) session('user_id'));
        return redirect()->back()->with($ok ? 'success' : 'error', $ok ? 'Connector revoked.' : 'Connector not found.');
    }

    public function export()
    {
        $rid = (int) session('restaurant_id');
        $bid = (int) session('branch_id');
        $from = $this->validDate($this->request->getGet('from')) ?: date('Y-m-d', strtotime('-6 days'));
        $to   = $this->validDate($this->request->getGet('to')) ?: date('Y-m-d');

        $stats = $this->wifi->stats($rid, $bid, $from, $to, [
            'status' => $this->request->getGet('status'),
            'search' => $this->request->getGet('search'),
        ]);

        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['session_ref', 'status', 'device_mac', 'device_name', 'guest_name', 'table', 'auth_method', 'started_at', 'expires_at', 'ended_at', 'bytes_in', 'bytes_out']);
        foreach ($stats['sessions'] as $row) {
            fputcsv($fh, [
                $row['session_ref'], $row['status'], $row['device_mac'], $row['device_name'], $row['guest_name'],
                $row['table_number'], $row['auth_method'], $row['started_at'], $row['expires_at'], $row['ended_at'],
                $row['bytes_in'], $row['bytes_out'],
            ]);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="wifi-sessions-' . $from . '_' . $to . '.csv"')
            ->setBody($csv);
    }

    /** @return array<string, mixed> */
    private function cachedHealth(array $settings, int $rid, int $bid): array
    {
        $key = 'wifi_admin_health_' . $bid;
        try {
            $cached = cache($key);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $health = $this->wifi->health($settings, $rid, $bid)->toArray();
        try {
            cache()->save($key, $health, (int) config('Wifi')->healthCacheSeconds);
        } catch (\Throwable $e) {
            // ignore
        }
        return $health;
    }

    /** @return array<string, mixed> */
    private function credentialsFromPost(string $providerCode): array
    {
        $whitelist = [
            'radius'   => ['db_group', 'radcheck_table', 'radreply_table', 'radacct_table', 'username_prefix'],
            'mikrotik' => ['base_url', 'username', 'password', 'hotspot_server', 'hotspot_profile', 'verify_tls'],
            'unifi'    => ['base_url', 'api_key', 'username', 'password', 'site', 'verify_tls'],
            'omada'    => ['base_url', 'username', 'password', 'site_id', 'controller_id', 'verify_tls'],
            'voucher'  => [],
        ];

        $fields = $whitelist[$providerCode] ?? [];
        $out = [];
        foreach ($fields as $field) {
            $value = $this->request->getPost('cred_' . $field);
            if ($field === 'verify_tls') {
                $out[$field] = $value ? 1 : 0;
                continue;
            }
            if ($value === null) {
                continue;
            }
            $value = trim((string) $value);
            // Blank secret fields keep the existing stored value.
            if ($value === '' && in_array($field, ['password', 'api_key'], true)) {
                continue;
            }
            $out[$field] = $value;
        }

        return $out;
    }

    private function validDate(?string $value): ?string
    {
        if (!$value || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        return $value;
    }
}
