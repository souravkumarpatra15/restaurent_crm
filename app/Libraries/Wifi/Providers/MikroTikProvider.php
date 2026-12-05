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
 * MikroTik RouterOS 7 REST adapter.
 *
 * Implemented against the documented RouterOS REST API. Hardware certification
 * is still pending (see docs/WIFI_PROVIDERS.md); the adapter reports health
 * honestly and never fabricates a connection.
 *
 * Credentials: base_url (https://router), username, password, verify_tls,
 * hotspot_server (optional), hotspot_profile (optional).
 */
class MikroTikProvider extends AbstractWifiProvider
{
    public const CODE = 'mikrotik';

    public function getProviderCapabilities(): ProviderCapabilities
    {
        return $this->capabilities(
            [
                WifiCapability::TEST_CONNECTION,
                WifiCapability::AUTHENTICATE,
                WifiCapability::DISCONNECT,
                WifiCapability::BLOCK,
                WifiCapability::UNBLOCK,
                WifiCapability::ACTIVE_SESSIONS,
                WifiCapability::SESSION_DETAILS,
                WifiCapability::CONTROLLER_HEALTH,
            ],
            ['provider_managed', 'click_through'],
            true,
            ['Usage history is not exposed by the RouterOS hotspot REST endpoints.'],
        );
    }

    public function testConnection(): ControllerHealth
    {
        $start = microtime(true);
        $res   = $this->request('GET', '/rest/system/resource');
        if ($res['status'] === 200 && is_array($res['json'])) {
            return ControllerHealth::up((int) round((microtime(true) - $start) * 1000), 'RouterOS REST reachable.');
        }

        return ControllerHealth::down($this->errorMessage($res));
    }

    public function getControllerHealth(): ControllerHealth
    {
        return $this->testConnection();
    }

    public function authenticateGuest(GuestAuthRequest $request): GuestAuthResult
    {
        $mac = $this->normalizeMac($request->deviceMac);

        if ($mac !== null) {
            // Remove any previous binding for this MAC (blocked or bypassed).
            $this->deleteBindingsForMac($mac);

            $payload = [
                'mac-address' => $mac,
                'type'        => 'bypassed',
                'comment'     => 'dnx:' . $request->sessionRef,
            ];
            $server = $this->credential('hotspot_server');
            if (is_string($server) && $server !== '') {
                $payload['server'] = $server;
            }

            $res = $this->request('POST', '/rest/ip/hotspot/ip-binding', ['json' => $payload]);
            if (!in_array($res['status'], [200, 201], true)) {
                return GuestAuthResult::failure($this->errorMessage($res), $res);
            }

            $expires = date('Y-m-d H:i:s', time() + max(1, $request->durationMin) * 60);
            return GuestAuthResult::success(
                $request->sessionRef,
                $expires,
                'Device authorised on the MikroTik hotspot by MAC bypass. Connect to the configured SSID.',
                true,
                ['mode' => 'ip-binding'],
            );
        }

        $password = bin2hex(random_bytes(8));
        $profile  = (string) $this->credential('hotspot_profile', 'default');
        $res      = $this->request('POST', '/rest/ip/hotspot/user', ['json' => [
            'name'         => $request->sessionRef,
            'password'     => $password,
            'profile'      => $profile,
            'limit-uptime' => max(1, $request->durationMin) . 'm',
            'comment'      => 'dnx guest',
        ]]);

        if (!in_array($res['status'], [200, 201], true)) {
            return GuestAuthResult::failure($this->errorMessage($res), $res);
        }

        $expires = date('Y-m-d H:i:s', time() + max(1, $request->durationMin) * 60);
        return GuestAuthResult::success(
            $request->sessionRef,
            $expires,
            'Hotspot user created. The guest must still sign in through the MikroTik hotspot login page.',
            false,
            ['mode' => 'hotspot-user', 'username' => $request->sessionRef],
        );
    }

    public function getActiveSessions(): array
    {
        $res = $this->request('GET', '/rest/ip/hotspot/active');
        if ($res['status'] !== 200 || !is_array($res['json'])) {
            return [];
        }

        return array_map(fn (array $row) => $this->mapSession($row), $res['json']);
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
        return UsageStatistics::unsupported($from, $to, 'RouterOS hotspot REST does not expose historical usage.');
    }

    public function disconnectDevice(string $sessionRef): OperationResult
    {
        $res = $this->request('GET', '/rest/ip/hotspot/active');
        if ($res['status'] !== 200 || !is_array($res['json'])) {
            return OperationResult::failure($this->errorMessage($res));
        }

        foreach ($res['json'] as $row) {
            $id = (string) ($row['.id'] ?? '');
            if ($id === '') {
                continue;
            }
            $matches = in_array($sessionRef, [
                (string) ($row['.id'] ?? ''),
                (string) ($row['user'] ?? ''),
                (string) ($row['mac-address'] ?? ''),
            ], true);

            if ($matches) {
                $del = $this->request('DELETE', '/rest/ip/hotspot/active/' . rawurlencode($id));
                return in_array($del['status'], [200, 204], true)
                    ? OperationResult::success('Hotspot session disconnected.')
                    : OperationResult::failure($this->errorMessage($del));
            }
        }

        return OperationResult::failure('Active session not found on the controller.');
    }

    public function blockDevice(string $deviceMac, string $reason = ''): OperationResult
    {
        $mac = $this->normalizeMac($deviceMac);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $this->deleteBindingsForMac($mac);
        $res = $this->request('POST', '/rest/ip/hotspot/ip-binding', ['json' => [
            'mac-address' => $mac,
            'type'        => 'blocked',
            'comment'     => 'dnx blocked: ' . mb_substr($reason, 0, 100),
        ]]);

        return in_array($res['status'], [200, 201], true)
            ? OperationResult::success('Device blocked on the MikroTik hotspot.')
            : OperationResult::failure($this->errorMessage($res));
    }

    public function unblockDevice(string $deviceMac): OperationResult
    {
        $mac = $this->normalizeMac($deviceMac);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $removed = $this->deleteBindingsForMac($mac, 'blocked');
        return $removed > 0
            ? OperationResult::success('Blocked binding removed.')
            : OperationResult::success('No blocked binding existed for this device.');
    }

    private function deleteBindingsForMac(string $mac, ?string $type = null): int
    {
        $path = '/rest/ip/hotspot/ip-binding?mac-address=' . rawurlencode($mac);
        $res  = $this->request('GET', $path);
        if ($res['status'] !== 200 || !is_array($res['json'])) {
            return 0;
        }

        $removed = 0;
        foreach ($res['json'] as $row) {
            if ($type !== null && ($row['type'] ?? '') !== $type) {
                continue;
            }
            $id = (string) ($row['.id'] ?? '');
            if ($id === '') {
                continue;
            }
            $del = $this->request('DELETE', '/rest/ip/hotspot/ip-binding/' . rawurlencode($id));
            if (in_array($del['status'], [200, 204], true)) {
                $removed++;
            }
        }
        return $removed;
    }

    private function mapSession(array $row): WifiSession
    {
        $user = (string) ($row['user'] ?? '');
        $ref  = str_starts_with($user, 'dnx:') ? substr($user, 4) : ($user !== '' ? $user : (string) ($row['mac-address'] ?? ''));

        return new WifiSession(
            $ref,
            (string) ($row['.id'] ?? ''),
            $row['mac-address'] ?? null,
            $row['address'] ?? null,
            $row['server'] ?? null,
            'active',
            $row['uptime'] ?? null,
            null,
            null,
            (int) ($row['bytes-in'] ?? 0),
            (int) ($row['bytes-out'] ?? 0),
            ['mikrotik' => true],
        );
    }

    private function request(string $method, string $path, array $options = []): array
    {
        $base = (string) $this->credential('base_url', $this->credential('host', ''));
        if ($base === '') {
            return ['status' => 0, 'body' => '', 'json' => null, 'headers' => [], 'error' => 'Router base URL is not configured.'];
        }
        if (!str_starts_with($base, 'http://') && !str_starts_with($base, 'https://')) {
            $base = 'https://' . $base;
        }

        $options['auth']   = [(string) $this->credential('username', ''), (string) $this->credential('password', '')];
        $options['verify'] = (bool) $this->credential('verify_tls', false);
        $options['headers'] = ['Accept' => 'application/json'];

        return $this->http->request($method, rtrim($base, '/') . $path, $options);
    }

    private function errorMessage(array $res): string
    {
        if (!empty($res['error'])) {
            return 'Controller unreachable: ' . $res['error'];
        }
        $json = is_array($res['json'] ?? null) ? $res['json'] : [];
        $detail = $json['detail'] ?? $json['message'] ?? '';
        return 'Controller returned HTTP ' . ($res['status'] ?? 0) . ($detail ? ' — ' . $detail : '');
    }
}
