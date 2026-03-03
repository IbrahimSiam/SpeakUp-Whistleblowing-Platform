<?php

namespace App\Services;

class LocalStorageService implements StorageInterface
{
    private string $storagePath;

    public function __construct()
    {
        $this->storagePath = getenv('STORAGE_PATH') ?: '/var/data/uploads/';

        // Ensure trailing slash
        if (substr($this->storagePath, -1) !== '/') {
            $this->storagePath .= '/';
        }

        // Create directory if it doesn't exist
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0775, true);
        }
    }

    public function upload(string $localPath, string $destination): bool
    {
        try {
            // Create destination directory if needed
            $destDir = dirname($this->storagePath . $destination);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0775, true);
            }

            $fullDestPath = $this->storagePath . $destination;

            // Copy file to destination
            if (copy($localPath, $fullDestPath)) {
                chmod($fullDestPath, 0664);
                return true;
            }

            return false;
        } catch (\Exception $e) {
            error_log('LocalStorage upload error: ' . $e->getMessage());
            return false;
        }
    }

    public function download(string $path): ?string
    {
        try {
            $fullPath = $this->storagePath . $path;

            if (!file_exists($fullPath)) {
                return null;
            }

            return file_get_contents($fullPath);
        } catch (\Exception $e) {
            error_log('LocalStorage download error: ' . $e->getMessage());
            return null;
        }
    }

    public function delete(string $path): bool
    {
        try {
            $fullPath = $this->storagePath . $path;

            if (!file_exists($fullPath)) {
                return false;
            }

            return unlink($fullPath);
        } catch (\Exception $e) {
            error_log('LocalStorage delete error: ' . $e->getMessage());
            return false;
        }
    }

    public function exists(string $path): bool
    {
        $fullPath = $this->storagePath . $path;
        return file_exists($fullPath);
    }

    public function getUrl(string $path): string
    {
        // For local storage, return relative path
        return '/uploads/' . $path;
    }

    public function getSize(string $path): int
    {
        try {
            $fullPath = $this->storagePath . $path;

            if (!file_exists($fullPath)) {
                return 0;
            }

            return filesize($fullPath);
        } catch (\Exception $e) {
            error_log('LocalStorage getSize error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getType(): string
    {
        return 'local';
    }
}
