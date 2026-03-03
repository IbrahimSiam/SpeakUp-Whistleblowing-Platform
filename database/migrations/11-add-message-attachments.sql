-- Add attachment support to messages table
ALTER TABLE messages ADD COLUMN IF NOT EXISTS attachment_file_id INTEGER;
ALTER TABLE messages ADD COLUMN IF NOT EXISTS has_attachment BOOLEAN DEFAULT FALSE;

-- Add index for faster queries
CREATE INDEX IF NOT EXISTS idx_messages_attachment ON messages(attachment_file_id) WHERE attachment_file_id IS NOT NULL;

-- Add comment
COMMENT ON COLUMN messages.attachment_file_id IS 'References files.id for message attachments';
COMMENT ON COLUMN messages.has_attachment IS 'Quick check if message has attachment';
