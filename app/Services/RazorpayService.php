<?php

namespace App\Services;

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use CodeIgniter\Exceptions\RuntimeException;

class RazorpayService
{
    protected Api $api;
    protected string $keyId;
    protected string $keySecret;
    protected string $webhookSecret;

    public function __construct()
    {
        $this->keyId = env('razorpay.key_id');
        $this->keySecret = env('razorpay.key_secret');
        $this->webhookSecret = env('razorpay.webhook_secret');

        if (!empty($this->keyId) && !empty($this->keySecret)) {
            $this->api = new Api($this->keyId, $this->keySecret);
        }
    }

    public function isConfigured(): bool
    {
        return !empty($this->keyId) && !empty($this->keySecret) && isset($this->api);
    }

    /**
     * Create a Razorpay Order
     */
    public function createOrder(array $data): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error'   => 'Razorpay credentials not configured. Set razorpay.key_id and razorpay.key_secret in .env',
            ];
        }

        $orderData = [
            'amount'          => (int) round($data['amount'] * 100), // Amount in paise
            'currency'        => $data['currency'] ?? 'INR',
            'receipt'         => $data['receipt'] ?? 'rcpt_' . uniqid(),
            'notes'           => $data['notes'] ?? [],
            'partial_payment' => false,
        ];

        if (!empty($data['attempts'])) {
            $orderData['attempts'] = (int) $data['attempts'];
        }

        try {
            $order = $this->api->order->create($orderData);
            return [
                'success' => true,
                'order_id' => $order['id'],
                'amount' => $order['amount'],
                'currency' => $order['currency'],
                'receipt' => $order['receipt'],
                'status' => $order['status'],
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Razorpay order creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify payment signature (for checkout callback)
     */
    public function verifyPaymentSignature(array $data): bool
    {
        if (!$this->isConfigured()) {
            log_message('error', 'Razorpay signature verification skipped: credentials not configured');
            return false;
        }

        try {
            $attributes = [
                'razorpay_order_id'   => $data['razorpay_order_id'],
                'razorpay_payment_id' => $data['razorpay_payment_id'],
                'razorpay_signature'  => $data['razorpay_signature'],
            ];

            $this->api->utility->verifyPaymentSignature($attributes);
            return true;
        } catch (SignatureVerificationError $e) {
            log_message('error', 'Razorpay signature verification failed: ' . $e->getMessage());
            return false;
        } catch (\Throwable $e) {
            log_message('error', 'Razorpay signature verification error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch payment details from Razorpay
     */
    public function fetchPayment(string $paymentId): array
    {
        try {
            $payment = $this->api->payment->fetch($paymentId);
            return [
                'success' => true,
                'payment' => $payment,
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Razorpay fetch payment failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Fetch order details from Razorpay
     */
    public function fetchOrder(string $orderId): array
    {
        try {
            $order = $this->api->order->fetch($orderId);
            return [
                'success' => true,
                'order' => $order,
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Razorpay fetch order failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if (empty($this->webhookSecret)) {
            log_message('error', 'Razorpay webhook secret not configured');
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $payload, $this->webhookSecret);
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Get public key for frontend checkout
     */
    public function getKeyId(): string
    {
        return $this->keyId;
    }

    /**
     * Capture payment (for authorized payments)
     */
    public function capturePayment(string $paymentId, int $amount): array
    {
        try {
            $payment = $this->api->payment->fetch($paymentId);
            $captured = $payment->capture(['amount' => $amount]);
            return [
                'success' => true,
                'payment' => $captured,
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Razorpay capture payment failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Refund payment
     */
    public function refundPayment(string $paymentId, int $amount = null, string $notes = ''): array
    {
        try {
            $payment = $this->api->payment->fetch($paymentId);
            $refundData = [];
            if ($amount) {
                $refundData['amount'] = $amount;
            }
            if ($notes) {
                $refundData['notes'] = ['notes' => $notes];
            }
            $refund = $payment->refund($refundData);
            return [
                'success' => true,
                'refund' => $refund,
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Razorpay refund failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}