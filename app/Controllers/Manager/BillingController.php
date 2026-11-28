<?php

namespace App\Controllers\Manager;

use App\Controllers\BaseController;
use App\Models\PaymentRequestModel;
use App\Models\SubscriptionPaymentModel;
use App\Models\RestaurantModel;
use App\Models\PlanModel;
use App\Services\RazorpayService;

class BillingController extends BaseController
{
    protected PaymentRequestModel $paymentRequestModel;
    protected SubscriptionPaymentModel $subscriptionPaymentModel;
    protected RestaurantModel $restaurantModel;
    protected PlanModel $planModel;
    protected RazorpayService $razorpayService;

    public function __construct()
    {
        $this->paymentRequestModel = new PaymentRequestModel();
        $this->subscriptionPaymentModel = new SubscriptionPaymentModel();
        $this->restaurantModel = new RestaurantModel();
        $this->planModel = new PlanModel();
        $this->razorpayService = new RazorpayService();
    }

    public function index()
    {
        $restaurantId = session('restaurant_id');
        $restaurant = $this->restaurantModel->getWithPlan($restaurantId);

        // Get pending payment requests
        $pendingPayments = $this->paymentRequestModel->getPendingForRestaurant($restaurantId);

        // Get subscription payment history
        $paymentHistory = $this->subscriptionPaymentModel->getForRestaurant($restaurantId);

        // Get plan details
        $plan = $this->planModel->find($restaurant['plan_id'] ?? 0);

        // Calculate days until expiry
        $daysLeft = null;
        if ($restaurant['subscription_ends_at']) {
            $daysLeft = ceil((strtotime($restaurant['subscription_ends_at']) - time()) / 86400);
        }

        // Check if trial
        $isTrial = $restaurant['subscription_status'] === 'trial';
        $trialDaysLeft = null;
        if ($isTrial && $restaurant['trial_ends_at']) {
            $trialDaysLeft = ceil((strtotime($restaurant['trial_ends_at']) - time()) / 86400);
        }

        // Upcoming renewal info
        $nextBillingDate = $restaurant['next_billing_date'] ?? $restaurant['subscription_ends_at'];
        $renewalDaysLeft = $nextBillingDate ? ceil((strtotime($nextBillingDate) - time()) / 86400) : null;

        return view('admin/billing/index', [
            'pageTitle'          => 'Subscription & Billing',
            'restaurant'         => $restaurant,
            'plan'               => $plan,
            'pendingPayments'    => $pendingPayments,
            'paymentHistory'     => $paymentHistory,
            'daysLeft'           => $daysLeft,
            'trialDaysLeft'      => $trialDaysLeft,
            'isTrial'            => $isTrial,
            'renewalDaysLeft'    => $renewalDaysLeft,
            'razorpayKeyId'      => $this->razorpayService->getKeyId(),
            'userName'           => session('user_name'),
            'userRole'           => session('role_slug'),
        ]);
    }

    public function history()
    {
        $restaurantId = session('restaurant_id');
        $paymentHistory = $this->subscriptionPaymentModel->getForRestaurant($restaurantId);
        $pendingPayments = $this->paymentRequestModel->getPendingForRestaurant($restaurantId);

        return view('admin/billing/history', [
            'pageTitle'       => 'Billing History',
            'paymentHistory'  => $paymentHistory,
            'pendingPayments' => $pendingPayments,
            'userName'        => session('user_name'),
            'userRole'        => session('role_slug'),
        ]);
    }

    public function pay(int $paymentRequestId)
    {
        $restaurantId = session('restaurant_id');
        $payment = $this->paymentRequestModel->getWithDetails($paymentRequestId);

        if (!$payment || $payment['restaurant_id'] != $restaurantId) {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment request not found']);
        }

        if ($payment['status'] === 'paid') {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment already completed']);
        }

        // Create Razorpay order if not exists
        if (empty($payment['razorpay_order_id'])) {
            $orderResult = $this->razorpayService->createOrder([
                'amount'   => $payment['amount'],
                'currency' => $payment['currency'],
                'receipt'  => 'payreq_' . $paymentRequestId,
                'notes'    => [
                    'payment_request_id' => $paymentRequestId,
                    'restaurant_id'      => $restaurantId,
                ],
            ]);

            if ($orderResult['success']) {
                $this->paymentRequestModel->update($paymentRequestId, [
                    'razorpay_order_id' => $orderResult['order_id'],
                    'status'            => 'pending',
                ]);
                $payment['razorpay_order_id'] = $orderResult['order_id'];
            } else {
                return $this->response->setJSON(['success' => false, 'error' => 'Failed to create payment order']);
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'order_id' => $payment['razorpay_order_id'],
            'amount' => (int) round($payment['amount'] * 100),
            'currency' => $payment['currency'],
            'key_id' => $this->razorpayService->getKeyId(),
            'prefill' => [
                'name'  => $payment['customer_name'] ?? '',
                'email' => $payment['customer_email'] ?? '',
                'contact' => $payment['customer_whatsapp'] ?? '',
            ],
            'notes' => [
                'payment_request_id' => $paymentRequestId,
                'restaurant_id'      => $restaurantId,
            ],
        ]);
    }

    public function invoice(int $paymentId)
    {
        $restaurantId = session('restaurant_id');
        $db = \Config\Database::connect();

        $payment = $db->table('subscription_payments sp')
            ->select('sp.*, p.name as plan_name, r.name as restaurant_name, r.email as restaurant_email, r.address, r.gst_number, r.currency_symbol')
            ->join('saas_plans p', 'p.id=sp.plan_id', 'left')
            ->join('restaurants r', 'r.id=sp.restaurant_id')
            ->where('sp.id', $paymentId)
            ->where('sp.restaurant_id', $restaurantId)
            ->get()->getRowArray();

        if (!$payment) {
            return redirect()->to(base_url('admin/billing/history'))->with('error', 'Invoice not found');
        }

        return view('admin/billing/invoice', [
            'pageTitle' => 'Invoice #' . $paymentId,
            'payment'   => $payment,
            'userName'  => session('user_name'),
            'userRole'  => session('role_slug'),
        ]);
    }
}