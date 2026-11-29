<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PaymentRequestModel;
use App\Models\PaymentReminderLogModel;
use App\Models\RestaurantModel;
use App\Models\PlanModel;
use App\Services\RazorpayService;
use App\Services\WhatsAppService;
use App\Services\EmailService;

class SubscriptionController extends BaseController
{
    protected PaymentRequestModel $paymentRequestModel;
    protected PaymentReminderLogModel $reminderLogModel;
    protected RestaurantModel $restaurantModel;
    protected PlanModel $planModel;
    protected RazorpayService $razorpayService;
    protected WhatsAppService $whatsAppService;
    protected EmailService $emailService;

    public function __construct()
    {
        $this->paymentRequestModel = new PaymentRequestModel();
        $this->reminderLogModel    = new PaymentReminderLogModel();
        $this->restaurantModel     = new RestaurantModel();
        $this->planModel           = new PlanModel();
        $this->razorpayService     = new RazorpayService();
        $this->whatsAppService     = new WhatsAppService();
        $this->emailService        = new EmailService();
    }

    // ─── SUBSCRIPTIONS ─────────────────────────────────────────────────

    public function index()
    {
        $db     = \Config\Database::connect();
        $filter = $this->request->getGet('status') ?? '';

        $q = $db->table('restaurants r')
            ->select('r.id, r.name, r.email, r.phone, r.subscription_status, r.billing_cycle,
                      r.subscription_ends_at, r.trial_ends_at, r.next_billing_date, r.is_active,
                      p.name as plan_name, p.price_monthly, p.price_yearly, p.id as plan_id')
            ->join('saas_plans p', 'p.id=r.plan_id', 'left')
            ->orderBy('r.subscription_ends_at', 'ASC');
        if ($filter) $q->where('r.subscription_status', $filter);

        $subs = $q->get()->getResultArray();

        $stats = [
            'active'    => $db->table('restaurants')->where('subscription_status', 'active')->countAllResults(),
            'trial'     => $db->table('restaurants')->where('subscription_status', 'trial')->countAllResults(),
            'expired'   => $db->table('restaurants')->whereIn('subscription_status', ['expired', 'cancelled'])->countAllResults(),
            'suspended' => $db->table('restaurants')->where('subscription_status', 'suspended')->countAllResults(),
            'mrr'       => 0,
        ];
        foreach ($subs as $s) {
            if ($s['subscription_status'] === 'active') {
                $stats['mrr'] += $s['billing_cycle'] === 'yearly' ? $s['price_yearly'] / 12
                    : ($s['billing_cycle'] === 'quarterly' ? $s['price_monthly'] * 3 / 3 : $s['price_monthly']);
            }
        }

        $expiring = $db->table('restaurants r')
            ->select('r.id, r.name, r.email, r.subscription_ends_at, p.name as plan_name')
            ->join('saas_plans p', 'p.id=r.plan_id', 'left')
            ->where('r.subscription_status', 'active')
            ->where('r.subscription_ends_at >=', date('Y-m-d'))
            ->where('r.subscription_ends_at <=', date('Y-m-d', strtotime('+7 days')))
            ->get()->getResultArray();

        $plans    = $db->table('saas_plans')->where('is_active', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $plansJs  = [];
        foreach ($plans as $p) {
            $plansJs[$p['id']] = ['price_monthly' => $p['price_monthly'], 'price_yearly' => $p['price_yearly']];
        }

        return view('admin/subscriptions/index', [
            'pageTitle' => 'Subscriptions',
            'subs'      => $subs,
            'stats'     => $stats,
            'expiring'  => $expiring,
            'plans'     => $plans,
            'plansJs'   => $plansJs,
            'filter'    => $filter,
            'userName'  => session('user_name'),
            'userRole'  => session('role_slug'),
        ]);
    }

    public function changePlan($id)
    {
        $db      = \Config\Database::connect();
        $planId  = $this->request->getPost('plan_id');
        $cycle   = $this->request->getPost('billing_cycle') ?? 'monthly';
        $ends    = $this->request->getPost('subscription_ends_at');
        $status  = $this->request->getPost('subscription_status') ?? 'active';

        $db->table('restaurants')->where('id', $id)->update([
            'plan_id'              => $planId,
            'subscription_status'  => $status,
            'billing_cycle'        => $cycle,
            'subscription_ends_at' => $ends,
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Record a manual (offline) payment and activate the subscription.
     * This is an admin-declared payment, never a Razorpay verification.
     */
    public function recordPayment($id)
    {
        $db      = \Config\Database::connect();
        $planId  = $this->request->getPost('plan_id');
        $cycle   = $this->request->getPost('billing_cycle') ?? 'monthly';
        $amount  = (float) $this->request->getPost('amount');
        $method  = $this->request->getPost('payment_method') ?? 'cash';
        $ref     = $this->request->getPost('payment_reference') ?: ('MANUAL-' . strtoupper(bin2hex(random_bytes(4))));
        $notes   = $this->request->getPost('notes') ?: null;
        $paidAt  = $this->request->getPost('paid_at') ?: date('Y-m-d');

        $restaurant = $db->table('restaurants')->where('id', $id)->get()->getRowArray();
        if (!$restaurant) {
            return $this->response->setJSON(['success' => false, 'message' => 'Restaurant not found']);
        }

        $currentEnd = $restaurant['subscription_ends_at'] ?? null;
        $periodEnd  = ($currentEnd && strtotime($currentEnd) > time())
            ? \App\Services\SubscriptionService::addCycle($currentEnd, $cycle)
            : \App\Services\SubscriptionService::addCycle(date('Y-m-d'), $cycle);

        $db->transStart();
        $db->table('subscription_payments')->insert([
            'restaurant_id'     => $id,
            'plan_id'           => $planId,
            'amount'            => $amount,
            'billing_cycle'     => $cycle,
            'period_start'      => date('Y-m-d'),
            'period_end'        => $periodEnd,
            'status'            => 'paid',
            'payment_method'    => $method,
            'payment_reference' => $ref,
            'paid_at'           => $paidAt . ' 00:00:00',
            'notes'             => $notes,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $db->table('restaurants')->where('id', $id)->update([
            'plan_id'                => $planId,
            'subscription_status'    => 'active',
            'billing_cycle'          => $cycle,
            'subscription_ends_at'   => $periodEnd,
            'next_billing_date'      => $periodEnd,
            'payment_link_token'     => null,
            'payment_link_expires_at'=> null,
            'updated_at'             => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to record payment']);
        }

        return $this->response->setJSON([
            'success'    => true,
            'message'    => 'Payment recorded. Subscription active until ' . date('d M Y', strtotime($periodEnd)),
            'period_end' => $periodEnd,
        ]);
    }

    /**
     * Legacy quick-link button on the subscriptions table. Now creates a real
     * payment_requests row (persisting the raw token) instead of writing an
     * unusable token onto the restaurants table.
     */
    public function generatePaymentLink($id)
    {
        $restaurant = $this->restaurantModel->find($id);
        if (!$restaurant) {
            return $this->response->setJSON(['success' => false, 'error' => 'Restaurant not found']);
        }

        $planId = (int) ($restaurant['plan_id'] ?? 0);
        $cycle  = $restaurant['billing_cycle'] ?? 'monthly';
        $plan   = $this->planModel->find($planId);
        if (!$plan) {
            return $this->response->setJSON(['success' => false, 'error' => 'Restaurant has no valid plan']);
        }

        $amount = $cycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly'];

        [$token, $tokenHash] = PaymentRequestModel::generateToken();
        $dueDate = date('Y-m-d', strtotime('+7 days'));

        $db = \Config\Database::connect();
        $db->table('payment_requests')->insert([
            'restaurant_id'     => $id,
            'plan_id'           => $planId,
            'secure_token_hash' => $tokenHash,
            'amount'            => $amount,
            'currency'          => 'INR',
            'billing_cycle'     => $cycle,
            'due_date'          => $dueDate,
            'status'            => 'pending',
            'description'       => "Subscription renewal — {$plan['name']} ({$cycle})",
            'customer_name'     => $restaurant['name'],
            'customer_email'    => $restaurant['email'],
            'customer_whatsapp' => $restaurant['whatsapp'] ?: $restaurant['phone'],
            'created_by'        => session('user_id'),
            'expires_at'        => date('Y-m-d H:i:s', strtotime($dueDate . ' +7 days')),
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $requestId = (int) $db->insertID();

        // Best-effort Razorpay order; the public page retries if this fails.
        $order = $this->razorpayService->createOrder([
            'amount'   => $amount,
            'currency' => 'INR',
            'receipt'  => 'payreq_' . $requestId,
            'notes'    => ['payment_request_id' => $requestId, 'restaurant_id' => $id],
        ]);
        if ($order['success']) {
            $db->table('payment_requests')->where('id', $requestId)
                ->update(['razorpay_order_id' => $order['order_id']]);
        }

        $link = base_url('payment/' . $token);

        return $this->response->setJSON([
            'success' => true,
            'link'    => $link,
            'email'   => $restaurant['email'] ?? '',
            'request_id' => $requestId,
        ]);
    }

    public function payments($id)
    {
        $db = \Config\Database::connect();
        $payments = $db->table('subscription_payments sp')
            ->select('sp.*, p.name as plan_name')
            ->join('saas_plans p', 'p.id=sp.plan_id', 'left')
            ->where('sp.restaurant_id', $id)
            ->orderBy('sp.created_at', 'DESC')
            ->get()->getResultArray();
        return $this->response->setJSON(['success' => true, 'data' => $payments]);
    }

    public function suspend($id)
    {
        \Config\Database::connect()->table('restaurants')->where('id', $id)
            ->update(['subscription_status' => 'suspended', 'updated_at' => date('Y-m-d H:i:s')]);
        return $this->response->setJSON(['success' => true]);
    }

    public function activate($id)
    {
        \Config.Database::connect()->table('restaurants')->where('id', $id)
            ->update(['subscription_status' => 'active', 'updated_at' => date('Y-m-d H:i:s')]);
        return $this->response->setJSON(['success' => true]);
    }

    public function remind($id)
    {
        $db   = \Config\Database::connect();
        $rest = $db->table('restaurants')->where('id', $id)->get()->getRowArray();

        $pending = $this->paymentRequestModel->getPendingForRestaurant($id);
        if (empty($pending)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No pending payment request to remind about']);
        }

        $result = $this->sendPaymentReminder((int) $pending[0]['id'], 'manual');

        return $this->response->setJSON([
            'success' => $result['success'],
            'message' => $result['success']
                ? 'Reminder sent to ' . ($rest['whatsapp'] ?: $rest['email'] ?: 'customer')
                : ($result['error'] ?? 'Reminder failed'),
        ]);
    }

    // ─── PAYMENT MANAGEMENT ────────────────────────────────────────────

    public function paymentIndex()
    {
        $tab    = $this->request->getGet('tab') ?? 'all';
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $filters = [
            'status'        => $this->request->getGet('status'),
            'restaurant_id' => $this->request->getGet('restaurant_id'),
            'plan_id'       => $this->request->getGet('plan_id'),
            'date_from'     => $this->request->getGet('date_from'),
            'date_to'       => $this->request->getGet('date_to'),
            'due_from'      => $this->request->getGet('due_from'),
            'due_to'        => $this->request->getGet('due_to'),
            'search'        => $this->request->getGet('search'),
            'limit'         => $perPage,
            'offset'        => $offset,
        ];

        switch ($tab) {
            case 'pending':   $filters['status'] = 'pending'; break;
            case 'paid':      $filters['status'] = 'paid'; break;
            case 'failed':    $filters['status'] = 'failed'; break;
            case 'overdue':   $filters['status'] = 'pending'; $filters['due_to'] = date('Y-m-d'); break;
            case 'expired':   $filters['status'] = 'expired'; break;
            case 'draft':     $filters['status'] = 'draft'; break;
            case 'cancelled': $filters['status'] = 'cancelled'; break;
        }

        $payments   = $this->paymentRequestModel->getFiltered($filters);
        $total      = $this->paymentRequestModel->countFiltered($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));

        $stats = [
            'all'       => $this->paymentRequestModel->countFiltered([]),
            'draft'     => $this->paymentRequestModel->countFiltered(['status' => 'draft']),
            'pending'   => $this->paymentRequestModel->countFiltered(['status' => 'pending']),
            'paid'      => $this->paymentRequestModel->countFiltered(['status' => 'paid']),
            'failed'    => $this->paymentRequestModel->countFiltered(['status' => 'failed']),
            'overdue'   => $this->paymentRequestModel->countFiltered(['status' => 'pending', 'due_to' => date('Y-m-d')]),
            'expired'   => $this->paymentRequestModel->countFiltered(['status' => 'expired']),
            'cancelled' => $this->paymentRequestModel->countFiltered(['status' => 'cancelled']),
        ];

        $db = \Config\Database::connect();
        $revenue       = (float) ($db->table('payment_requests')->where('status', 'paid')->selectSum('amount')->get()->getRowArray()['amount'] ?? 0);
        $pendingAmount = (float) ($db->table('payment_requests')->whereIn('status', ['pending', 'draft'])->selectSum('amount')->get()->getRowArray()['amount'] ?? 0);
        $failedAmount  = (float) ($db->table('payment_requests')->where('status', 'failed')->selectSum('amount')->get()->getRowArray()['amount'] ?? 0);
        $overdueAmount = (float) ($db->table('payment_requests')
            ->where('status', 'pending')->where('due_date <', date('Y-m-d'))
            ->selectSum('amount')->get()->getRowArray()['amount'] ?? 0);

        // Subscription KPIs from real rows
        $activeSubs   = $db->table('restaurants')->where('subscription_status', 'active')->countAllResults();
        $expiredSubs  = $db->table('restaurants')->whereIn('subscription_status', ['expired', 'cancelled'])->countAllResults();

        $restaurants = $db->table('restaurants')->where('is_active', 1)->orderBy('name')->get()->getResultArray();
        $plans       = $db->table('saas_plans')->where('is_active', 1)->orderBy('name')->get()->getResultArray();

        return view('admin/payments/index', [
            'pageTitle'     => 'Payment Management',
            'payments'      => $payments,
            'total'         => $total,
            'page'          => $page,
            'totalPages'    => $totalPages,
            'tab'           => $tab,
            'filters'       => $filters,
            'stats'         => $stats,
            'revenue'       => $revenue,
            'pendingAmount' => $pendingAmount,
            'failedAmount'  => $failedAmount,
            'overdueAmount' => $overdueAmount,
            'activeSubs'    => $activeSubs,
            'expiredSubs'   => $expiredSubs,
            'restaurants'   => $restaurants,
            'plans'         => $plans,
            'userName'      => session('user_name'),
            'userRole'      => session('role_slug'),
        ]);
    }

    public function paymentCreate()
    {
        $restaurantId = (int) $this->request->getGet('restaurant_id');
        $db = \Config\Database::connect();
        $restaurants = $db->table('restaurants')->where('is_active', 1)->orderBy('name')->get()->getResultArray();
        $plans       = $db->table('saas_plans')->where('is_active', 1)->orderBy('name')->get()->getResultArray();

        $selectedRestaurant = null;
        if ($restaurantId) {
            $selectedRestaurant = $db->table('restaurants')->where('id', $restaurantId)->get()->getRowArray();
        }

        return view('admin/payments/create', [
            'pageTitle'          => 'Create Payment Request',
            'restaurants'        => $restaurants,
            'plans'              => $plans,
            'selectedRestaurant' => $selectedRestaurant,
            'userName'           => session('user_name'),
            'userRole'           => session('role_slug'),
        ]);
    }

    public function paymentStore()
    {
        $db = \Config\Database::connect();

        $restaurantId     = (int) $this->request->getPost('restaurant_id');
        $planId           = (int) $this->request->getPost('plan_id');
        $amount           = (float) $this->request->getPost('amount');
        $billingCycle     = $this->request->getPost('billing_cycle') ?: 'monthly';
        $dueDate          = $this->request->getPost('due_date');
        $description      = $this->request->getPost('description');
        $customerName     = $this->request->getPost('customer_name');
        $customerEmail    = $this->request->getPost('customer_email');
        $customerWhatsApp = $this->request->getPost('customer_whatsapp');
        $internalNote     = $this->request->getPost('internal_note');
        $sendNotification = (bool) $this->request->getPost('send_notification');
        $forceNew         = (bool) $this->request->getPost('force_new');

        if (!$restaurantId || !$planId || !$amount || !$dueDate) {
            return redirect()->back()->withInput()->with('error', 'Please fill all required fields');
        }

        $restaurant = $db->table('restaurants')->where('id', $restaurantId)->get()->getRowArray();
        $plan       = $db->table('saas_plans')->where('id', $planId)->get()->getRowArray();
        if (!$restaurant || !$plan) {
            return redirect()->back()->withInput()->with('error', 'Invalid restaurant or plan');
        }

        // Prevent accidental duplicate active requests for the same plan/cycle
        if (!$forceNew) {
            $dup = $this->paymentRequestModel->findActiveDuplicate($restaurantId, $planId, $billingCycle);
            if ($dup) {
                return redirect()->to(base_url('super/payments/' . $dup['id']))
                    ->with('error', 'An active payment request already exists for this restaurant/plan/cycle (#'
                        . $dup['id'] . '). Open it to copy or resend the link, or tick "Create a new request anyway".');
            }
        }

        [$token, $tokenHash] = PaymentRequestModel::generateToken();

        $customerName     = $customerName ?: $restaurant['name'];
        $customerEmail    = $customerEmail ?: $restaurant['email'];
        $customerWhatsApp = $customerWhatsApp ?: ($restaurant['whatsapp'] ?: $restaurant['phone']);

        $db->transStart();
        $db->table('payment_requests')->insert([
            'restaurant_id'     => $restaurantId,
            'plan_id'           => $planId,
            'secure_token_hash' => $tokenHash,
            'amount'            => $amount,
            'currency'          => 'INR',
            'billing_cycle'     => $billingCycle,
            'due_date'          => $dueDate,
            'status'            => 'pending',
            'description'       => $description ?: "Subscription payment — {$plan['name']} ({$billingCycle})",
            'customer_name'     => $customerName,
            'customer_email'    => $customerEmail,
            'customer_whatsapp' => $customerWhatsApp,
            'internal_note'     => $internalNote,
            'created_by'        => session('user_id'),
            'expires_at'        => date('Y-m-d H:i:s', strtotime($dueDate . ' +7 days')),
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $paymentRequestId = (int) $db->insertID();

        $order = $this->razorpayService->createOrder([
            'amount'   => $amount,
            'currency' => 'INR',
            'receipt'  => 'payreq_' . $paymentRequestId,
            'notes'    => ['payment_request_id' => $paymentRequestId, 'restaurant_id' => $restaurantId],
        ]);
        if ($order['success']) {
            $db->table('payment_requests')->where('id', $paymentRequestId)
                ->update(['razorpay_order_id' => $order['order_id']]);
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to create payment request');
        }

        $link = base_url('payment/' . $token);

        if ($sendNotification) {
            $this->sendPaymentLinkNotification($paymentRequestId, $token);
        }

        // The raw token is unrecoverable after this response, so hand it to the
        // detail page exactly once via flash session.
        session()->setFlashdata('payment_link_' . $paymentRequestId, $link);

        return redirect()->to(base_url('super/payments/' . $paymentRequestId))
            ->with('success', 'Payment request created. Public link: ' . $link);
    }

    public function paymentView($id)
    {
        $payment = $this->paymentRequestModel->getWithDetails($id);
        if (!$payment) {
            return redirect()->to(base_url('super/payments'))->with('error', 'Payment request not found');
        }

        $reminders = $this->reminderLogModel->where('payment_request_id', $id)
            ->orderBy('scheduled_at', 'DESC')->findAll();

        $subPayments = \Config\Database::connect()->table('subscription_payments sp')
            ->select('sp.*, p.name as plan_name')
            ->join('saas_plans p', 'p.id=sp.plan_id', 'left')
            ->where('sp.restaurant_id', $payment['restaurant_id'])
            ->orderBy('sp.created_at', 'DESC')
            ->get()->getResultArray();

        // The raw token is only recoverable while the request is unpaid and we
        // still have it in session (set right after creation). Otherwise the
        // admin uses "Regenerate" to mint a fresh working link.
        $paymentLink = session()->getFlashdata('payment_link_' . $id) ?: null;

        return view('admin/payments/view', [
            'pageTitle'   => 'Payment Request #' . $id,
            'payment'     => $payment,
            'reminders'   => $reminders,
            'subPayments' => $subPayments,
            'paymentLink' => $paymentLink,
            'userName'    => session('user_name'),
            'userRole'    => session('role_slug'),
        ]);
    }

    public function paymentSendReminder($id)
    {
        $payment = $this->paymentRequestModel->find($id);
        if (!$payment) {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment request not found']);
        }
        return $this->response->setJSON($this->sendPaymentReminder($id, 'manual'));
    }

    public function paymentExtendDue($id)
    {
        $newDueDate = $this->request->getPost('new_due_date');
        if (!$newDueDate) {
            return $this->response->setJSON(['success' => false, 'error' => 'New due date required']);
        }

        $payment = $this->paymentRequestModel->find($id);
        if (!$payment) {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment request not found']);
        }
        if ($payment['status'] === 'paid') {
            return $this->response->setJSON(['success' => false, 'error' => 'Cannot extend due date for paid request']);
        }

        $this->paymentRequestModel->update($id, [
            'due_date'   => $newDueDate,
            'expires_at' => date('Y-m-d H:i:s', strtotime($newDueDate . ' +7 days')),
            'status'     => 'pending',
        ]);

        return $this->response->setJSON(['success' => true, 'message' => 'Due date extended to ' . date('d M Y', strtotime($newDueDate))]);
    }

    public function paymentCancel($id)
    {
        $payment = $this->paymentRequestModel->find($id);
        if (!$payment) {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment request not found']);
        }
        if ($payment['status'] === 'paid') {
            return $this->response->setJSON(['success' => false, 'error' => 'Cannot cancel paid request']);
        }

        $this->paymentRequestModel->update($id, ['status' => 'cancelled']);
        return $this->response->setJSON(['success' => true, 'message' => 'Payment request cancelled']);
    }

    /**
     * Rotate the secure token and return a brand-new working public link.
     */
    public function paymentResendLink($id)
    {
        $payment = $this->paymentRequestModel->find($id);
        if (!$payment) {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment request not found']);
        }
        if ($payment['status'] === 'paid') {
            return $this->response->setJSON(['success' => false, 'error' => 'Payment already completed']);
        }

        [$token, $tokenHash] = PaymentRequestModel::generateToken();
        $this->paymentRequestModel->update($id, [
            'secure_token_hash' => $tokenHash,
            'expires_at'        => date('Y-m-d H:i:s', strtotime('+7 days')),
            'status'            => 'pending',
        ]);

        return $this->response->setJSON([
            'success' => true,
            'link'    => base_url('payment/' . $token),
            'message' => 'New payment link generated',
        ]);
    }

    public function paymentExport()
    {
        $filters = [
            'status'        => $this->request->getGet('status'),
            'restaurant_id' => $this->request->getGet('restaurant_id'),
            'plan_id'       => $this->request->getGet('plan_id'),
            'date_from'     => $this->request->getGet('date_from'),
            'date_to'       => $this->request->getGet('date_to'),
            'due_from'      => $this->request->getGet('due_from'),
            'due_to'        => $this->request->getGet('due_to'),
            'search'        => $this->request->getGet('search'),
        ];

        $payments = $this->paymentRequestModel->getFiltered(array_merge($filters, ['limit' => 10000]));

        $filename = 'payments_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Restaurant', 'Plan', 'Amount', 'Currency', 'Billing Cycle', 'Due Date', 'Status', 'Customer Name', 'Customer Email', 'Customer WhatsApp', 'Razorpay Order ID', 'Razorpay Payment ID', 'Created By', 'Created At', 'Paid At']);
        foreach ($payments as $p) {
            fputcsv($output, [
                $p['id'], $p['restaurant_name'], $p['plan_name'], $p['amount'], $p['currency'],
                $p['billing_cycle'], $p['due_date'], $p['status'], $p['customer_name'],
                $p['customer_email'], $p['customer_whatsapp'], $p['razorpay_order_id'],
                $p['razorpay_payment_id'], $p['created_by_name'], $p['created_at'], $p['paid_at'],
            ]);
        }
        fclose($output);
        exit;
    }

    // ─── REMINDER SETTINGS ─────────────────────────────────────────────

    public function reminderSettings()
    {
        $db = \Config\Database::connect();
        $settings = $db->table('settings')
            ->where('restaurant_id', null)
            ->whereIn('key', [
                'reminder_enabled', 'reminder_intervals', 'reminder_daily_limit',
                'reminder_retry_limit', 'reminder_quiet_start', 'reminder_quiet_end',
                'reminder_timezone', 'whatsapp_template_link_generated',
                'whatsapp_template_reminder', 'whatsapp_template_due_today',
                'whatsapp_template_overdue', 'whatsapp_template_success',
            ])->get()->getResultArray();

        $settingsMap = [];
        foreach ($settings as $s) {
            $settingsMap[$s['key']] = $s['value'];
        }

        $defaults = [
            'reminder_enabled'           => '1',
            'reminder_intervals'         => '0,3,1,0,1,3,7',
            'reminder_daily_limit'       => '100',
            'reminder_retry_limit'       => '3',
            'reminder_quiet_start'       => '22:00',
            'reminder_quiet_end'         => '08:00',
            'reminder_timezone'          => 'Asia/Kolkata',
            'whatsapp_template_link_generated' => 'payment_link_generated',
            'whatsapp_template_reminder'       => 'payment_reminder',
            'whatsapp_template_due_today'      => 'payment_due_today',
            'whatsapp_template_overdue'        => 'payment_overdue',
            'whatsapp_template_success'        => 'payment_success',
        ];
        foreach ($defaults as $key => $value) {
            if (!isset($settingsMap[$key])) {
                $settingsMap[$key] = $value;
            }
        }

        return view('admin/payments/reminder_settings', [
            'pageTitle' => 'Payment Reminder Settings',
            'settings'  => $settingsMap,
            'userName'  => session('user_name'),
            'userRole'  => session('role_slug'),
        ]);
    }

    public function reminderSettingsSave()
    {
        $db = \Config\Database::connect();
        $db->transStart();
        $keys = [
            'reminder_enabled', 'reminder_intervals', 'reminder_daily_limit',
            'reminder_retry_limit', 'reminder_quiet_start', 'reminder_quiet_end',
            'reminder_timezone', 'whatsapp_template_link_generated',
            'whatsapp_template_reminder', 'whatsapp_template_due_today',
            'whatsapp_template_overdue', 'whatsapp_template_success',
        ];
        foreach ($keys as $key) {
            $value = $this->request->getPost($key);
            if ($value !== null) {
                $db->table('settings')->updateOrInsert(
                    ['restaurant_id' => null, 'key' => $key],
                    ['value' => $value, 'type' => 'text', 'updated_at' => date('Y-m-d H:i:s')]
                );
            }
        }
        $db->transComplete();
        return redirect()->to(base_url('super/settings/reminders'))->with('success', 'Reminder settings saved');
    }

    // ─── HELPERS ───────────────────────────────────────────────────────

    /**
     * Send the payment-link notification over WhatsApp (preferred) and email.
     * A WhatsApp failure never discards the link: the caller keeps it.
     */
    protected function sendPaymentLinkNotification(int $paymentRequestId, string $token = null): array
    {
        $payment = $this->paymentRequestModel->find($paymentRequestId);
        if (!$payment) {
            return ['success' => false, 'error' => 'Payment request not found'];
        }

        $restaurant = $this->restaurantModel->find($payment['restaurant_id']);
        $plan = \Config\Database::connect()->table('saas_plans')->where('id', $payment['plan_id'])->get()->getRowArray();

        // Reuse the freshly minted token, or rotate one if not supplied
        if (!$token) {
            [$token, $tokenHash] = PaymentRequestModel::generateToken();
            $this->paymentRequestModel->update($paymentRequestId, [
                'secure_token_hash' => $tokenHash,
                'expires_at'        => date('Y-m-d H:i:s', strtotime('+7 days')),
            ]);
        }
        $paymentLink = base_url('payment/' . $token);

        $payload = [
            'customer_name'   => $payment['customer_name'] ?: $restaurant['name'],
            'restaurant_name' => $restaurant['name'],
            'plan_name'       => $plan['name'] ?? '',
            'billing_cycle'   => $payment['billing_cycle'],
            'amount'          => '₹' . number_format($payment['amount'], 2),
            'due_date'        => date('d M Y', strtotime($payment['due_date'])),
            'payment_link'    => $paymentLink,
            'transaction_id'  => $payment['razorpay_payment_id'] ?? '',
        ];

        $whatsappResult = ['success' => false, 'error' => 'No WhatsApp number available'];
        $to = $payment['customer_whatsapp'] ?: ($restaurant['whatsapp'] ?: $restaurant['phone']);
        if ($to && $this->whatsAppService->isConfigured()) {
            $whatsappResult = $this->whatsAppService->sendPaymentLinkGenerated($to, $payload);
        }

        $emailResult = ['success' => false, 'error' => 'Email not configured'];
        $emailTo = $payment['customer_email'] ?: $restaurant['email'];
        if ($emailTo) {
            $emailResult = $this->emailService->sendPaymentLink($emailTo, $payload);
        }

        $this->reminderLogModel->logAttempt([
            'payment_request_id' => $paymentRequestId,
            'restaurant_id'      => $payment['restaurant_id'],
            'channel'            => 'whatsapp',
            'template_name'      => 'payment_link_generated',
            'recipient'          => $to ?: ($emailTo ?: ''),
            'scheduled_at'       => date('Y-m-d H:i:s'),
            'sent_at'            => $whatsappResult['success'] ? date('Y-m-d H:i:s') : null,
            'provider_message_id'=> $whatsappResult['message_id'] ?? null,
            'delivery_status'    => $whatsappResult['success'] ? 'sent' : 'failed',
            'failure_reason'     => $whatsappResult['error'] ?? null,
            'attempt_number'     => 1,
            'metadata'           => json_encode(['link' => $paymentLink, 'email_status' => $emailResult['success']]),
        ]);

        return [
            'success' => $whatsappResult['success'] || $emailResult['success'],
            'link'    => $paymentLink,
            'whatsapp'=> $whatsappResult,
            'email'   => $emailResult,
        ];
    }

    protected function sendPaymentReminder(int $paymentRequestId, string $trigger = 'scheduled'): array
    {
        $payment = $this->paymentRequestModel->find($paymentRequestId);
        if (!$payment) {
            return ['success' => false, 'error' => 'Payment request not found'];
        }
        if (!in_array($payment['status'], ['pending', 'draft'])) {
            return ['success' => false, 'error' => 'Payment is not pending'];
        }

        $restaurant = $this->restaurantModel->find($payment['restaurant_id']);
        $to = $payment['customer_whatsapp'] ?: ($restaurant['whatsapp'] ?: $restaurant['phone']);
        $emailTo = $payment['customer_email'] ?: $restaurant['email'];

        $template = 'payment_reminder';
        $daysUntilDue = ceil((strtotime($payment['due_date']) - time()) / 86400);
        if ($daysUntilDue < 0) {
            $template = 'payment_overdue';
        } elseif ($daysUntilDue === 0) {
            $template = 'payment_due_today';
        }

        [$token, $tokenHash] = PaymentRequestModel::generateToken();
        $this->paymentRequestModel->update($paymentRequestId, [
            'secure_token_hash' => $tokenHash,
            'expires_at'        => date('Y-m-d H:i:s', strtotime('+7 days')),
        ]);
        $paymentLink = base_url('payment/' . $token);

        $plan = \Config\Database::connect()->table('saas_plans')->where('id', $payment['plan_id'])->get()->getRowArray();
        $payload = [
            'customer_name'   => $payment['customer_name'] ?: $restaurant['name'],
            'restaurant_name' => $restaurant['name'],
            'plan_name'       => $plan['name'] ?? '',
            'billing_cycle'   => $payment['billing_cycle'],
            'amount'          => '₹' . number_format($payment['amount'], 2),
            'due_date'        => date('d M Y', strtotime($payment['due_date'])),
            'payment_link'    => $paymentLink,
        ];

        $result = ['success' => false, 'error' => 'No WhatsApp number available'];
        if ($to && $this->whatsAppService->isConfigured()) {
            $result = $this->whatsAppService->sendMessage($to, $template, [
                $payload['customer_name'], $payload['restaurant_name'], $payload['amount'],
                $payload['due_date'], $paymentLink,
            ]);
        }
        if (!$result['success'] && $emailTo && $this->emailService->isConfigured()) {
            $emailResult = $this->emailService->sendPaymentLink($emailTo, $payload);
            $result = $emailResult['success'] ? ['success' => true, 'message_id' => null] : $result;
        }

        $this->reminderLogModel->logAttempt([
            'payment_request_id' => $paymentRequestId,
            'restaurant_id'      => $payment['restaurant_id'],
            'channel'            => 'whatsapp',
            'template_name'      => $template,
            'recipient'          => $to ?: ($emailTo ?: ''),
            'scheduled_at'       => date('Y-m-d H:i:s'),
            'sent_at'            => $result['success'] ? date('Y-m-d H:i:s') : null,
            'provider_message_id'=> $result['message_id'] ?? null,
            'delivery_status'    => $result['success'] ? 'sent' : 'failed',
            'failure_reason'     => $result['error'] ?? null,
            'attempt_number'     => 1,
            'metadata'           => json_encode(['trigger' => $trigger, 'days_until_due' => $daysUntilDue, 'link' => $paymentLink]),
        ]);

        if ($result['success']) {
            return ['success' => true, 'message' => 'Reminder sent', 'link' => $paymentLink];
        }
        return ['success' => false, 'error' => $result['error'] ?? 'Reminder failed', 'link' => $paymentLink];
    }
}