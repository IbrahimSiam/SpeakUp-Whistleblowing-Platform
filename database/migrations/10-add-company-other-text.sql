-- Migration: Add company_other_text column to reports table
-- Date: 2025-11-13
-- Description: Add company_other_text column to store free text input when reporter is not an employee

\c report_db;

-- Add company_other_text column to reports table
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns
                   WHERE table_name = 'reports' AND column_name = 'company_other_text') THEN
        ALTER TABLE reports ADD COLUMN company_other_text TEXT;
    END IF;
END $$;

-- Create index for searching
CREATE INDEX IF NOT EXISTS idx_reports_company_other_text ON reports(company_other_text);

-- Add comment for documentation
COMMENT ON COLUMN reports.company_other_text IS 'Free text company/organization name when reporter is not an employee';

-- Note:
-- - When reporter_type is 'EMPLOYEE', use company_id
-- - When reporter_type is not 'EMPLOYEE', use company_other_text
-- - Both columns are nullable, enforced at application level
