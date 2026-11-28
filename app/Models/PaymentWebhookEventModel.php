<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentWebhookEventModel extends Model
{
    protected $table      = 'payment_webhook_events';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'provider',
        'event_id',
        'event_type',
        'payload_hash',
        'payment_request_id',
        'restaurant_id',
        'processing_status',
        'error_message',
        'processed_at',
    ];

    /**
     * Check if event already processed (idempotency)
     */
    public function isProcessed(string $eventId): bool
    {
        $event = $this->where('event_id', $eventId)->first();
        return $event && in_array($event['processing_status'], ['completed', 'ignored']);
    }

    /**
     * Record webhook event
     */
    public function recordEvent(array $data): int
    {
        return $this->insert($data, true) ?? 0;
    }

    /**
     * Mark event as processing
     */
    public function markProcessing(int $id): bool
    {
        return $this->update($id, ['processing_status' => 'processing']);
    }

    /**
     * Mark event as completed
     */
    public function markCompleted(int $id): bool
    {
        return $this->update($id, [
            'processing_status' => 'completed',
            'processed_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mark event as failed
     */
    public function markFailed(int $id, string $error): bool
    {
        return $this->update($id, [
            'processing_status' => 'failed',
            'error_message'     => $error,
            'processed_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mark event as ignored
     */
    public function markIgnored(int $id, string $reason = ''): bool
    {
        return $this->update($id, [
            'processing_status' => 'ignored',
            'error_message'     => $reason,
            'processed_at'      => date('Y-m-d H:i:s'),
        ]);
    }
}