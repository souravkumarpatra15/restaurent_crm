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
 * TP-Link Omada Controller adapter (v5 API).
 *
 * Omada owns guest authorisation (portal / vouchers). DinoviX monitors and
 * manages connected clients. Endpoint variants differ between Omada releases;
 * hardware certification is pending and health is always reported truthfully.
 *
 * Credentials: base_url, username, password, site_id, verify_tls,
 * api_prefix (default "/api/v2"), controller_id (optional OmadacId header).
 */
class OmadaProvider extends AbstractWifiProvider
{
    public const CODE = 'omada';

    private ?string $token = null;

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
                'Guest authentication is handled by the Omada portal.',
                'Usage history is not exposed by the endpoints used here.',
            ],
        );
    }

    public function testConnection(): ControllerHealth
    {
        $start = microtime(true);
        $res   = $this->request('GET', '/sites/' . rawurlencode($this->siteId()) . '/clients?currentPage=1&currentPageSize=1');
        if ($res['status'] === 200) {
            return ControllerHealth::up((int) round((microtime(true) - $start) * 1000), 'Omada controller reachable.');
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
            'Omada performs guest authorisation in its own portal. DinoviX can monitor and manage connected clients, but cannot authorise them through this adapter.'
        );
    }

    public function getActiveSessions(): array
    {
        $res = $this->request('GET', '/sites/' . rawurlencode($this->siteId()) . '/clients?currentPage=1&currentPageSize=500');
        if ($res['status'] !== 200 || !is_array($res['json'])) {
            return [];
        }

        $rows = $res['json']['result']['data'] ?? $res['json']['data'] ?? [];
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
        return UsageStatistics::unsupported($from, $to, 'Omada usage history is not available from this adapter.');
    }

    public function disconnectDevice(string $sessionRef): OperationResult
    {
        $mac = $this->normalizeMac($sessionRef);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $res = $this->request('POST', '/sites/' . rawurlencode($this->siteId()) . '/clients/' . rawurlencode($mac) . '/disconnect');
        return in_array($res['status'], [200, 201, 204], true)
            ? OperationResult::success('Client disconnected on the Omada controller.')
            : OperationResult::failure($this->errorMessage($res));
    }

    public function blockDevice(string $deviceMac, string $reason = ''): OperationResult
    {
        return $this->setBlock($deviceMac, true);
    }

    public function unblockDevice(string $deviceMac): OperationResult
    {
        return $this->setBlock($deviceMac, false);
    }

    private function setBlock(string $deviceMac, bool $blocked): OperationResult
    {
        $mac = $this->normalizeMac($deviceMac);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $res = $this->request('POST', '/sites/' . rawurlencode($this->siteId()) . '/clients/' . rawurlencode($mac) . '/block', [
            'json' => ['block' => $blocked],
        ]);

        if (!in_array($res['status'], [200, 201, 204], true)) {
            return OperationResult::failure($this->errorMessage($res));
        }

        return OperationResult::success($blocked ? 'Client blocked on the Omada controller.' : 'Client unblocked on the Omada controller.');
    }

    private function mapSession(array $row): WifiSession
    {
        $mac = $this->normalizeMac($row['mac'] ?? null) ?? (string) ($row['mac'] ?? '');

        return new WifiSession(
            $mac,
            (string) ($row['id'] ?? $row['mac'] ?? ''),
            $mac,
            $row['ip'] ?? null,
            $row['name'] ?? $row['hostName'] ?? null,
            !empty($row['blocked']) ? 'blocked' : 'active',
            isset($row['connectTime']) ? date('Y-m-d H:i:s', (int) $row['connectTime']) : null,
            null,
            isset($row['lastSeen']) ? date('Y-m-d H:i:s', (int) $row['lastSeen']) : null,
            (int) ($row['rxBytes'] ?? 0),
            (int) ($row['txBytes'] ?? 0),
            ['omada' => true],
        );
    }

    private function request(string $method, string $path, array $options = []): array
    {
        $base = (string) $this->credential('base_url', '');
        if ($base === '') {
            return ['status' => 0, 'body' => '', 'json' => null, 'headers' => [], 'error' => 'Omada base URL is not configured.'];
        }
        if (!str_starts_with($base, 'http://') && !str_starts_with($base, 'https://')) {
            $base = 'https://' . $base;
        }

        $token = $this->login();
        if ($token === null) {
            return ['status' => 0, 'body' => '', 'json' => null, 'headers' => [], 'error' => 'Omada login failed.'];
        }

        $headers = [
            'Accept'       => 'application/json',
            'Access-Token' => $token,
        ];
        $controllerId = (string) $this->credential('controller_id', '');
        if ($controllerId !== '') {
            $headers['OmadacId'] = $controllerId;
        }

        $prefix = (string) $this->credential('api_prefix', '/api/v2');
        $options['headers'] = array_merge($headers, $options['headers'] ?? []);
        $options['verify']  = (bool) $this->credential('verify_tls', false);

        return $this->http->request($method, rtrim($base, '/') . rtrim($prefix, '/') . $path, $options);
    }

    private function login(): ?string
    {
        if ($this->token !== null) {
            return $this->token;
        }

        $base = (string) $this->credential('base_url', '');
        if (!str_starts_with($base, 'http://') && !str_starts_with($base, 'https://')) {
            $base = 'https://' . $base;
        }
        $prefix = (string) $this->credential('api_prefix', '/api/v2');

        $res = $this->http->request('POST', rtrim($base, '/') . rtrim($prefix, '/') . '/login', [
            'json' => [
                'username' => (string) $this->credential('username', ''),
                'password' => (string) $this->credential('password', ''),
            ],
            'verify' => (bool) $this->credential('verify_tls', false),
        ]);

        if ($res['status'] !== 200) {
            return null;
        }

        $token = $res['json']['token']
            ?? $res['json']['result']['token']
            ?? null;

        if (!is_string($token) || $token === '') {
            $raw = implode('; ', array_map('strval', $res['headers'] ?? []));
            if (preg_match('/(?:Access-Token|TPOMADA_SESSIONID)=([^;,\s]+)/i', $raw, $m)) {
                $token = $m[1];
            }
        }

        if (!is_string($token) || $token === '') {
            return null;
        }

        $this->token = $token;
        return $this->token;
    }

    private function siteId(): string
    {
        return (string) $this->credential('site_id', '');
    }

    private function errorMessage(array $res): string
    {
        if (!empty($res['error'])) {
            return 'Controller unreachable: ' . $res['error'];
        }
        $json = is_array($res['json'] ?? null) ? $res['json'] : [];
        $detail = $json['msg'] ?? $json['message'] ?? $json['errorCode'] ?? '';
        return 'Controller returned HTTP ' . ($res['status'] ?? 0) . ($detail ? ' — ' . $detail : '');
    }
}
