<?php

namespace App\Libraries\Wifi\Dto;

/**
 * Result of a provider-side mutation (disconnect / block / unblock / test).
 */
final class OperationResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly bool $supported,
        public readonly string $message = '',
        public readonly array $raw = [],
    ) {}

    public static function success(string $message = '', array $raw = []): self
    {
        return new self(true, true, $message, $raw);
    }

    public static function unsupported(string $message = 'This operation is not supported by the selected provider.'): self
    {
        return new self(false, false, $message, []);
    }

    public static function failure(string $message, array $raw = []): self
    {
        return new self(false, true, $message, $raw);
    }

    public function toArray(): array
    {
        return [
            'ok'        => $this->ok,
            'supported' => $this->supported,
            'message'   => $this->message,
        ];
    }
}
