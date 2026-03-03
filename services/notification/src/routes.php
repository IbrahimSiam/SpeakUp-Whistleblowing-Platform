<?php

use App\Controllers\NotificationController;
use Slim\Routing\RouteCollectorProxy;

return function ($app) {
    $app->group('/api/notifications', function (RouteCollectorProxy $group) {
        $controller = new NotificationController();

        // Send verification code (no storage)
        $group->post('/send-verification-code', [$controller, 'sendVerificationCode']);

        // Send report details (one-time, no storage)
        $group->post('/send-report-details', [$controller, 'sendReportDetails']);

        // Send new report notification to compliance team
        $group->post('/new-report', [$controller, 'sendNewReportNotification']);

        // Subscribe to email notifications
        $group->post('/subscribe', [$controller, 'subscribe']);

        // Verify email
        $group->get('/verify/{token}', [$controller, 'verify']);

        // Unsubscribe from notifications
        $group->get('/unsubscribe/{token}', [$controller, 'unsubscribe']);

        // Notify report subscribers (internal use)
        $group->post('/notify', [$controller, 'notifySubscribers']);

        // Process notification queue (internal use)
        $group->post('/process-queue', [$controller, 'processQueue']);

        // Get queue statistics
        $group->get('/queue/stats', [$controller, 'getQueueStats']);

        // Get notification logs
        $group->get('/logs', [$controller, 'getLogs']);

        // Test email configuration
        $group->get('/test', [$controller, 'testConfig']);
    });

    // Health check endpoint
    $app->get('/health', [new NotificationController(), 'health']);

    // Options for CORS preflight
    $app->options('/{routes:.+}', function ($request, $response) {
        return $response;
    });
};
