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
 * FreeRADIUS SQL backend adapter.
 *
 * Uses the standard radcheck / radreply / radacct tables. The adapter only
 * reports capabilities for tables that actually exist; it never pretends a
 * missing RADIUS schema is working.
 */
class RadiusSqlProvider extends AbstractWifiProvider
{
    public const CODE = 'radius';

    private function table(string $key, string $default): string
    {
        $name = (string) $this->credential($key, $default);
        return preg_match('/^[A-Za-z0-9_]+$/', $name) ? $name : $default;
    }

    private function dbGroup(): ?string
    {
        $group = $this->credential('db_group', null);
        return is_string($group) && $group !== '' ? $group : null;
    }

    private function radiusDb(): \CodeIgniter\Database\BaseConnection
    {
        return \Config\Database::connect($this->dbGroup());
    }

    private function tablesExist(): bool
    {
        try {
            $db = $this->radiusDb();
            foreach ([
                $this->table('radcheck_table', 'radcheck'),
                $this->table('radreply_table', 'radreply'),
                $this->table('radacct_table', 'radacct'),
            ] as $table) {
                $db->table($table)->limit(1)->get();
            }
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function getProviderCapabilities(): ProviderCapabilities
    {
        $supported = [WifiCapability::TEST_CONNECTION, WifiCapability::CONTROLLER_HEALTH];
        if ($this->tablesExist()) {
            $supported = [
                WifiCapability::TEST_CONNECTION,
                WifiCapability::AUTHENTICATE,
                WifiCapability::DISCONNECT,
                WifiCapability::BLOCK,
                WifiCapability::UNBLOCK,
                WifiCapability::ACTIVE_SESSIONS,
                WifiCapability::SESSION_DETAILS,
                WifiCapability::USAGE_STATISTICS,
                WifiCapability::CONTROLLER_HEALTH,
            ];
        }

        return $this->capabilities(
            $supported,
            ['voucher', 'radius'],
            false,
            ['Requires a FreeRADIUS SQL schema and a NAS that reads it.'],
        );
    }

    public function testConnection(): ControllerHealth
    {
        $start = microtime(true);
        try {
            $db = $this->radiusDb();
            $db->table($this->table('radcheck_table', 'radcheck'))->limit(1)->get();
            $db->table($this->table('radacct_table', 'radacct'))->limit(1)->get();

            return ControllerHealth::up((int) round((microtime(true) - $start) * 1000), 'RADIUS SQL tables reachable.');
        } catch (\Throwable $e) {
            return ControllerHealth::down('RADIUS SQL schema unavailable: ' . $e->getMessage());
        }
    }

    public function getControllerHealth(): ControllerHealth
    {
        return $this->testConnection();
    }

    public function authenticateGuest(GuestAuthRequest $request): GuestAuthResult
    {
        if (!$this->tablesExist()) {
            return GuestAuthResult::failure('RADIUS SQL schema is not available on this server.');
        }

        $username = $this->usernameFor($request->sessionRef);
        $password = bin2hex(random_bytes(12));
        $db       = $this->radiusDb();
        $now      = $this->now();
        $expires  = date('Y-m-d H:i:s', time() + max(1, $request->durationMin) * 60);

        $db->transStart();
        $db->table($this->table('radcheck_table', 'radcheck'))->where('username', $username)->delete();
        $db->table($this->table('radcheck_table', 'radcheck'))->insert([
            'username'  => $username,
            'attribute' => 'Cleartext-Password',
            'op'        => ':=',
            'value'     => $password,
        ]);
        $db->table($this->table('radreply_table', 'radreply'))->where('username', $username)->delete();
        $db->table($this->table('radreply_table', 'radreply'))->insert([
            'username'  => $username,
            'attribute' => 'Session-Timeout',
            'op'        => ':=',
            'value'     => (string) max(60, $request->durationMin * 60),
        ]);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return GuestAuthResult::failure('Could not write the RADIUS authorisation record.');
        }

        return GuestAuthResult::success(
            $username,
            $expires,
            'RADIUS authorisation record created. The device must still authenticate through the network captive portal.',
            false,
            ['radius_username' => $username, 'issued_at' => $now],
        );
    }

    public function getActiveSessions(): array
    {
        if (!$this->tablesExist()) {
            return [];
        }

        $rows = $this->radiusDb()->table($this->table('radacct_table', 'radacct'))
            ->where('acctstoptime IS NULL', null, false)
            ->where('username LIKE', $this->prefix() . '%')
            ->orderBy('radacctid', 'DESC')
            ->limit(500)
            ->get()->getResultArray();

        return array_map(fn (array $row) => $this->mapSession($row), $rows);
    }

    public function getSessionDetails(string $sessionRef): ?WifiSession
    {
        if (!$this->tablesExist()) {
            return null;
        }

        $row = $this->radiusDb()->table($this->table('radacct_table', 'radacct'))
            ->where('username', $this->usernameFor($sessionRef))
            ->orderBy('radacctid', 'DESC')
            ->get()->getRowArray();

        return $row ? $this->mapSession($row) : null;
    }

    public function getUsageStatistics(string $from, string $to): UsageStatistics
    {
        if (!$this->tablesExist()) {
            return UsageStatistics::unsupported($from, $to, 'RADIUS SQL schema is not available.');
        }

        $row = $this->radiusDb()->table($this->table('radacct_table', 'radacct'))
            ->select('COUNT(*) AS sessions, COALESCE(SUM(acctinputoctets),0) AS bytes_in, COALESCE(SUM(acctoutputoctets),0) AS bytes_out, COALESCE(SUM(acctsessiontime),0) AS duration_seconds', false)
            ->where('username LIKE', $this->prefix() . '%')
            ->where('acctstarttime >=', $from . ' 00:00:00')
            ->where('acctstarttime <=', $to . ' 23:59:59')
            ->get()->getRowArray();

        return new UsageStatistics(
            true,
            $from,
            $to,
            (int) ($row['sessions'] ?? 0),
            (int) ($row['bytes_in'] ?? 0),
            (int) ($row['bytes_out'] ?? 0),
            (int) ($row['duration_seconds'] ?? 0),
        );
    }

    public function disconnectDevice(string $sessionRef): OperationResult
    {
        if (!$this->tablesExist()) {
            return OperationResult::unsupported('RADIUS SQL schema is not available.');
        }

        $this->radiusDb()->table($this->table('radacct_table', 'radacct'))
            ->where('username', $this->usernameFor($sessionRef))
            ->where('acctstoptime IS NULL', null, false)
            ->update([
                'acctstoptime'          => $this->now(),
                'acctterminatecause'    => 'Admin-Reset',
            ]);

        return OperationResult::success('RADIUS accounting session closed.');
    }

    public function blockDevice(string $deviceMac, string $reason = ''): OperationResult
    {
        if (!$this->tablesExist()) {
            return OperationResult::unsupported('RADIUS SQL schema is not available.');
        }

        $mac = $this->normalizeMac($deviceMac);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $username = $this->usernameFor($mac);
        $db       = $this->radiusDb();
        $db->table($this->table('radcheck_table', 'radcheck'))->where('username', $username)->delete();
        $db->table($this->table('radcheck_table', 'radcheck'))->insert([
            'username'  => $username,
            'attribute' => 'Auth-Type',
            'op'        => ':=',
            'value'     => 'Reject',
        ]);

        return OperationResult::success('RADIUS reject record written.');
    }

    public function unblockDevice(string $deviceMac): OperationResult
    {
        if (!$this->tablesExist()) {
            return OperationResult::unsupported('RADIUS SQL schema is not available.');
        }

        $mac = $this->normalizeMac($deviceMac);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $this->radiusDb()->table($this->table('radcheck_table', 'radcheck'))
            ->where('username', $this->usernameFor($mac))
            ->where('attribute', 'Auth-Type')
            ->where('value', 'Reject')
            ->delete();

        return OperationResult::success('RADIUS reject record removed.');
    }

    private function prefix(): string
    {
        $prefix = (string) $this->credential('username_prefix', 'dnx_');
        return preg_match('/^[A-Za-z0-9_-]+$/', $prefix) ? $prefix : 'dnx_';
    }

    private function usernameFor(string $ref): string
    {
        return $this->prefix() . preg_replace('/[^A-Za-z0-9_-]/', '', $ref);
    }

    private function mapSession(array $row): WifiSession
    {
        $username = (string) ($row['username'] ?? '');
        $ref      = str_starts_with($username, $this->prefix()) ? substr($username, strlen($this->prefix())) : $username;

        return new WifiSession(
            $ref,
            (string) ($row['acctsessionid'] ?? $row['radacctid'] ?? ''),
            $row['callingstationid'] ?? null,
            $row['nasipaddress'] ?? null,
            $row['calledstationid'] ?? null,
            empty($row['acctstoptime']) ? 'active' : 'disconnected',
            $row['acctstarttime'] ?? null,
            null,
            $row['acctstoptime'] ?? $row['acctupdatetime'] ?? null,
            (int) ($row['acctinputoctets'] ?? 0),
            (int) ($row['acctoutputoctets'] ?? 0),
            ['radius' => true],
        );
    }
}
