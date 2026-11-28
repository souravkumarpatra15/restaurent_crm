<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\PaymentRequestModel;
use App\Services\RazorpayService;
use App\Services\WhatsAppService;

class SignupController extends BaseController
{
    protected PaymentRequestModel $paymentRequestModel;
    protected RazorpayService $razorpayService;
    protected WhatsAppService $whatsAppService;

    public function __construct()
    {
        $this->paymentRequestModel = new PaymentRequestModel();
        $this->razorpayService = new RazorpayService();
        $this->whatsAppService = new WhatsAppService();
    }

    public function form()
    {
        if (session()->get('user_id')) {
            return redirect()->to(base_url('admin/dashboard'));
        }

        $db = \Config\Database::connect();
        $plans = $db->table('saas_plans')
            ->where('is_active', 1)
            ->orderBy('price_monthly', 'ASC')
            ->get()->getResultArray();

        $trialDays = (int) env('subscription.trial_days', 14);

        return view('auth/signup', [
            'title'      => 'Create your restaurant account',
            'plans'      => $plans,
            'trialDays'  => $trialDays,
        ]);
    }

    public function submit()
    {
        $request = $this->request;
        $db      = \Config\Database::connect();

        $name       = trim((string)$request->getPost('restaurant_name'));
        $city       = trim((string)$request->getPost('city'));
        $ownerName  = trim((string)$request->getPost('owner_name'));
        $email      = strtolower(trim((string)$request->getPost('email')));
        $phone      = trim((string)$request->getPost('phone'));
        $password   = (string)$request->getPost('password');
        $planId     = (int)$request->getPost('plan_id');
        $type       = (string)$request->getPost('restaurant_type') ?: 'casual_dining';
        $signupMode = $request->getPost('signup_mode') ?? 'trial'; // 'trial' or 'direct'
        $billingCycle = $request->getPost('billing_cycle') ?? 'monthly';

        $fail = fn(string $m) => redirect()->back()->withInput()->with('error', $m);

        if (mb_strlen($name) < 3)                return $fail('Restaurant name is too short');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return $fail('Enter a valid owner email');
        if (strlen($password) < 6)               return $fail('Password must be at least 6 characters');
        if (!preg_match('/^[0-9+\-\s]{6,20}$/', $phone)) return $fail('Enter a valid phone number');
        if (!in_array($signupMode, ['trial', 'direct'])) return $fail('Invalid signup mode');
        if (!in_array($billingCycle, ['monthly', 'yearly'])) return $fail('Invalid billing cycle');

        // Uniqueness
        if ($db->table('users')->where('email', $email)->countAllResults() > 0) {
            return $fail('This email is already registered — login instead');
        }

        // Plan validation
        $plan = $planId
            ? $db->table('saas_plans')->where('id', $planId)->where('is_active', 1)->get()->getRowArray()
            : $db->table('saas_plans')->where('is_active', 1)->orderBy('price_monthly', 'ASC')->limit(1)->get()->getRowArray();
        if (!$plan) return $fail('No plans configured yet — contact support');

        // Calculate amount for direct payment
        $amount = 0;
        if ($signupMode === 'direct') {
            $amount = $billingCycle === 'yearly' ? (float)$plan['price_yearly'] : (float)$plan['price_monthly'];
            if ($amount <= 0) {
                return $fail('Selected plan has no price. Please choose a different plan or start a trial.');
            }
        }

        // Unique slug
        $base = $slug = $this->makeSlug($name);
        $i = 1;
        while ($db->table('restaurants')->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . ++$i;
        }

        $trialDays = (int) env('subscription.trial_days', 14);

        $db->transStart();

        if ($signupMode === 'trial') {
            // Create restaurant with trial
            $restaurantId = $this->createTrialRestaurant($db, $name, $slug, $city, $type, $email, $phone, $plan, $ownerName, $password, $trialDays);

            if ($restaurantId) {
                $db->transComplete();
                if ($db->transStatus() === false) {
                    return redirect()->back()->withInput()->with('error', 'Signup failed — please try again');
                }

                // Auto-login
                $this->autoLogin($db, $email, $name, $restaurantId, $ownerName);
                return redirect()->to(base_url('admin/dashboard'))
                    ->with('success', "Welcome to DinoviX! Your {$trialDays}-day free trial of the {$plan['name']} plan has started.");
            }
        } else {
            // Direct payment: create pending registration and payment request
            $result = $this->createDirectPaymentRegistration($db, $name, $slug, $city, $type, $email, $phone, $plan, $ownerName, $password, $billingCycle, $amount);

            if ($result['success']) {
                $db->transComplete();
                if ($db->transStatus() === false) {
                    return redirect()->back()->withInput()->with('error', 'Signup failed — please try again');
                }

                // Redirect to payment page
                return redirect()->to(base_url('payment/' . $result['token']))
                    ->with('success', 'Complete your payment to activate your subscription.');
            }
        }

        $db->transComplete();
        return redirect()->back()->withInput()->with('error', 'Signup failed — please try again');
    }

    /**
     * Create restaurant with trial subscription
     */
    protected function createTrialRestaurant($db, $name, $slug, $city, $type, $email, $phone, $plan, $ownerName, $password, $trialDays): int
    {
        $trialEndsAt = date('Y-m-d H:i:s', strtotime("+{$trialDays} days"));

        $db->table('restaurants')->insert([
            'plan_id'             => (int)$plan['id'],
            'name'                => $name,
            'slug'                => $slug,
            'booking_slug'        => substr($slug, 0, 90),
            'restaurant_type'     => $type,
            'email'               => $email,
            'phone'               => $phone,
            'city'                => $city ?: null,
            'currency'            => 'INR',
            'currency_symbol'     => '₹',
            'timezone'            => 'Asia/Kolkata',
            'tax_type'            => 'exclusive',
            'default_tax_percent' => 5.00,
            'billing_prefix'      => strtoupper(substr($this->makeSlug($name), 0, 2)) ?: 'DV',
            'billing_counter'     => 1,
            'kot_prefix'          => 'KOT',
            'kot_counter'         => 1,
            'theme_color'         => '#FF6B35',
            'receipt_header'      => "Welcome to {$name}",
            'receipt_footer'      => 'Thank you. Visit again!',
            'subscription_status' => 'trial',
            'trial_ends_at'       => $trialEndsAt,
            'billing_cycle'       => 'monthly',
            'is_active'           => 1,
            'created_at'          => date('Y-m-d H:i:s'),
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        $restaurantId = (int)$db->insertID();

        // Create main branch, tables, menu categories, owner user (same as before)
        $this->createRestaurantSetup($db, $restaurantId, $name, $slug, $email, $phone, $city, $ownerName, $password);

        return $restaurantId;
    }

    /**
     * Create pending registration with payment request for direct payment
     */
    protected function createDirectPaymentRegistration($db, $name, $slug, $city, $type, $email, $phone, $plan, $ownerName, $password, $billingCycle, $amount): array
    {
        // Generate secure token for payment link
        $token = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $token);

        // Create payment request (restaurant doesn't exist yet)
        // We'll create a temporary payment request with restaurant_id = 0 and link it after payment
        $periodEnd = $billingCycle === 'yearly'
            ? date('Y-m-d', strtotime('+1 year'))
            : date('Y-m-d', strtotime('+1 month'));

        $db->table('payment_requests')->insert([
            'restaurant_id'      => 0, // Will be updated after payment
            'plan_id'            => (int)$plan['id'],
            'secure_token_hash'  => $tokenHash,
            'amount'             => $amount,
            'currency'           => 'INR',
            'billing_cycle'      => $billingCycle,
            'due_date'           => date('Y-m-d', strtotime('+7 days')), // 7 days to pay
            'status'             => 'pending',
            'description'        => 'New restaurant registration - ' . $plan['name'] . ' (' . $billingCycle . ')',
            'customer_name'      => $ownerName ?: $name . ' Owner',
            'customer_email'     => $email,
            'customer_whatsapp'  => $phone,
            'expires_at'         => date('Y-m-d H:i:s', strtotime('+7 days')),
            'created_at'         => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);
        $paymentRequestId = (int)$db->insertID();

        // Store registration data in session or temp table for completion after payment
        // For now, store in payment request notes as JSON
        $registrationData = [
            'name'           => $name,
            'slug'           => $slug,
            'city'           => $city,
            'type'           => $type,
            'email'          => $email,
            'phone'          => $phone,
            'owner_name'     => $ownerName,
            'password'       => password_hash($password, PASSWORD_BCRYPT),
            'plan_id'        => (int)$plan['id'],
            'billing_cycle'  => $billingCycle,
        ];

        $db->table('payment_requests')->where('id', $paymentRequestId)
            ->update(['internal_note' => json_encode($registrationData)]);

        // Create Razorpay order
        $orderResult = $this->razorpayService->createOrder([
            'amount'   => $amount,
            'currency' => 'INR',
            'receipt'  => 'signup_' . $paymentRequestId,
            'notes'    => [
                'payment_request_id' => $paymentRequestId,
                'type' => 'new_registration',
            ],
        ]);

        if ($orderResult['success']) {
            $db->table('payment_requests')->where('id', $paymentRequestId)
                ->update(['razorpay_order_id' => $orderResult['order_id']]);
        }

        return [
            'success' => true,
            'token' => $token,
            'payment_request_id' => $paymentRequestId,
        ];
    }

    /**
     * Complete registration after verified payment
     * This is called from webhook or payment success
     */
    public function completeRegistration(int $paymentRequestId): array
    {
        $db = \Config\Database::connect();
        $request = $this->paymentRequestModel->find($paymentRequestId);

        if (!$request || $request['status'] !== 'paid') {
            return ['success' => false, 'error' => 'Payment not verified'];
        }

        if ($request['restaurant_id'] > 0) {
            return ['success' => true, 'message' => 'Restaurant already exists'];
        }

        $registrationData = json_decode($request['internal_note'] ?? '{}', true);
        if (!$registrationData) {
            return ['success' => false, 'error' => 'Registration data not found'];
        }

        $db->transStart();

        // Create restaurant
        $trialEndsAt = null; // No trial for direct payment
        $db->table('restaurants')->insert([
            'plan_id'             => $registrationData['plan_id'],
            'name'                => $registrationData['name'],
            'slug'                => $registrationData['slug'],
            'booking_slug'        => substr($registrationData['slug'], 0, 90),
            'restaurant_type'     => $registrationData['type'],
            'email'               => $registrationData['email'],
            'phone'               => $registrationData['phone'],
            'city'                => $registrationData['city'] ?: null,
            'currency'            => 'INR',
            'currency_symbol'     => '₹',
            'timezone'            => 'Asia/Kolkata',
            'tax_type'            => 'exclusive',
            'default_tax_percent' => 5.00,
            'billing_prefix'      => strtoupper(substr($this->makeSlug($registrationData['name']), 0, 2)) ?: 'DV',
            'billing_counter'     => 1,
            'kot_prefix'          => 'KOT',
            'kot_counter'         => 1,
            'theme_color'         => '#FF6B35',
            'receipt_header'      => "Welcome to {$registrationData['name']}",
            'receipt_footer'      => 'Thank you. Visit again!',
            'subscription_status' => 'active',
            'trial_ends_at'       => null,
            'subscription_starts_at' => date('Y-m-d H:i:s'),
            'subscription_ends_at'   => $request['period_end'] ?? date('Y-m-d', strtotime('+1 month')),
            'billing_cycle'       => $registrationData['billing_cycle'],
            'next_billing_date'   => $request['period_end'] ?? date('Y-m-d', strtotime('+1 month')),
            'is_active'           => 1,
            'created_at'          => date('Y-m-d H:i:s'),
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        $restaurantId = (int)$db->insertID();

        // Create restaurant setup
        $this->createRestaurantSetup($db, $restaurantId, $registrationData['name'], $registrationData['slug'],
            $registrationData['email'], $registrationData['phone'], $registrationData['city'],
            $registrationData['owner_name'], '', $registrationData['password']);

        // Update payment request with restaurant_id
        $db->table('payment_requests')->where('id', $paymentRequestId)
            ->update(['restaurant_id' => $restaurantId]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['success' => false, 'error' => 'Failed to complete registration'];
        }

        // Send WhatsApp confirmation
        if ($this->whatsAppService->isConfigured()) {
            $this->whatsAppService->sendPaymentSuccess($registrationData['phone'], [
                'customer_name'       => $registrationData['owner_name'] ?: $registrationData['name'] . ' Owner',
                'restaurant_name'     => $registrationData['name'],
                'plan_name'           => $db->table('saas_plans')->where('id', $registrationData['plan_id'])->get()->getRowArray()['name'] ?? '',
                'amount'              => '₹' . number_format($request['amount'], 2),
                'transaction_id'      => $request['razorpay_payment_id'],
                'subscription_status' => 'active',
            ]);
        }

        return ['success' => true, 'restaurant_id' => $restaurantId];
    }

    /**
     * Create restaurant setup (branches, tables, menu categories, owner user)
     */
    protected function createRestaurantSetup($db, $restaurantId, $name, $slug, $email, $phone, $city, $ownerName, $plainPassword, $hashedPassword = null): void
    {
        $branchCode = strtoupper(substr($this->makeSlug($name), 0, 2)) . '-MAIN';
        $db->table('branches')->insert([
            'restaurant_id'  => $restaurantId,
            'name'           => 'Main Branch',
            'code'           => $branchCode,
            'branch_type'    => 'main',
            'phone'          => $phone,
            'email'          => $email,
            'city'           => $city ?: null,
            'opening_time'   => '09:00:00',
            'closing_time'   => '23:00:00',
            'has_dine_in'    => 1,
            'has_takeaway'   => 1,
            'has_delivery'   => 0,
            'printer_type'   => 'thermal_80mm',
            'billing_prefix' => strtoupper(substr($this->makeSlug($name), 0, 2)) ?: 'DV',
            'billing_counter'=> 1,
            'kot_counter'    => 1,
            'is_active'      => 1,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        $branchId = (int)$db->insertID();

        // Starter table area + tables
        $db->table('table_areas')->insert(['branch_id' => $branchId, 'name' => 'Main Hall', 'sort_order' => 1, 'is_active' => 1]);
        $areaId = (int)$db->insertID();
        for ($i = 1; $i <= 4; $i++) {
            $token = bin2hex(random_bytes(20));
            $db->table('tables')->insert([
                'branch_id'    => $branchId,
                'area_id'      => $areaId,
                'table_number' => 'T' . str_pad((string)$i, 2, '0', STR_PAD_LEFT),
                'capacity'     => 4,
                'shape'        => 'square',
                'status'       => 'available',
                'qr_token'     => $token,
                'sort_order'   => $i,
                'is_active'    => 1,
            ]);
        }

        // Template menu categories
        foreach (['Starters' => 1, 'Main Course' => 2, 'Biryani' => 3, 'Breads' => 4, 'Beverages' => 5, 'Desserts' => 6] as $cat => $sort) {
            $db->table('menu_categories')->insert([
                'restaurant_id' => $restaurantId,
                'name'          => $cat,
                'sort_order'    => $sort,
                'is_active'     => 1,
            ]);
        }

        // Owner account
        $db->table('users')->insert([
            'restaurant_id'     => $restaurantId,
            'branch_id'         => $branchId,
            'role_id'           => 2, // restaurant_admin
            'name'              => $ownerName ?: $name . ' Owner',
            'email'             => $email,
            'phone'             => $phone,
            'password'          => $hashedPassword ?? password_hash($plainPassword, PASSWORD_BCRYPT),
            'pin'               => (string)random_int(1000, 9999),
            'department'        => 'Management',
            'is_active'         => 1,
            'email_verified_at' => date('Y-m-d H:i:s'),
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Auto-login after trial signup
     */
    protected function autoLogin($db, $email, $name, $restaurantId, $ownerName): void
    {
        $user = $db->query('SELECT id FROM users WHERE email = ?', [$email])->getRowArray();
        session()->set([
            'user_id'         => $user['id'],
            'user_name'       => $ownerName ?: $name . ' Owner',
            'role_slug'       => 'restaurant_admin',
            'restaurant_id'   => $restaurantId,
            'restaurant_name' => $name,
            'branch_id'       => $db->table('branches')->where('restaurant_id', $restaurantId)->where('branch_type', 'main')->get()->getRowArray()['id'] ?? 1,
            'branch_name'     => 'Main Branch',
            'theme_color'     => '#FF6B35',
            'currency_symbol' => '₹',
        ]);
    }

    /** "My Restaurant & Bar!" → my-restaurant-bar */
    private function makeSlug(string $name): string
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($name)));
        return trim(preg_replace('/-+/', '-', $slug), '-') ?: 'restaurant';
    }
}