<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Models\PaymentRequestModel;
use App\Models\PaymentWebhookEventModel;
use App\Models\RestaurantModel;
use App\Models\SubscriptionPaymentModel;
use App\Services\RazorpayService;
use App\Services\WhatsAppService;

class PaymentController extends BaseController
{
    protected PaymentRequestModel $paymentRequestModel;
    protected PaymentWebhookEventModel $webhookEventModel;
    protected RestaurantModel $restaurantModel;
    protected SubscriptionPaymentModel $subscriptionPaymentModel;
    protected RazorpayService $razorpayService;
    protected WhatsAppService $whatsAppService;

    public function __construct()
    {
        $this->paymentRequestModel = new PaymentRequestModel();
        $this->webhookEventModel = new PaymentWebhookEventModel();
        $this->restaurantModel = new RestaurantModel();
        $this->subscriptionPaymentModel = new SubscriptionPaymentModel();
        $this->razorpayService = new RazorpayService();
        $this->whatsAppService = new WhatsAppService();
    }

    /**
     * Public payment page
     */
    public function index(string $token = null)
    {
        if (!$token) {
            return $this->showError('Invalid payment link');
        }

        // Hash the token for lookup
        $tokenHash = hash('sha256', $token);
        $validation = $this->paymentRequestModel->validateToken($tokenHash);

        if (!$validation['valid']) {
            return $this->showError($validation['error']);
        }

        $request = $validation['request'];

        // Create Razorpay order if not exists
        if (empty($request['razorpay_order_id'])) {
            $orderResult = $this->razorpayService->createOrder([
                'amount'   => $request['amount'],
                'currency' => $request['currency'],
                'receipt'  => 'payreq_' . $request['id'],
                'notes'    => [
                    'payment_request_id' => $request['id'],
                    'restaurant_id'      => $request['restaurant_id'],
                ],
            ]);

            if ($orderResult['success']) {
                $this->paymentRequestModel->update($request['id'], [
                    'razorpay_order_id' => $orderResult['order_id'],
                    'status'            => 'pending',
                ]);
                $request['razorpay_order_id'] = $orderResult['order_id'];
            } else {
                log_message('error', 'Failed to create Razorpay order for payment request ' . $request['id'] . ': ' . ($orderResult['error'] ?? 'Unknown'));
            }
        }

        $restaurant = $this->restaurantModel->find($request['restaurant_id']);

        return view('public/payment', [
            'pageTitle'     => 'Complete Your Payment',
            'request'       => $request,
            'restaurant'    => $restaurant,
            'razorpayKeyId' => $this->razorpayService->getKeyId(),
        ]);
    }

    /**
     * Initiate Razorpay checkout
     */
    public function checkout(string $token = null)
    {
        if (!$token) {
            return $this->response->setJSON(['success' => false, 'error' => 'Invalid payment link']);
        }

        $tokenHash = hash('sha256', $token);
        $validation = $this->paymentRequestModel->validateToken($tokenHash);

        if (!$validation['valid']) {
            return $this->response->setJSON(['success' => false, 'error' => $validation['error']]);
        }

        $request = $validation['request'];

        if (empty($request['razorpay_order_id'])) {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment order not found. Please refresh the page.']);
        }

        return $this->response->setJSON([
            'success' => true,
            'order_id' => $request['razorpay_order_id'],
            'amount' => (int) round($request['amount'] * 100),
            'currency' => $request['currency'],
            'key_id' => $this->razorpayService->getKeyId(),
            'prefill' => [
                'name'  => $request['customer_name'] ?? '',
                'email' => $request['customer_email'] ?? '',
                'contact' => $request['customer_whatsapp'] ?? '',
            ],
            'notes' => [
                'payment_request_id' => $request['id'],
                'restaurant_id'      => $request['restaurant_id'],
            ],
        ]);
    }

    /**
     * Payment success callback (frontend redirect)
     * NOTE: This is NOT trusted for payment verification. Always verify via webhook.
     */
    public function success(string $token = null)
    {
        if (!$token) {
            return $this->showError('Invalid payment link');
        }

        $tokenHash = hash('sha256', $token);
        $validation = $this->paymentRequestModel->validateToken($tokenHash);

        if (!$validation['valid']) {
            return $this->showError($validation['error']);
        }

        $request = $validation['request'];

        // Check if already paid
        if ($request['status'] === 'paid') {
            return view('public/payment_success', [
                'pageTitle' => 'Payment Successful',
                'request'   => $request,
            ]);
        }

        // Show pending verification page
        return view('public/payment_pending', [
            'pageTitle' => 'Verifying Payment',
            'request'   => $request,
        ]);
    }

    /**
     * Payment cancelled callback
     */
    public function cancel(string $token = null)
    {
        if (!$token) {
            return $this->showError('Invalid payment link');
        }

        $tokenHash = hash('sha256', $token);
        $validation = $this->paymentRequestModel->validateToken($tokenHash);

        if (!$validation['valid']) {
            return $this->showError($validation['error']);
        }

        $request = $validation['request'];

        // Update status to failed if still pending
        if (in_array($request['status'], ['draft', 'pending'])) {
            $this->paymentRequestModel->update($request['id'], ['status' => 'failed']);
        }

        return view('public/payment_cancelled', [
            'pageTitle' => 'Payment Cancelled',
            'request'   => $request,
        ]);
    }

    /**
     * Razorpay webhook endpoint
     * This is the ONLY trusted source for payment verification
     */
    public function webhook()
    {
        $signature = $this->request->getHeaderLine('X-Razorpay-Signature');
        $payload = $this->request->getBody();
        $eventId = $this->request->getHeaderLine('X-Razorpay-Event-Id');

        if (empty($signature) || empty($payload)) {
            log_message('error', 'Razorpay webhook: Missing signature or payload');
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid webhook']);
        }

        // Verify webhook signature
        if (!$this->razorpayService->verifyWebhookSignature($payload, $signature)) {
            log_message('error', 'Razorpay webhook: Invalid signature');
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid signature']);
        }

        $payloadData = json_decode($payload, true);
        $eventType = $payloadData['event'] ?? 'unknown';
        $payloadHash = hash('sha256', $payload);

        // Check idempotency
        if ($eventId && $this->webhookEventModel->isProcessed($eventId)) {
            log_message('info', 'Razorpay webhook: Duplicate event ignored: ' . $eventId);
            return $this->response->setJSON(['status' => 'ignored', 'reason' => 'duplicate']);
        }

        // Record webhook event
        $webhookEventId = $this->webhookEventModel->recordEvent([
            'provider'          => 'razorpay',
            'event_id'          => $eventId,
            'event_type'        => $eventType,
            'payload_hash'      => $payloadHash,
            'processing_status' => 'pending',
        ]);

        try {
            $this->webhookEventModel->markProcessing($webhookEventId);
            $this->processWebhookEvent($payloadData, $eventType, $webhookEventId);
            $this->webhookEventModel->markCompleted($webhookEventId);
        } catch (\Exception $e) {
            log_message('error', 'Razorpay webhook processing failed: ' . $e->getMessage());
            $this->webhookEventModel->markFailed($webhookEventId, $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Processing failed']);
        }

        return $this->response->setJSON(['status' => 'success']);
    }

    /**
     * Process webhook event based on type
     */
    protected function processWebhookEvent(array $payload, string $eventType, int $webhookEventId): void
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
        $orderEntity = $payload['payload']['order']['entity'] ?? null;

        switch ($eventType) {
            case 'payment.captured':
            case 'payment.authorized':
                if ($paymentEntity) {
                    $this->handlePaymentSuccess($paymentEntity, $eventType);
                }
                break;

            case 'payment.failed':
                if ($paymentEntity) {
                    $this->handlePaymentFailed($paymentEntity);
                }
                break;

            case 'order.paid':
                if ($orderEntity) {
                    $this->handleOrderPaid($orderEntity);
                }
                break;

            case 'refund.created':
            case 'refund.processed':
                // Handle refunds if needed
                break;

            default:
                log_message('info', 'Razorpay webhook: Unhandled event type: ' . $eventType);
                $this->webhookEventModel->markIgnored($webhookEventId, 'Unhandled event type: ' . $eventType);
                break;
        }
    }

    /**
     * Handle successful payment
     */
    protected function handlePaymentSuccess(array $payment, string $eventType): void
    {
        $paymentId = $payment['id'];
        $orderId = $payment['order_id'] ?? null;
        $amount = ($payment['amount'] ?? 0) / 100; // Convert from paise
        $currency = $payment['currency'] ?? 'INR';
        $method = $payment['method'] ?? 'razorpay';
        $notes = $payment['notes'] ?? [];

        $paymentRequestId = $notes['payment_request_id'] ?? null;
        $restaurantId = $notes['restaurant_id'] ?? null;

        if (!$paymentRequestId) {
            // Try to find by order_id
            if ($orderId) {
                $request = $this->paymentRequestModel->where('razorpay_order_id', $orderId)->first();
                if ($request) {
                    $paymentRequestId = $request['id'];
                    $restaurantId = $request['restaurant_id'];
                }
            }
        }

        if (!$paymentRequestId) {
            log_message('error', 'Razorpay webhook: Could not find payment request for payment ' . $paymentId);
            return;
        }

        $request = $this->paymentRequestModel->find($paymentRequestId);

        if (!$request) {
            log_message('error', 'Razorpay webhook: Payment request not found: ' . $paymentRequestId);
            return;
        }

        // Verify amount matches
        if (abs($request['amount'] - $amount) > 0.01) {
            log_message('error', "Razorpay webhook: Amount mismatch for payment request {$paymentRequestId}. Expected {$request['amount']}, got {$amount}");
            // Don't fail - log and continue
        }

        // Check if already processed
        if ($request['status'] === 'paid') {
            log_message('info', 'Razorpay webhook: Payment request already marked as paid: ' . $paymentRequestId);
            return;
        }

        // Mark payment request as paid
        $this->paymentRequestModel->markAsPaid($paymentRequestId, $paymentId, '', $method);

        // Activate/extend subscription
        $this->activateSubscription($request, $paymentId, $amount, $currency, $method);

        // Send success notification
        $this->sendPaymentSuccessNotification($request);
    }

    /**
     * Handle failed payment
     */
    protected function handlePaymentFailed(array $payment): void
    {
        $paymentId = $payment['id'];
        $orderId = $payment['order_id'] ?? null;
        $notes = $payment['notes'] ?? [];

        $paymentRequestId = $notes['payment_request_id'] ?? null;

        if (!$paymentRequestId && $orderId) {
            $request = $this->paymentRequestModel->where('razorpay_order_id', $orderId)->first();
            if ($request) {
                $paymentRequestId = $request['id'];
            }
        }

        if ($paymentRequestId) {
            $this->paymentRequestModel->markAsFailed($paymentRequestId, $paymentId);
            log_message('info', 'Razorpay webhook: Payment failed for request ' . $paymentRequestId);
        }
    }

    /**
     * Handle order.paid event
     */
    protected function handleOrderPaid(array $order): void
    {
        $orderId = $order['id'];
        $request = $this->paymentRequestModel->where('razorpay_order_id', $orderId)->first();

        if ($request && $request['status'] !== 'paid') {
            // The payment.captured event should handle this, but we handle order.paid as backup
            log_message('info', 'Razorpay webhook: order.paid for order ' . $orderId);
        }
    }

    /**
     * Activate or extend subscription after verified payment
     */
    protected function activateSubscription(array $request, string $paymentId, float $amount, string $currency, string $method): void
    {
        $restaurantId = $request['restaurant_id'];
        $planId = $request['plan_id'];
        $billingCycle = $request['billing_cycle'];

        $db = \Config\Database::connect();
        $db->transStart();

        // Calculate subscription period
        $periodStart = date('Y-m-d');
        $periodEnd = $billingCycle === 'yearly'
            ? date('Y-m-d', strtotime('+1 year'))
            : date('Y-m-d', strtotime('+1 month'));

        // Record subscription payment
        $db->table('subscription_payments')->insert([
            'restaurant_id'     => $restaurantId,
            'plan_id'           => $planId,
            'amount'            => $amount,
            'billing_cycle'     => $billingCycle,
            'period_start'      => $periodStart,
            'period_end'        => $periodEnd,
            'status'            => 'paid',
            'payment_method'    => $method,
            'payment_reference' => $paymentId,
            'paid_at'           => date('Y-m-d H:i:s'),
            'notes'             => 'Payment via public link: ' . $request['id'],
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        // Get current subscription end date
        $restaurant = $this->restaurantModel->find($restaurantId);
        $currentEnd = $restaurant['subscription_ends_at'] ?? null;

        // Calculate new end date
        $newEnd = $periodEnd;
        if ($currentEnd && strtotime($currentEnd) > time()) {
            // Extend from current end date
            $newEnd = $billingCycle === 'yearly'
                ? date('Y-m-d', strtotime($currentEnd . ' +1 year'))
                : date('Y-m-d', strtotime($currentEnd . ' +1 month'));
        }

        // Update restaurant subscription
        $db->table('restaurants')->where('id', $restaurantId)->update([
            'plan_id'              => $planId,
            'subscription_status'  => 'active',
            'billing_cycle'        => $billingCycle,
            'subscription_starts_at' => $periodStart,
            'subscription_ends_at'   => $newEnd,
            'next_billing_date'      => $newEnd,
            'payment_link_token'     => null,
            'payment_link_expires_at'=> null,
            'updated_at'             => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Failed to activate subscription for restaurant ' . $restaurantId);
        }

        log_message('info', "Subscription activated for restaurant {$restaurantId} until {$newEnd}");
    }

    /**
     * Send payment success WhatsApp notification
     */
    protected function sendPaymentSuccessNotification(array $request): void
    {
        if (!$this->whatsAppService->isConfigured()) {
            return;
        }

        $restaurant = $this->restaurantModel->find($request['restaurant_id']);
        $plan = $db = \Config\Database::connect()->table('saas_plans')->where('id', $request['plan_id'])->get()->getRowArray();

        $to = $request['customer_whatsapp'] ?? $restaurant['whatsapp'] ?? $restaurant['phone'] ?? null;
        if (!$to) {
            return;
        }

        $this->whatsAppService->sendPaymentSuccess($to, [
            'customer_name'       => $request['customer_name'] ?? $restaurant['name'],
            'restaurant_name'     => $restaurant['name'],
            'plan_name'           => $plan['name'] ?? '',
            'amount'              => '₹' . number_format($request['amount'], 2),
            'transaction_id'      => $request['razorpay_payment_id'],
            'subscription_status' => 'active',
        ]);
    }

    /**
     * Show error page
     */
    protected function showError(string $message)
    {
        return view('public/payment_error', [
            'pageTitle' => 'Payment Error',
            'message'   => $message,
        ]);
    }
}