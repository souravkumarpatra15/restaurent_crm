<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\PaymentRequestModel;
use App\Models\PaymentReminderLogModel;
use App\Models\RestaurantModel;
use App\Services\WhatsAppService;

class PaymentReminderScheduler extends BaseCommand
{
    protected $group       = 'Payments';
    protected $name        = 'payments:reminders';
    protected $description = 'Send automated payment reminders via WhatsApp';
    protected $usage       = 'payments:reminders [--dry-run] [--limit=N]';
    protected $arguments   = [];
    protected $options     = [
        'dry-run' => 'Run without sending actual messages',
        'limit'   => 'Maximum reminders to process (default: 100)',
    ];

    protected PaymentRequestModel $paymentRequestModel;
    protected PaymentReminderLogModel $reminderLogModel;
    protected RestaurantModel $restaurantModel;
    protected WhatsAppService $whatsAppService;

    public function run(array $params)
    {
        // Initialize models lazily
        $this->paymentRequestModel = new PaymentRequestModel();
        $this->reminderLogModel = new PaymentReminderLogModel();
        $this->restaurantModel = new RestaurantModel();
        $this->whatsAppService = new WhatsAppService();
        $dryRun = CLI::getOption('dry-run') !== null;
        $limitRaw = CLI::getOption('limit');
        $limit = $limitRaw !== null ? (int)$limitRaw : 100;

        CLI::write('Payment Reminder Scheduler', 'green');
        CLI::write('==========================', 'green');
        CLI::newLine();

        if ($dryRun) {
            CLI::write('DRY RUN MODE - No messages will be sent', 'yellow');
            CLI::newLine();
        }

        // Check if reminders are enabled
        $enabled = env('payment.reminder.enabled', true);
        if (!$enabled) {
            CLI::error('Automatic reminders are disabled. Enable via payment.reminder.enabled in .env or admin settings.');
            return;
        }

        if (!$dryRun && !$this->whatsAppService->isConfigured()) {
            CLI::error('WhatsApp not configured. Set msg91.auth_key in .env');
            return;
        }

        // Check quiet hours
        if ($this->isQuietHours()) {
            CLI::write('Currently in quiet hours. Skipping reminder run.', 'yellow');
            return;
        }

        // Get pending reminders
        $reminders = $this->reminderLogModel->getPendingReminders($limit);

        if (empty($reminders)) {
            CLI::write('No pending reminders to send.', 'green');
            return;
        }

        CLI::write("Found {$reminders} pending reminder(s) to process", 'cyan');
        CLI::newLine();

        $sent = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($reminders as $reminder) {
            $result = $this->processReminder($reminder, $dryRun);

            if ($result === 'sent') {
                $sent++;
                CLI::write("  ✓ Sent to {$reminder['recipient']} ({$reminder['template_name']})", 'green');
            } elseif ($result === 'skipped') {
                $skipped++;
                CLI::write("  ⊘ Skipped: {$reminder['failure_reason']}", 'yellow');
            } else {
                $failed++;
                CLI::error("  ✗ Failed: {$reminder['failure_reason']}");
            }

            // Small delay to avoid rate limits
            if (!$dryRun) {
                usleep(200000); // 200ms
            }
        }

        CLI::newLine();
        CLI::write("Summary: {$sent} sent, {$skipped} skipped, {$failed} failed", 'cyan');

        // Also check for new payment requests that need immediate reminders
        $this->scheduleNewReminders($dryRun);
    }

    /**
     * Process a single reminder
     */
    protected function processReminder(array $reminder, bool $dryRun): string
    {
        $paymentRequestId = $reminder['payment_request_id'];
        $payment = $this->paymentRequestModel->find($paymentRequestId);

        if (!$payment) {
            $this->reminderLogModel->updateStatus($reminder['id'], 'failed', null, 'Payment request not found');
            return 'failed';
        }

        // Check if payment is still pending
        if (!in_array($payment['status'], ['pending', 'draft'])) {
            $this->reminderLogModel->updateStatus($reminder['id'], 'failed', null, "Payment status is {$payment['status']}, not pending");
            return 'skipped';
        }

        // Check if reminder already sent for this template
        if ($this->reminderLogModel->hasReminderBeenSent($paymentRequestId, $reminder['template_name'])) {
            $this->reminderLogModel->updateStatus($reminder['id'], 'failed', null, 'Reminder already sent for this template');
            return 'skipped';
        }

        // Get restaurant info
        $restaurant = $this->restaurantModel->find($payment['restaurant_id']);
        if (!$restaurant) {
            $this->reminderLogModel->updateStatus($reminder['id'], 'failed', null, 'Restaurant not found');
            return 'failed';
        }

        $to = $payment['customer_whatsapp'] ?? $restaurant['whatsapp'] ?? $restaurant['phone'] ?? null;
        if (!$to) {
            $this->reminderLogModel->updateStatus($reminder['id'], 'failed', null, 'No WhatsApp number available');
            return 'failed';
        }

        // Determine template based on due date
        $daysUntilDue = ceil((strtotime($payment['due_date']) - time()) / 86400);
        $template = $reminder['template_name'];

        if ($daysUntilDue < 0) {
            $template = env('whatsapp.template.payment_overdue', 'payment_overdue');
        } elseif ($daysUntilDue === 0) {
            $template = env('whatsapp.template.payment_due_today', 'payment_due_today');
        } elseif ($daysUntilDue > 0 && $daysUntilDue <= 3) {
            $template = env('whatsapp.template.payment_reminder', 'payment_reminder');
        }

        // Regenerate payment link token for fresh link
        $token = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));

        $this->paymentRequestModel->update($paymentRequestId, [
            'secure_token_hash' => $tokenHash,
            'expires_at'        => $expiresAt,
        ]);

        $paymentLink = base_url('payment/' . $token);

        // Prepare variables
        $plan = \Config\Database::connect()->table('saas_plans')->where('id', $payment['plan_id'])->get()->getRowArray();
        $variables = [
            $payment['customer_name'] ?? $restaurant['name'],
            $restaurant['name'],
            '₹' . number_format($payment['amount'], 2),
            date('d M Y', strtotime($payment['due_date'])),
            $paymentLink,
        ];

        if ($dryRun) {
            CLI::write("  [DRY RUN] Would send {$template} to {$to}", 'yellow');
            CLI::write("    Variables: " . json_encode($variables), 'gray');
            $this->reminderLogModel->updateStatus($reminder['id'], 'sent', 'dry_run_' . time());
            return 'sent';
        }

        // Send message
        $result = $this->whatsAppService->sendMessage($to, $template, $variables);

        if ($result['success']) {
            $this->reminderLogModel->updateStatus($reminder['id'], 'sent', $result['message_id']);
            return 'sent';
        } else {
            $this->reminderLogModel->updateStatus($reminder['id'], 'failed', null, $result['error']);
            return 'failed';
        }
    }

    /**
     * Schedule reminders for new payment requests
     */
    protected function scheduleNewReminders(bool $dryRun): void
    {
        CLI::newLine();
        CLI::write('Checking for new payment requests needing reminders...', 'cyan');

        $db = \Config\Database::connect();
        $intervals = array_map('intval', explode(',', env('payment.reminder.intervals', '0,3,1,0,1,3,7')));

        // Get pending payment requests that don't have any reminders scheduled yet
        $newRequests = $db->table('payment_requests pr')
            ->where('pr.status', 'pending')
            ->where('pr.due_date >=', date('Y-m-d'))
            ->whereNotExists(
                $db->table('payment_reminder_logs prl')
                    ->where('prl.payment_request_id = pr.id')
            )
            ->limit(50)
            ->get()->getResultArray();

        if (empty($newRequests)) {
            CLI::write('No new payment requests found.', 'green');
            return;
        }

        CLI::write("Found " . count($newRequests) . " new payment request(s)", 'cyan');

        foreach ($newRequests as $request) {
            $this->scheduleRemindersForRequest($request, $intervals, $dryRun);
        }
    }

    /**
     * Schedule all reminders for a payment request
     */
    protected function scheduleRemindersForRequest(array $request, array $intervals, bool $dryRun): void
    {
        $now = new \DateTime();
        $dueDate = new \DateTime($request['due_date']);
        $baseDate = new \DateTime($request['created_at']);

        foreach ($intervals as $interval) {
            $scheduledDate = clone $dueDate;
            $scheduledDate->modify("{$interval} days");

            // If interval is 0 and it's for immediate, use created_at
            if ($interval === 0 && $scheduledDate <= $now) {
                $scheduledDate = clone $baseDate;
            }

            // Skip if in the past
            if ($scheduledDate < $now) {
                continue;
            }

            // Determine template
            $template = env('whatsapp.template.payment_reminder', 'payment_reminder');
            if ($interval === 0 && $scheduledDate == $baseDate) {
                $template = env('whatsapp.template.payment_link_generated', 'payment_link_generated');
            } elseif ($interval < 0) {
                $template = env('whatsapp.template.payment_reminder', 'payment_reminder');
            } elseif ($interval === 0) {
                $template = env('whatsapp.template.payment_due_today', 'payment_due_today');
            } elseif ($interval > 0) {
                $template = ($interval <= 3)
                    ? env('whatsapp.template.payment_reminder', 'payment_reminder')
                    : env('whatsapp.template.payment_overdue', 'payment_overdue');
            }

            // Check if already scheduled
            $exists = $this->reminderLogModel
                ->where('payment_request_id', $request['id'])
                ->where('template_name', $template)
                ->where('scheduled_at', $scheduledDate->format('Y-m-d H:i:s'))
                ->countAllResults();

            if ($exists) {
                continue;
            }

            $this->reminderLogModel->logAttempt([
                'payment_request_id' => $request['id'],
                'restaurant_id'      => $request['restaurant_id'],
                'channel'            => 'whatsapp',
                'template_name'      => $template,
                'recipient'          => $request['customer_whatsapp'] ?? '',
                'scheduled_at'       => $scheduledDate->format('Y-m-d H:i:s'),
                'delivery_status'    => 'pending',
                'attempt_number'     => 1,
                'metadata'           => json_encode(['interval' => $interval, 'auto_scheduled' => true]),
            ]);

            if (!$dryRun) {
                CLI::write("  ✓ Scheduled {$template} for " . $scheduledDate->format('d M Y H:i'), 'green');
            }
        }
    }

    /**
     * Check if current time is within quiet hours
     */
    protected function isQuietHours(): bool
    {
        $quietStart = env('payment.reminder.quiet_hours_start', '22:00');
        $quietEnd = env('payment.reminder.quiet_hours_end', '08:00');
        $timezone = env('payment.reminder.timezone', 'Asia/Kolkata');

        $now = new \DateTime('now', new \DateTimeZone($timezone));
        $currentTime = (int)$now->format('Hi'); // HHMM format

        $startTime = (int)str_replace(':', '', $quietStart);
        $endTime = (int)str_replace(':', '', $quietEnd);

        if ($startTime > $endTime) {
            // Quiet hours span midnight (e.g., 22:00 to 08:00)
            return $currentTime >= $startTime || $currentTime < $endTime;
        } else {
            // Quiet hours within same day
            return $currentTime >= $startTime && $currentTime < $endTime;
        }
    }
}