<?php

namespace App\Services;

use MicrosoftAzure\Storage\Blob\BlobRestProxy;
use MicrosoftAzure\Storage\Common\Exceptions\ServiceException;

class AzureBlobStorageService implements StorageInterface
{
    private BlobRestProxy $blobClient;
    private string $containerUploads;
    private string $containerEvidence;

    public function __construct()
    {
        $connectionString = getenv('AZURE_STORAGE_CONNECTION_STRING');

        if (!$connectionString) {
            throw new \Exception('Azure Storage connection string not configured');
        }

        $this->blobClient = BlobRestProxy::createBlobService($connectionString);
        $this->containerUploads = getenv('AZURE_STORAGE_CONTAINER_UPLOADS') ?: 'report-uploads';
        $this->containerEvidence = getenv('AZURE_STORAGE_CONTAINER_EVIDENCE') ?: 'evidence-files';
    }

    public function upload(string $localPath, string $destination): bool
    {
        try {
            // Determine container and clean path
            $container = $this->getContainerFromPath($destination);
            $cleanPath = $this->cleanPath($destination);

            // Read file contents
            $content = file_get_contents($localPath);

            if ($content === false) {
                return false;
            }

            // Upload to Azure Blob
            $this->blobClient->createBlockBlob(
                $container,
                $cleanPath,
                $content
            );

            error_log("Azure Blob upload success: {$container}/{$cleanPath}");
            return true;

        } catch (ServiceException $e) {
            error_log('Azure Blob upload error: ' . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            error_log('Azure Blob upload error: ' . $e->getMessage());
            return false;
        }
    }

    public function download(string $path): ?string
    {
        try {
            // Determine container and clean path
            $container = $this->getContainerFromPath($path);
            $cleanPath = $this->cleanPath($path);

            // Download blob
            $blob = $this->blobClient->getBlob($container, $cleanPath);
            $content = stream_get_contents($blob->getContentStream());

            return $content !== false ? $content : null;

        } catch (ServiceException $e) {
            error_log('Azure Blob download error: ' . $e->getMessage());
            return null;
        } catch (\Exception $e) {
            error_log('Azure Blob download error: ' . $e->getMessage());
            return null;
        }
    }

    public function delete(string $path): bool
    {
        try {
            // Determine container and clean path
            $container = $this->getContainerFromPath($path);
            $cleanPath = $this->cleanPath($path);

            // Delete blob
            $this->blobClient->deleteBlob($container, $cleanPath);

            error_log("Azure Blob delete success: {$container}/{$cleanPath}");
            return true;

        } catch (ServiceException $e) {
            error_log('Azure Blob delete error: ' . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            error_log('Azure Blob delete error: ' . $e->getMessage());
            return false;
        }
    }

    public function exists(string $path): bool
    {
        try {
            // Determine container and clean path
            $container = $this->getContainerFromPath($path);
            $cleanPath = $this->cleanPath($path);

            // Get blob properties (throws exception if doesn't exist)
            $this->blobClient->getBlobProperties($container, $cleanPath);

            return true;

        } catch (ServiceException $e) {
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getUrl(string $path): string
    {
        // Determine container and clean path
        $container = $this->getContainerFromPath($path);
        $cleanPath = $this->cleanPath($path);

        $accountName = getenv('AZURE_STORAGE_ACCOUNT_NAME');

        // Return blob URL (note: this is private, requires authentication)
        return "https://{$accountName}.blob.core.windows.net/{$container}/{$cleanPath}";
    }

    public function getSize(string $path): int
    {
        try {
            // Determine container and clean path
            $container = $this->getContainerFromPath($path);
            $cleanPath = $this->cleanPath($path);

            // Get blob properties
            $properties = $this->blobClient->getBlobProperties($container, $cleanPath);

            return $properties->getProperties()->getContentLength();

        } catch (ServiceException $e) {
            error_log('Azure Blob getSize error: ' . $e->getMessage());
            return 0;
        } catch (\Exception $e) {
            error_log('Azure Blob getSize error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getType(): string
    {
        return 'azure';
    }

    /**
     * Determine which container to use based on file path
     * If path starts with 'evidence:', use evidence container, otherwise uploads
     */
    private function getContainerFromPath(string $path): string
    {
        // Check if path starts with evidence: marker
        if (strpos($path, 'evidence:') === 0) {
            return $this->containerEvidence;
        }

        return $this->containerUploads;
    }

    /**
     * Clean path by removing container marker prefix
     */
    private function cleanPath(string $path): string
    {
        // Remove 'evidence:' prefix if present
        if (strpos($path, 'evidence:') === 0) {
            return substr($path, 9); // Remove 'evidence:' (9 characters)
        }

        return $path;
    }
}
