<?php

namespace App\Libraries\Wifi\Http;

use Config\Services;

/**
 * Thin CI4 CURLRequest wrapper. Kept behind an interface so provider contract
 * tests can inject a fake HTTP client without a real router.
 */
class CurlWifiHttpClient implements WifiHttpClientInterface
{
    public function request(string $method, string $url, array $options = []): array
    {
        try {
            $client = Services::curlrequest([], null, null, false);

            $payload = [
                'http_errors' => false,
                'timeout'     => $options['timeout'] ?? 8,
                'verify'      => $options['verify'] ?? true,
            ];
            if (!empty($options['headers'])) {
                $payload['headers'] = $options['headers'];
            }
            if (array_key_exists('json', $options)) {
                $payload['json'] = $options['json'];
            }
            if (!empty($options['auth'])) {
                $payload['auth'] = $options['auth'];
            }

            $response = $client->request(strtoupper($method), $url, $payload);
            $body     = (string) $response->getBody();
            $decoded  = json_decode($body, true);

            $headers = [];
            foreach ($response->getHeaders() as $name => $header) {
                $headers[$name] = $header->getValueLine();
            }

            return [
                'status'  => $response->getStatusCode(),
                'body'    => $body,
                'json'    => is_array($decoded) ? $decoded : null,
                'headers' => $headers,
                'error'   => null,
            ];
        } catch (\Throwable $e) {
            return ['status' => 0, 'body' => '', 'json' => null, 'headers' => [], 'error' => $e->getMessage()];
        }
    }
}
