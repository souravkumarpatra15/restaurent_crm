<?php

namespace App\Libraries\Wifi\Providers;

use App\Libraries\Wifi\AbstractWifiProvider;
use App\Libraries\Wifi\Dto\ControllerHealth;
use App\Libraries\Wifi\Dto\GuestAuthRequest;
use App\Libraries\Wifi\Dto\GuestAuthResult;
use App\Libraries\Wifi\Dto\OperationResult;
use App\Libraries\Wifi\Dto\ProviderCapabilities;
use App\Libraries\Wifi\Dto\UsageStatistics;
use App\Libraries\Wifi\Dto\WifiSession;
use App\Libraries\Wifi\WifiCapability;

/**
 * Ubiquiti UniFi Network Controller adapter.
 *
 * UniFi owns guest authorisation (its own guest portal / vouchers). DinoviX
 * therefore monitors and manages already-connected clients but does not claim
 * to authenticate them. Hardware certification is pending.
 *
 * Credentials: base_url, api_key (preferred) OR username/password, site
 * (default "default"), verify_tls, api_prefix (default "/api").
 */
class UniFiProvider extends AbstractWifiProvider
{
    public const CODE = 'unifi';

    private ?string $cookie = null;

    public function getProviderCapabilities(): ProviderCapabilities
    {
        return $this->capabilities(
            [
                WifiCapability::TEST_CONNECTION,
                WifiCapability::DISCONNECT,
                WifiCapability::BLOCK,
                WifiCapability::UNBLOCK,
                WifiCapability::ACTIVE_SESSIONS,
                WifiCapability::SESSION_DETAILS,
                WifiCapability::CONTROLLER_HEALTH,
            ],
            [],
            true,
            [
                'Guest authentication is handled by the UniFi guest portal.',
                'Usage history is not exposed by the adopted-site API used here.',
            ],
        );
    }

    public function testConnection(): ControllerHealth
    {
        $start = microtime(true);
        $res   = $this->request('GET', '/s/' . rawurlencode($this->site()) . '/stat/sta');
        if ($res['status'] === 200) {
            return ControllerHealth::up((int) round((microtime(true) - $start) * 1000), 'UniFi controller reachable.');
        }
        return ControllerHealth::down($this->errorMessage($res));
    }

    public function getControllerHealth(): ControllerHealth
    {
        return $this->testConnection();
    }

    public function authenticateGuest(GuestAuthRequest $request): GuestAuthResult
    {
        return GuestAuthResult::failure(
            'UniFi performs guest authorisation in its own guest portal. DinoviX can monitor and manage connected clients, but cannot authorise them through this adapter.'
        );
    }

    public function getActiveSessions(): array
    {
        $res = $this->request('GET', '/s/' . rawurlencode($this->site()) . '/stat/sta');
        if ($res['status'] !== 200 || !is_array($res['json'])) {
            return [];
        }

        $rows = $res['json']['data'] ?? $res['json'];
        if (!is_array($rows)) {
            return [];
        }

        return array_map(fn (array $row) => $this->mapSession($row), array_values(array_filter($rows, 'is_array')));
    }

    public function getSessionDetails(string $sessionRef): ?WifiSession
    {
        foreach ($this->getActiveSessions() as $session) {
            if ($session->sessionRef === $sessionRef || $session->providerSessionId === $sessionRef) {
                return $session;
            }
        }
        return null;
    }

    public function getUsageStatistics(string $from, string $to): UsageStatistics
    {
        return UsageStatistics::unsupported($from, $to, 'UniFi usage history is not available from this adapter.');
    }

    public function disconnectDevice(string $sessionRef): OperationResult
    {
        return $this->stamgr('kick-sta', $sessionRef, 'Client disconnected on the UniFi controller.');
    }

    public function blockDevice(string $deviceMac, string $reason = ''): OperationResult
    {
        return $this->stamgr('block-sta', $deviceMac, 'Client blocked on the UniFi controller.');
    }

    public function unblockDevice(string $deviceMac): OperationResult
    {
        return $this->stamgr('unblock-sta', $deviceMac, 'Client unblocked on the UniFi controller.');
    }

    private function stamgr(string $cmd, string $macOrRef, string $successMessage): OperationResult
    {
        $mac = $this->normalizeMac($macOrRef);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $res = $this->request('POST', '/s/' . rawurlencode($this->site()) . '/cmd/stamgr', [
            'json' => ['cmd' => $cmd, 'mac' => $mac],
        ]);

        return in_array($res['status'], [200, 201, 204], true)
            ? OperationResult::success($successMessage)
            : OperationResult::failure($this->errorMessage($res));
    }

    private function mapSession(array $row): WifiSession
    {
        $mac = $this->normalizeMac($row['mac'] ?? null) ?? (string) ($row['mac'] ?? '');

        return new WifiSession(
            $mac,
            (string) ($row['_id'] ?? $row['mac'] ?? ''),
            $mac,
            $row['ip'] ?? null,
            $row['hostname'] ?? $row['name'] ?? null,
            !empty($row['blocked']) ? 'blocked' : 'active',
            isset($row['first_seen']) ? date('Y-m-d H:i:s', (int) $row['first_seen']) : null,
            null,
            isset($row['last_seen']) ? date('Y-m-d H:i:s', (int) $row['last_seen']) : null,
            (int) ($row['rx_bytes'] ?? 0),
            (int) ($row['tx_bytes'] ?? 0),
            ['unifi' => true],
        );
    }

    private function request(string $method, string $path, array $options = []): array
    {
        $base = (string) $this->credential('base_url', '');
        if ($base === '') {
            return ['status' => 0, 'body' => '', 'json' => null, 'headers' => [], 'error' => 'UniFi base URL is not configured.'];
        }
        if (!str_starts_with($base, 'http://') && !str_starts_with($base, 'https://')) {
            $base = 'https://' . $base;
        }

        $prefix = (string) $this->credential('api_prefix', '/api');
        $headers = ['Accept' => 'application/json'];

        $apiKey = (string) $this->credential('api_key', '');
        if ($apiKey !== '') {
            $headers['X-API-KEY'] = $apiKey;
        } else {
            $cookie = $this->login();
            if ($cookie === null) {
                return ['status' => 0, 'body' => '', 'json' => null, 'headers' => [], 'error' => 'UniFi login failed.'];
            }
            $headers['Cookie'] = $cookie;
        }

        $options['headers'] = array_merge($headers, $options['headers'] ?? []);
        $options['verify']  = (bool) $this->credential('verify_tls', false);

        return $this->http->request($method, rtrim($base, '/') . rtrim($prefix, '/') . $path, $options);
    }

    private function login(): ?string
    {
        if ($this->cookie !== null) {
            return $this->cookie;
        }

        $base = (string) $this->credential('base_url', '');
        if (!str_starts_with($base, 'http://') && !str_starts_with($base, 'https://')) {
            $base = 'https://' . $base;
        }
        $prefix = (string) $this->credential('api_prefix', '/api');

        $res = $this->http->request('POST', rtrim($base, '/') . rtrim($prefix, '/') . '/login', [
            'json'   => [
                'username' => (string) $this->credential('username', ''),
                'password' => (string) $this->credential('password', ''),
            ],
            'verify' => (bool) $this->credential('verify_tls', false),
        ]);

        if ($res['status'] !== 200) {
            return null;
        }

        $raw = implode('; ', array_map('strval', $res['headers'] ?? []));
        if (preg_match('/(?:TOKEN|unifises|csrf_token)=([^;,\s]+)/i', $raw, $m)) {
            $this->cookie = 'TOKEN=' . $m[1];
            return $this->cookie;
        }

        return null;
    }

    private function site(): string
    {
        $site = (string) $this->credential('site', 'default');
        return $site !== '' ? $site : 'default';
    }

    private function errorMessage(array $res): string
    {
        if (!empty($res['error'])) {
            return 'Controller unreachable: ' . $res['error'];
        }
        $json = is_array($res['json'] ?? null) ? $res['json'] : [];
        $detail = $json['meta']['msg'] ?? $json['message'] ?? '';
        return 'Controller returned HTTP ' . ($res['status'] ?? 0) . ($detail ? ' — ' . $detail : '');
    }
}
