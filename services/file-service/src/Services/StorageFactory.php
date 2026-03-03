<?php

namespace App\Services;

class StorageFactory
{
    /**
     * Create storage service based on configuration
     *
     * @return StorageInterface
     */
    public static function create(): StorageInterface
    {
        $useBlob = getenv('AZURE_STORAGE_USE_BLOB') === 'true';
        $fallbackLocal = getenv('STORAGE_FALLBACK_LOCAL') === 'true';

        if ($useBlob) {
            try {
                // Try to initialize Azure Blob Storage
                $azureStorage = new AzureBlobStorageService();
                error_log('Using Azure Blob Storage');
                return $azureStorage;

            } catch (\Exception $e) {
                error_log('Azure Blob Storage initialization failed: ' . $e->getMessage());

                if ($fallbackLocal) {
                    error_log('Falling back to Local Storage');
                    return new LocalStorageService();
                }

                // Re-throw if no fallback
                throw $e;
            }
        }

        error_log('Using Local Storage');
        return new LocalStorageService();
    }
}
