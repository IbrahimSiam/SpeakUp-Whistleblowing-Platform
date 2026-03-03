-- Migration: Add language support to forms table
-- Description: Add language_code column to enable multi-language forms
-- Date: 2025-11-11

\c form_db;

-- Add language_code column to forms table
ALTER TABLE forms ADD COLUMN IF NOT EXISTS language_code VARCHAR(5) DEFAULT 'en';

-- Add comment for documentation
COMMENT ON COLUMN forms.language_code IS 'ISO 639-1 language code (en, ar, ur, etc.) - specifies the language of this form';

-- Update existing forms to have English as default language
UPDATE forms SET language_code = 'en' WHERE language_code IS NULL;

-- Drop the old unique constraint on active forms (only one active form allowed)
DROP INDEX IF EXISTS idx_one_active_form;

-- Create new unique index: only one active form per language
CREATE UNIQUE INDEX idx_one_active_form_per_language ON forms(language_code, status)
WHERE status = 'active';

-- Add composite index for performance (filtering by language + status)
CREATE INDEX IF NOT EXISTS idx_forms_language_status ON forms(language_code, status);

COMMENT ON INDEX idx_one_active_form_per_language IS 'Ensures only one active form per language at a time';
COMMENT ON INDEX idx_forms_language_status IS 'Performance index for filtering forms by language and status';
