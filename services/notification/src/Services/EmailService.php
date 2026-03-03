<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService
{
    private PHPMailer $mailer;
    private string $fromEmail;
    private string $fromName;

    public function __construct()
    {
        $this->mailer = new PHPMailer(true);
        $this->configureSMTP();

        $this->fromEmail = getenv('SMTP_FROM_EMAIL') ?: 'noreply@example.com';
        $this->fromName = getenv('SMTP_FROM_NAME') ?: 'SpeakUp Platform';
    }

    /**
     * Configure SMTP settings
     */
    private function configureSMTP(): void
    {
        try {
            // Server settings
            $this->mailer->isSMTP();
            $this->mailer->Host = getenv('SMTP_HOST') ?: 'localhost';
            $smtpAuth = getenv('SMTP_AUTH');
            $this->mailer->SMTPAuth = ($smtpAuth === false || $smtpAuth === 'true' || $smtpAuth === '1');
            $this->mailer->Username = getenv('SMTP_USER') ?: getenv('SMTP_USERNAME') ?: '';
            $this->mailer->Password = getenv('SMTP_PASSWORD') ?: '';
            $this->mailer->SMTPSecure = getenv('SMTP_SECURE') ?: PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port = (int) (getenv('SMTP_PORT') ?: 587);

            // Content settings
            $this->mailer->isHTML(true);
            $this->mailer->CharSet = 'UTF-8';

        } catch (Exception $e) {
            error_log("Email configuration error: " . $e->getMessage());
            throw new \RuntimeException("Failed to configure email service");
        }
    }

    /**
     * Send an email
     */
    public function send(string $to, string $subject, string $body, ?string $toName = null): bool
    {
        try {
            // Reset mailer for new email
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            $this->mailer->clearCCs();
            $this->mailer->clearBCCs();

            // Set from
            $this->mailer->setFrom($this->fromEmail, $this->fromName);

            // Set to
            $this->mailer->addAddress($to, $toName ?? $to);

            // Set content
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $body;

            // Set plain text version
            $this->mailer->AltBody = strip_tags($body);

            // Send
            return $this->mailer->send();

        } catch (Exception $e) {
            error_log("Email send error: " . $e->getMessage());
            throw new \RuntimeException("Failed to send email: " . $e->getMessage());
        }
    }

    /**
     * Send verification email
     */
    public function sendVerificationEmail(string $email, string $verificationToken): bool
    {
        $verificationUrl = $this->getAppUrl() . "/verify-email?token=" . $verificationToken;

        $subject = "Verify Your Email - SpeakUp";

        $body = $this->getEmailTemplate('verification', [
            'verification_url' => $verificationUrl
        ]);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send report update notification
     */
    public function sendReportUpdateNotification(
        string $email,
        string $reportNumber,
        string $updateMessage
    ): bool {
        $reportUrl = $this->getAppUrl() . "/pages/login.php";

        $subject = "Update on Your Report #" . $reportNumber;

        $body = $this->getEmailTemplate('report-update', [
            'report_number' => $reportNumber,
            'update_message' => $updateMessage,
            'report_url' => $reportUrl
        ]);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send new message notification
     */
    public function sendNewMessageNotification(
        string $email,
        string $reportNumber
    ): bool {
        $reportUrl = $this->getAppUrl() . "/pages/login.php";

        $subject = "New Message on Your Report #" . $reportNumber;

        $body = $this->getEmailTemplate('new-message', [
            'report_number' => $reportNumber,
            'report_url' => $reportUrl
        ]);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send unsubscribe confirmation
     */
    public function sendUnsubscribeConfirmation(string $email, string $reportNumber): bool
    {
        $subject = "Unsubscribed from Notifications - Report #" . $reportNumber;

        $body = $this->getEmailTemplate('unsubscribe', [
            'report_number' => $reportNumber
        ]);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send verification code email
     */
    public function sendVerificationCodeEmail(string $email, string $code): bool
    {
        $subject = "Verification Code - SpeakUp";

        $body = $this->getEmailTemplate('verification-code', [
            'code' => $code
        ]);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send report submission confirmation with report number and password
     */
    public function sendReportSubmissionConfirmation(
        string $email,
        string $reportNumber,
        string $password = null
    ): bool {
        $reportUrl = $this->getAppUrl() . "/pages/login.php";

        $subject = "Report Submitted Successfully - Report #" . $reportNumber;

        $body = $this->getEmailTemplate('report-submitted', [
            'report_number' => $reportNumber,
            'password' => $password,
            'report_url' => $reportUrl
        ]);

        return $this->send($email, $subject, $body);
    }

    /**
     * Send new report notification to compliance team
     */
    public function sendNewReportNotification(string $reportNumber): bool
    {
        $complianceEmail = getenv('COMPLIANCE_TEAM_EMAIL') ?: 'compliance@example.com';

        $subject = "New Report Submitted - #" . $reportNumber;

        $body = $this->getEmailTemplate('new-report-notification', [
            'report_number' => $reportNumber
        ]);

        return $this->send($complianceEmail, $subject, $body, 'Compliance Team');
    }

    /**
     * Get email template
     */
    private function getEmailTemplate(string $templateName, array $variables = []): string
    {
        $templates = [
            'verification-code' => '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                </head>
                <body style="margin: 0; padding: 0; background-color: #f5f5f5; font-family: Arial, \"Helvetica Neue\", Helvetica, sans-serif;">
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f5f5f5; padding: 40px 0;">
                        <tr>
                            <td align="center">
                                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
                                    <!-- Header with Logo -->
                                    <tr>
                                        <td style="padding: 48px 48px 32px 48px; background: linear-gradient(135deg, #A12B2A 0%, #C93A39 100%); text-align: center;">
                                            <img src="/assets/images/logo.png" alt="SpeakUp" width="200" height="52" style="display: block; margin: 0 auto 20px auto; max-width: 100%; height: auto;" />
                                            <h3 style="color: #ffffff; font-size: 16px; font-weight: 500; margin: 0; opacity: 0.95; letter-spacing: 0.5px;">SPEAK UP PLATFORM</h3>
                                        </td>
                                    </tr>

                                    <!-- Main Content -->
                                    <tr>
                                        <td style="padding: 48px 48px 24px 48px;">
                                            <h1 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0 0 16px 0; text-align: center; letter-spacing: -0.5px;">Verification Code</h1>
                                            <p style="color: #666666; font-size: 17px; line-height: 1.6; margin: 0 0 40px 0; text-align: center;">Please use the code below to verify your email and receive your report details</p>

                                            <!-- Code Box -->
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                                <tr>
                                                    <td align="center" style="padding: 0 0 32px 0;">
                                                        <div style="background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); border: 3px solid #A12B2A; border-radius: 16px; padding: 40px; display: inline-block; box-shadow: 0 8px 24px rgba(161,43,42,0.12);">
                                                            <div style="font-family: \"SF Mono\", Monaco, \"Cascadia Code\", \"Roboto Mono\", Consolas, monospace; font-size: 56px; font-weight: 800; color: #A12B2A; letter-spacing: 16px; text-align: center;">{{code}}</div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>

                                            <p style="color: #999999; font-size: 15px; text-align: center; margin: 0 0 40px 0;">⏱ Code expires in 10 minutes</p>

                                            <!-- Security Notice -->
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 12px;">
                                                <tr>
                                                    <td style="padding: 20px 24px;">
                                                        <p style="color: #92400e; font-size: 15px; line-height: 1.6; margin: 0;">
                                                            <strong style="display: block; margin-bottom: 8px; font-size: 16px;">🔒 Security Notice</strong>
                                                            This code is confidential. Never share it with anyone, including platform staff. We will never ask for your verification code.
                                                        </p>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>

                                    <!-- Footer -->
                                    <tr>
                                        <td style="padding: 32px 48px; background-color: #fafafa; text-align: center; border-top: 1px solid #e5e5e5;">
                                            <p style="color: #999999; font-size: 13px; line-height: 1.6; margin: 0;">
                                                © 2025 SpeakUp Platform<br/>
                                                <span style="opacity: 0.7;">Confidential Reporting System</span>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </body>
                </html>
            ',
            'verification' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
                    <div style="background-color: #A12B2A; color: white; padding: 20px; text-align: center;">
                        <h1>SpeakUp</h1>
                        <p>Speak Up Platform</p>
                    </div>
                    <div style="padding: 30px; background-color: #f9f9f9;">
                        <h2 style="color: #A12B2A;">Verify Your Email</h2>
                        <p>Thank you for subscribing to notifications for your report.</p>
                        <p>Please verify your email address by clicking the button below:</p>
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{{verification_url}}" style="background-color: #A12B2A; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                                Verify Email
                            </a>
                        </div>
                        <p style="color: #666; font-size: 12px;">
                            If the button doesn\'t work, copy and paste this link into your browser:<br>
                            <a href="{{verification_url}}">{{verification_url}}</a>
                        </p>
                    </div>
                    <div style="padding: 20px; text-align: center; color: #999; font-size: 12px;">
                        <p>© 2025 SpeakUp Platform. All rights reserved.</p>
                    </div>
                </div>
            ',
            'report-update' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
                    <div style="background-color: #A12B2A; color: white; padding: 20px; text-align: center;">
                        <h1>SpeakUp</h1>
                        <p>Speak Up Platform</p>
                    </div>
                    <div style="padding: 30px; background-color: #f9f9f9;">
                        <h2 style="color: #A12B2A;">Update on Your Report</h2>
                        <p><strong>Report Number:</strong> {{report_number}}</p>
                        <div style="background-color: white; padding: 20px; border-left: 4px solid #A12B2A; margin: 20px 0;">
                            <p>{{update_message}}</p>
                        </div>
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{{report_url}}" style="background-color: #A12B2A; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                                View Report
                            </a>
                        </div>
                    </div>
                    <div style="padding: 20px; text-align: center; color: #999; font-size: 12px;">
                        <p>© 2025 SpeakUp Platform. All rights reserved.</p>
                    </div>
                </div>
            ',
            'new-message' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
                    <div style="background-color: #A12B2A; color: white; padding: 20px; text-align: center;">
                        <h1>SpeakUp</h1>
                        <p>Speak Up Platform</p>
                    </div>
                    <div style="padding: 30px; background-color: #f9f9f9;">
                        <h2 style="color: #A12B2A;">New Message on Your Report</h2>
                        <p><strong>Report Number:</strong> {{report_number}}</p>
                        <p>You have received a new message regarding your report.</p>
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{{report_url}}" style="background-color: #A12B2A; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                                View Message
                            </a>
                        </div>
                    </div>
                    <div style="padding: 20px; text-align: center; color: #999; font-size: 12px;">
                        <p>© 2025 SpeakUp Platform. All rights reserved.</p>
                    </div>
                </div>
            ',
            'unsubscribe' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
                    <div style="background-color: #A12B2A; color: white; padding: 20px; text-align: center;">
                        <h1>SpeakUp</h1>
                        <p>Speak Up Platform</p>
                    </div>
                    <div style="padding: 30px; background-color: #f9f9f9;">
                        <h2 style="color: #A12B2A;">Unsubscribed Successfully</h2>
                        <p>You have been unsubscribed from notifications for Report #{{report_number}}.</p>
                        <p>You will no longer receive email updates about this report.</p>
                    </div>
                    <div style="padding: 20px; text-align: center; color: #999; font-size: 12px;">
                        <p>© 2025 SpeakUp Platform. All rights reserved.</p>
                    </div>
                </div>
            ',
            'report-submitted' => '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                </head>
                <body style="margin: 0; padding: 0; background-color: #f5f5f5; font-family: Arial, \"Helvetica Neue\", Helvetica, sans-serif;">
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f5f5f5; padding: 40px 0;">
                        <tr>
                            <td align="center">
                                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
                                    <!-- Header -->
                                    <tr>
                                        <td style="padding: 48px 48px 32px 48px; background: linear-gradient(135deg, #A12B2A 0%, #C93A39 100%); text-align: center;">
                                            <img src="/assets/images/logo.png" alt="SpeakUp" width="200" height="52" style="display: block; margin: 0 auto 20px auto; max-width: 100%; height: auto;" />
                                            <h3 style="color: #ffffff; font-size: 16px; font-weight: 500; margin: 0; opacity: 0.95; letter-spacing: 0.5px;">SPEAK UP PLATFORM</h3>
                                        </td>
                                    </tr>

                                    <!-- Success Message -->
                                    <tr>
                                        <td style="padding: 48px 48px 24px 48px; text-align: center;">
                                            <div style="width: 64px; height: 64px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 50%; margin: 0 auto 24px auto; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 24px rgba(16,185,129,0.2);">
                                                <span style="color: white; font-size: 32px;">✓</span>
                                            </div>
                                            <h1 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0 0 16px 0; letter-spacing: -0.5px;">Report Submitted Successfully</h1>
                                            <p style="color: #666666; font-size: 17px; line-height: 1.6; margin: 0;">Thank you for speaking up. Your report has been securely received and will be reviewed by our compliance team.</p>
                                        </td>
                                    </tr>

                                    <!-- Credentials Box -->
                                    <tr>
                                        <td style="padding: 0 48px 48px 48px;">
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: linear-gradient(135deg, #fafafa 0%, #ffffff 100%); border-radius: 16px; border: 2px solid #e5e5e5; box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
                                                <!-- Report Number -->
                                                <tr>
                                                    <td style="padding: 32px 32px 24px 32px; text-align: center;">
                                                        <p style="color: #999999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 16px 0; font-weight: 600;">Report Number</p>
                                                        <div style="background: linear-gradient(135deg, #fff5f7 0%, #ffffff 100%); border: 3px solid #A12B2A; border-radius: 12px; padding: 20px; margin: 0 auto; display: inline-block;">
                                                            <div style="font-family: \"SF Mono\", Monaco, \"Cascadia Code\", \"Roboto Mono\", Consolas, monospace; font-size: 40px; font-weight: 800; color: #A12B2A; letter-spacing: 4px;">{{report_number}}</div>
                                                        </div>
                                                    </td>
                                                </tr>

                                                <!-- Divider -->
                                                <tr>
                                                    <td style="padding: 0 32px;">
                                                        <div style="height: 1px; background: linear-gradient(90deg, transparent 0%, #e5e5e5 50%, transparent 100%);"></div>
                                                    </td>
                                                </tr>

                                                <!-- Password -->
                                                <tr>
                                                    <td style="padding: 24px 32px 32px 32px; text-align: center;">
                                                        <p style="color: #999999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 16px 0; font-weight: 600;">Password</p>
                                                        <div style="background: #f8f9fa; border: 2px solid #e5e5e5; border-radius: 12px; padding: 16px 24px; margin: 0 auto; display: inline-block;">
                                                            <div style="font-family: \"SF Mono\", Monaco, \"Cascadia Code\", \"Roboto Mono\", Consolas, monospace; font-size: 24px; font-weight: 700; color: #1a1a1a;">{{password}}</div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>

                                            <!-- Important Notice -->
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top: 32px; background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 12px;">
                                                <tr>
                                                    <td style="padding: 20px 24px;">
                                                        <p style="color: #92400e; font-size: 15px; line-height: 1.6; margin: 0;">
                                                            <strong style="display: block; margin-bottom: 8px; font-size: 16px;">⚠️ Important - Please Save</strong>
                                                            Save your report number and password securely. You will need both to track your report status and communicate with the compliance team.
                                                        </p>
                                                    </td>
                                                </tr>
                                            </table>

                                            <!-- CTA Button -->
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top: 32px;">
                                                <tr>
                                                    <td align="center" style="background: linear-gradient(135deg, #15B67F 0%, #10916A 100%); border-radius: 12px; box-shadow: 0 8px 24px rgba(21,182,127,0.3);">
                                                        <a href="{{report_url}}" style="display: block; padding: 20px 48px; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 18px; letter-spacing: 0.3px;">
                                                            Track Your Report
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>

                                            <!-- Confidentiality Notice -->
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top: 32px; background: #f9fafb; border-radius: 12px;">
                                                <tr>
                                                    <td style="padding: 20px 24px; text-align: center;">
                                                        <p style="color: #666666; font-size: 14px; line-height: 1.6; margin: 0;">
                                                            🔒 <strong>Your identity is protected.</strong><br/>
                                                            <span style="opacity: 0.8;">This email was sent because you requested to receive your report credentials. Your information remains confidential.</span>
                                                        </p>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>

                                    <!-- Footer -->
                                    <tr>
                                        <td style="padding: 32px 48px; background-color: #fafafa; text-align: center; border-top: 1px solid #e5e5e5;">
                                            <p style="color: #999999; font-size: 13px; line-height: 1.6; margin: 0;">
                                                © 2025 SpeakUp Platform<br/>
                                                <span style="opacity: 0.7;">Confidential Reporting System</span>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </body>
                </html>
            ',
            'new-report-notification' => '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                </head>
                <body style="margin: 0; padding: 0; background-color: #f5f5f5; font-family: Arial, \"Helvetica Neue\", Helvetica, sans-serif;">
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f5f5f5; padding: 40px 0;">
                        <tr>
                            <td align="center">
                                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
                                    <!-- Header with Logo -->
                                    <tr>
                                        <td style="padding: 48px 48px 32px 48px; background: linear-gradient(135deg, #A12B2A 0%, #C93A39 100%); text-align: center;">
                                            <img src="/assets/images/logo.png" alt="SpeakUp" width="200" height="52" style="display: block; margin: 0 auto 20px auto; max-width: 100%; height: auto;" />
                                            <h3 style="color: #ffffff; font-size: 16px; font-weight: 500; margin: 0; opacity: 0.95; letter-spacing: 0.5px;">SPEAK UP PLATFORM</h3>
                                        </td>
                                    </tr>

                                    <!-- Main Content -->
                                    <tr>
                                        <td style="padding: 48px 48px 24px 48px;">
                                            <h1 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0 0 16px 0; text-align: center; letter-spacing: -0.5px;">New Report Submitted</h1>
                                            <p style="color: #666666; font-size: 17px; line-height: 1.6; margin: 0 0 40px 0; text-align: center;">A new report has been submitted through the SpeakUp platform and requires your attention.</p>

                                            <!-- Report Number Box -->
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                                <tr>
                                                    <td align="center" style="padding: 0 0 32px 0;">
                                                        <p style="color: #999999; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 16px 0; font-weight: 600;">Report Number</p>
                                                        <div style="background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); border: 3px solid #A12B2A; border-radius: 16px; padding: 40px; display: inline-block; box-shadow: 0 8px 24px rgba(161,43,42,0.12);">
                                                            <div style="font-family: \"SF Mono\", Monaco, \"Cascadia Code\", \"Roboto Mono\", Consolas, monospace; font-size: 56px; font-weight: 800; color: #A12B2A; letter-spacing: 8px; text-align: center;">{{report_number}}</div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </table>

                                            <!-- Action Notice -->
                                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #f0fdf4; border-left: 4px solid #22c55e; border-radius: 12px;">
                                                <tr>
                                                    <td style="padding: 20px 24px;">
                                                        <p style="color: #166534; font-size: 15px; line-height: 1.6; margin: 0;">
                                                            <strong style="display: block; margin-bottom: 8px; font-size: 16px;">Action Required</strong>
                                                            Please log in to the Compliance Portal to review this report and take appropriate action.
                                                        </p>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>

                                    <!-- Footer -->
                                    <tr>
                                        <td style="padding: 32px 48px; background-color: #fafafa; text-align: center; border-top: 1px solid #e5e5e5;">
                                            <p style="color: #999999; font-size: 13px; line-height: 1.6; margin: 0;">
                                                © 2025 SpeakUp Platform<br/>
                                                <span style="opacity: 0.7;">Confidential Reporting System</span>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </body>
                </html>
            '
        ];

        $template = $templates[$templateName] ?? '<p>{{content}}</p>';

        // Replace variables in template
        foreach ($variables as $key => $value) {
            $template = str_replace('{{' . $key . '}}', $value, $template);
        }

        return $template;
    }

    /**
     * Get application URL
     */
    private function getAppUrl(): string
    {
        return getenv('APP_URL') ?: 'http://localhost:8080';
    }

    /**
     * Test SMTP connection
     */
    public function testConnection(): bool
    {
        try {
            return $this->mailer->smtpConnect();
        } catch (Exception $e) {
            error_log("SMTP connection test failed: " . $e->getMessage());
            return false;
        }
    }
}
