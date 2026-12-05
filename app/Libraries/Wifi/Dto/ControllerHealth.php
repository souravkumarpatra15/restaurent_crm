<?php

namespace App\Libraries\Wifi\Dto;

/**
 * Controller health. `reachable = null` means "not checked / not supported",
 * which the UI renders as Unknown — never as a false disconnect.
 */
final class ControllerHealth
{
    public function __construct(
        public readonly ?bool $reachable,
        public readonly string $status,
        public readonly ?int $latencyMs = null,
        public readonly string $message = '',
        public readonly ?string $checkedAt = null,
        public readonly array $raw = [],
    ) {}

    public static function unsupported(string $message = 'Controller health is not available for this provider.'): self
    {
        return new self(null, 'unsupported', null, $message, date('c'), []);
    }

    public static function up(int $latencyMs, string $message = 'Controller reachable'): self
    {
        return new self(true, 'up', $latencyMs, $message, date('c'), []);
    }

    public static function down(string $message, array $raw = []): self
    {
        return new self(false, 'down', null, $message, date('c'), $raw);
    }

    public function toArray(): array
    {
        return [
            'reachable'  => $this->reachable,
            'status'     => $this->status,
            'latency_ms' => $this->latencyMs,
            'message'    => $this->message,
            'checked_at' => $this->checkedAt,
        ];
    }
}
