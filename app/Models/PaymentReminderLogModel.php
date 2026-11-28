<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentReminderLogModel extends Model
{
    protected $table      = 'payment_reminder_logs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'payment_request_id',
        'restaurant_id',
        'channel',
        'template_name',
        'recipient',
        'scheduled_at',
        'sent_at',
        'provider_message_id',
        'delivery_status',
        'failure_reason',
        'attempt_number',
        'metadata',
    ];

    protected $beforeInsert = ['setDefaults'];

    protected function setDefaults(array $data): array
    {
        if (!isset($data['data']['channel'])) {
            $data['data']['channel'] = 'whatsapp';
        }
        if (!isset($data['data']['delivery_status'])) {
            $data['data']['delivery_status'] = 'pending';
        }
        if (!isset($data['data']['attempt_number'])) {
            $data['data']['attempt_number'] = 1;
        }
        return $data;
    }

    /**
     * Log a reminder attempt
     */
    public function logAttempt(array $data): int
    {
        $id = $this->insert($data, true);
        return $id ?? 0;
    }

    /**
     * Update reminder status
     */
    public function updateStatus(int $id, string $status, string $providerMessageId = null, string $failureReason = null): bool
    {
        $data = [
            'delivery_status' => $status,
        ];
        if ($status === 'sent' || $status === 'delivered') {
            $data['sent_at'] = date('Y-m-d H:i:s');
        }
        if ($providerMessageId) {
            $data['provider_message_id'] = $providerMessageId;
        }
        if ($failureReason) {
            $data['failure_reason'] = $failureReason;
        }
        return $this->update($id, $data);
    }

    /**
     * Get pending reminders to send
     */
    public function getPendingReminders(int $limit = 50): array
    {
        return $this->where('delivery_status', 'pending')
            ->where('scheduled_at <=', date('Y-m-d H:i:s'))
            ->where('attempt_number <', 4)
            ->orderBy('scheduled_at', 'ASC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Check if reminder already sent for payment request and template
     */
    public function hasReminderBeenSent(int $paymentRequestId, string $templateName): bool
    {
        return $this->where('payment_request_id', $paymentRequestId)
            ->where('template_name', $templateName)
            ->whereIn('delivery_status', ['sent', 'delivered'])
            ->countAllResults() > 0;
    }

    /**
     * Get reminder stats for admin dashboard
     */
    public function getStats(): array
    {
        $total = $this->countAllResults();
        $sent = $this->where('delivery_status', 'sent')->countAllResults();
        $delivered = $this->where('delivery_status', 'delivered')->countAllResults();
        $failed = $this->where('delivery_status', 'failed')->countAllResults();
        $pending = $this->where('delivery_status', 'pending')->countAllResults();

        return [
            'total'     => $total,
            'sent'      => $sent,
            'delivered' => $delivered,
            'failed'    => $failed,
            'pending'   => $pending,
            'delivery_rate' => $total > 0 ? round(($sent + $delivered) / $total * 100, 1) : 0,
        ];
    }
}