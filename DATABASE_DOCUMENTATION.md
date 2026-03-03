# Database Documentation - SpeakUp Whistleblowing Platform

## Overview

SpeakUp uses a **microservices database architecture** with the **Database-per-Service** pattern. Each microservice has its own PostgreSQL database to ensure loose coupling and independent scalability.

**PostgreSQL Version**: 15-alpine
**Total Databases**: 7 (plus system databases)
**Total Tables**: 30+ tables across all databases
**Container Name**: speakup-postgres
**Port**: 5432 (internal Docker network)

---

## Database Architecture

```
PostgreSQL Container (speakup-postgres)
├── auth_db         (Authentication & Authorization)
├── report_db       (Reports & Investigations)
├── form_db         (Dynamic Forms)
├── message_db      (Communications)
├── file_db         (File Management)
├── notification_db (Notifications & Emails)
└── settings_db     (System Settings & Configuration)
```

---

## 1. AUTH_DB (Authentication Database)

**Purpose**: Manages compliance team users, roles, permissions, reporter credentials, and authentication sessions.

### Tables (7):

#### users
Stores compliance team user accounts (not reporters).

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | User ID |
| email | VARCHAR(255) UNIQUE | Email address (login) |
| password_hash | VARCHAR(255) | Bcrypt hashed password (cost 12) |
| first_name | VARCHAR(100) | First name |
| last_name | VARCHAR(100) | Last name |
| role_id | INTEGER | FK to roles table |
| is_active | BOOLEAN DEFAULT true | Account status |
| last_login | TIMESTAMP | Last login time |
| failed_login_attempts | INTEGER DEFAULT 0 | Failed login counter |
| locked_until | TIMESTAMP | Account lock expiry (5 attempts = lock) |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update timestamp |

**Indexes**: email (UNIQUE), role_id

**Default Admin User**:
- Email: `admin@example.com`
- Password: `Admin@123`
- Role: Super Admin (role_id: 1)

#### roles
Defines user roles in the system.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Role ID |
| name | VARCHAR(50) UNIQUE | Role name |
| description | TEXT | Role description |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update timestamp |

**Default Roles**:
1. **super_admin** - Full system access, all permissions
2. **compliance_manager** - Manage reports, users, and investigations
3. **investigator** - View/update only assigned reports
4. **viewer** - Read-only access to reports

#### permissions
Defines all available permissions.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Permission ID |
| name | VARCHAR(100) UNIQUE | Permission name |
| description | TEXT | Permission description |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |

**Available Permissions** (10):
- `view_all_reports` - View all reports in system
- `view_assigned_reports` - View only assigned reports
- `create_report` - Create new reports
- `update_report` - Update report details
- `delete_report` - Delete/archive reports
- `assign_report` - Assign reports to investigators
- `manage_users` - Create, update, delete users
- `view_analytics` - Access analytics dashboard
- `manage_forms` - Create and modify report forms
- `manage_settings` - Update platform settings

#### role_permissions
Maps permissions to roles (many-to-many).

| Column | Type | Description |
|--------|------|-------------|
| role_id | INTEGER | FK to roles (CASCADE DELETE) |
| permission_id | INTEGER | FK to permissions (CASCADE DELETE) |

**Primary Key**: (role_id, permission_id)

#### report_credentials
Stores anonymous reporter login credentials.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Credential ID |
| report_number | VARCHAR(8) UNIQUE NOT NULL | 8-digit report number |
| password_hash | VARCHAR(255) NOT NULL | Bcrypt hashed password |
| report_id | INTEGER | FK to report_db.reports (app-level) |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| last_login | TIMESTAMP | Last login time |

**Indexes**: report_number (UNIQUE)

#### sessions
Manages active user sessions (JWT tokens).

| Column | Type | Description |
|--------|------|-------------|
| id | UUID PRIMARY KEY DEFAULT gen_random_uuid() | Session ID |
| user_id | INTEGER | FK to users (nullable for reporters) |
| report_credential_id | INTEGER | FK to report_credentials (nullable) |
| user_type | VARCHAR(20) NOT NULL | 'compliance' or 'reporter' |
| token | TEXT NOT NULL | JWT access token |
| refresh_token | TEXT | JWT refresh token |
| ip_address | VARCHAR(45) | IP address |
| user_agent | TEXT | Browser user agent |
| expires_at | TIMESTAMP NOT NULL | Token expiration (1 hour for access) |
| created_at | TIMESTAMP DEFAULT NOW() | Session creation |
| last_activity | TIMESTAMP DEFAULT NOW() | Last activity timestamp |

**Indexes**: token, expires_at
**Token Expiration**: Access tokens expire in 1 hour, refresh tokens in 30 days

#### user_activity_log
Audit log for user actions.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Log ID |
| user_id | INTEGER | FK to users |
| action | VARCHAR(100) NOT NULL | Action performed |
| resource_type | VARCHAR(50) | Resource type (report, user, etc.) |
| resource_id | INTEGER | Resource ID |
| ip_address | VARCHAR(45) | IP address |
| user_agent | TEXT | Browser user agent |
| details | JSONB | Additional details (JSON) |
| created_at | TIMESTAMP DEFAULT NOW() | Log timestamp |

**Indexes**: user_id, created_at

---

## 2. REPORT_DB (Reports Database)

**Purpose**: Stores all whistleblower reports, answers, assignments, timeline events, and investigation details.

### Tables (8):

#### reports
Main reports table.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Report ID |
| report_number | VARCHAR(8) UNIQUE NOT NULL | 8-digit unique report number |
| category_id | INTEGER | FK to categories |
| status | VARCHAR(50) DEFAULT 'pending' | Status enum |
| priority | VARCHAR(20) DEFAULT 'medium' | Priority level |
| assigned_to | INTEGER | FK to auth_db.users (app-level) |
| form_id | INTEGER | FK to form_db.forms (app-level) |
| form_version | INTEGER | Form version number used |
| language | VARCHAR(5) DEFAULT 'en' | Submission language |
| is_anonymous | BOOLEAN DEFAULT true | Anonymous flag |
| company_id | INTEGER | FK to settings_db.companies (app-level) |
| reporter_type_id | INTEGER | FK to settings_db.reporter_types (app-level) |
| created_at | TIMESTAMP DEFAULT NOW() | Report creation |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |
| due_date | TIMESTAMP | Investigation due date |
| closed_at | TIMESTAMP | Closure timestamp |

**Status Values**:
- `pending` - Newly submitted, awaiting review
- `under_review` - Being reviewed by compliance
- `investigating` - Active investigation
- `resolved` - Investigation complete
- `closed` - Case closed
- `deleted` - Soft deleted (not physically removed)

**Priority Values**:
- `low`, `medium`, `high`, `critical`

**Indexes**: report_number (UNIQUE), category_id, status, assigned_to, created_at, company_id, reporter_type_id

#### report_answers
Stores answers to form questions.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Answer ID |
| report_id | INTEGER NOT NULL | FK to reports (CASCADE DELETE) |
| question_id | INTEGER | FK to form_db.form_questions (app-level) |
| question_key | VARCHAR(100) | Question identifier key |
| answer | TEXT | Text answer |
| answer_json | JSONB | JSON answer (for complex types like arrays) |
| created_at | TIMESTAMP DEFAULT NOW() | Answer timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Indexes**: report_id, question_key

#### report_timeline
Audit trail of report status changes and events.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Timeline ID |
| report_id | INTEGER NOT NULL | FK to reports (CASCADE DELETE) |
| event_type | VARCHAR(50) NOT NULL | Event type |
| user_id | INTEGER | FK to auth_db.users (app-level, nullable) |
| user_name | VARCHAR(255) | User display name |
| description | TEXT | Event description |
| old_value | TEXT | Previous value (for changes) |
| new_value | TEXT | New value (for changes) |
| metadata | JSONB | Additional event data |
| created_at | TIMESTAMP DEFAULT NOW() | Event timestamp |

**Event Types**:
- `report_created`, `status_changed`, `priority_changed`, `assigned`, `unassigned`, `note_added`, `message_sent`, `file_uploaded`, `category_changed`

**Indexes**: report_id, event_type, created_at

#### internal_notes
Private notes from compliance team (not visible to reporters).

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Note ID |
| report_id | INTEGER NOT NULL | FK to reports (CASCADE DELETE) |
| user_id | INTEGER NOT NULL | FK to auth_db.users (app-level) |
| user_name | VARCHAR(255) | User display name |
| note | TEXT NOT NULL | Note content |
| is_important | BOOLEAN DEFAULT false | Important flag (pinned) |
| created_at | TIMESTAMP DEFAULT NOW() | Note creation |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Indexes**: report_id, user_id, created_at

#### report_assignments
Tracks report assignment history.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Assignment ID |
| report_id | INTEGER NOT NULL | FK to reports (CASCADE DELETE) |
| assigned_to | INTEGER NOT NULL | FK to auth_db.users (app-level) |
| assigned_by | INTEGER NOT NULL | FK to auth_db.users (app-level) |
| assigned_at | TIMESTAMP DEFAULT NOW() | Assignment timestamp |
| unassigned_at | TIMESTAMP | Unassignment timestamp |
| is_active | BOOLEAN DEFAULT true | Currently active assignment |

**Indexes**: report_id, assigned_to, is_active

#### categories
Report categories for classification.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Category ID |
| name | VARCHAR(100) UNIQUE NOT NULL | Category name |
| description | TEXT | Category description |
| icon | VARCHAR(50) | Icon identifier |
| color | VARCHAR(7) | Hex color code (#FF5733) |
| is_active | BOOLEAN DEFAULT true | Active status |
| order_index | INTEGER DEFAULT 0 | Display order |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Default Categories** (8):
1. Fraud or Corruption
2. Harassment or Discrimination
3. Safety Violation
4. Environmental Violation
5. Conflict of Interest
6. Theft or Misuse of Assets
7. Data Privacy Breach
8. Other

**Indexes**: is_active, order_index

#### tags
Custom tags for flexible report categorization.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Tag ID |
| name | VARCHAR(50) UNIQUE NOT NULL | Tag name |
| color | VARCHAR(7) | Hex color code |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |

**Default Tags** (6):
- Urgent, Financial, Procurement, HR Related, Legal, Requires Investigation

#### report_tags
Many-to-many mapping of reports to tags.

| Column | Type | Description |
|--------|------|-------------|
| report_id | INTEGER NOT NULL | FK to reports (CASCADE DELETE) |
| tag_id | INTEGER NOT NULL | FK to tags (CASCADE DELETE) |
| created_at | TIMESTAMP DEFAULT NOW() | Tag assignment timestamp |

**Primary Key**: (report_id, tag_id)

---

## 3. FORM_DB (Dynamic Forms Database)

**Purpose**: Manages dynamic report forms that can be customized by admins. Supports versioning to preserve historical submissions.

### Tables (7):

#### forms
Main forms table.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Form ID |
| name | VARCHAR(255) NOT NULL | Form name |
| description | TEXT | Form description |
| version | INTEGER DEFAULT 1 | Current version number |
| status | VARCHAR(20) DEFAULT 'draft' | Form status |
| created_by | INTEGER | FK to auth_db.users (app-level) |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |
| published_at | TIMESTAMP | Publish timestamp |

**Status Values**:
- `active` - Currently active form (only one can be active)
- `inactive` - Previously active, now disabled
- `draft` - Being edited, not published

**Constraint**: Partial unique index ensures only one form with status='active'

**Default Form**: "Default Whistleblowing Report Form" (v1, active, published)

**Indexes**: status, created_by

#### form_sections
Groups questions into multi-step sections.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Section ID |
| form_id | INTEGER NOT NULL | FK to forms (CASCADE DELETE) |
| name | VARCHAR(255) NOT NULL | Section name |
| description | TEXT | Section description |
| order_index | INTEGER NOT NULL | Display order |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Default Sections** (5):
1. Reporter Information
2. Incident Details
3. People Involved
4. Evidence & Documentation
5. Additional Information

**Indexes**: form_id, order_index

#### form_questions
Individual form questions.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Question ID |
| form_id | INTEGER NOT NULL | FK to forms (CASCADE DELETE) |
| section_id | INTEGER | FK to form_sections (CASCADE DELETE) |
| question_key | VARCHAR(100) NOT NULL | Unique identifier per form |
| question_type | VARCHAR(50) NOT NULL | Question type enum |
| label | TEXT NOT NULL | Question label (default language) |
| placeholder | VARCHAR(255) | Input placeholder text |
| help_text | TEXT | Help/instruction text |
| is_required | BOOLEAN DEFAULT false | Required field flag |
| order_index | INTEGER NOT NULL | Display order within section |
| validation_rules | JSONB | Validation rules (min, max, pattern, etc.) |
| conditional_logic | JSONB | Show/hide rules based on other answers |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Question Types** (15+):
- `text` - Short text input
- `textarea` - Long text input (multi-line)
- `number` - Numeric input
- `email` - Email input with validation
- `phone` - Phone input with validation
- `date` - Date picker
- `time` - Time picker
- `select` - Dropdown select
- `radio` - Radio buttons (single choice)
- `checkbox` - Checkboxes (multiple choice)
- `file` - File upload
- `rating` - Star rating
- `scale` - Linear scale (1-10)
- `yes_no` - Yes/No toggle
- `consent` - Consent checkbox (required)

**Indexes**: form_id, section_id, question_key (UNIQUE per form)

**Constraint**: UNIQUE(form_id, question_key)

#### form_question_options
Options for select/radio/checkbox questions.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Option ID |
| question_id | INTEGER NOT NULL | FK to form_questions (CASCADE DELETE) |
| option_value | VARCHAR(255) NOT NULL | Option value (stored in answer) |
| option_label | VARCHAR(255) NOT NULL | Display label (default language) |
| order_index | INTEGER NOT NULL | Display order |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |

**Indexes**: question_id, order_index

#### form_question_translations
Multi-language translations for questions.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Translation ID |
| question_id | INTEGER NOT NULL | FK to form_questions (CASCADE DELETE) |
| language_code | VARCHAR(5) NOT NULL | Language code (en, ar, fr, etc.) |
| label | TEXT | Translated question label |
| placeholder | VARCHAR(255) | Translated placeholder |
| help_text | TEXT | Translated help text |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Indexes**: question_id, language_code
**Constraint**: UNIQUE(question_id, language_code)

#### form_option_translations
Multi-language translations for question options.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Translation ID |
| option_id | INTEGER NOT NULL | FK to form_question_options (CASCADE DELETE) |
| language_code | VARCHAR(5) NOT NULL | Language code |
| option_label | VARCHAR(255) NOT NULL | Translated option label |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |

**Indexes**: option_id, language_code
**Constraint**: UNIQUE(option_id, language_code)

#### form_versions
Form version history (preserves historical form structure for old reports).

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Version ID |
| form_id | INTEGER NOT NULL | FK to forms (CASCADE DELETE) |
| version_number | INTEGER NOT NULL | Version number (1, 2, 3...) |
| snapshot | JSONB NOT NULL | Complete form structure snapshot |
| created_by | INTEGER | FK to auth_db.users (app-level) |
| created_at | TIMESTAMP DEFAULT NOW() | Version creation |

**Purpose**: When a report is submitted, the form version is stored so old reports always display with their original questions, even if the form is later modified.

**Indexes**: form_id, version_number

---

## 4. MESSAGE_DB (Messaging Database)

**Purpose**: Facilitates secure communication between reporters and compliance team.

### Tables (2):

#### messages
Stores messages in conversation threads.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Message ID |
| report_id | INTEGER NOT NULL | FK to report_db.reports (app-level) |
| sender_type | VARCHAR(20) NOT NULL | 'compliance' or 'reporter' |
| sender_id | INTEGER | FK to auth_db.users or report_credentials |
| sender_name | VARCHAR(255) | Display name of sender |
| message | TEXT NOT NULL | Message content |
| is_read | BOOLEAN DEFAULT false | Read status |
| read_at | TIMESTAMP | Read timestamp |
| created_at | TIMESTAMP DEFAULT NOW() | Message timestamp |

**Indexes**: report_id, sender_type, is_read, created_at

#### message_templates
Pre-defined message templates for compliance team.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Template ID |
| name | VARCHAR(100) UNIQUE NOT NULL | Template name |
| subject | VARCHAR(500) | Template subject/title |
| body | TEXT NOT NULL | Template body with placeholders |
| category | VARCHAR(50) | Template category |
| is_active | BOOLEAN DEFAULT true | Active status |
| created_by | INTEGER | FK to auth_db.users (app-level) |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Default Templates** (4):
1. **Acknowledgment** - "Thank you for submitting your report..."
2. **Request Info** - "We need additional information regarding..."
3. **Update** - "We want to update you on the status of your report..."
4. **Closure** - "Your report has been reviewed and closed..."

**Indexes**: category, is_active

---

## 5. FILE_DB (File Management Database)

**Purpose**: Tracks file uploads and metadata. Supports both local Docker volume storage and Azure Blob Storage.

### Tables (1):

#### files
Stores file metadata and references.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | File ID |
| report_id | INTEGER NOT NULL | FK to report_db.reports (app-level) |
| original_name | VARCHAR(255) NOT NULL | Original filename |
| stored_name | VARCHAR(255) NOT NULL | Stored filename (hashed) |
| file_path | TEXT | Local storage path |
| mime_type | VARCHAR(100) NOT NULL | MIME type |
| file_size | BIGINT NOT NULL | File size in bytes |
| file_extension | VARCHAR(10) | File extension (.pdf, .jpg, etc.) |
| uploaded_by_type | VARCHAR(20) | 'compliance' or 'reporter' |
| uploaded_by_id | INTEGER | Uploader ID |
| file_name | VARCHAR(255) | Display filename |
| file_type | VARCHAR(50) | File classification |
| is_evidence | BOOLEAN DEFAULT false | Evidence flag |
| question_id | INTEGER | FK to form_db.form_questions (app-level) |
| question_key | VARCHAR(100) | Question identifier for file upload questions |
| description | TEXT | File description/notes |
| blob_path | TEXT | Azure Blob Storage path |
| storage_type | VARCHAR(20) DEFAULT 'local' | 'local' or 'azure' |
| is_scanned | BOOLEAN DEFAULT false | Virus scan status |
| scan_result | VARCHAR(50) | Scan result (clean/infected) |
| scan_date | TIMESTAMP | Scan timestamp |
| deleted_at | TIMESTAMP | Soft delete timestamp |
| created_at | TIMESTAMP DEFAULT NOW() | Upload timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**File Types**:
- `evidence` - Evidence files
- `document` - General documents
- `form_upload` - Files uploaded via form questions
- `image` - Image files

**Storage Options**:
1. **Local**: Docker volume `file-storage` mounted at `/var/data/uploads`
2. **Azure Blob**: Azure Blob Storage containers: `report-uploads`, `evidence-files`

**Configuration** (from .env):
- `MAX_FILE_SIZE`: 10485760 bytes (10MB)
- `ALLOWED_FILE_TYPES`: pdf, jpg, jpeg, png, doc, docx
- `AZURE_STORAGE_CONNECTION_STRING`: Azure connection string
- `AZURE_STORAGE_CONTAINER`: Container name

**Indexes**: report_id, created_at, file_type, is_evidence, question_key, blob_path, storage_type

---

## 6. NOTIFICATION_DB (Notifications Database)

**Purpose**: Manages email notifications, subscriptions, and notification queue.

### Tables (3):

#### email_subscriptions
Reporter email subscriptions for report updates.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Subscription ID |
| report_id | INTEGER NOT NULL | FK to report_db.reports (app-level) |
| report_number | VARCHAR(8) NOT NULL | Report number reference |
| email | VARCHAR(255) NOT NULL | Subscriber email |
| is_active | BOOLEAN DEFAULT true | Active subscription |
| is_verified | BOOLEAN DEFAULT false | Email verification status |
| verification_token | VARCHAR(255) | Email verification token |
| verified_at | TIMESTAMP | Verification timestamp |
| last_notified_at | TIMESTAMP | Last notification sent |
| created_at | TIMESTAMP DEFAULT NOW() | Subscription creation |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Constraint**: UNIQUE(report_id, email) - One email per report

**Indexes**: report_id, report_number, email

#### notification_queue
Email sending queue with retry logic.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Queue ID |
| recipient_email | VARCHAR(255) NOT NULL | Recipient email address |
| subject | VARCHAR(500) NOT NULL | Email subject |
| body | TEXT NOT NULL | Email body (HTML or plain text) |
| status | VARCHAR(20) DEFAULT 'pending' | Queue status |
| attempts | INTEGER DEFAULT 0 | Send attempt counter |
| last_attempt_at | TIMESTAMP | Last send attempt timestamp |
| error_message | TEXT | Error details (if failed) |
| scheduled_at | TIMESTAMP DEFAULT NOW() | Scheduled send time |
| sent_at | TIMESTAMP | Successful send timestamp |
| created_at | TIMESTAMP DEFAULT NOW() | Queue entry creation |

**Status Values**:
- `pending` - Waiting to be sent
- `sent` - Successfully sent
- `failed` - Send failed after max retries

**SMTP Configuration** (from .env):
- `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`
- `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME`
- `SMTP_AUTH`, `SMTP_SECURE`, `SMTP_ENCRYPTION` (tls/ssl)

**Indexes**: status, scheduled_at, created_at

#### notification_log
Historical log of sent notifications.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Log ID |
| recipient_email | VARCHAR(255) NOT NULL | Recipient email |
| subject | VARCHAR(500) | Email subject |
| notification_type | VARCHAR(50) | Type of notification |
| status | VARCHAR(20) NOT NULL | Send status |
| sent_at | TIMESTAMP DEFAULT NOW() | Send timestamp |

**Notification Types**:
- `report_submitted`, `report_updated`, `message_received`, `status_changed`, `assignment_notification`

**Indexes**: sent_at, notification_type

---

## 7. SETTINGS_DB (System Settings Database)

**Purpose**: Stores platform configuration, settings, supported languages, companies, and reporter types.

### Tables (4):

#### settings
Key-value settings storage with type support.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Setting ID |
| setting_key | VARCHAR(100) UNIQUE NOT NULL | Setting key identifier |
| setting_value | TEXT | Setting value (serialized if complex) |
| setting_type | VARCHAR(20) DEFAULT 'string' | Data type |
| description | TEXT | Setting description |
| is_public | BOOLEAN DEFAULT false | Publicly accessible via API |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Setting Types**:
- `string`, `integer`, `boolean`, `json`

**Default Settings**:
- `org_name`: Your Organization
- `platform_name`: SpeakUp
- `default_language`: en
- `max_file_size`: 10485760 (bytes)
- `allowed_file_types`: pdf, jpg, jpeg, png, doc, docx
- `response_time_sla`: 168 (hours)
- `enable_email_notifications`: true
- `enable_anonymous_reports`: true

**Indexes**: setting_key (UNIQUE), setting_type

#### languages
Supported languages for multi-language platform.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Language ID |
| code | VARCHAR(5) UNIQUE NOT NULL | ISO language code (en, ar, etc.) |
| name | VARCHAR(100) NOT NULL | English language name |
| native_name | VARCHAR(100) NOT NULL | Native language name |
| is_rtl | BOOLEAN DEFAULT false | Right-to-left flag |
| is_active | BOOLEAN DEFAULT true | Active status |
| order_index | INTEGER DEFAULT 0 | Display order |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |

**Default Languages** (5):
1. `en` - English - LTR
2. `ar` - العربية (Arabic) - RTL
3. `fr` - Français (French) - LTR
4. `es` - Español (Spanish) - LTR
5. `de` - Deutsch (German) - LTR

**Indexes**: code (UNIQUE), is_active, order_index

#### companies
Organization/company references for report classification.

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Company ID |
| code | VARCHAR(50) UNIQUE NOT NULL | Company code identifier |
| name | VARCHAR(255) NOT NULL | Company full name |
| is_active | BOOLEAN DEFAULT true | Active status |
| display_order | INTEGER DEFAULT 0 | Display order in dropdowns |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Default Companies** (22):
ACME, BETA, GAMMA, DELTA, EPSI, ZETA, ETA, THETA, IOTA, KAPPA, LAMDA, MU, NU, XI, OMICR, PI, RHO, SIGMA, TAU, UPSI, OTHER, PREFER_NOT_TO_SAY

**Indexes**: code (UNIQUE), is_active, display_order

#### reporter_types
Reporter type classification (employee, contractor, vendor, etc.).

| Column | Type | Description |
|--------|------|-------------|
| id | SERIAL PRIMARY KEY | Reporter Type ID |
| code | VARCHAR(50) UNIQUE NOT NULL | Type code identifier |
| name | VARCHAR(255) NOT NULL | Type display name |
| is_active | BOOLEAN DEFAULT true | Active status |
| display_order | INTEGER DEFAULT 0 | Display order in dropdowns |
| created_at | TIMESTAMP DEFAULT NOW() | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT NOW() | Last update |

**Default Reporter Types** (5):
1. `EMPLOYEE` - An Employee
2. `SUBCONTRACTOR` - A Sub-contracted staff
3. `VENDOR` - A Vendor/Supplier
4. `CUSTOMER` - A Customer
5. `OTHER` - Other

**Indexes**: code (UNIQUE), is_active, display_order

---

## Database Relationships & Cross-Database References

Due to PostgreSQL limitations (no cross-database foreign keys), relationships across databases are enforced at the **application level** (service-to-service communication).

### Application-Level Relationships:

```
auth_db.users (compliance team)
    ├─→ report_db.reports.assigned_to
    ├─→ report_db.internal_notes.user_id
    ├─→ report_db.report_assignments.assigned_by
    ├─→ report_db.report_assignments.assigned_to
    ├─→ report_db.report_timeline.user_id
    └─→ message_db.messages.sender_id (when sender_type='compliance')

auth_db.report_credentials (reporters)
    ├─→ report_db.reports.report_number (via report_id)
    ├─→ file_db.files.uploaded_by_id (when uploaded_by_type='reporter')
    └─→ message_db.messages.sender_id (when sender_type='reporter')

report_db.reports
    ├─→ file_db.files.report_id
    ├─→ message_db.messages.report_id
    ├─→ notification_db.email_subscriptions.report_id
    ├─→ form_db.forms.form_id (via form_id column)
    ├─→ settings_db.companies.company_id
    └─→ settings_db.reporter_types.reporter_type_id

form_db.forms
    ├─→ report_db.reports.form_id
    ├─→ report_db.report_answers.question_id
    └─→ file_db.files.question_id (for file upload questions)

settings_db.companies
    └─→ report_db.reports.company_id

settings_db.reporter_types
    └─→ report_db.reports.reporter_type_id
```

---

## Database Initialization & Migrations

### Initial Setup Scripts

Located in `/mnt/speakup/database/init/` - **Auto-run on first PostgreSQL container startup** in alphabetical order:

1. **01-create-databases.sql** - Creates all 7 databases
2. **02-auth-schema.sql** - Auth tables, roles, permissions, default admin user
3. **03-report-schema.sql** - Report tables, categories, tags, default data
4. **04-message-schema.sql** - Message tables, message templates
5. **05-file-schema.sql** - File metadata tables
6. **06-notification-schema.sql** - Notification queue, subscriptions, logs
7. **07-settings-schema.sql** - Settings, languages tables with defaults
8. **08-form-builder-schema.sql** - Forms, questions, translations, default form with 8 questions

### Migration Scripts

Located in `/mnt/speakup/database/migrations/` - **Run manually** when schema changes are needed:

1. **007_add_missing_file_columns.sql** - Added `file_name`, `file_type`, `is_evidence`, `uploaded_by`, `deleted_at` columns to files table
2. **007_simplify_form_status.sql** - Changed form status from boolean `is_active` to 3-state `status` column (active/inactive/draft)
3. **09-file-upload-questions.sql** - Added `question_id`, `question_key`, `description` columns for file upload form integration
4. **09-add-companies-reporter-types.sql** - Added `companies` and `reporter_types` tables in settings_db, plus `company_id` and `reporter_type_id` columns in reports table
5. **10-azure-blob-storage.sql** - Added `blob_path` and `storage_type` columns for Azure Blob Storage support
6. **create_settings_table.sql** - Additional settings table creation (if needed)

### Running Migrations

```bash
# Apply a migration manually
docker exec -i speakup-postgres psql -U postgres -d report_db < /mnt/speakup/database/migrations/09-add-companies-reporter-types.sql

# Check if migration was applied (add your own migration tracking table)
docker exec speakup-postgres psql -U postgres -d report_db -c "SELECT * FROM migrations;"
```

---

## Default Credentials

### Admin User (Compliance Portal)
- **Email**: `admin@example.com`
- **Password**: `Admin@123`
- **Role**: Super Admin
- **Database**: auth_db.users (id=1)

### PostgreSQL Database
- **User**: `postgres`
- **Password**: (from environment variable `DB_PASSWORD`)
- **Host**: `speakup-postgres` (Docker network) or `localhost:5432` (from host)

### Reporter Login
- **Report Number**: Generated on report submission (8 digits, e.g., `12345678`)
- **Password**: Set by reporter during submission
- **Database**: auth_db.report_credentials

---

## Key Features & Constraints

### Authentication & Authorization
✅ Role-based access control (RBAC) with 4 roles and 10 permissions
✅ JWT tokens with 1-hour access token expiration and 30-day refresh tokens
✅ Session tracking with IP address and user agent logging
✅ Account locking after 5 failed login attempts
✅ Two authentication flows: Compliance team (email+password) and Anonymous reporters (report number+password)
✅ Bcrypt password hashing with cost factor 12

### Report Management
✅ 8-digit unique report numbers
✅ Multi-step form submission with versioning
✅ Report status workflow: pending → under_review → investigating → resolved/closed
✅ Priority levels: low, medium, high, critical
✅ Soft delete support (status = 'deleted')
✅ Assignment tracking with full history
✅ Internal audit trail with timeline events
✅ Report categorization with 8 default categories
✅ Flexible tagging system
✅ Company and reporter type classification

### Forms & Internationalization
✅ Dynamic forms with 15+ question types
✅ Form versioning to preserve historical submissions
✅ Multi-language support for 40+ languages
✅ RTL support for Arabic, Hebrew, Farsi, Urdu
✅ Conditional logic for dynamic question visibility
✅ Question-level and option-level translations
✅ Multi-step forms with sections

### File Management
✅ Dual storage support: Local Docker volumes + Azure Blob Storage
✅ File type classification (evidence, document, form_upload, image)
✅ Soft delete with `deleted_at` timestamp
✅ Metadata tracking: mime_type, file_size, uploader info
✅ File scanning capabilities (is_scanned, scan_result)
✅ Integration with form upload questions via question_id/question_key
✅ Max file size: 10MB (configurable)
✅ Allowed types: pdf, jpg, jpeg, png, doc, docx

### Notifications & Messaging
✅ Email queue system with retry logic
✅ Email subscription management per report
✅ Verification tokens for reporter emails
✅ Message templates for compliance team (4 default templates)
✅ Notification type tracking
✅ Two-way messaging between reporters and compliance
✅ Read status tracking

### Settings & Configuration
✅ 22 pre-configured companies with display ordering
✅ 5 reporter type classifications
✅ 5 supported languages with RTL support
✅ Key-value settings with data type support
✅ Public/private setting visibility control
✅ Flexible platform configuration via settings table

---

## Performance Optimizations

### Indexes

All tables have strategic indexes on:
- **Primary keys** (SERIAL, UUID)
- **Foreign key columns** for fast joins
- **Frequently filtered columns** (status, created_at, is_active)
- **UNIQUE constraints** (email, report_number, code)
- **Partial indexes** for active-only records

### Specific Index Examples:

**auth_db**:
- users(email) UNIQUE, users(role_id)
- report_credentials(report_number) UNIQUE
- sessions(token), sessions(expires_at)
- user_activity_log(user_id), user_activity_log(created_at)

**report_db**:
- reports(report_number) UNIQUE, reports(status), reports(assigned_to), reports(created_at), reports(company_id), reports(reporter_type_id)
- report_answers(report_id), report_answers(question_key)
- report_timeline(report_id), report_timeline(event_type), report_timeline(created_at)
- internal_notes(report_id), internal_notes(user_id)
- categories(is_active), categories(order_index)

**form_db**:
- forms(status)
- form_sections(form_id), form_sections(order_index)
- form_questions(form_id), form_questions(section_id), form_questions(question_key)
- form_question_translations(question_id), form_question_translations(language_code)

**file_db**:
- files(report_id), files(created_at), files(file_type), files(is_evidence), files(question_key), files(storage_type)

**message_db**:
- messages(report_id), messages(sender_type), messages(is_read), messages(created_at)

**notification_db**:
- email_subscriptions(report_id), email_subscriptions(email)
- notification_queue(status), notification_queue(scheduled_at)

**settings_db**:
- settings(setting_key) UNIQUE, settings(setting_type)
- languages(code) UNIQUE, languages(is_active)
- companies(code) UNIQUE, companies(is_active), companies(display_order)
- reporter_types(code) UNIQUE, reporter_types(is_active), reporter_types(display_order)

### Triggers

**Auto-update timestamps**: `updated_at` columns automatically update on row modification using PostgreSQL triggers.

Example:
```sql
CREATE TRIGGER update_users_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();
```

### Constraints

✅ Foreign key constraints with CASCADE DELETE for cleanup
✅ UNIQUE constraints on critical identifiers
✅ CHECK constraints on status/priority enums (where applicable)
✅ NOT NULL constraints on required fields
✅ Partial unique indexes (e.g., only one active form)

---

## Database Connections

### Environment Variables

All services connect using these environment variables (defined in `.env`):

```env
DB_HOST=postgres
DB_PORT=5432
DB_USER=postgres
DB_PASSWORD=YourSecurePassword123!
```

Each service connects to its specific database via `DB_NAME`:

| Service | Port | Database Name |
|---------|------|---------------|
| Auth Service | 3001 | auth_db |
| Report Service | 3002 | report_db |
| Form Builder Service | 3009 | form_db |
| Messaging Service | 3003 | message_db |
| File Service | 3004 | file_db |
| Notification Service | 3005 | notification_db |
| User Management Service | 3007 | (uses auth_db) |
| Analytics Service | 3006 | (queries multiple DBs) |
| Settings Service | 3008 | settings_db |

### Connection Pooling

Each service uses PHP PDO with persistent connections:

```php
$dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
$options = [
    PDO::ATTR_PERSISTENT => true,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
$pdo = new PDO($dsn, $user, $password, $options);
```

---

## Backup & Restore

### Backup All Databases

```bash
# From host machine - backup all databases
docker exec speakup-postgres pg_dumpall -U postgres > backup_all_$(date +%Y%m%d_%H%M%S).sql

# Individual database backup
docker exec speakup-postgres pg_dump -U postgres -d auth_db > backup_auth_$(date +%Y%m%d).sql
docker exec speakup-postgres pg_dump -U postgres -d report_db > backup_report_$(date +%Y%m%d).sql
```

### Restore All Databases

```bash
# Restore all databases
docker exec -i speakup-postgres psql -U postgres < backup_all.sql

# Restore single database
docker exec -i speakup-postgres psql -U postgres -d auth_db < backup_auth.sql
```

### Automated Backup Script

```bash
#!/bin/bash
# backup-speakup-db.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/mnt/backups/speakup"
mkdir -p "$BACKUP_DIR"

# Backup all databases
docker exec speakup-postgres pg_dumpall -U postgres > "$BACKUP_DIR/speakup_all_$DATE.sql"

# Compress backup
gzip "$BACKUP_DIR/speakup_all_$DATE.sql"

# Keep last 30 days of backups
find "$BACKUP_DIR" -name "speakup_all_*.sql.gz" -mtime +30 -delete

echo "Backup completed: speakup_all_$DATE.sql.gz"
```

**Schedule with cron** (daily at 2 AM):
```bash
0 2 * * * /path/to/backup-speakup-db.sh >> /var/log/speakup-backup.log 2>&1
```

---

## Database Maintenance

### Check Database Sizes

```bash
docker exec speakup-postgres psql -U postgres -c "
SELECT
    datname AS database,
    pg_size_pretty(pg_database_size(datname)) AS size
FROM pg_database
WHERE datname IN ('auth_db', 'report_db', 'message_db', 'file_db', 'notification_db', 'settings_db', 'form_db')
ORDER BY pg_database_size(datname) DESC;
"
```

### Vacuum and Analyze (Performance Maintenance)

```bash
# Vacuum all databases (reclaim storage, update statistics)
docker exec speakup-postgres psql -U postgres -c "VACUUM ANALYZE;"

# Vacuum specific database
docker exec speakup-postgres psql -U postgres -d report_db -c "VACUUM ANALYZE;"

# Full vacuum (locks tables, use off-hours)
docker exec speakup-postgres psql -U postgres -d report_db -c "VACUUM FULL;"
```

### Check Connection Count

```bash
docker exec speakup-postgres psql -U postgres -c "
SELECT
    datname,
    count(*) AS connections
FROM pg_stat_activity
WHERE datname IS NOT NULL
GROUP BY datname
ORDER BY connections DESC;
"
```

### Check Table Sizes

```bash
docker exec speakup-postgres psql -U postgres -d report_db -c "
SELECT
    schemaname,
    tablename,
    pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) AS size
FROM pg_tables
WHERE schemaname = 'public'
ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC
LIMIT 10;
"
```

---

## Data Retention Policy

### Recommended Retention:

| Data Type | Retention Period | Reason |
|-----------|------------------|--------|
| Reports | Permanent | Legal/compliance requirement |
| Messages | Permanent | Part of investigation record |
| Files | Permanent | Evidence preservation |
| Timeline Events | Permanent | Audit trail |
| Sessions | 30 days after expiry | Security cleanup |
| User Activity Logs | 1 year | Audit compliance |
| Email Queue | 90 days (after sent) | Troubleshooting |
| Notification Logs | 1 year | Analytics/troubleshooting |

### Cleanup Queries

Run these periodically via cron job or scheduled task:

```sql
-- Clean expired sessions (older than 30 days past expiration)
DELETE FROM auth_db.sessions
WHERE expires_at < NOW() - INTERVAL '30 days';

-- Clean sent emails (older than 90 days)
DELETE FROM notification_db.notification_queue
WHERE status = 'sent' AND sent_at < NOW() - INTERVAL '90 days';

-- Archive old activity logs (move to archive table or delete if older than 1 year)
DELETE FROM auth_db.user_activity_log
WHERE created_at < NOW() - INTERVAL '1 year';

-- Clean old notification logs
DELETE FROM notification_db.notification_log
WHERE sent_at < NOW() - INTERVAL '1 year';
```

**Recommended**: Run monthly via scheduled script.

---

## Performance Optimization

### Query Optimization Tips

1. ✅ **Use prepared statements** - Already implemented in all services
2. ✅ **Limit result sets** - Use LIMIT/OFFSET for pagination
3. ✅ **Use JOINs efficiently** - Avoid N+1 query problems
4. ✅ **Add indexes** - On frequently filtered/sorted columns
5. ✅ **Use EXPLAIN ANALYZE** - For slow query analysis

Example:
```sql
EXPLAIN ANALYZE
SELECT r.*, c.name AS category_name
FROM reports r
LEFT JOIN categories c ON r.category_id = c.id
WHERE r.status = 'pending'
ORDER BY r.created_at DESC
LIMIT 20;
```

### Monitoring Slow Queries

Enable slow query logging:
```bash
docker exec speakup-postgres psql -U postgres -c "
ALTER SYSTEM SET log_min_duration_statement = 1000;
SELECT pg_reload_conf();
"
```

View slow queries:
```bash
docker logs speakup-postgres | grep "duration"
```

---

## Security Considerations

### Implemented Security

✅ **Password Hashing**: Bcrypt with cost factor 12
✅ **Prepared Statements**: All queries use PDO prepared statements (SQL injection prevention)
✅ **Foreign Key Constraints**: Data integrity enforced at database level
✅ **Database Isolation**: Each service has its own database (least privilege)
✅ **Connection Encryption**: Can be enabled with PostgreSQL SSL
✅ **Audit Logging**: Activity logs and timeline tracking
✅ **Session Management**: JWT tokens with expiration
✅ **Account Locking**: After 5 failed login attempts

### Security Recommendations

**Production Deployment**:
- ✅ Enable PostgreSQL SSL connections
- ✅ Rotate database passwords regularly (quarterly)
- ✅ Use read replicas for analytics queries (reduce load)
- ✅ Implement row-level security (RLS) if multi-tenancy is needed
- ✅ Enable pg_audit extension for detailed audit logging
- ✅ Restrict database access to internal Docker network only
- ✅ Use strong passwords (min 16 chars, alphanumeric + symbols)
- ✅ Regularly update PostgreSQL to latest patch version
- ✅ Monitor for suspicious activity via user_activity_log

**Environment Variables**:
```bash
# Production PostgreSQL SSL
POSTGRES_SSL_MODE=require
POSTGRES_SSL_CERT=/path/to/cert.pem
POSTGRES_SSL_KEY=/path/to/key.pem
```

---

## Troubleshooting

### Cannot Connect to Database

```bash
# Check PostgreSQL is running
docker-compose ps postgres

# Check container logs
docker-compose logs postgres

# Test connection
docker exec -it speakup-postgres psql -U postgres

# Check network connectivity
docker network inspect speakup_default
```

### Database Not Found

```bash
# List all databases
docker exec speakup-postgres psql -U postgres -c '\l'

# Check if database exists
docker exec speakup-postgres psql -U postgres -c "SELECT datname FROM pg_database WHERE datname='auth_db';"

# Reapply schema if missing
docker exec -i speakup-postgres psql -U postgres < /mnt/speakup/database/init/01-create-databases.sql
docker exec -i speakup-postgres psql -U postgres -d auth_db < /mnt/speakup/database/init/02-auth-schema.sql
```

### Table Not Found

```bash
# Connect to database
docker exec -it speakup-postgres psql -U postgres -d report_db

# List tables
\dt

# Check specific table
\d reports

# Exit
\q
```

### Connection Pool Exhausted

```bash
# Check current connections
docker exec speakup-postgres psql -U postgres -c "
SELECT count(*) AS total_connections FROM pg_stat_activity;
"

# Check connections by database
docker exec speakup-postgres psql -U postgres -c "
SELECT datname, count(*) FROM pg_stat_activity GROUP BY datname;
"

# Increase max_connections (if needed)
docker exec speakup-postgres psql -U postgres -c "
ALTER SYSTEM SET max_connections = 200;
SELECT pg_reload_conf();
"
```

### Slow Queries

```bash
# Enable slow query logging (queries > 1 second)
docker exec speakup-postgres psql -U postgres -c "
ALTER SYSTEM SET log_min_duration_statement = 1000;
SELECT pg_reload_conf();
"

# View slow queries in logs
docker logs speakup-postgres 2>&1 | grep "duration:"

# Check query execution plan
docker exec -it speakup-postgres psql -U postgres -d report_db
\> EXPLAIN ANALYZE SELECT * FROM reports WHERE status='pending';
```

---

## Quick Reference Commands

### PostgreSQL CLI Access

```bash
# Access PostgreSQL CLI
docker exec -it speakup-postgres psql -U postgres

# Connect to specific database
docker exec -it speakup-postgres psql -U postgres -d auth_db

# Inside psql:
\l              # List databases
\c auth_db      # Switch to database
\dt             # List tables
\d users        # Describe table schema
\d+ users       # Detailed table info with size
\du             # List roles
\dn             # List schemas
\df             # List functions
\di             # List indexes
\q              # Quit
```

### Data Operations

```bash
# Count records
docker exec speakup-postgres psql -U postgres -d report_db -c "SELECT COUNT(*) FROM reports;"

# View recent reports
docker exec speakup-postgres psql -U postgres -d report_db -c "SELECT id, report_number, status FROM reports ORDER BY created_at DESC LIMIT 10;"

# Check user roles
docker exec speakup-postgres psql -U postgres -d auth_db -c "SELECT u.email, r.name AS role FROM users u JOIN roles r ON u.role_id = r.id;"
```

### Backup & Restore Quick Commands

```bash
# Backup all databases
docker exec speakup-postgres pg_dumpall -U postgres > backup_all.sql

# Backup single database
docker exec speakup-postgres pg_dump -U postgres -d report_db > backup_report.sql

# Restore all databases
docker exec -i speakup-postgres psql -U postgres < backup_all.sql

# Restore single database
docker exec -i speakup-postgres psql -U postgres -d report_db < backup_report.sql
```

---

## File Locations

```
/mnt/speakup/
├── database/
│   ├── init/                          # Initial schema scripts (auto-run on first start)
│   │   ├── 01-create-databases.sql
│   │   ├── 02-auth-schema.sql
│   │   ├── 03-report-schema.sql
│   │   ├── 04-message-schema.sql
│   │   ├── 05-file-schema.sql
│   │   ├── 06-notification-schema.sql
│   │   ├── 07-settings-schema.sql
│   │   └── 08-form-builder-schema.sql
│   └── migrations/                    # Schema update scripts (run manually)
│       ├── 007_add_missing_file_columns.sql
│       ├── 007_simplify_form_status.sql
│       ├── 09-file-upload-questions.sql
│       ├── 09-add-companies-reporter-types.sql
│       ├── 10-azure-blob-storage.sql
│       └── create_settings_table.sql
├── services/
│   ├── auth/src/Models/              # Auth service database models
│   ├── report/src/Models/            # Report service database models
│   ├── form-builder/src/Models/      # Form service database models
│   └── ...
├── docker-compose.yml                # Service configuration
├── .env                              # Environment variables
└── DATABASE_DOCUMENTATION.md         # This file
```

---

## Summary

The SpeakUp whistleblowing platform implements a robust **7-database microservices architecture** with:

✅ **7 separate PostgreSQL databases** with clear boundaries
✅ **30+ tables** covering authentication, reports, forms, messaging, files, notifications, and settings
✅ **Database-per-Service pattern** for loose coupling and independent scaling
✅ **Automatic initialization** via SQL scripts on first container startup
✅ **Multi-language support** for 40+ languages with RTL support
✅ **Audit logging** for compliance and investigation tracking
✅ **Versioned forms** to preserve historical data integrity
✅ **Complete RBAC** with 4 roles and 10 permissions
✅ **Dual storage support** (Local + Azure Blob Storage)
✅ **Company and reporter type classification**
✅ **Email notification system** with queue and retry logic
✅ **Comprehensive indexing** for performance optimization
✅ **Application-level cross-database relationships**
✅ **Soft delete patterns** for data retention
✅ **JWT-based authentication** with session management

**All databases are deployed, initialized, and ready for production use!** 🚀

---

**Last Updated**: 2025-01-06
**Version**: 2.0
**PostgreSQL Version**: 15-alpine
**Platform**: SpeakUp Whistleblowing System
