<?php
/**
 * Optional External Email Notification Helper (API-Based, Non-Blocking)
 *
 * InfinityFree free hosting disables PHP mail() and outbound SMTP ports.
 * All customer inquiries ALWAYS persist to MySQL (`inquiries` table) and are managed
 * inside the Admin Panel (`admin/inquiries.php`).
 *
 * Optionally, configure RESEND_API_KEY, NOTIFY_EMAIL, and MAIL_FROM inside
 * `backend/config/env.php` to trigger non-blocking HTTPS email alerts.
 */

function notifyStudioOfInquiry(array $inquiry): bool {
    if (!defined('RESEND_API_KEY') || RESEND_API_KEY === '' || !defined('NOTIFY_EMAIL') || NOTIFY_EMAIL === '') {
        return false;
    }

    if (!function_exists('curl_init')) {
        error_log('Optional inquiry email skipped: PHP cURL extension unavailable.');
        return false;
    }

    $fromAddress = (defined('MAIL_FROM') && MAIL_FROM !== '') ? MAIL_FROM : 'Ruu Arts Studio <onboarding@resend.dev>';
    $subject = sprintf('[Ruu Arts Inquiry] %s — %s', $inquiry['category'] ?? 'General', $inquiry['full_name'] ?? 'Visitor');
    $textBody = sprintf(
        "New inquiry received via Ruu Arts website:\n\nName: %s\nEmail: %s\nPhone: %s\nCategory: %s\n\nMessage:\n%s\n",
        $inquiry['full_name'] ?? '',
        $inquiry['email'] ?? '',
        $inquiry['phone'] ?: 'N/A',
        $inquiry['category'] ?? 'General Inquiry',
        $inquiry['message'] ?? ''
    );

    $payload = json_encode([
        'from'     => $fromAddress,
        'to'       => [NOTIFY_EMAIL],
        'reply_to' => $inquiry['email'] ?? null,
        'subject'  => $subject,
        'text'     => $textBody
    ]);

    try {
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . RESEND_API_KEY,
            'Content-Type: application/json'
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($code < 200 || $code >= 300) {
            error_log("Optional inquiry email notification returned HTTP $code ($err): $resp");
            return false;
        }
        return true;
    } catch (Throwable $e) {
        error_log('Optional inquiry email exception: ' . $e->getMessage());
        return false;
    }
}
