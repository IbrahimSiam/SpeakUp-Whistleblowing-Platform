<?php

namespace App\Services;

interface StorageInterface
{
    /**
     * Upload a file to storage
     *
     * @param string $localPath Local file path to upload
     * @param string $destination Destination path in storage
     * @return bool Success status
     */
    public function upload(string $localPath, string $destination): bool;

    /**
     * Download a file from storage
     *
     * @param string $path Path to file in storage
     * @return string|null File contents or null if not found
     */
    public function download(string $path): ?string;

    /**
     * Delete a file from storage
     *
     * @param string $path Path to file in storage
     * @return bool Success status
     */
    public function delete(string $path): bool;

    /**
     * Check if a file exists in storage
     *
     * @param string $path Path to file in storage
     * @return bool True if file exists
     */
    public function exists(string $path): bool;

    /**
     * Get the URL to access a file
     *
     * @param string $path Path to file in storage
     * @return string URL to file
     */
    public function getUrl(string $path): string;

    /**
     * Get the size of a file in bytes
     *
     * @param string $path Path to file in storage
     * @return int File size in bytes, 0 if not found
     */
    public function getSize(string $path): int;

    /**
     * Get storage type identifier
     *
     * @return string Storage type (e.g., 'local', 'azure')
     */
    public function getType(): string;
}
