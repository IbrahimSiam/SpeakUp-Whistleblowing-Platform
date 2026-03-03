<?php

namespace App\Services;

use App\Models\EmailSubscription;
use App\Models\NotificationQueue;
use App\Models\NotificationLog;

class NotificationService
{
    private EmailService $emailService;

    public function __construct()
    {
        $this->emailService = new EmailService();
    }

    /**
     * Subscribe to email notifications
     */
    public function subscribe(string $email, string $reportNumber, ?string $password = null): array
    {
        // Check if already subscribed
        $existing = EmailSubscription::findByEmailAndReport($email, $reportNumber);

        if ($existing) {
            if ($existing['is_active']) {
                throw new \RuntimeException("Email already subscribed to this report");
            }

            // Reactivate subscription
            $token = $existing['verification_token'];
        } else {
            // Create new subscription
            $subscription = EmailSubscription::create($email, $reportNumber);
            $token = $subscription['verification_token'];
        }

        // Send verification email
        $verificationSent = false;
        $reportDetailsSent = false;
        $errors = [];

        try {
            $verificationSent = $this->emailService->sendVerificationEmail($email, $token);
        } catch (\Exception $e) {
            error_log("Failed to send verification email: " . $e->getMessage());
            $errors[] = "Failed to send verification email";
        }

        // Send report details email if password is provided
        if ($password) {
            try {
                $reportDetailsSent = $this->emailService->sendReportSubmissionConfirmation($email, $reportNumber, $password);
            } catch (\Exception $e) {
                error_log("Failed to send report details email: " . $e->getMessage());
                $errors[] = "Failed to send report details email";
            }
        }

        // Check if at least one email was sent
        if (!$verificationSent && !$reportDetailsSent) {
            throw new \RuntimeException("Failed to send notification emails. Please check your email address and try again.");
        }

        $message = 'Verification email sent. Please check your inbox.';
        if ($reportDetailsSent) {
            $message = 'Verification and report details emails sent. Please check your inbox.';
        }

        return [
            'success' => true,
            'message' => $message,
            'email' => $email,
            'verification_sent' => $verificationSent,
            'report_details_sent' => $reportDetailsSent
        ];
    }

    /**
     * Verify email subscription
     */
    public function verifyEmail(string $token): array
    {
        $subscription = EmailSubscription::findByToken($token);

        if (!$subscription) {
            throw new \RuntimeException("Invalid verification token");
        }

        if ($subscription['is_verified']) {
            return [
                'success' => true,
                'message' => 'Email already verified',
                'already_verified' => true
            ];
        }

        EmailSubscription::verify($token);

        return [
            'success' => true,
            'message' => 'Email verified successfully'
        ];
    }

    /**
     * Unsubscribe from notifications
     */
    public function unsubscribe(string $token): array
    {
        $subscription = EmailSubscription::findByToken($token);

        if (!$subscription) {
            throw new \RuntimeException("Invalid unsubscribe token");
        }

        EmailSubscription::unsubscribe($token);

        // Send confirmation email
        try {
            $this->emailService->sendUnsubscribeConfirmation(
                $subscription['email'],
                $subscription['report_number']
            );
        } catch (\Exception $e) {
            error_log("Failed to send unsubscribe confirmation: " . $e->getMessage());
        }

        return [
            'success' => true,
            'message' => 'Successfully unsubscribed from notifications'
        ];
    }

    /**
     * Send notification to report subscribers
     */
    public function notifyReportSubscribers(
        string $reportNumber,
        string $type,
        string $message
    ): array {
        $subscribers = EmailSubscription::getActiveByReport($reportNumber);

        if (empty($subscribers)) {
            return [
                'success' => true,
                'message' => 'No active subscribers for this report',
                'notified_count' => 0
            ];
        }

        $notifiedCount = 0;

        foreach ($subscribers as $subscriber) {
            try {
                // Add to queue
                NotificationQueue::enqueue(
                    $type,
                    $subscriber['email'],
                    "Update on Report #" . $reportNumber,
                    $message,
                    ['report_number' => $reportNumber],
                    5 // priority
                );

                // Update last notified timestamp
                EmailSubscription::updateLastNotified($subscriber['id']);

                $notifiedCount++;
            } catch (\Exception $e) {
                error_log("Failed to queue notification for {$subscriber['email']}: " . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'message' => "Notifications queued for {$notifiedCount} subscribers",
            'notified_count' => $notifiedCount
        ];
    }

    /**
     * Process notification queue
     */
    public function processQueue(int $batchSize = 10): array
    {
        $pending = NotificationQueue::getPending($batchSize);

        if (empty($pending)) {
            return [
                'success' => true,
                'message' => 'No pending notifications',
                'processed' => 0
            ];
        }

        $processed = 0;
        $failed = 0;

        foreach ($pending as $notification) {
            try {
                // Mark as processing
                NotificationQueue::markAsProcessing($notification['id']);

                // Send email based on type
                $sent = false;
                if ($notification['type'] === 'report_update') {
                    $metadata = json_decode($notification['metadata'], true);
                    $sent = $this->emailService->sendReportUpdateNotification(
                        $notification['recipient'],
                        $metadata['report_number'] ?? 'N/A',
                        $notification['body']
                    );
                } elseif ($notification['type'] === 'new_message') {
                    $metadata = json_decode($notification['metadata'], true);
                    $sent = $this->emailService->sendNewMessageNotification(
                        $notification['recipient'],
                        $metadata['report_number'] ?? 'N/A'
                    );
                } else {
                    // Generic email
                    $sent = $this->emailService->send(
                        $notification['recipient'],
                        $notification['subject'],
                        $notification['body']
                    );
                }

                if ($sent) {
                    // Mark as sent
                    NotificationQueue::markAsSent($notification['id']);

                    // Log success
                    NotificationLog::create(
                        $notification['type'],
                        $notification['recipient'],
                        $notification['subject'],
                        'sent',
                        null,
                        json_decode($notification['metadata'], true)
                    );

                    $processed++;
                } else {
                    throw new \RuntimeException("Failed to send email");
                }
            } catch (\Exception $e) {
                // Mark as failed
                NotificationQueue::markAsFailed(
                    $notification['id'],
                    $e->getMessage(),
                    ($notification['attempts'] ?? 0) + 1
                );

                // Log failure
                NotificationLog::create(
                    $notification['type'],
                    $notification['recipient'],
                    $notification['subject'],
                    'failed',
                    $e->getMessage(),
                    json_decode($notification['metadata'], true)
                );

                $failed++;

                error_log("Failed to process notification {$notification['id']}: " . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'message' => "Processed {$processed} notifications, {$failed} failed",
            'processed' => $processed,
            'failed' => $failed
        ];
    }

    /**
     * Get queue statistics
     */
    public function getQueueStats(): array
    {
        return NotificationQueue::getStatistics();
    }

    /**
     * Get notification logs
     */
    public function getLogs(
        ?string $type = null,
        ?string $status = null,
        int $limit = 50
    ): array {
        if ($type !== null) {
            return NotificationLog::getByType($type, $limit);
        }

        if ($status !== null) {
            return NotificationLog::getByStatus($status, $limit);
        }

        return NotificationLog::getRecent($limit);
    }

    /**
     * Test email configuration
     */
    public function testEmailConfig(): array
    {
        try {
            $connected = $this->emailService->testConnection();

            return [
                'success' => $connected,
                'message' => $connected ? 'SMTP connection successful' : 'SMTP connection failed'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'SMTP connection error: ' . $e->getMessage()
            ];
        }
    }
}
