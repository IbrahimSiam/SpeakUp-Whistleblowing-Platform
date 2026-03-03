<?php

namespace App\Controllers;

use App\Services\NotificationService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class NotificationController
{
    private NotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new NotificationService();
    }

    /**
     * Subscribe to email notifications
     * POST /api/notifications/subscribe
     */
    public function subscribe(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            // Validate input
            if (empty($data['email']) || empty($data['report_number'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Email and report number are required'
                    ]
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            // Validate email format
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Invalid email format'
                    ]
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $result = $this->notificationService->subscribe(
                $data['email'],
                $data['report_number'],
                $data['password'] ?? null
            );

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');

        } catch (\RuntimeException $e) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SUBSCRIPTION_ERROR',
                    'message' => $e->getMessage()
                ]
            ]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Subscribe error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Verify email
     * GET /api/notifications/verify/{token}
     */
    public function verify(Request $request, Response $response, array $args): Response
    {
        try {
            $token = $args['token'] ?? '';

            if (empty($token)) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Verification token is required'
                    ]
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $result = $this->notificationService->verifyEmail($token);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\RuntimeException $e) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VERIFICATION_ERROR',
                    'message' => $e->getMessage()
                ]
            ]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Verify error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Unsubscribe from notifications
     * GET /api/notifications/unsubscribe/{token}
     */
    public function unsubscribe(Request $request, Response $response, array $args): Response
    {
        try {
            $token = $args['token'] ?? '';

            if (empty($token)) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Unsubscribe token is required'
                    ]
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $result = $this->notificationService->unsubscribe($token);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\RuntimeException $e) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'UNSUBSCRIBE_ERROR',
                    'message' => $e->getMessage()
                ]
            ]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Unsubscribe error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Notify report subscribers
     * POST /api/notifications/notify
     */
    public function notifySubscribers(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            // Validate input
            if (empty($data['report_number']) || empty($data['type']) || empty($data['message'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Report number, type, and message are required'
                    ]
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $result = $this->notificationService->notifyReportSubscribers(
                $data['report_number'],
                $data['type'],
                $data['message']
            );

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Notify subscribers error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Process notification queue
     * POST /api/notifications/process-queue
     */
    public function processQueue(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $batchSize = (int) ($data['batch_size'] ?? 10);

            $result = $this->notificationService->processQueue($batchSize);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Process queue error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get queue statistics
     * GET /api/notifications/queue/stats
     */
    public function getQueueStats(Request $request, Response $response): Response
    {
        try {
            $stats = $this->notificationService->getQueueStats();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $stats,
                'meta' => [
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Get queue stats error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get notification logs
     * GET /api/notifications/logs
     */
    public function getLogs(Request $request, Response $response): Response
    {
        try {
            $params = $request->getQueryParams();
            $type = $params['type'] ?? null;
            $status = $params['status'] ?? null;
            $limit = (int) ($params['limit'] ?? 50);

            $logs = $this->notificationService->getLogs($type, $status, $limit);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $logs,
                'meta' => [
                    'count' => count($logs),
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Get logs error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Test email configuration
     * GET /api/notifications/test
     */
    public function testConfig(Request $request, Response $response): Response
    {
        try {
            $result = $this->notificationService->testEmailConfig();

            $response->getBody()->write(json_encode([
                'success' => $result['success'],
                'data' => $result,
                'meta' => [
                    'timestamp' => date('Y-m-d\TH:i:s\Z')
                ]
            ]));

            $statusCode = $result['success'] ? 200 : 500;
            return $response->withStatus($statusCode)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Test config error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Internal server error'
                ]
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Send verification code email
     * POST /api/notifications/send-verification-code
     */
    public function sendVerificationCode(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            if (empty($data['email']) || empty($data['code'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Email and code are required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Invalid email format']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $emailService = new \App\Services\EmailService();
            $sent = $emailService->sendVerificationCodeEmail($data['email'], $data['code']);

            if (!$sent) {
                throw new \RuntimeException('Failed to send verification code email');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => ['message' => 'Verification code sent successfully'],
                'meta' => ['timestamp' => date('Y-m-d\TH:i:s\Z')]
            ]));

            return $response->withStatus(200)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Send verification code error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['code' => 'SERVER_ERROR', 'message' => 'Failed to send verification code']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Send report details email (one-time, no storage)
     * POST /api/notifications/send-report-details
     */
    public function sendReportDetails(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            if (empty($data['email']) || empty($data['report_number'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Email and report number are required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Invalid email format']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $emailService = new \App\Services\EmailService();
            $sent = $emailService->sendReportSubmissionConfirmation(
                $data['email'],
                $data['report_number'],
                $data['password'] ?? null
            );

            if (!$sent) {
                throw new \RuntimeException('Failed to send report details email');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => ['message' => 'Report details sent successfully'],
                'meta' => ['timestamp' => date('Y-m-d\TH:i:s\Z')]
            ]));

            return $response->withStatus(200)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Send report details error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['code' => 'SERVER_ERROR', 'message' => 'Failed to send report details']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Send new report notification to compliance team
     * POST /api/notifications/new-report
     */
    public function sendNewReportNotification(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            if (empty($data['report_number'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Report number is required']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $emailService = new \App\Services\EmailService();
            $sent = $emailService->sendNewReportNotification($data['report_number']);

            if (!$sent) {
                throw new \RuntimeException('Failed to send new report notification');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => ['message' => 'New report notification sent successfully'],
                'meta' => ['timestamp' => date('Y-m-d\TH:i:s\Z')]
            ]));

            return $response->withStatus(200)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log("Send new report notification error: " . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['code' => 'SERVER_ERROR', 'message' => 'Failed to send new report notification']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Health check
     * GET /health
     */
    public function health(Request $request, Response $response): Response
    {
        $response->getBody()->write(json_encode([
            'success' => true,
            'service' => 'notification-service',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d\TH:i:s\Z')
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
