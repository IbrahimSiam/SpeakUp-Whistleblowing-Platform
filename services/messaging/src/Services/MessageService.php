<?php

namespace App\Services;

use App\Models\Message;
use App\Models\MessageTemplate;

class MessageService
{
    /**
     * Send message from compliance to reporter
     * @param string|int|null $attachmentFileIds Can be single ID, comma-separated IDs, or null
     */
    public function sendFromCompliance(int $reportId, int $userId, string $message, $attachmentFileIds = null): ?array
    {
        // Parse attachment file IDs
        $fileIds = $this->parseAttachmentIds($attachmentFileIds);
        $firstFileId = !empty($fileIds) ? $fileIds[0] : null;

        $messageId = Message::create([
            'report_id' => $reportId,
            'sender_type' => 'compliance',
            'sender_id' => $userId,
            'message' => $message,
            'is_read' => false,
            'attachment_file_id' => $firstFileId, // Keep for backward compatibility
        ]);

        if (!$messageId) {
            return null;
        }

        // Add all attachments to message_attachments table
        if (!empty($fileIds)) {
            foreach ($fileIds as $fileId) {
                Message::addAttachment($messageId, $fileId);
            }
        }

        return Message::findById($messageId);
    }

    /**
     * Send message from reporter to compliance
     * @param string|int|null $attachmentFileIds Can be single ID, comma-separated IDs, or null
     */
    public function sendFromReporter(int $reportId, string $message, $attachmentFileIds = null): ?array
    {
        // Parse attachment file IDs
        $fileIds = $this->parseAttachmentIds($attachmentFileIds);
        $firstFileId = !empty($fileIds) ? $fileIds[0] : null;

        $messageId = Message::create([
            'report_id' => $reportId,
            'sender_type' => 'reporter',
            'sender_id' => null,
            'message' => $message,
            'is_read' => false,
            'attachment_file_id' => $firstFileId, // Keep for backward compatibility
        ]);

        if (!$messageId) {
            return null;
        }

        // Add all attachments to message_attachments table
        if (!empty($fileIds)) {
            foreach ($fileIds as $fileId) {
                Message::addAttachment($messageId, $fileId);
            }
        }

        return Message::findById($messageId);
    }

    /**
     * Parse attachment IDs from various formats
     */
    private function parseAttachmentIds($attachmentFileIds): array
    {
        if (empty($attachmentFileIds)) {
            return [];
        }

        // If it's already an array, return it
        if (is_array($attachmentFileIds)) {
            return array_map('intval', $attachmentFileIds);
        }

        // If it's a string with commas, split it
        if (is_string($attachmentFileIds) && strpos($attachmentFileIds, ',') !== false) {
            return array_map('intval', explode(',', $attachmentFileIds));
        }

        // Otherwise, treat as single ID
        return [(int)$attachmentFileIds];
    }

    /**
     * Get conversation thread for a report
     */
    public function getConversation(int $reportId): array
    {
        return Message::getThread($reportId);
    }

    /**
     * Mark messages as read
     */
    public function markAsRead(int $reportId, string $readerType): bool
    {
        // If compliance is reading, mark reporter messages as read
        // If reporter is reading, mark compliance messages as read
        $senderType = $readerType === 'compliance' ? 'reporter' : 'compliance';

        return Message::markAllAsRead($reportId, $senderType);
    }

    /**
     * Get unread count
     */
    public function getUnreadCount(int $reportId, string $forType): int
    {
        // Get unread messages from the other party
        $senderType = $forType === 'compliance' ? 'reporter' : 'compliance';

        return Message::getUnreadCount($reportId, $senderType);
    }

    /**
     * Send message using template
     */
    public function sendFromTemplate(int $reportId, int $userId, int $templateId, array $variables = []): ?array
    {
        $template = MessageTemplate::findById($templateId);

        if (!$template) {
            throw new \Exception('Template not found');
        }

        // Render template with variables
        $message = MessageTemplate::render($template['body'], $variables);

        return $this->sendFromCompliance($reportId, $userId, $message);
    }

    /**
     * Get message statistics
     */
    public function getStatistics(int $reportId): array
    {
        $allMessages = Message::getByReportId($reportId);

        $stats = [
            'total' => count($allMessages),
            'from_reporter' => 0,
            'from_compliance' => 0,
            'unread_by_reporter' => 0,
            'unread_by_compliance' => 0,
            'latest_message' => Message::getLatest($reportId),
        ];

        foreach ($allMessages as $msg) {
            if ($msg['sender_type'] === 'reporter') {
                $stats['from_reporter']++;
                if (!$msg['is_read']) {
                    $stats['unread_by_compliance']++;
                }
            } else {
                $stats['from_compliance']++;
                if (!$msg['is_read']) {
                    $stats['unread_by_reporter']++;
                }
            }
        }

        return $stats;
    }

    /**
     * Validate message data
     */
    public function validateMessage(array $data): array
    {
        $errors = [];

        if (empty($data['message'])) {
            $errors['message'] = 'Message content is required';
        } elseif (strlen($data['message']) < 1) {
            $errors['message'] = 'Message is too short';
        } elseif (strlen($data['message']) > 5000) {
            $errors['message'] = 'Message is too long (max 5000 characters)';
        }

        if (empty($data['report_id'])) {
            $errors['report_id'] = 'Report ID is required';
        }

        return $errors;
    }

    /**
     * Check if user can access messages for report
     */
    public function canAccess(int $reportId, ?int $userId, ?string $reportNumber): bool
    {
        // Compliance users (with user_id) can access any report
        if ($userId) {
            return true;
        }

        // Reporters need to provide their report number
        // This check would ideally verify against the report's credentials
        if ($reportNumber) {
            // In a real implementation, you'd check if reportNumber matches the reportId
            return true;
        }

        return false;
    }
}
