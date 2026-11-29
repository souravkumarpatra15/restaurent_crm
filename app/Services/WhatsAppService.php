<?php

namespace App\Services;

class WhatsAppService
{
    protected string $authKey;
    protected string $senderId;
    protected string $baseUrl = 'https://api.msg91.com/api/v5/whatsapp';

    public function __construct()
    {
        $this->authKey = env('msg91.auth_key');
        $this->senderId = env('msg91.sender_id', 'DINOVX');
    }

    /**
     * Check if WhatsApp is configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->authKey);
    }

    /**
     * Send WhatsApp message using MSG91
     */
    public function sendMessage(string $to, string $templateName, array $variables, string $senderId = null): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'WhatsApp not configured. Set msg91.auth_key in .env',
            ];
        }

        $to = $this->normalizePhoneNumber($to);
        $senderId = $senderId ?? $this->senderId;

        $payload = [
            'template' => [
                'name' => $templateName,
                'language' => ['code' => 'en'],
                'components' => [[
                    'type' => 'body',
                    'parameters' => array_map(fn($v) => ['type' => 'text', 'text' => $v], $variables),
                ]],
            ],
            'to' => [$to],
            'from' => $senderId,
        ];

        try {
            // CURLRequest requires (config, response, request) arguments.
            // Always obtain the fully configured shared instance from the
            // framework service container — `new CURLRequest()` throws an
            // ArgumentCountError and aborts the whole request.
            // CURLRequest has no setOption() in CI 4.7; pass timeout via config.
            $client = \Config\Services::curlrequest(['timeout' => 30]);
            // MSG91 requires the `authkey` header (not Authorization).
            // Keep Authorization as well for accounts on newer gateways.
            $client->setHeader('authkey', $this->authKey);
            $client->setHeader('Authorization', $this->authKey);
            $client->setHeader('Accept', 'application/json');
            $client->setHeader('Content-Type', 'application/json');

            $response = $client->post($this->baseUrl . '/send', json_encode($payload));
            $result = json_decode($response->getBody(), true);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $messageId = $result['messages'][0]['id'] ?? null;
                return [
                    'success' => true,
                    'message_id' => $messageId,
                    'response' => $result,
                ];
            }

            log_message('error', 'MSG91 WhatsApp send failed: ' . json_encode($result));
            return [
                'success' => false,
                'error' => $result['message'] ?? 'Unknown error',
                'response' => $result,
            ];
        } catch (\Throwable $e) {
            // ArgumentCountError/TypeError are Error, not Exception. A failed
            // notification must never abort saving a subscription payment.
            log_message('error', 'WhatsApp send exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send payment link generated notification
     */
    public function sendPaymentLinkGenerated(string $to, array $data): array
    {
        $template = $this->getTemplate('payment_link_generated');
        $variables = [
            $data['customer_name'] ?? 'Customer',
            $data['restaurant_name'] ?? '',
            $data['plan_name'] ?? '',
            $data['amount'] ?? '',
            $data['due_date'] ?? '',
            $data['payment_link'] ?? '',
        ];
        return $this->sendMessage($to, $template, $variables);
    }

    /**
     * Send payment reminder
     */
    public function sendPaymentReminder(string $to, array $data): array
    {
        $template = $this->getTemplate('payment_reminder');
        $variables = [
            $data['customer_name'] ?? 'Customer',
            $data['restaurant_name'] ?? '',
            $data['amount'] ?? '',
            $data['due_date'] ?? '',
            $data['payment_link'] ?? '',
        ];
        return $this->sendMessage($to, $template, $variables);
    }

    /**
     * Send due today reminder
     */
    public function sendDueToday(string $to, array $data): array
    {
        $template = $this->getTemplate('payment_due_today');
        $variables = [
            $data['customer_name'] ?? 'Customer',
            $data['amount'] ?? '',
            $data['payment_link'] ?? '',
        ];
        return $this->sendMessage($to, $template, $variables);
    }

    /**
     * Send overdue payment reminder
     */
    public function sendOverdue(string $to, array $data): array
    {
        $template = $this->getTemplate('payment_overdue');
        $variables = [
            $data['customer_name'] ?? 'Customer',
            $data['payment_link'] ?? '',
        ];
        return $this->sendMessage($to, $template, $variables);
    }

    /**
     * Send payment successful notification
     */
    public function sendPaymentSuccess(string $to, array $data): array
    {
        $template = $this->getTemplate('payment_success');
        $variables = [
            $data['customer_name'] ?? 'Customer',
            $data['restaurant_name'] ?? '',
            $data['plan_name'] ?? '',
            $data['amount'] ?? '',
            $data['transaction_id'] ?? '',
            $data['subscription_status'] ?? 'active',
        ];
        return $this->sendMessage($to, $template, $variables);
    }

    /**
     * Get template name from config
     */
    protected function getTemplate(string $type): string
    {
        $templates = [
            'payment_link_generated' => env('whatsapp.template.payment_link_generated', 'payment_link_generated'),
            'payment_reminder'       => env('whatsapp.template.payment_reminder', 'payment_reminder'),
            'payment_due_today'      => env('whatsapp.template.payment_due_today', 'payment_due_today'),
            'payment_overdue'        => env('whatsapp.template.payment_overdue', 'payment_overdue'),
            'payment_success'        => env('whatsapp.template.payment_success', 'payment_success'),
        ];

        return $templates[$type] ?? $type;
    }

    /**
     * Normalize phone number to Indian format (91XXXXXXXXXX)
     */
    protected function normalizePhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '91') && strlen($phone) === 12) {
            return $phone;
        }

        if (strlen($phone) === 10) {
            return '91' . $phone;
        }

        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            return '91' . substr($phone, 1);
        }

        return $phone;
    }
}