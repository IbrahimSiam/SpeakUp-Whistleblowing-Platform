<?php

namespace App\Controllers;

use App\Models\Message;
use App\Services\MessageService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class MessageController
{
    private MessageService $messageService;

    public function __construct(MessageService $messageService)
    {
        $this->messageService = $messageService;
    }

    /**
     * Send message
     */
    public function send(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');
            $reportNumber = $request->getAttribute('report_number');

            // Validate
            $errors = $this->messageService->validateMessage($data);
            if (!empty($errors)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Validation failed', 'details' => $errors],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            // Check access
            if (!$this->messageService->canAccess($data['report_id'], $userId, $reportNumber)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Access denied'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            // Send message - support multiple attachments
            $attachmentFileIds = $data['attachment_file_ids'] ?? $data['attachment_file_id'] ?? null;

            if ($userId) {
                // From compliance
                $message = $this->messageService->sendFromCompliance($data['report_id'], $userId, $data['message'], $attachmentFileIds);
            } else {
                // From reporter
                $message = $this->messageService->sendFromReporter($data['report_id'], $data['message'], $attachmentFileIds);
            }

            if (!$message) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to send message'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['message' => $message],
                'message' => 'Message sent successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in send: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to send message'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get messages for a report
     */
    public function getByReport(Request $request, Response $response, array $args): Response
    {
        try {
            $reportId = (int)$args['reportId'];
            $userId = $request->getAttribute('user_id');
            $reportNumber = $request->getAttribute('report_number');

            // Check access
            if (!$this->messageService->canAccess($reportId, $userId, $reportNumber)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Access denied'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            // Get messages with attachments
            $messages = Message::getByReportIdWithAttachments($reportId);

            $payload = json_encode([
                'success' => true,
                'data' => ['messages' => $messages],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getByReport: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve messages'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Mark messages as read
     */
    public function markAsRead(Request $request, Response $response, array $args): Response
    {
        try {
            $reportId = (int)$args['reportId'];
            $userId = $request->getAttribute('user_id');
            $reportNumber = $request->getAttribute('report_number');

            // Check access
            if (!$this->messageService->canAccess($reportId, $userId, $reportNumber)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Access denied'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            // Determine reader type
            $readerType = $userId ? 'compliance' : 'reporter';

            $marked = $this->messageService->markAsRead($reportId, $readerType);

            if (!$marked) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to mark messages as read'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Messages marked as read',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in markAsRead: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to mark messages as read'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get unread count
     */
    public function getUnreadCount(Request $request, Response $response, array $args): Response
    {
        try {
            $reportId = (int)$args['reportId'];
            $userId = $request->getAttribute('user_id');
            $reportNumber = $request->getAttribute('report_number');

            // Check access
            if (!$this->messageService->canAccess($reportId, $userId, $reportNumber)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Access denied'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            // Determine reader type
            $forType = $userId ? 'compliance' : 'reporter';

            $count = $this->messageService->getUnreadCount($reportId, $forType);

            $payload = json_encode([
                'success' => true,
                'data' => ['unread_count' => $count],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getUnreadCount: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to get unread count'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get message statistics
     */
    public function getStatistics(Request $request, Response $response, array $args): Response
    {
        try {
            $reportId = (int)$args['reportId'];
            $userId = $request->getAttribute('user_id');

            // Only compliance can view statistics
            if (!$userId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Access denied'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            $stats = $this->messageService->getStatistics($reportId);

            $payload = json_encode([
                'success' => true,
                'data' => ['statistics' => $stats],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getStatistics: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to get statistics'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Send message from template
     */
    public function sendFromTemplate(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');

            // Only compliance can use templates
            if (!$userId) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Access denied'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            if (empty($data['report_id']) || empty($data['template_id'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'report_id and template_id are required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            $message = $this->messageService->sendFromTemplate(
                (int)$data['report_id'],
                $userId,
                (int)$data['template_id'],
                $data['variables'] ?? []
            );

            if (!$message) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to send message'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['message' => $message],
                'message' => 'Message sent successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in sendFromTemplate: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }
}
