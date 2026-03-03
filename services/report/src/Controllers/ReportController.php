<?php

namespace App\Controllers;

use App\Models\Report;
use App\Models\InternalNote;
use App\Models\Timeline;
use App\Services\ReportService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ReportController
{
    private ReportService $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Create new report
     */
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();

            // Get language from request data (default to 'en')
            $languageCode = $data['language'] ?? 'en';

            // Get active form for validation based on language
            $form = $this->reportService->getActiveForm($languageCode);
            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => "No active form available for language: {$languageCode}"],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            // Validate
            $errors = $this->reportService->validateReport($data, $form);
            if (!empty($errors)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Validation failed', 'details' => $errors],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            // Create report
            $report = $this->reportService->createReport($data);

            $payload = json_encode([
                'success' => true,
                'data' => ['report' => $report],
                'message' => 'Report submitted successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in create: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to create report'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get all reports
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $params = $request->getQueryParams();
            $reports = $this->reportService->searchReports($params);
            $total = Report::count($params);

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'reports' => $reports,
                    'total' => $total,
                    'limit' => (int)($params['limit'] ?? 50),
                    'offset' => (int)($params['offset'] ?? 0),
                ],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getAll: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get report by ID
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $report = $this->reportService->getReportDetails($id);

            if (!$report) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Report not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['report' => $report],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getById: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve report'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get report by report number
     */
    public function getByReportNumber(Request $request, Response $response, array $args): Response
    {
        try {
            $reportNumber = $args['reportNumber'];

            // Security: If this is a reporter token, ensure they can only access their own report
            $tokenType = $request->getAttribute('type');
            $tokenReportNumber = $request->getAttribute('report_number');

            if ($tokenType === 'reporter' && $tokenReportNumber !== $reportNumber) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['code' => 'FORBIDDEN', 'message' => 'Access denied'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            $report = Report::findByReportNumber($reportNumber);

            if (!$report) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Report not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            // Get full details
            $reportDetails = $this->reportService->getReportDetails($report['id']);

            $payload = json_encode([
                'success' => true,
                'data' => ['report' => $reportDetails],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getByReportNumber: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve report'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Update report
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();

            $report = Report::findById($id);
            if (!$report) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Report not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $updated = Report::update($id, $data);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update report'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Report updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in update: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update report'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Update report status
     */
    public function updateStatus(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');
            $userName = $request->getAttribute('user_name') ?? $request->getAttribute('email') ?? 'Admin';

            if (empty($data['status'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Status is required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            $updated = $this->reportService->updateStatus($id, $data['status'], $userId, $userName);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update status'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Status updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in updateStatus: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update status'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Update report priority
     */
    public function updatePriority(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');
            $userName = $request->getAttribute('user_name') ?? $request->getAttribute('email') ?? 'Admin';

            if (empty($data['priority'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Priority is required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            // Validate priority value
            $validPriorities = ['low', 'medium', 'high', 'critical'];
            if (!in_array(strtolower($data['priority']), $validPriorities)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Invalid priority. Must be one of: low, medium, high, critical'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            // Get current priority before updating
            $report = Report::findById($id);
            $oldPriority = $report['priority'] ?? 'medium';

            // Update priority using the Report model
            $updated = Report::update($id, ['priority' => strtolower($data['priority'])]);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update priority'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            // Log the priority change in timeline
            Timeline::logPriorityChange($id, $oldPriority, strtolower($data['priority']), $userId, $userName);

            $payload = json_encode([
                'success' => true,
                'message' => 'Priority updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error updating priority: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update priority'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Assign report
     */
    public function assign(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');
            $userName = $request->getAttribute('user_name') ?? $request->getAttribute('email') ?? 'Admin';

            if (empty($data['assigned_to'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'assigned_to is required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            $updated = $this->reportService->assignReport($id, (int)$data['assigned_to'], $userId, $userName);

            if (!$updated) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to assign report'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Report assigned successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in assign: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to assign report'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get timeline
     */
    public function getTimeline(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $timeline = Timeline::getByReportId($id);

            $payload = json_encode([
                'success' => true,
                'data' => ['timeline' => $timeline],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getTimeline: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve timeline'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get internal notes
     */
    public function getNotes(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $notes = InternalNote::getByReportId($id);

            $payload = json_encode([
                'success' => true,
                'data' => ['notes' => $notes],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getNotes: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve notes'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Add internal note
     */
    public function addNote(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');

            if (empty($data['note'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Note content is required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            // Get user name from request or use default
            $userName = $request->getAttribute('user_name') ?? $request->getAttribute('email') ?? 'Admin';

            $noteId = InternalNote::create([
                'report_id' => $id,
                'user_id' => $userId ?? 1,
                'user_name' => $userName,
                'note' => $data['note'],
            ]);

            if ($noteId) {
                Timeline::logNote($id, $userId ?? 1, $userName);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['note_id' => $noteId],
                'message' => 'Note added successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in addNote: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to add note'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get statistics
     */
    public function getStatistics(Request $request, Response $response): Response
    {
        try {
            $stats = $this->reportService->getStatistics();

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
                'error' => ['message' => 'Failed to retrieve statistics'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get active form
     */
    public function getActiveForm(Request $request, Response $response): Response
    {
        try {
            $form = $this->reportService->getActiveForm();

            if (!$form) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'No active form available'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['form' => $form],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getActiveForm: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve form'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }
}
