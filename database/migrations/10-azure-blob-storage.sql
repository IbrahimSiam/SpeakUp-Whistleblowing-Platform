-- Migration: Add Azure Blob Storage support to files table
-- Date: 2025-10-31
-- Description: Add columns for blob storage path and storage type

\c file_db;

-- Add blob_path column to store Azure Blob path (e.g., "report-72992055/file-24-document.pdf")
ALTER TABLE files ADD COLUMN IF NOT EXISTS blob_path VARCHAR(500);

-- Add storage_type column to track where file is stored ('local' or 'azure')
ALTER TABLE files ADD COLUMN IF NOT EXISTS storage_type VARCHAR(20) DEFAULT 'local';

-- Add index on blob_path for faster lookups
CREATE INDEX IF NOT EXISTS idx_files_blob_path ON files(blob_path);

-- Add index on storage_type for filtering
CREATE INDEX IF NOT EXISTS idx_files_storage_type ON files(storage_type);

-- Update existing files to have storage_type = 'local'
UPDATE files SET storage_type = 'local' WHERE storage_type IS NULL;

-- Add comment to table
COMMENT ON COLUMN files.blob_path IS 'Path to file in Azure Blob Storage (null for local files)';
COMMENT ON COLUMN files.storage_type IS 'Storage location: local or azure';
