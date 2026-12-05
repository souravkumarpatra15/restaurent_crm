<?php

namespace App\Services\Wifi;

use App\Libraries\Wifi\CredentialVault;

/**
 * DinoviX Edge Connector foundation.
 *
 * The connector only makes outbound HTTPS calls. Credentials are revocable,
 * commands are signed, events are signed and replay-protected, and every
 * command has a timeout / retry ceiling.
 */
class ConnectorService
{
    private CredentialVault $vault;

    public function __construct(?CredentialVault $vault = null)
    {
        $this->vault = $vault ?? new CredentialVault();
    }

    /**
     * @return array{connector:array, secret:string}
     */
    public function register(int $restaurantId, int $branchId, string $name, string $version = '', ?int $createdBy = null): array
    {
        $uid    = 'conn_' . bin2hex(random_bytes(10));
        $secret = bin2hex(random_bytes(32));
        $now    = date('Y-m-d H:i:s');

        $db = \Config\Database::connect();
        $db->table('wifi_connector_devices')->insert([
            'restaurant_id'     => $restaurantId,
            'branch_id'         => $branchId,
            'name'              => mb_substr($name, 0, 150),
            'connector_uid'     => $uid,
            'secret_hash'       => $this->hashSecret($secret),
            'secret_encrypted'  => $this->vault->encrypt(['secret' => $secret]),
            'version'           => mb_substr($version, 0, 30),
            'status'            => 'active',
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);

        $connector = $db->table('wifi_connector_devices')->where('id', $db->insertID())->get()->getRowArray();

        (new WifiAudit())->log($restaurantId, $branchId, 'connector.registered', [
            'connector_uid' => $uid,
            'name'          => $name,
        ], 'wifi_connector', (int) $connector['id'], $createdBy);

        return ['connector' => $connector, 'secret' => $secret];
    }

    public function revoke(int $connectorId, int $restaurantId, int $branchId, ?int $actorId = null): bool
    {
        $db = \Config\Database::connect();
        $db->table('wifi_connector_devices')
            ->where('id', $connectorId)
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->update([
                'status'     => 'revoked',
                'revoked_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        (new WifiAudit())->log($restaurantId, $branchId, 'connector.revoked', [], 'wifi_connector', $connectorId, $actorId);

        return $db->affectedRows() > 0;
    }

    public function authenticate(string $uid, string $secret): ?array
    {
        if ($uid === '' || $secret === '') {
            return null;
        }

        $row = \Config\Database::connect()->table('wifi_connector_devices')
            ->where('connector_uid', $uid)
            ->where('status', 'active')
            ->get()->getRowArray();

        if (!$row) {
            return null;
        }

        return hash_equals((string) $row['secret_hash'], $this->hashSecret($secret)) ? $row : null;
    }

    public function heartbeat(array $connector, string $version, array $capabilities, string $ip): void
    {
        \Config\Database::connect()->table('wifi_connector_devices')
            ->where('id', $connector['id'])
            ->update([
                'version'           => mb_substr($version, 0, 30),
                'capabilities_json' => $capabilities ? json_encode($capabilities, JSON_UNESCAPED_SLASHES) : null,
                'last_heartbeat_at' => date('Y-m-d H:i:s'),
                'last_ip'           => $ip,
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);
    }

    public function isOnline(?array $connector): bool
    {
        if (!$connector || empty($connector['last_heartbeat_at'])) {
            return false;
        }
        $grace = (int) config('Wifi')->connectorHeartbeatGraceSeconds;
        return strtotime($connector['last_heartbeat_at']) >= time() - $grace;
    }

    /**
     * Queue a command for a connector and return its signed envelope.
     */
    public function enqueue(array $connector, string $type, array $payload, ?int $ttlSeconds = null): array
    {
        $ttl     = $ttlSeconds ?? (int) config('Wifi')->connectorCommandTtlSeconds;
        $now     = date('Y-m-d H:i:s');
        $ref     = 'cmd_' . bin2hex(random_bytes(12));
        $expires = date('Y-m-d H:i:s', time() + max(30, $ttl));
        $json    = json_encode($payload, JSON_UNESCAPED_SLASHES) ?: '{}';

        $db = \Config\Database::connect();
        $db->table('wifi_connector_commands')->insert([
            'connector_id'  => $connector['id'],
            'restaurant_id' => $connector['restaurant_id'],
            'branch_id'     => $connector['branch_id'],
            'command_ref'   => $ref,
            'type'          => $type,
            'payload_json'  => $json,
            'status'        => 'queued',
            'attempts'      => 0,
            'available_at'  => $now,
            'expires_at'    => $expires,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return $this->commandEnvelope([
            'command_ref' => $ref,
            'type'        => $type,
            'payload'     => $payload,
            'expires_at'  => $expires,
        ], $connector);
    }

    /**
     * Deliver due commands. Each delivery increments attempts; expired or
     * over-attempted commands are failed instead of retried forever.
     *
     * @return array<int, array>
     */
    public function poll(array $connector): array
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        // Expire stale commands first.
        $db->table('wifi_connector_commands')
            ->where('connector_id', $connector['id'])
            ->whereIn('status', ['queued', 'delivered'])
            ->where('expires_at <', $now)
            ->update(['status' => 'expired', 'updated_at' => $now]);

        $rows = $db->table('wifi_connector_commands')
            ->where('connector_id', $connector['id'])
            ->where('status', 'queued')
            ->where('available_at <=', $now)
            ->where('expires_at >', $now)
            ->orderBy('id', 'ASC')
            ->limit(50)
            ->get()->getResultArray();

        $maxAttempts = (int) config('Wifi')->connectorCommandMaxAttempts;
        $out = [];
        foreach ($rows as $row) {
            if ((int) $row['attempts'] >= $maxAttempts) {
                $db->table('wifi_connector_commands')->where('id', $row['id'])
                    ->update(['status' => 'failed', 'updated_at' => $now]);
                continue;
            }

            $db->table('wifi_connector_commands')->where('id', $row['id'])->update([
                'status'       => 'delivered',
                'attempts'     => (int) $row['attempts'] + 1,
                'delivered_at' => $now,
                'updated_at'   => $now,
            ]);

            $payload = json_decode((string) $row['payload_json'], true) ?: [];
            $out[] = $this->commandEnvelope([
                'command_ref' => $row['command_ref'],
                'type'        => $row['type'],
                'payload'     => $payload,
                'expires_at'  => $row['expires_at'],
            ], $connector);
        }

        return $out;
    }

    public function acknowledge(array $connector, string $commandRef, string $status, array $result = []): array
    {
        $db = \Config\Database::connect();
        $row = $db->table('wifi_connector_commands')
            ->where('connector_id', $connector['id'])
            ->where('command_ref', $commandRef)
            ->get()->getRowArray();

        if (!$row) {
            return ['ok' => false, 'message' => 'Unknown command reference.'];
        }

        $status = in_array($status, ['acked', 'failed'], true) ? $status : 'acked';
        $db->table('wifi_connector_commands')->where('id', $row['id'])->update([
            'status'      => $status,
            'acked_at'    => date('Y-m-d H:i:s'),
            'result_json' => $result ? json_encode($result, JSON_UNESCAPED_SLASHES) : null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'message' => 'Command acknowledged.'];
    }

    /**
     * Verify and store a signed event. Returns duplicate=true on replay.
     *
     * @return array{ok:bool, duplicate:bool, message:string}
     */
    public function ingestEvent(array $connector, string $eventKey, string $eventType, string $payloadJson, string $signature, int $timestamp): array
    {
        if ($eventKey === '' || $eventType === '') {
            return ['ok' => false, 'duplicate' => false, 'message' => 'event_key and event_type are required.'];
        }

        $skew = (int) config('Wifi')->connectorEventSkewSeconds;
        if ($timestamp <= 0 || abs(time() - $timestamp) > $skew) {
            return ['ok' => false, 'duplicate' => false, 'message' => 'Event timestamp is outside the allowed clock skew.'];
        }

        if (!$this->verifyEvent($connector, $payloadJson, $signature, $timestamp)) {
            return ['ok' => false, 'duplicate' => false, 'message' => 'Invalid event signature.'];
        }

        $db = \Config\Database::connect();
        $db->table('wifi_connector_events')->ignore(true)->insert([
            'connector_id' => $connector['id'],
            'event_key'    => mb_substr($eventKey, 0, 191),
            'event_type'   => $eventType,
            'payload_json' => $payloadJson,
            'signature'    => $signature,
            'received_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($db->affectedRows() !== 1) {
            return ['ok' => true, 'duplicate' => true, 'message' => 'Event already received.'];
        }

        return ['ok' => true, 'duplicate' => false, 'message' => 'Event accepted.'];
    }

    public function verifyEvent(array $connector, string $payloadJson, string $signature, int $timestamp): bool
    {
        $secret = $this->secretFor($connector);
        if ($secret === null) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payloadJson, $secret);
        return hash_equals($expected, $signature);
    }

    public function signCommand(array $connector, string $ref, string $type, string $payloadJson, string $expiresAt): string
    {
        $secret = $this->secretFor($connector) ?? '';
        return hash_hmac('sha256', $ref . '|' . $type . '|' . $payloadJson . '|' . $expiresAt, $secret);
    }

    private function commandEnvelope(array $command, array $connector): array
    {
        $json = json_encode($command['payload'], JSON_UNESCAPED_SLASHES) ?: '{}';
        return [
            'command_ref' => $command['command_ref'],
            'type'        => $command['type'],
            'payload'     => $command['payload'],
            'expires_at'  => $command['expires_at'],
            'signature'   => $this->signCommand($connector, $command['command_ref'], $command['type'], $json, $command['expires_at']),
        ];
    }

    private function secretFor(array $connector): ?string
    {
        if (!empty($connector['secret_encrypted'])) {
            try {
                $data = $this->vault->decrypt($connector['secret_encrypted']);
                return $data['secret'] ?? null;
            } catch (\Throwable $e) {
                log_message('error', 'Connector secret decryption failed: ' . $e->getMessage());
            }
        }
        return null;
    }

    private function hashSecret(string $secret): string
    {
        $pepper = (string) (env(config('Wifi')->connectorSecretEnv) ?: config('Encryption')->key);
        return hash_hmac('sha256', $secret, $pepper);
    }
}
