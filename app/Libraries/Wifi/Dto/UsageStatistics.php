<?php

namespace App\Libraries\Wifi\Dto;

/**
 * Usage report. `supported` is false when the provider has no accounting.
 */
final class UsageStatistics
{
    public function __construct(
        public readonly bool $supported,
        public readonly string $from,
        public readonly string $to,
        public readonly int $sessions = 0,
        public readonly int $bytesIn = 0,
        public readonly int $bytesOut = 0,
        public readonly int $durationSeconds = 0,
        public readonly string $message = '',
    ) {}

    public static function unsupported(string $from, string $to, string $message = 'Usage statistics are not available from this provider.'): self
    {
        return new self(false, $from, $to, 0, 0, 0, 0, $message);
    }

    public function toArray(): array
    {
        return [
            'supported'        => $this->supported,
            'from'             => $this->from,
            'to'               => $this->to,
            'sessions'         => $this->sessions,
            'bytes_in'         => $this->bytesIn,
            'bytes_out'        => $this->bytesOut,
            'duration_seconds' => $this->durationSeconds,
            'message'          => $this->message,
        ];
    }
}
