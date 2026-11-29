<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\PlanModel;
use App\Models\RestaurantModel;
use App\Models\PaymentRequestModel;
use App\Services\RazorpayService;
use App\Services\WhatsAppService;

class SubscriptionRenewalScheduler extends BaseCommand
{
    protected $group       = 'Payments';
    protected $name        = 'payments:renewals';
    protected $description = 'Process subscription renewals and send renewal payment requests';
    protected $usage       = 'payments:renewals [--dry-run] [--days-ahead=N] [--limit=N]';
    protected $arguments   = [];
    protected $options     = [
        'dry-run'     => 'Run without creating payment requests',
        'days-ahead'  => 'Process renewals due within N days (default: 7)',
        'limit'       => 'Maximum subscriptions to process (default: 100)',
    ];

    protected PlanModel $planModel;
    protected RestaurantModel $restaurantModel;
    protected PaymentRequestModel $paymentRequestModel;
    protected RazorpayService $razorpayService;
    protected WhatsAppService $whatsAppService;

    public function run(array $params)
    {
        // Initialize models lazily
        $this->planModel = new PlanModel();
        $this->restaurantModel = new RestaurantModel();
        $this->paymentRequestModel = new PaymentRequestModel();
        $this->razorpayService = new RazorpayService();
        $this->whatsAppService = new WhatsAppService();

        $dryRun = CLI::getOption('dry-run') !== null;
        $daysAheadRaw = CLI::getOption('days-ahead');
        $daysAhead = $daysAheadRaw !== null ? (int)$daysAheadRaw : 7;
        if ($daysAhead <= 0) {
            $daysAhead = 7;
        }
        $limitRaw = CLI::getOption('limit');
        $limit = $limitRaw !== null ? (int)$limitRaw : 100;

        CLI::write('Subscription Renewal Scheduler', 'green');
        CLI::write('=============================', 'green');
        CLI::newLine();

        if ($dryRun) {
            CLI::write('DRY RUN MODE - No payment requests will be created', 'yellow');
            CLI::newLine();
        }

        if (!$dryRun && !$this->razorpayService->isConfigured()) {
            CLI::error('Razorpay not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env');
            return;
        }

        $now = date('Y-m-d');
        $targetDate = date('Y-m-d', strtotime("+{$daysAhead} days"));

        CLI::write("Checking for subscriptions expiring between {$now} and {$targetDate}", 'cyan');
        CLI::newLine();

        // Get active restaurants with subscriptions due for renewal
        // Query restaurants table which has next_billing_date and subscription_status
        $restaurants = $this->restaurantModel
            ->where('subscription_status', 'active')
            ->where('next_billing_date >=', $now)
            ->where('next_billing_date <=', $targetDate)
            ->where('plan_id >', 0) // Must have a plan
            ->limit($limit)
            ->findAll();

        if (empty($restaurants)) {
            CLI::write('No subscriptions due for renewal in the specified window.', 'green');
            return;
        }

        CLI::write("Found " . count($restaurants) . " subscription(s) to process", 'cyan');
        CLI::newLine();

        $created = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($restaurants as $restaurant) {
            $result = $this->processRenewal($restaurant, $dryRun);

            if ($result === 'created') {
                $created++;
                CLI::write("  ✓ Created payment request for {$restaurant['name']}", 'green');
            } elseif ($result === 'skipped') {
                $skipped++;
                CLI::write("  ⊘ Skipped: {$restaurant['name']} - {$restaurant['skip_reason']}", 'yellow');
            } else {
                $failed++;
                CLI::error("  ✗ Failed: {$restaurant['name']} - {$restaurant['fail_reason']}");
            }
        }

        CLI::newLine();
        CLI::write("Summary: {$created} created, {$skipped} skipped, {$failed} failed", 'cyan');
    }

    /**
     * Process a single subscription renewal
     */
    protected function processRenewal(array $restaurant, bool $dryRun): string
    {
        $restaurantId = (int)$restaurant['id'];
        $planId = (int)$restaurant['plan_id'];
        $cycle = $restaurant['billing_cycle'] ?: 'monthly';

        // Get plan details
        $plan = $this->planModel->find($planId);
        if (!$plan) {
            $restaurant['fail_reason'] = 'Plan not found';
            return 'failed';
        }

        $amount = $cycle === 'yearly' ? (float)$plan['price_yearly'] : (float)$plan['price_monthly'];
        $dueDate = $restaurant['next_billing_date'];

        // Check if already has a pending payment request for this billing cycle
        // (payment_requests has no `type` column — identify renewals by the
        // description prefix + matching due date).
        $existing = \Config\Database::connect()->table('payment_requests')
            ->where('restaurant_id', $restaurantId)
            ->where('plan_id', $planId)
            ->where('status', 'pending')
            ->where('due_date', $dueDate)
            ->where('description LIKE', 'Subscription renewal%')
            ->countAllResults();

        if ($existing > 0) {
            $restaurant['skip_reason'] = 'Payment request already exists for this billing cycle';
            return 'skipped';
        }

        // Check if restaurant is active
        if ((int)$restaurant['is_active'] !== 1) {
            $restaurant['skip_reason'] = "Restaurant is not active (is_active={$restaurant['is_active']})";
            return 'skipped';
        }

        // Get WhatsApp number
        $whatsapp = $restaurant['whatsapp'] ?: ($restaurant['phone'] ?: null);
        if (!$whatsapp) {
            $restaurant['fail_reason'] = 'No WhatsApp/phone number configured';
            return 'failed';
        }

        if ($dryRun) {
            CLI::write("  [DRY RUN] Would create payment request for {$restaurant['name']} - ₹{$amount} due {$dueDate}", 'yellow');
            return 'created';
        }

        // Create payment request
        $token = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', strtotime($dueDate . ' +7 days'));
        $db = \Config\Database::connect();

        $paymentData = [
            'restaurant_id'      => $restaurantId,
            'plan_id'            => $planId,
            'billing_cycle'      => $cycle,
            'amount'             => $amount,
            'currency'           => 'INR',
            'customer_name'      => $restaurant['name'],
            'customer_email'     => $restaurant['email'],
            'customer_whatsapp'  => $whatsapp,
            'due_date'           => $dueDate,
            'secure_token_hash'  => $tokenHash,
            'expires_at'         => $expiresAt,
            'status'             => 'pending',
            'description'        => "Subscription renewal for {$plan['name']} plan",
            'created_at'         => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ];

        $db->table('payment_requests')->insert($paymentData);
        $paymentRequestId = (int)$db->insertID();

        if ($paymentRequestId <= 0) {
            $restaurant['fail_reason'] = 'Failed to create payment request';
            return 'failed';
        }

        // Generate Razorpay order (best-effort; public page retries if it fails)
        $order = $this->razorpayService->createOrder([
            'amount'   => $amount,
            'currency' => 'INR',
            'receipt'  => "renewal_{$paymentRequestId}",
            'notes'    => [
                'payment_request_id' => $paymentRequestId,
                'restaurant_id'      => $restaurantId,
            ],
        ]);

        if (!empty($order['success']) && !empty($order['order_id'])) {
            $db->table('payment_requests')
                ->where('id', $paymentRequestId)
                ->update(['razorpay_order_id' => $order['order_id']]);
        }

        // Send renewal reminder via WhatsApp (best-effort)
        $paymentLink = base_url('payment/' . $token);
        $variables = [
            $restaurant['name'],
            $restaurant['name'],
            $plan['name'],
            '₹' . number_format($amount, 2),
            date('d M Y', strtotime($dueDate)),
            $paymentLink,
        ];

        $template = env('whatsapp.template.payment_renewal', 'payment_renewal');
        $result = $this->whatsAppService->sendMessage($whatsapp, $template, $variables);

        if (!$result['success']) {
            log_message('warning', "Failed to send renewal WhatsApp to {$restaurant['name']}: {$result['error']}");
        }

        // NOTE: next_billing_date is intentionally NOT advanced here. It moves
        // only after the payment is verified (SubscriptionService), otherwise a
        // failed payment would silently skip a billing cycle.

        return 'created';
    }
}