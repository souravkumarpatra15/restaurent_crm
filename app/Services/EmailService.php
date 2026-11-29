<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Thin PHPMailer wrapper driven by the existing app/Config/Email.php values
 * (overridable via .env: email.fromEmail, email.fromName, email.SMTPHost…).
 *
 * Every method returns ['success'=>bool,'error'=>?string] and never throws,
 * so a failed notification can never break a payment flow.
 */
class EmailService
{
    private string $fromEmail;
    private string $fromName;
    private bool $configured;

    public function __construct()
    {
        $config = config('Email');
        $this->fromEmail = env('email.fromEmail', $config->fromEmail ?? '');
        $this->fromName  = env('email.fromName', $config->fromName ?? 'DinoviX');
        $this->configured = !empty($this->fromEmail)
            && (bool) env('email.enabled', false);
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    /**
     * Send a raw HTML email.
     */
    public function send(string $to, string $subject, string $htmlBody, array $altText = []): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'Email not configured. Set email.enabled=true and email.fromEmail in .env'];
        }

        $mail = new PHPMailer(true);

        try {
            $config = config('Email');
            $mail->isSMTP();
            $mail->Host       = env('email.SMTPHost', $config->SMTPHost ?? '');
            $mail->SMTPAuth   = (bool) env('email.SMTPAuth', true);
            $mail->Username   = env('email.SMTPUser', $config->SMTPUser ?? '');
            $mail->Password   = env('email.SMTPPass', $config->SMTPPass ?? '');
            $mail->SMTPSecure = env('email.SMTPCrypto', $config->SMTPCrypto ?? 'tls');
            $mail->Port       = (int) env('email.SMTPPort', $config->SMTPPort ?? 587);
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags(implode("\n", $altText) ?: $htmlBody);

            $mail->send();

            return ['success' => true, 'error' => null];
        } catch (PHPMailerException $e) {
            log_message('error', 'Email send failed to ' . $to . ': ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Payment link generated / manually shared.
     */
    public function sendPaymentLink(string $to, array $data): array
    {
        $subject = "DinoviX subscription payment link — {$data['restaurant_name']}";
        $body = $this->wrap(
            heading('Your DinoviX payment link is ready'),
            '<p>Hello ' . htmlspecialchars($data['customer_name'] ?? 'there') . ',</p>'
            . '<p>Here is the secure payment link for <strong>' . htmlspecialchars($data['restaurant_name'])
            . '</strong> — ' . htmlspecialchars($data['plan_name'] ?? 'subscription')
            . ' (' . htmlspecialchars($data['billing_cycle'] ?? 'monthly') . ').</p>'
            . $this->rows([
                'Amount'    => $data['amount'] ?? '',
                'Due date'  => $data['due_date'] ?? '',
            ])
            . $this->button($data['payment_link'] ?? '', 'Pay now securely')
            . '<p style="font-size:12px;color:#64748b">This link is unique to your restaurant. Do not share it publicly.</p>'
        );
        return $this->send($to, $subject, $body);
    }

    /**
     * Payment successful + subscription activated.
     */
    public function sendPaymentSuccess(string $to, array $data): array
    {
        $subject = "DinoviX payment received — {$data['restaurant_name']}";
        $body = $this->wrap(
            heading('Payment successful'),
            '<p>Hello ' . htmlspecialchars($data['customer_name'] ?? 'there') . ',</p>'
            . '<p>We received your payment of <strong>' . htmlspecialchars($data['amount'] ?? '')
            . '</strong> for ' . htmlspecialchars($data['restaurant_name'] ?? '') . '.</p>'
            . $this->rows([
                'Plan'            => $data['plan_name'] ?? '',
                'Transaction ID'  => $data['transaction_id'] ?? '',
                'Status'          => 'Active',
            ])
            . '<p>Your subscription is now active. Thank you for choosing DinoviX.</p>'
        );
        return $this->send($to, $subject, $body);
    }

    private function wrap(string $heading, string $inner): string
    {
        return '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto">'
            . '<div style="background:#FD5A01;color:#fff;padding:18px 24px;border-radius:12px 12px 0 0">'
            . '<strong style="font-size:20px">DinoviX</strong></div>'
            . '<div style="border:1px solid #e2e8f0;border-top:none;padding:24px;border-radius:0 0 12px 12px">'
            . '<h2 style="color:#0B1E3D;margin-top:0">' . $heading . '</h2>' . $inner
            . '</div></div>';
    }

    private function rows(array $rows): string
    {
        $html = '<table style="width:100%;border-collapse:collapse;margin:16px 0">';
        foreach ($rows as $label => $value) {
            if ($value === null || $value === '') continue;
            $html .= '<tr><td style="padding:6px 0;color:#64748b;font-size:14px">' . htmlspecialchars($label)
                . '</td><td style="padding:6px 0;text-align:right;font-weight:bold;color:#0B1E3D">'
                . htmlspecialchars($value) . '</td></tr>';
        }
        return $html . '</table>';
    }

    private function button(string $url, string $label): string
    {
        if (!$url) return '';
        return '<p style="text-align:center;margin:22px 0">'
            . '<a href="' . htmlspecialchars($url) . '" style="background:#FD5A01;color:#fff;'
            . 'padding:12px 26px;border-radius:10px;text-decoration:none;font-weight:bold">'
            . htmlspecialchars($label) . '</a></p>';
    }
}