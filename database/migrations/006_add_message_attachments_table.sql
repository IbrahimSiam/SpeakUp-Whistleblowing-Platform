-- Migration: Add message_attachments table for multiple attachments per message
-- Date: 2025-11-12
-- Description: Adds support for multiple file attachments per message

\c message_db;

-- Create message_attachments table
CREATE TABLE IF NOT EXISTS message_attachments (
    id SERIAL PRIMARY KEY,
    message_id INTEGER NOT NULL,
    file_id INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create indexes
CREATE INDEX IF NOT EXISTS idx_message_attachments_message_id ON message_attachments(message_id);
CREATE INDEX IF NOT EXISTS idx_message_attachments_file_id ON message_attachments(file_id);

-- Add comment
COMMENT ON TABLE message_attachments IS 'Stores multiple file attachments for messages';
COMMENT ON COLUMN message_attachments.message_id IS 'References messages.id';
COMMENT ON COLUMN message_attachments.file_id IS 'References file_id from file service';
