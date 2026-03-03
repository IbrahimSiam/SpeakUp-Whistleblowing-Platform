-- Migration: Simplify Form Status System
-- Date: 2025-10-24
-- Description: Remove is_active column and use status column with 3 values: 'active', 'inactive', 'draft'

-- Step 1: Update existing data - convert is_active to status
UPDATE forms
SET status = CASE
    WHEN is_active = true THEN 'active'
    WHEN status = 'published' THEN 'inactive'
    ELSE 'draft'
END;

-- Step 2: Drop the is_active column
ALTER TABLE forms DROP COLUMN IF EXISTS is_active;

-- Step 3: Drop the old unique index on is_active
DROP INDEX IF EXISTS idx_active_form;

-- Step 4: Update status column to use new values only
ALTER TABLE forms
    DROP CONSTRAINT IF EXISTS forms_status_check;

ALTER TABLE forms
    ADD CONSTRAINT forms_status_check
    CHECK (status IN ('active', 'inactive', 'draft'));

-- Step 5: Create unique partial index to ensure only one active form
CREATE UNIQUE INDEX idx_one_active_form ON forms (status) WHERE status = 'active';

-- Step 6: Add comment to explain the status column
COMMENT ON COLUMN forms.status IS 'Form status: active (visible to users), inactive (hidden but can reactivate), draft (being edited)';

-- Verify the migration
SELECT id, name, status, created_at, published_at
FROM forms
ORDER BY id;
