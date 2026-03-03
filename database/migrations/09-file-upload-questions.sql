-- Migration: File Upload Questions Support
-- Date: 2025-10-31
-- Adds columns to link uploaded files with form questions

\c file_db;

ALTER TABLE files ADD COLUMN IF NOT EXISTS question_id INTEGER;
ALTER TABLE files ADD COLUMN IF NOT EXISTS question_key VARCHAR(100);
ALTER TABLE files ADD COLUMN IF NOT EXISTS description TEXT;
ALTER TABLE files ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

CREATE INDEX IF NOT EXISTS idx_files_question_key ON files(question_key);
