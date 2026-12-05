<?php

namespace App\Libraries\Wifi\Http;

interface WifiHttpClientInterface
{
    /**
     * @param array<string, mixed> $options headers, json, auth, timeout, verify
     * @return array{status:int, body:string, json:array|null, headers:array<string,string>, error:string|null}
     */
    public function request(string $method, string $url, array $options = []): array;
}
