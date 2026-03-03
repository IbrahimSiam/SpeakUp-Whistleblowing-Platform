<?php

namespace App\Controllers;

use App\Models\File;
use App\Services\StorageInterface;
use App\Services\StorageFactory;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FileController
{
    private File $fileModel;
    private StorageInterface $storage;
    private string $uploadPath;
    private int $maxFileSize;
    private array $allowedMimeTypes;

    public function __construct()
    {
        $this->fileModel = new File();
        $this->storage = StorageFactory::create();
        $this->uploadPath = getenv('STORAGE_PATH') ?: '/var/data/uploads/';
        // Ensure trailing slash
        if (substr($this->uploadPath, -1) !== '/') {
            $this->uploadPath .= '/';
        }
        // Create directory if it doesn't exist
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0775, true);
        }
        $this->maxFileSize = 10 * 1024 * 1024; // 10MB
        $this->allowedMimeTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/jpeg',
            'image/png',
            'image/gif',
            'text/plain',
            'application/zip',
            'application/x-zip-compressed'
        ];
    }

    /**
     * Upload file
     */
    public function upload(Request $request, Response $response): Response
    {
        try {
            $uploadedFiles = $request->getUploadedFiles();
            $body = $request->getParsedBody();

            if (empty($uploadedFiles['file'])) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'No file uploaded']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $uploadedFile = $uploadedFiles['file'];

            // Validate file size
            if ($uploadedFile->getSize() > $this->maxFileSize) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File size exceeds maximum allowed size (10MB)']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            // Validate mime type
            $mimeType = $uploadedFile->getClientMediaType();
            if (!in_array($mimeType, $this->allowedMimeTypes)) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File type not allowed']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            // Get original filename and extension
            $originalName = $uploadedFile->getClientFilename();
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            // Validate extension against blocklist
            $blockedExtensions = [
                'php', 'php3', 'php4', 'php5', 'phtml',
                'exe', 'bat', 'cmd', 'com', 'scr',
                'sh', 'bash', 'zsh',
                'js', 'jsx', 'ts', 'tsx',
                'html', 'htm', 'xhtml',
                'asp', 'aspx', 'jsp',
                'cgi', 'pl', 'py', 'rb'
            ];

            if (in_array($extension, $blockedExtensions)) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File type not allowed for security reasons']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            // Generate secure unique filename
            $uniqueId = bin2hex(random_bytes(16)); // 32 chars, cryptographically secure
            $tempFilename = $uniqueId . '_' . time() . '.' . $extension;
            $tempFilePath = $this->uploadPath . $tempFilename;

            // Sanitize original filename for safe display
            $safeOriginalName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
            $safeOriginalName = $safeOriginalName . '.' . $extension;

            // Move file to temporary upload directory
            $uploadedFile->moveTo($tempFilePath);

            // Create file record first to get file ID
            $fileData = [
                'report_id' => $body['report_id'] ?? 0,
                'uploaded_by' => $body['uploaded_by'] ?? null,
                'file_name' => $tempFilename,
                'original_name' => $safeOriginalName,
                'file_path' => 'uploads/' . $tempFilename,
                'file_size' => $uploadedFile->getSize(),
                'mime_type' => $mimeType,
                'file_type' => $body['file_type'] ?? $this->determineFileType($mimeType),
                'is_evidence' => ($body['file_type'] ?? '') === 'evidence' ? true : false,
                'question_id' => $body['question_id'] ?? null,
                'question_key' => $body['question_key'] ?? null,
                'description' => $body['description'] ?? null,
                'storage_type' => $this->storage->getType()
            ];

            $file = $this->fileModel->create($fileData);

            // Now organize by report and upload to storage
            $reportNumber = $body['report_number'] ?? 'temp';
            $fileId = $file['id'];
            $fileType = $body['file_type'] ?? 'upload';

            // Create organized blob path: report-{number}/file-{id}-{name}
            // Evidence files: stored in evidence-files container (determined by AzureBlobStorageService)
            // Regular files: stored in report-uploads container
            // Both use the same path structure: report-{number}/file-{id}-{name}
            $blobPath = "report-{$reportNumber}/file-{$fileId}-{$safeOriginalName}";

            // For evidence files, prepend marker so AzureBlobStorageService routes to correct container
            if ($fileType === 'evidence') {
                $blobPath = 'evidence:' . $blobPath;
            }

            // Upload to storage (Azure or Local)
            $uploadSuccess = $this->storage->upload($tempFilePath, $blobPath);

            if ($uploadSuccess) {
                // Update file record with blob path
                $this->fileModel->update($fileId, [
                    'blob_path' => $blobPath,
                    'file_path' => $blobPath
                ]);

                // Delete temp file
                if (file_exists($tempFilePath)) {
                    unlink($tempFilePath);
                }

                // Update file object with new path
                $file['blob_path'] = $blobPath;
                $file['file_path'] = $blobPath;
            } else {
                // Storage upload failed, keep local file
                error_log("Storage upload failed for file {$fileId}, keeping local copy");
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $file
            ]));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('File upload error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'File upload failed']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get file by ID
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $file = $this->fileModel->findById((int) $args['id']);

            if (!$file) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $file
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get file error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve file']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Download file
     */
    public function download(Request $request, Response $response, array $args): Response
    {
        try {
            $file = $this->fileModel->findById((int) $args['id']);

            if (!$file) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            // Use blob_path if available, otherwise fall back to file_path
            $filePath = $file['blob_path'] ?? $file['file_path'];

            // Download from storage (Azure or Local)
            $fileContent = $this->storage->download($filePath);

            if ($fileContent === null) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File not found in storage']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write($fileContent);

            return $response
                ->withHeader('Content-Type', $file['mime_type'])
                ->withHeader('Content-Disposition', 'attachment; filename="' . $file['original_name'] . '"')
                ->withHeader('Content-Length', (string) $file['file_size']);

        } catch (\Exception $e) {
            error_log('File download error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to download file']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * View file inline (opens in browser)
     */
    public function view(Request $request, Response $response, array $args): Response
    {
        try {
            $file = $this->fileModel->findById((int) $args['id']);

            if (!$file) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            // Use blob_path if available, otherwise fall back to file_path
            $filePath = $file['blob_path'] ?? $file['file_path'];

            // Download from storage (Azure or Local)
            $fileContent = $this->storage->download($filePath);

            if ($fileContent === null) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File not found in storage']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            $response->getBody()->write($fileContent);

            return $response
                ->withHeader('Content-Type', $file['mime_type'])
                ->withHeader('Content-Disposition', 'inline; filename="' . $file['original_name'] . '"')
                ->withHeader('Content-Length', (string) $file['file_size']);

        } catch (\Exception $e) {
            error_log('File view error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to view file']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get files by report ID
     */
    public function getByReportId(Request $request, Response $response, array $args): Response
    {
        try {
            $files = $this->fileModel->getByReportId((int) $args['reportId']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => [
                    'files' => $files,
                    'total' => count($files)
                ]
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get files by report error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve files']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get evidence files by report ID
     */
    public function getEvidenceByReportId(Request $request, Response $response, array $args): Response
    {
        try {
            $files = $this->fileModel->getEvidenceByReportId((int) $args['reportId']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => [
                    'files' => $files,
                    'total' => count($files)
                ]
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get evidence files error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve evidence files']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Update file metadata
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            // Handle JSON body from Guzzle requests
            $data = $request->getParsedBody();
            if ($data === null) {
                $body = (string) $request->getBody();
                $data = json_decode($body, true) ?? [];
            }
            $fileId = (int) $args['id'];

            // Get existing file record
            $file = $this->fileModel->findById($fileId);
            if (!$file) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            // If report_number is provided and file is in report-temp, move it to proper location
            if (isset($data['report_number']) && !empty($data['report_number'])) {
                $currentPath = $file['blob_path'] ?? $file['file_path'];

                // Check if file is in report-temp (with or without evidence: prefix)
                $isInReportTemp = (strpos($currentPath, 'report-temp/') === 0) || (strpos($currentPath, 'evidence:report-temp/') === 0);

                if ($isInReportTemp) {
                    $reportNumber = $data['report_number'];
                    $fileType = $file['file_type'] ?? 'upload';

                    // Create new organized path
                    $newBlobPath = "report-{$reportNumber}/file-{$fileId}-{$file['original_name']}";

                    // Add evidence marker if needed
                    if ($fileType === 'evidence') {
                        $newBlobPath = 'evidence:' . $newBlobPath;
                    }

                    try {
                        // Download from old location
                        $fileContent = $this->storage->download($currentPath);

                        if ($fileContent !== null) {
                            // Save to temporary file
                            $tempFile = sys_get_temp_dir() . '/file_' . $fileId . '_' . time();
                            file_put_contents($tempFile, $fileContent);

                            // Upload to new location
                            $uploadSuccess = $this->storage->upload($tempFile, $newBlobPath);

                            if ($uploadSuccess) {
                                // Delete old file from storage
                                $this->storage->delete($currentPath);

                                // Update data with new path
                                $data['blob_path'] = $newBlobPath;
                                $data['file_path'] = $newBlobPath;

                                error_log("Moved file {$fileId} from {$currentPath} to {$newBlobPath}");
                            }

                            // Clean up temp file
                            if (file_exists($tempFile)) {
                                unlink($tempFile);
                            }
                        }
                    } catch (\Exception $e) {
                        error_log("Error moving file from report-temp: " . $e->getMessage());
                        // Continue with regular update even if move fails
                    }
                }
            }

            $success = $this->fileModel->update($fileId, $data);

            if (!$success) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'Failed to update file']
                ]));
                return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
            }

            $file = $this->fileModel->findById($fileId);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $file
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Update file error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to update file']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Delete file
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $file = $this->fileModel->findById((int) $args['id']);

            if (!$file) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'error' => ['message' => 'File not found']
                ]));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }

            // Use blob_path if available, otherwise fall back to file_path
            $filePath = $file['blob_path'] ?? $file['file_path'];

            // Delete physical file from storage (Azure or Local)
            $deleteSuccess = $this->storage->delete($filePath);

            if (!$deleteSuccess) {
                error_log("Failed to delete physical file: {$filePath}");
                // Continue with database deletion even if physical file deletion fails
            }

            // Delete database record
            $this->fileModel->delete((int) $args['id']);

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'File deleted successfully'
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Delete file error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to delete file']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get storage statistics
     */
    public function getStats(Request $request, Response $response): Response
    {
        try {
            $stats = $this->fileModel->getStorageStats();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $stats
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Get stats error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve statistics']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Health check
     */
    public function health(Request $request, Response $response): Response
    {
        $response->getBody()->write(json_encode([
            'success' => true,
            'service' => 'file-service',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s')
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Determine file type from mime type
     */
    private function determineFileType(string $mimeType): string
    {
        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        } elseif (str_starts_with($mimeType, 'video/')) {
            return 'video';
        } elseif (str_starts_with($mimeType, 'audio/')) {
            return 'audio';
        } elseif (in_array($mimeType, ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])) {
            return 'document';
        } elseif (in_array($mimeType, ['application/zip', 'application/x-zip-compressed'])) {
            return 'archive';
        }

        return 'other';
    }
}
