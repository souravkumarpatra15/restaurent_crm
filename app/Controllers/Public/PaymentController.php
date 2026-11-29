<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Models\PaymentRequestModel;
use App\Models\PaymentWebhookEventModel;
use App\Models\RestaurantModel;
use App\Services\RazorpayService;
use App\Services\SubscriptionService;
use App\Services\WhatsAppService;
use App\Services\EmailService;

class PaymentController extends BaseController
{
    protected PaymentRequestModel $paymentRequestModel;
    protected PaymentWebhookEventModel $webhookEventModel;
    protected RestaurantModel $restaurantModel;
    protected RazorpayService $razorpayService;
    protected SubscriptionService $subscriptionService;
    protected WhatsAppService $whatsAppService;
    protected EmailService $emailService;

    public function __construct()
    {
        $this->paymentRequestModel = new PaymentRequestModel();
        $this->webhookEventModel   = new PaymentWebhookEventModel();
        $this->restaurantModel     = new RestaurantModel();
        $this->razorpayService     = new RazorpayService();
        $this->subscriptionService = new SubscriptionService();
        $this->whatsAppService     = new WhatsAppService();
        $this->emailService        = new EmailService();
    }

    /**
     * Public payment page — no login required.
     */
    public function index(string $token = null)
    {
        if (!$token) {
            return $this->showError('Invalid payment link');
        }

        $validation = $this->paymentRequestModel->validateToken(hash('sha256', $token));
        if (!$validation['valid']) {
            return $this->showError($validation['error'], $validation['request'] ?? null);
        }

        $request    = $validation['request'];
        $restaurant = $this->restaurantModel->find($request['restaurant_id']);
        $plan       = \Config\Database::connect()->table('saas_plans')
            ->where('id', $request['plan_id'])->get()->getRowArray();

        // Lazily create the Razorpay order; a failure is non-fatal — the
        // checkout endpoint retries and the page still renders.
        if (empty($request['razorpay_order_id']) && $this->razorpayService->isConfigured()) {
            $order = $this->razorpayService->createOrder([
                'amount'   => $request['amount'],
                'currency' => $request['currency'] ?: 'INR',
                'receipt'  => 'payreq_' . $request['id'],
                'notes'    => [
                    'payment_request_id' => $request['id'],
                    'restaurant_id'      => $request['restaurant_id'],
                ],
            ]);
            if ($order['success']) {
                $this->paymentRequestModel->update($request['id'], [
                    'razorpay_order_id' => $order['order_id'],
                ]);
                $request['razorpay_order_id'] = $order['order_id'];
            } else {
                log_message('error', 'Failed to create Razorpay order for payment request ' . $request['id'] . ': ' . ($order['error'] ?? 'Unknown'));
            }
        }

        $currencySymbol = $request['currency_symbol'] ?: '₹';

        return view('public/payment', [
            'pageTitle'      => 'Complete Your Payment',
            'request'        => $request,
            'restaurant'     => $restaurant,
            'plan'           => $plan,
            'token'          => $token,
            'currencySymbol' => $currencySymbol,
            'razorpayKeyId'  => $this->razorpayService->getKeyId(),
            'razorpayReady'  => $this->razorpayService->isConfigured() && !empty($request['razorpay_order_id']),
        ]);
    }

    /**
     * Initiate Razorpay checkout (JSON).
     */
    public function checkout(string $token = null)
    {
        if (!$token) {
            return $this->response->setJSON(['success' => false, 'error' => 'Invalid payment link']);
        }

        $validation = $this->paymentRequestModel->validateToken(hash('sha256', $token));
        if (!$validation['valid']) {
            return $this->response->setJSON(['success' => false, 'error' => $validation['error']]);
        }

        $request = $validation['request'];

        if (empty($request['razorpay_order_id'])) {
            $order = $this->razorpayService->createOrder([
                'amount'   => $request['amount'],
                'currency' => $request['currency'] ?: 'INR',
                'receipt'  => 'payreq_' . $request['id'],
                'notes'    => [
                    'payment_request_id' => $request['id'],
                    'restaurant_id'      => $request['restaurant_id'],
                ],
            ]);
            if (!$order['success']) {
                return $this->response->setJSON(['success' => false, 'error' => 'Could not start checkout. Please try again.']);
            }
            $this->paymentRequestModel->update($request['id'], ['razorpay_order_id' => $order['order_id']]);
            $request['razorpay_order_id'] = $order['order_id'];
        }

        return $this->response->setJSON([
            'success'  => true,
            'order_id' => $request['razorpay_order_id'],
            'amount'   => (int) round($request['amount'] * 100),
            'currency' => $request['currency'] ?: 'INR',
            'key_id'   => $this->razorpayService->getKeyId(),
            'prefill'  => [
                'name'    => $request['customer_name'] ?? '',
                'email'   => $request['customer_email'] ?? '',
                'contact' => $request['customer_whatsapp'] ?? '',
            ],
            'notes' => [
                'payment_request_id' => $request['id'],
                'restaurant_id'      => $request['restaurant_id'],
            ],
        ]);
    }

    /**
     * Frontend redirect after checkout. NOT trusted for activation — the
     * webhook (or the verify endpoint below) is the source of truth.
     */
    public function success(string $token = null)
    {
        if (!$token) {
            return $this->showError('Invalid payment link');
        }

        $validation = $this->paymentRequestModel->validateToken(hash('sha256', $token));
        if (!$validation['valid']) {
            $req = $validation['request'] ?? null;
            // Already-paid links land on the success page, not an error.
            if ($req && $req['status'] === 'paid') {
                return $this->renderPaid($req);
            }
            return $this->showError($validation['error'], $req);
        }

        $request = $validation['request'];
        if ($request['status'] === 'paid') {
            return $this->renderPaid($request);
        }

        return view('public/payment_pending', [
            'pageTitle' => 'Verifying Payment',
            'request'   => $request,
            'token'     => $token,
        ]);
    }

    /**
     * Cancel callback. Marks the request failed only when still pending, so a
     * late webhook can still record a genuine capture.
     */
    public function cancel(string $token = null)
    {
        if (!$token) {
            return $this->showError('Invalid payment link');
        }

        $validation = $this->paymentRequestModel->validateToken(hash('sha256', $token));
        if (!$validation['valid']) {
            return $this->showError($validation['error'], $validation['request'] ?? null);
        }

        $request = $validation['request'];
        if (in_array($request['status'], ['draft', 'pending'])) {
            $this->paymentRequestModel->update($request['id'], ['status' => 'failed']);
            $request['status'] = 'failed';
        }

        return view('public/payment_cancelled', [
            'pageTitle' => 'Payment Cancelled',
            'request'   => $request,
            'token'     => $token,
        ]);
    }

    /**
     * Razorpay webhook — the ONLY trusted source for activation.
     */
    public function webhook()
    {
        $signature = $this->request->getHeaderLine('X-Razorpay-Signature');
        $payload   = $this->request->getBody();
        $eventId   = $this->request->getHeaderLine('X-Razorpay-Event-Id');

        if (empty($signature) || empty($payload)) {
            log_message('error', 'Razorpay webhook: Missing signature or payload');
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid webhook']);
        }

        if (!$this->razorpayService->verifyWebhookSignature($payload, $signature)) {
            log_message('error', 'Razorpay webhook: Invalid signature');
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid signature']);
        }

        $payloadData = json_decode($payload, true);
        if (!is_array($payloadData)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Malformed payload']);
        }
        $eventType    = $payloadData['event'] ?? 'unknown';
        $payloadHash  = hash('sha256', $payload);

        // Idempotency: drop duplicate deliveries (event id, then payload hash)
        if ($eventId && $this->webhookEventModel->isProcessed($eventId)) {
            return $this->response->setJSON(['status' => 'ignored', 'reason' => 'duplicate']);
        }
        if ($this->webhookEventModel->where('payload_hash', $payloadHash)
            ->whereIn('processing_status', ['completed', 'ignored'])->first()) {
            return $this->response->setJSON(['status' => 'ignored', 'reason' => 'duplicate-hash']);
        }

        $webhookEventId = $this->webhookEventModel->recordEvent([
            'provider'          => 'razorpay',
            'event_id'          => $eventId ?: ('h_' . substr($payloadHash, 0, 24)),
            'event_type'        => $eventType,
            'payload_hash'      => $payloadHash,
            'processing_status' => 'pending',
        ]);

        try {
            $this->webhookEventModel->markProcessing($webhookEventId);
            $this->processWebhookEvent($payloadData, $eventType, $webhookEventId);
            $this->webhookEventModel->markCompleted($webhookEventId);
        } catch (\Throwable $e) {
            log_message('error', 'Razorpay webhook processing failed: ' . $e->getMessage());
            $this->webhookEventModel->markFailed($webhookEventId, $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Processing failed']);
        }

        return $this->response->setJSON(['status' => 'success']);
    }

    protected function processWebhookEvent(array $payload, string $eventType, int $webhookEventId): void
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
        $orderEntity   = $payload['payload']['order']['entity'] ?? null;

        switch ($eventType) {
            case 'payment.captured':
            case 'payment.authorized':
                if ($paymentEntity) {
                    $this->handlePaymentSuccess($paymentEntity, $webhookEventId);
                }
                break;

            case 'payment.failed':
                if ($paymentEntity) {
                    $this->handlePaymentFailed($paymentEntity);
                }
                break;

            case 'order.paid':
                // payment.captured is authoritative; order.paid is only a hint.
                if ($orderEntity) {
                    log_message('info', 'Razorpay webhook: order.paid for order ' . ($orderEntity['id'] ?? '?'));
                }
                break;

            case 'refund.created':
            case 'refund.processed':
                $this->handleRefund($payload);
                break;

            default:
                log_message('info', 'Razorpay webhook: Unhandled event type: ' . $eventType);
                $this->webhookEventModel->markIgnored($webhookEventId, 'Unhandled event type: ' . $eventType);
                break;
        }
    }

    /**
     * Verified capture/authorization → record payment + activate subscription.
     */
    protected function handlePaymentSuccess(array $payment, int $webhookEventId): void
    {
        $paymentId = $payment['id'] ?? '';
        $orderId   = $payment['order_id'] ?? null;
        $amount    = ($payment['amount'] ?? 0) / 100;
        $currency  = $payment['currency'] ?? 'INR';
        $method    = $payment['method'] ?? 'razorpay';
        $notes     = $payment['notes'] ?? [];

        $paymentRequestId = $notes['payment_request_id'] ?? null;
        if (!$paymentRequestId && $orderId) {
            $byOrder = $this->paymentRequestModel->where('razorpay_order_id', $orderId)->first();
            $paymentRequestId = $byOrder['id'] ?? null;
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

        // Amount mismatch is suspicious but not fatal — log loudly.
        if (abs((float) $request['amount'] - $amount) > 0.01) {
            log_message('error', "Razorpay webhook: Amount mismatch for request {$paymentRequestId}. Expected {$request['amount']}, got {$amount}");
        }

        // Idempotent: markAsPaid returns false when already paid
        $newlyPaid = $this->paymentRequestModel->markAsPaid($paymentRequestId, $paymentId, '', $method);
        if (!$newlyPaid) {
            log_message('info', 'Razorpay webhook: Payment request already paid, skipping activation: ' . $paymentRequestId);
            return;
        }

        $fresh = $this->paymentRequestModel->find($paymentRequestId);

        // Signup payments create the restaurant up-front (pending) and only
        // activate it here, after verified payment.
        $note = json_decode($fresh['internal_note'] ?? '', true);
        if (is_array($note) && !empty($note['signup'])) {
            $signup = new \App\Controllers\Auth\SignupController();
            $result = $signup->completeRegistration($paymentRequestId);
            $this->webhookEventModel->update($webhookEventId, [
                'payment_request_id' => $paymentRequestId,
                'restaurant_id'      => $fresh['restaurant_id'],
            ]);
            if (!empty($result['success'])) {
                $this->sendPaymentSuccessNotification($fresh);
            } else {
                log_message('error', 'Signup completion failed for request ' . $paymentRequestId . ': ' . ($result['error'] ?? 'unknown'));
            }
            return;
        }

        $result = $this->subscriptionService->recordVerifiedPayment($fresh, [
            'id'       => $paymentId,
            'amount'   => $amount,
            'currency' => $currency,
            'method'   => $method,
        ]);

        $this->webhookEventModel->update($webhookEventId, [
            'payment_request_id' => $paymentRequestId,
            'restaurant_id'      => $fresh['restaurant_id'],
        ]);

        if ($result['status'] === 'recorded') {
            $this->sendPaymentSuccessNotification($fresh);
        }
    }

    protected function handlePaymentFailed(array $payment): void
    {
        $paymentId = $payment['id'] ?? '';
        $orderId   = $payment['order_id'] ?? null;
        $notes     = $payment['notes'] ?? [];

        $paymentRequestId = $notes['payment_request_id'] ?? null;
        if (!$paymentRequestId && $orderId) {
            $byOrder = $this->paymentRequestModel->where('razorpay_order_id', $orderId)->first();
            $paymentRequestId = $byOrder['id'] ?? null;
        }
        if ($paymentRequestId) {
            $this->paymentRequestModel->markAsFailed($paymentRequestId, $paymentId);
            log_message('info', 'Razorpay webhook: Payment failed for request ' . $paymentRequestId);
        }
    }

    protected function handleRefund(array $payload): void
    {
        $refund = $payload['payload']['refund']['entity'] ?? null;
        if (!$refund) {
            return;
        }
        $paymentId = $refund['payment_id'] ?? null;
        if (!$paymentId) {
            return;
        }
        $request = $this->paymentRequestModel->where('razorpay_payment_id', $paymentId)->first();
        if ($request) {
            $this->paymentRequestModel->update($request['id'], ['status' => 'refunded']);
            log_message('info', 'Razorpay webhook: Refund recorded for request ' . $request['id']);
        }
    }

    protected function sendPaymentSuccessNotification(array $request): void
    {
        $restaurant = $this->restaurantModel->find($request['restaurant_id']);
        if (!$restaurant) {
            return;
        }
        $plan = \Config\Database::connect()->table('saas_plans')
            ->where('id', $request['plan_id'])->get()->getRowArray();

        $payload = [
            'customer_name'       => $request['customer_name'] ?: $restaurant['name'],
            'restaurant_name'     => $restaurant['name'],
            'plan_name'           => $plan['name'] ?? '',
            'amount'              => '₹' . number_format($request['amount'], 2),
            'transaction_id'      => $request['razorpay_payment_id'],
            'subscription_status' => 'active',
        ];

        $to = $request['customer_whatsapp'] ?: ($restaurant['whatsapp'] ?: $restaurant['phone']);
        if ($to && $this->whatsAppService->isConfigured()) {
            $this->whatsAppService->sendPaymentSuccess($to, $payload);
        }

        $emailTo = $request['customer_email'] ?: $restaurant['email'];
        if ($emailTo) {
            $this->emailService->sendPaymentSuccess($emailTo, $payload);
        }
    }

    private function renderPaid(array $request)
    {
        $sub = \Config\Database::connect()->table('subscription_payments')
            ->where('restaurant_id', $request['restaurant_id'])
            ->where('payment_reference', $request['razorpay_payment_id'])
            ->get()->getRowArray();

        return view('public/payment_success', [
            'pageTitle' => 'Payment Successful',
            'request'   => $request,
            'payment'   => $sub,
        ]);
    }

    protected function showError(string $message, array $request = null)
    {
        return view('public/payment_error', [
            'pageTitle' => 'Payment Error',
            'message'   => $message,
            'request'   => $request,
        ]);
    }
}