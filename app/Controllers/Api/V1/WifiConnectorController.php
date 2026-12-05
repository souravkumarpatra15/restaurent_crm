<?php

namespace App\Controllers\API\V1;

use App\Controllers\BaseController;
use App\Services\Wifi\ConnectorService;

/**
 * DinoviX Edge Connector API — outbound-only.
 *
 * The connector authenticates with its revocable UID/secret on every call.
 * No staff bearer token and no public router port is involved.
 */
class WifiConnectorController extends BaseController
{
    private ConnectorService $connectors;

    public function __construct()
    {
        $this->connectors = new ConnectorService();
    }

    public function heartbeat()
    {
        $connector = $this->authenticate();
        if (!$connector) {
            return $this->deny();
        }

        $body = $this->jsonBody();
        $this->connectors->heartbeat(
            $connector,
            (string) ($body['version'] ?? ''),
            is_array($body['capabilities'] ?? null) ? $body['capabilities'] : [],
            $this->request->getIPAddress()
        );

        return $this->ok([
            'connector_uid'    => $connector['connector_uid'],
            'server_time'      => date('c'),
            'next_poll_seconds'=> 15,
            'command_ttl'      => (int) config('Wifi')->connectorCommandTtlSeconds,
        ]);
    }

    public function commands()
    {
        $connector = $this->authenticate();
        if (!$connector) {
            return $this->deny();
        }

        $commands = $this->connectors->poll($connector);

        return $this->ok([
            'commands'         => $commands,
            'server_time'      => date('c'),
            'next_poll_seconds'=> 15,
        ]);
    }

    public function acknowledge()
    {
        $connector = $this->authenticate();
        if (!$connector) {
            return $this->deny();
        }

        $body = $this->jsonBody();
        $ref  = (string) ($body['command_ref'] ?? '');
        if ($ref === '') {
            return $this->fail('command_ref_required', 'command_ref is required', 422);
        }

        $result = $this->connectors->acknowledge(
            $connector,
            $ref,
            (string) ($body['status'] ?? 'acked'),
            is_array($body['result'] ?? null) ? $body['result'] : []
        );

        return $result['ok']
            ? $this->ok(['message' => $result['message']])
            : $this->fail('command_not_found', $result['message'], 404);
    }

    public function event()
    {
        $connector = $this->authenticate();
        if (!$connector) {
            return $this->deny();
        }

        $body = $this->jsonBody();
        $payload = $body['payload'] ?? '';
        if (is_array($payload)) {
            $payload = json_encode($payload, JSON_UNESCAPED_SLASHES);
        }
        $payload = (string) $payload;

        $result = $this->connectors->ingestEvent(
            $connector,
            (string) ($body['event_key'] ?? ''),
            (string) ($body['event_type'] ?? ''),
            $payload,
            (string) ($body['signature'] ?? ''),
            (int) ($body['timestamp'] ?? 0)
        );

        if (!$result['ok']) {
            return $this->fail('event_rejected', $result['message'], 422);
        }

        return $this->ok([
            'duplicate' => $result['duplicate'],
            'message'   => $result['message'],
        ]);
    }

    private function authenticate(): ?array
    {
        return $this->connectors->authenticate(
            trim($this->request->getHeaderLine('X-Connector-Uid')),
            trim($this->request->getHeaderLine('X-Connector-Secret'))
        );
    }

    private function jsonBody(): array
    {
        try {
            $decoded = json_decode((string) $this->request->getBody(), true);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function ok(array $data)
    {
        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }

    private function fail(string $error, string $message, int $status)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'error'   => $error,
            'message' => $message,
        ]);
    }

    private function deny()
    {
        return $this->fail('connector_unauthorized', 'Invalid or revoked connector credentials', 401);
    }
}
