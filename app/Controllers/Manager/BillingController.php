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
        $this->paymentRequestModel     = new PaymentRequestModel();
        $this->subscriptionPaymentModel = new SubscriptionPaymentModel();
        $this->restaurantModel         = new RestaurantModel();
        $this->planModel               = new PlanModel();
        $this->razorpayService         = new RazorpayService();
    }

    public function index()
    {
        $restaurantId = (int) session('restaurant_id');
        $restaurant   = $this->restaurantModel->getWithPlan($restaurantId);

        $pendingPayments = $this->paymentRequestModel->getPendingForRestaurant($restaurantId);
        $paymentHistory  = $this->subscriptionPaymentModel->getForRestaurant($restaurantId);
        $plan            = $this->planModel->find($restaurant['plan_id'] ?? 0);

        $daysLeft = null;
        if (!empty($restaurant['subscription_ends_at'])) {
            $daysLeft = ceil((strtotime($restaurant['subscription_ends_at']) - time()) / 86400);
        }

        $isTrial = $restaurant['subscription_status'] === 'trial';
        $trialDaysLeft = null;
        if ($isTrial && !empty($restaurant['trial_ends_at'])) {
            $trialDaysLeft = ceil((strtotime($restaurant['trial_ends_at']) - time()) / 86400);
        }

        $nextBillingDate = $restaurant['next_billing_date'] ?: $restaurant['subscription_ends_at'];
        $renewalDaysLeft = $nextBillingDate ? ceil((strtotime($nextBillingDate) - time()) / 86400) : null;

        // Lifetime paid total for this restaurant only
        $db = \Config\Database::connect();
        $amountPaid = (float) ($db->table('subscription_payments')
            ->where('restaurant_id', $restaurantId)->where('status', 'paid')
            ->selectSum('amount')->get()->getRowArray()['amount'] ?? 0);

        return view('admin/billing/index', [
            'pageTitle'       => 'Subscription & Billing',
            'restaurant'      => $restaurant,
            'plan'            => $plan,
            'pendingPayments' => $pendingPayments,
            'paymentHistory'  => $paymentHistory,
            'amountPaid'      => $amountPaid,
            'daysLeft'        => $daysLeft,
            'trialDaysLeft'   => $trialDaysLeft,
            'isTrial'         => $isTrial,
            'renewalDaysLeft' => $renewalDaysLeft,
            'razorpayKeyId'   => $this->razorpayService->getKeyId(),
            'userName'        => session('user_name'),
            'userRole'        => session('role_slug'),
        ]);
    }

    /**
     * Full payment history with filters + pagination, scoped to the owner.
     */
    public function history()
    {
        $restaurantId = (int) session('restaurant_id');

        $status = $this->request->getGet('status') ?: '';
        $from   = $this->request->getGet('date_from') ?: '';
        $to     = $this->request->getGet('date_to') ?: '';
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 15;
        $offset  = ($page - 1) * $perPage;

        $db = \Config\Database::connect();
        $builder = $db->table('subscription_payments sp')
            ->select('sp.*, p.name as plan_name, r.currency_symbol')
            ->join('saas_plans p', 'p.id = sp.plan_id', 'left')
            ->join('restaurants r', 'r.id = sp.restaurant_id')
            ->where('sp.restaurant_id', $restaurantId);

        if ($status) {
            $builder->where('sp.status', $status);
        }
        if ($from) {
            $builder->where('sp.paid_at >=', $from . ' 00:00:00');
        }
        if ($to) {
            $builder->where('sp.paid_at <=', $to . ' 23:59:59');
        }

        $total      = clone $builder;
        $count      = $total->countAllResults();
        $totalPages = max(1, (int) ceil($count / $perPage));

        $paymentHistory = $builder->orderBy('sp.paid_at', 'DESC')
            ->limit($perPage, $offset)->get()->getResultArray();

        $pendingPayments = $this->paymentRequestModel->getPendingForRestaurant($restaurantId);

        $revenue = (float) ($db->table('subscription_payments')
            ->where('restaurant_id', $restaurantId)->where('status', 'paid')
            ->selectSum('amount')->get()->getRowArray()['amount'] ?? 0);

        return view('admin/billing/history', [
            'pageTitle'       => 'Billing History',
            'paymentHistory'  => $paymentHistory,
            'pendingPayments' => $pendingPayments,
            'revenue'         => $revenue,
            'total'           => $count,
            'page'            => $page,
            'totalPages'      => $totalPages,
            'filters'         => ['status' => $status, 'date_from' => $from, 'date_to' => $to],
            'userName'        => session('user_name'),
            'userRole'        => session('role_slug'),
        ]);
    }

    public function pay(int $paymentRequestId)
    {
        $restaurantId = (int) session('restaurant_id');
        $payment = $this->paymentRequestModel->getWithDetails($paymentRequestId);

        // Ownership check — an owner can only pay their own requests
        if (!$payment || (int) $payment['restaurant_id'] !== $restaurantId) {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment request not found']);
        }
        if ($payment['status'] === 'paid') {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment already completed']);
        }
        if (in_array($payment['status'], ['cancelled', 'expired', 'refunded'])) {
            return $this->response->setJSON(['success' => false, 'error' => 'This payment request is ' . $payment['status']]);
        }
        if (!empty($payment['expires_at']) && strtotime($payment['expires_at']) < time()) {
            return $this->response->setJSON(['success' => false, 'error' => 'This payment link has expired. Contact support.']);
        }

        if (empty($payment['razorpay_order_id'])) {
            $order = $this->razorpayService->createOrder([
                'amount'   => $payment['amount'],
                'currency' => $payment['currency'] ?: 'INR',
                'receipt'  => 'payreq_' . $paymentRequestId,
                'notes'    => [
                    'payment_request_id' => $paymentRequestId,
                    'restaurant_id'      => $restaurantId,
                ],
            ]);
            if (!$order['success']) {
                return $this->response->setJSON(['success' => false, 'error' => 'Failed to create payment order']);
            }
            $this->paymentRequestModel->update($paymentRequestId, [
                'razorpay_order_id' => $order['order_id'],
                'status'            => 'pending',
            ]);
            $payment['razorpay_order_id'] = $order['order_id'];
        }

        return $this->response->setJSON([
            'success'  => true,
            'order_id' => $payment['razorpay_order_id'],
            'amount'   => (int) round($payment['amount'] * 100),
            'currency' => $payment['currency'] ?: 'INR',
            'key_id'   => $this->razorpayService->getKeyId(),
            'prefill'  => [
                'name'    => $payment['customer_name'] ?? '',
                'email'   => $payment['customer_email'] ?? '',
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
        $restaurantId = (int) session('restaurant_id');
        $db = \Config\Database::connect();

        $payment = $db->table('subscription_payments sp')
            ->select('sp.*, p.name as plan_name, r.name as restaurant_name, r.email as restaurant_email,
                      r.address, r.gst_number, r.currency_symbol')
            ->join('saas_plans p', 'p.id = sp.plan_id', 'left')
            ->join('restaurants r', 'r.id = sp.restaurant_id')
            ->where('sp.id', $paymentId)
            ->where('sp.restaurant_id', $restaurantId)
            ->get()->getRowArray();

        if (!$payment) {
            return redirect()->to(base_url('admin/billing/history'))->with('error', 'Invoice not found');
        }

        return view('admin/billing/invoice', [
            'pageTitle' => 'Invoice INV-' . str_pad($payment['id'], 6, '0', STR_PAD_LEFT),
            'payment'   => $payment,
            'userName'  => session('user_name'),
            'userRole'  => session('role_slug'),
        ]);
    }

    /**
     * Owner-facing transaction details (own records only).
     */
    public function detail(int $paymentId)
    {
        $restaurantId = (int) session('restaurant_id');
        $db = \Config\Database::connect();

        $payment = $db->table('subscription_payments sp')
            ->select('sp.*, p.name as plan_name, r.name as restaurant_name, r.currency_symbol')
            ->join('saas_plans p', 'p.id = sp.plan_id', 'left')
            ->join('restaurants r', 'r.id = sp.restaurant_id')
            ->where('sp.id', $paymentId)
            ->where('sp.restaurant_id', $restaurantId)
            ->get()->getRowArray();

        if (!$payment) {
            return redirect()->to(base_url('admin/billing/history'))->with('error', 'Transaction not found');
        }

        // Link back to the originating payment request when present
        $request = $db->table('payment_requests')
            ->where('restaurant_id', $restaurantId)
            ->where('razorpay_payment_id', $payment['payment_reference'])
            ->get()->getRowArray();

        return view('admin/billing/detail', [
            'pageTitle' => 'Transaction Details',
            'payment'   => $payment,
            'request'   => $request,
            'userName'  => session('user_name'),
            'userRole'  => session('role_slug'),
        ]);
    }
}