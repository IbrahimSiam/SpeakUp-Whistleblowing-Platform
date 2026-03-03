-- Migration: Add missing columns to files table
-- Date: 2025-10-24
-- Description: Add file_name, file_type, is_evidence, and uploaded_by columns

\c file_db;

-- Add missing columns to files table
ALTER TABLE files ADD COLUMN IF NOT EXISTS file_name VARCHAR(500);
ALTER TABLE files ADD COLUMN IF NOT EXISTS file_type VARCHAR(50);
ALTER TABLE files ADD COLUMN IF NOT EXISTS is_evidence BOOLEAN DEFAULT false;
ALTER TABLE files ADD COLUMN IF NOT EXISTS uploaded_by INTEGER;
ALTER TABLE files ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP;

-- Create indexes for better query performance
CREATE INDEX IF NOT EXISTS idx_files_file_type ON files(file_type);
CREATE INDEX IF NOT EXISTS idx_files_is_evidence ON files(is_evidence);
CREATE INDEX IF NOT EXISTS idx_files_uploaded_by ON files(uploaded_by);

-- Update existing records to set default file_type
UPDATE files SET file_type = 'evidence' WHERE file_type IS NULL;

COMMENT ON COLUMN files.file_name IS 'Unique filename stored on disk';
COMMENT ON COLUMN files.file_type IS 'Type of file: evidence, document, image, etc.';
COMMENT ON COLUMN files.is_evidence IS 'Whether this file is evidence (true) or general attachment (false)';
COMMENT ON COLUMN files.uploaded_by IS 'User ID who uploaded the file';
