<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportAnswer;
use App\Models\Timeline;
use GuzzleHttp\Client;

class ReportService
{
    private string $formBuilderUrl;
    private string $settingsUrl;
    private string $notificationUrl;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';
        $this->formBuilderUrl = $config['services']['form_builder_url'];
        $this->settingsUrl = $config['services']['settings_url'] ?? 'http://settings-service:3008';
        $this->notificationUrl = $config['services']['notification_url'] ?? 'http://notification-service:3005';
    }

    /**
     * Get active form from Form Builder Service
     *
     * @param string $languageCode Language code (e.g., 'en', 'ar')
     * @return array|null Form structure or null if not found
     */
    public function getActiveForm(string $languageCode = 'en'): ?array
    {
        try {
            $client = new Client();
            $url = $this->formBuilderUrl . '/api/forms/active?language=' . urlencode($languageCode);
            $response = $client->get($url);

            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody()->getContents(), true);
                return $data['data']['form'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            error_log("Failed to fetch active form for language '{$languageCode}': " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get form by ID from Form Builder Service
     */
    public function getFormById(int $formId): ?array
    {
        try {
            $client = new Client();
            $response = $client->get($this->formBuilderUrl . "/api/forms/{$formId}");

            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody()->getContents(), true);
                return $data['data']['form'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            error_log("Failed to fetch form: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create report with answers
     */
    public function createReport(array $data): ?array
    {
        // Use provided report number or generate a new one
        $reportNumber = $data['report_number'] ?? ReportNumberGenerator::generate();

        // Get language from data
        $languageCode = $data['language'] ?? 'en';

        // Get active form for the specified language
        $form = $this->getActiveForm($languageCode);
        if (!$form) {
            throw new \Exception("No active form available for language: {$languageCode}");
        }

        // Create report
        $reportId = Report::create([
            'report_number' => $reportNumber,
            'form_id' => $data['form_id'] ?? $form['id'],
            'form_version' => $form['version'] ?? 1,
            'category_id' => $data['category_id'] ?? null,
            'language' => $data['language'] ?? 'en',
            'status' => 'pending',
            'priority' => 'medium',
            'company_id' => $data['company_id'] ?? null,
            'company_other_text' => $data['company_other_text'] ?? null,
            'reporter_type_id' => $data['reporter_type_id'] ?? null,
        ]);

        if (!$reportId) {
            throw new \Exception('Failed to create report');
        }

        // Save answers
        if (!empty($data['answers'])) {
            $answers = [];
            foreach ($data['answers'] as $answer) {
                $answers[] = [
                    'question_key' => $answer['question_key'],
                    'question_id' => $answer['question_id'] ?? null,
                    'answer' => $answer['answer'],
                ];
            }

            ReportAnswer::bulkCreate($reportId, $answers);

            // Update file records with report_id for file upload answers
            foreach ($data['answers'] as $answer) {
                if (isset($answer['answer'])) {
                    // Handle single file: "file_id:123"
                    if (is_string($answer['answer']) && strpos($answer['answer'], 'file_id:') === 0) {
                        $fileId = (int)str_replace('file_id:', '', $answer['answer']);
                        $this->updateFileReportId($fileId, $reportId, $reportNumber);
                    }
                    // Handle multiple files: ["file_id:1", "file_id:2", "file_id:3"]
                    else if ($this->isJsonArray($answer['answer'])) {
                        $fileIds = json_decode($answer['answer'], true);
                        if (is_array($fileIds)) {
                            foreach ($fileIds as $fileIdString) {
                                if (is_string($fileIdString) && strpos($fileIdString, 'file_id:') === 0) {
                                    $fileId = (int)str_replace('file_id:', '', $fileIdString);
                                    $this->updateFileReportId($fileId, $reportId, $reportNumber);
                                }
                            }
                        }
                    }
                }
            }
        }

        // Create timeline entry
        Timeline::logCreation($reportId);

        // Update report credentials with the report_id if report_number was provided
        if (!empty($data['report_number'])) {
            $this->updateReportCredentials($reportNumber, $reportId);
        }

        // Send notification to compliance team about new report
        $this->sendNewReportNotification($reportNumber);

        // Return created report with details
        return $this->getReportDetails($reportId);
    }

    /**
     * Get report details with answers
     */
    public function getReportDetails(int $reportId): ?array
    {
        $report = Report::findById($reportId);
        if (!$report) {
            return null;
        }

        // Get answers
        $report['answers'] = ReportAnswer::getByReportId($reportId);

        // Get form structure (to display questions with answers)
        if ($report['form_id']) {
            $report['form'] = $this->getFormById($report['form_id']);

            // Enrich answers with question labels from form structure
            if ($report['form'] && !empty($report['answers'])) {
                $report['answers'] = $this->enrichAnswersWithQuestionLabels($report['answers'], $report['form']);
            }
        }

        // Get timeline
        $report['timeline'] = Timeline::getByReportId($reportId);

        // Fetch company name from Settings Service if company_id exists
        if (!empty($report['company_id'])) {
            $companyName = $this->getCompanyName($report['company_id']);
            if ($companyName) {
                $report['company_name'] = $companyName;
            }
        }

        // Fetch reporter type name from Settings Service if reporter_type_id exists
        if (!empty($report['reporter_type_id'])) {
            $reporterTypeName = $this->getReporterTypeName($report['reporter_type_id']);
            if ($reporterTypeName) {
                $report['reporter_type_name'] = $reporterTypeName;
            }
        }

        return $report;
    }

    /**
     * Update report status
     */
    public function updateStatus(int $reportId, string $newStatus, ?int $userId = null, ?string $userName = null): bool
    {
        $report = Report::findById($reportId);
        if (!$report) {
            return false;
        }

        $oldStatus = $report['status'];

        // Update status
        $updated = Report::updateStatus($reportId, $newStatus);

        if ($updated && $userId) {
            // Log status change only if we have a userId
            Timeline::logStatusChange($reportId, $oldStatus, $newStatus, $userId, $userName);
        }

        return $updated;
    }

    /**
     * Assign report to user
     */
    public function assignReport(int $reportId, int $assignedTo, ?int $assignedBy = null, ?string $assignedByName = null): bool
    {
        $updated = Report::assign($reportId, $assignedTo);

        if ($updated && $assignedBy) {
            // Log assignment only if we have assignedBy
            // Note: We don't have assigned_to user name here, would need to fetch it from User Management Service
            Timeline::logAssignment($reportId, $assignedTo, $assignedBy, $assignedByName);
        }

        return $updated;
    }

    /**
     * Validate report data against form structure
     */
    public function validateReport(array $data, array $form): array
    {
        $errors = [];

        // Check if answers are provided
        if (empty($data['answers'])) {
            $errors['answers'] = 'Report answers are required';
            return $errors;
        }

        // Get all questions from form
        $questions = $this->flattenQuestions($form);

        // Validate each required question has an answer
        foreach ($questions as $question) {
            if ($question['is_required']) {
                $answer = $this->findAnswer($data['answers'], $question['question_key']);

                if ($answer === null || $answer === '') {
                    $errors[$question['question_key']] = $question['label'] . ' is required';
                }
            }
        }

        return $errors;
    }

    /**
     * Flatten questions from form structure
     */
    private function flattenQuestions(array $form): array
    {
        $questions = [];

        // Questions from sections
        if (!empty($form['sections'])) {
            foreach ($form['sections'] as $section) {
                if (!empty($section['questions'])) {
                    $questions = array_merge($questions, $section['questions']);
                }
            }
        }

        // Questions without section
        if (!empty($form['questions_without_section'])) {
            $questions = array_merge($questions, $form['questions_without_section']);
        }

        return $questions;
    }

    /**
     * Find answer by question key
     */
    private function findAnswer(array $answers, string $questionKey): mixed
    {
        foreach ($answers as $answer) {
            if ($answer['question_key'] === $questionKey) {
                return $answer['answer'] ?? null;
            }
        }
        return null;
    }

    /**
     * Search reports
     */
    public function searchReports(array $filters): array
    {
        return Report::getAll($filters);
    }

    /**
     * Get report statistics
     */
    public function getStatistics(): array
    {
        return Report::getStatistics();
    }

    /**
     * Update report credentials with report_id
     */
    private function updateReportCredentials(string $reportNumber, int $reportId): void
    {
        try {
            $client = new Client();
            $authServiceUrl = $_ENV['AUTH_SERVICE_URL'] ?? 'http://auth-service:8081';

            $response = $client->patch($authServiceUrl . '/api/auth/credentials/' . $reportNumber, [
                'json' => ['report_id' => $reportId],
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Internal-Service' => 'report-service'
                ]
            ]);

            if ($response->getStatusCode() !== 200) {
                error_log("Failed to update report credentials for report number: " . $reportNumber);
            }
        } catch (\Exception $e) {
            error_log("Error updating report credentials: " . $e->getMessage());
            // Don't fail the report creation if credential update fails
        }
    }

    /**
     * Check if string is a JSON array
     */
    private function isJsonArray(string $string): bool
    {
        if (!is_string($string) || empty($string)) {
            return false;
        }
        $decoded = json_decode($string);
        return json_last_error() === JSON_ERROR_NONE && is_array($decoded);
    }

    /**
     * Update file record with correct report_id
     */
    private function updateFileReportId(int $fileId, int $reportId, string $reportNumber = null): void
    {
        try {
            $client = new Client();
            $fileServiceUrl = $_ENV['FILE_SERVICE_URL'] ?? 'http://file-service:3004';

            $updateData = ['report_id' => $reportId];

            // If report number is provided, include it to trigger file move from report-temp
            if ($reportNumber) {
                $updateData['report_number'] = $reportNumber;
            }

            $client->patch($fileServiceUrl . '/api/files/' . $fileId, [
                'json' => $updateData,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Internal-Service' => 'report-service'
                ]
            ]);
        } catch (\Exception $e) {
            error_log("Error updating file report_id: " . $e->getMessage());
        }
    }

    /**
     * Get company name from Settings Service
     */
    private function getCompanyName(int $companyId): ?string
    {
        try {
            $client = new Client(['http_errors' => false]);
            $response = $client->get($this->settingsUrl . "/api/internal/companies/{$companyId}");

            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody()->getContents(), true);
                return $data['data']['name'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            error_log("Failed to fetch company name: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get reporter type name from Settings Service
     */
    private function getReporterTypeName(int $reporterTypeId): ?string
    {
        try {
            $client = new Client(['http_errors' => false]);
            $response = $client->get($this->settingsUrl . "/api/internal/reporter-types/{$reporterTypeId}");

            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody()->getContents(), true);
                return $data['data']['name'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            error_log("Failed to fetch reporter type name: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Enrich answers with question labels from form structure
     *
     * @param array $answers Array of report answers
     * @param array $form Form structure with sections and questions
     * @return array Enriched answers with question_label field
     */
    private function enrichAnswersWithQuestionLabels(array $answers, array $form): array
    {
        // Build a map of question_key => question_label from form structure
        $questionMap = [];

        if (!empty($form['sections'])) {
            foreach ($form['sections'] as $section) {
                if (!empty($section['questions'])) {
                    foreach ($section['questions'] as $question) {
                        $questionKey = $question['question_key'] ?? null;
                        $questionLabel = $question['label'] ?? $question['question_label'] ?? null;

                        if ($questionKey && $questionLabel) {
                            $questionMap[$questionKey] = $questionLabel;
                        }
                    }
                }
            }
        }

        // Add question labels to answers
        foreach ($answers as &$answer) {
            $questionKey = $answer['question_key'] ?? null;
            if ($questionKey && isset($questionMap[$questionKey])) {
                $answer['question_label'] = $questionMap[$questionKey];
            } else {
                // Fallback: use question_key as label
                $answer['question_label'] = $questionKey ?? 'Question';
            }
        }

        return $answers;
    }

    /**
     * Send new report notification to compliance team
     */
    private function sendNewReportNotification(string $reportNumber): void
    {
        try {
            $client = new Client(['http_errors' => false]);
            $response = $client->post($this->notificationUrl . '/api/notifications/new-report', [
                'json' => ['report_number' => $reportNumber],
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Internal-Service' => 'report-service'
                ]
            ]);

            if ($response->getStatusCode() !== 200) {
                error_log("Failed to send new report notification for report: " . $reportNumber);
            }
        } catch (\Exception $e) {
            error_log("Error sending new report notification: " . $e->getMessage());
            // Don't fail the report creation if notification fails
        }
    }
}
