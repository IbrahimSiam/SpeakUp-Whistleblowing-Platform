# Database Schema - SpeakUp Whistleblowing Platform

**Quick Reference Guide** | Version 2.0 | PostgreSQL 15-alpine

---

## 🗂️ Database Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                    SPEAKUP POSTGRES CONTAINER                   │
│                         (Port 5432)                              │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐            │
│  │  auth_db    │  │ report_db   │  │  form_db    │            │
│  │  7 tables   │  │  8 tables   │  │  7 tables   │            │
│  └─────────────┘  └─────────────┘  └─────────────┘            │
│                                                                  │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐            │
│  │ message_db  │  │  file_db    │  │settings_db  │            │
│  │  2 tables   │  │  1 table    │  │  4 tables   │            │
│  └─────────────┘  └─────────────┘  └─────────────┘            │
│                                                                  │
│  ┌─────────────────┐                                           │
│  │ notification_db │                                           │
│  │    3 tables     │                                           │
│  └─────────────────┘                                           │
│                                                                  │
│  Total: 7 Databases | 32 Tables                                │
└─────────────────────────────────────────────────────────────────┘
```

**Architecture**: Database-per-Service (Microservices Pattern)
**Services**: 9 backend services, each with dedicated database access

---

## 📊 Database Relationship Map

```
                    ┌──────────────────────────────────────┐
                    │         SETTINGS_DB                   │
                    │  • companies (22 orgs)               │
                    │  • reporter_types (5 types)          │
                    │  • languages (5 langs)               │
                    └──────────────┬───────────────────────┘
                                   │
                                   ↓ (company_id, reporter_type_id)
┌──────────────┐         ┌─────────────────┐         ┌──────────────┐
│   AUTH_DB    │         │   REPORT_DB     │         │   FORM_DB    │
│              │         │                 │         │              │
│ • users      │────────→│ • reports       │←────────│ • forms      │
│ • roles      │ (assign)│ • categories    │ (form)  │ • questions  │
│ • report_    │         │ • timeline      │         │ • sections   │
│   credentials│←────────│ • assignments   │         │ • versions   │
│ • sessions   │ (auth)  │ • internal_notes│         │              │
└──────┬───────┘         └────────┬────────┘         └──────────────┘
       │                          │
       │                          │
       │                          ↓
       │                 ┌────────────────┐
       │                 │   MESSAGE_DB   │
       │                 │ • messages     │
       │                 │ • templates    │
       │                 └────────────────┘
       │                          │
       │                          │
       │                          ↓
       │                 ┌────────────────┐
       │                 │    FILE_DB     │
       │                 │ • files        │
       │                 │   (metadata)   │
       │                 └────────────────┘
       │                          │
       │                          ↓
       │                 ┌────────────────────┐
       └────────────────→│ NOTIFICATION_DB    │
         (subscribers)   │ • email_queue      │
                         │ • subscriptions    │
                         │ • notification_log │
                         └────────────────────┘

Legend: ──→ = Application-level relationship (service-to-service)
```

---

## 1️⃣ AUTH_DB - Authentication & Authorization

**Purpose**: User management, login credentials, sessions

```
┌─────────────────────────────────────────────────────────────┐
│                         AUTH_DB                              │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  users                  roles                permissions    │
│  ├─ id (PK)            ├─ id (PK)           ├─ id (PK)     │
│  ├─ email (UNIQUE)     ├─ name              └─ name        │
│  ├─ password_hash      └─ description                      │
│  ├─ first_name                                             │
│  ├─ last_name          role_permissions (M2M)             │
│  ├─ role_id (FK)       ├─ role_id (FK)                    │
│  ├─ is_active          └─ permission_id (FK)              │
│  ├─ failed_attempts                                        │
│  └─ locked_until       report_credentials                 │
│                        ├─ id (PK)                          │
│  sessions              ├─ report_number (UNIQUE)          │
│  ├─ id (UUID PK)       ├─ password_hash                   │
│  ├─ user_id            └─ report_id                       │
│  ├─ token                                                  │
│  ├─ refresh_token      user_activity_log                  │
│  ├─ user_type          ├─ id (PK)                         │
│  ├─ expires_at         ├─ user_id (FK)                    │
│  └─ ip_address         ├─ action                          │
│                        ├─ resource_type                    │
│                        └─ created_at                       │
└─────────────────────────────────────────────────────────────┘
```

**Key Features**:
- 🔐 Bcrypt password hashing (cost: 12)
- 🔒 Account lock after 5 failed attempts
- 👥 4 Roles: super_admin, compliance_manager, investigator, viewer
- 🎫 JWT tokens: 1hr access, 30-day refresh
- 📝 10 Permissions (view, create, update, delete, assign, manage)

**Default Admin**: `admin@example.com` / `Admin@123`

---

## 2️⃣ REPORT_DB - Reports & Investigations

**Purpose**: Whistleblowing reports, answers, timeline, assignments

```
┌─────────────────────────────────────────────────────────────┐
│                        REPORT_DB                             │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  reports (Main Table)          categories                   │
│  ├─ id (PK)                    ├─ id (PK)                  │
│  ├─ report_number (UNIQUE)     ├─ name                     │
│  ├─ category_id (FK)           ├─ icon                     │
│  ├─ status                     ├─ color                    │
│  ├─ priority                   └─ is_active                │
│  ├─ assigned_to                                            │
│  ├─ form_id                    tags                        │
│  ├─ form_version               ├─ id (PK)                  │
│  ├─ company_id                 ├─ name (UNIQUE)            │
│  ├─ reporter_type_id           └─ color                    │
│  ├─ is_anonymous                                           │
│  ├─ created_at                 report_tags (M2M)          │
│  └─ closed_at                  ├─ report_id (FK)          │
│                                └─ tag_id (FK)              │
│  report_answers                                            │
│  ├─ id (PK)                    report_timeline            │
│  ├─ report_id (FK)             ├─ id (PK)                 │
│  ├─ question_key               ├─ report_id (FK)          │
│  ├─ answer (TEXT)              ├─ event_type              │
│  └─ answer_json (JSONB)        ├─ user_id                 │
│                                ├─ description              │
│  internal_notes                └─ created_at              │
│  ├─ id (PK)                                               │
│  ├─ report_id (FK)             report_assignments        │
│  ├─ user_id                    ├─ id (PK)                 │
│  ├─ note (TEXT)                ├─ report_id (FK)          │
│  └─ is_important               ├─ assigned_to             │
│                                ├─ assigned_by             │
│                                └─ is_active               │
└─────────────────────────────────────────────────────────────┘
```

**Status Flow**:
```
pending → under_review → investigating → resolved → closed
```

**Priority Levels**: low, medium, high, critical

**Default Categories** (8):
- Fraud or Corruption
- Harassment or Discrimination
- Safety Violation
- Environmental Violation
- Conflict of Interest
- Theft or Misuse of Assets
- Data Privacy Breach
- Other

---

## 3️⃣ FORM_DB - Dynamic Forms System

**Purpose**: Customizable report forms with multi-language support

```
┌─────────────────────────────────────────────────────────────┐
│                         FORM_DB                              │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  forms                         form_sections               │
│  ├─ id (PK)                    ├─ id (PK)                  │
│  ├─ name                       ├─ form_id (FK)             │
│  ├─ version                    ├─ name                     │
│  ├─ status (active/inactive)   ├─ order_index             │
│  └─ published_at               └─ description              │
│                                                             │
│  form_questions                form_question_options      │
│  ├─ id (PK)                    ├─ id (PK)                  │
│  ├─ form_id (FK)               ├─ question_id (FK)         │
│  ├─ section_id (FK)            ├─ option_value             │
│  ├─ question_key (UNIQUE)      ├─ option_label             │
│  ├─ question_type              └─ order_index              │
│  ├─ label                                                   │
│  ├─ is_required                form_question_translations  │
│  ├─ validation_rules (JSONB)   ├─ id (PK)                  │
│  └─ conditional_logic (JSONB)  ├─ question_id (FK)         │
│                                ├─ language_code            │
│  form_versions (History)       ├─ label                    │
│  ├─ id (PK)                    └─ help_text                │
│  ├─ form_id (FK)                                           │
│  ├─ version_number             form_option_translations   │
│  └─ snapshot (JSONB)           ├─ id (PK)                  │
│                                ├─ option_id (FK)           │
│                                ├─ language_code            │
│                                └─ option_label             │
└─────────────────────────────────────────────────────────────┘
```

**Question Types** (15):
- text, textarea, number, email, phone
- date, time, select, radio, checkbox
- file, rating, scale, yes_no, consent

**Multi-Language**: en, ar, fr, es, de (5 default languages, 40+ supported)

---

## 4️⃣ MESSAGE_DB - Communication System

**Purpose**: Secure messaging between reporters & compliance team

```
┌─────────────────────────────────────────────────────────────┐
│                       MESSAGE_DB                             │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  messages                                                   │
│  ├─ id (PK)                                                 │
│  ├─ report_id (FK to report_db.reports)                    │
│  ├─ sender_type (compliance/reporter)                      │
│  ├─ sender_id                                              │
│  ├─ sender_name                                            │
│  ├─ message (TEXT)                                         │
│  ├─ is_read                                                │
│  └─ created_at                                             │
│                                                              │
│  message_templates                                          │
│  ├─ id (PK)                                                 │
│  ├─ name                                                    │
│  ├─ subject                                                 │
│  ├─ body (TEXT)                                            │
│  ├─ category                                               │
│  └─ is_active                                              │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

**Default Templates** (4):
1. Acknowledgment
2. Request Information
3. Status Update
4. Case Closure

---

## 5️⃣ FILE_DB - File Management

**Purpose**: File metadata tracking (Local + Azure Blob Storage)

```
┌─────────────────────────────────────────────────────────────┐
│                         FILE_DB                              │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  files                                                      │
│  ├─ id (PK)                                                 │
│  ├─ report_id (FK to report_db.reports)                    │
│  ├─ original_name                                          │
│  ├─ stored_name                                            │
│  ├─ file_path (Local)                                      │
│  ├─ blob_path (Azure)                                      │
│  ├─ storage_type (local/azure)                            │
│  ├─ mime_type                                              │
│  ├─ file_size                                              │
│  ├─ file_type (evidence/document/form_upload/image)       │
│  ├─ is_evidence                                            │
│  ├─ question_key (for form uploads)                       │
│  ├─ uploaded_by_type                                       │
│  ├─ is_scanned                                             │
│  ├─ deleted_at (soft delete)                               │
│  └─ created_at                                             │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

**Storage**:
- 📁 Local: `/var/data/uploads` (Docker volume)
- ☁️ Azure: Blob Storage containers
- 📏 Max Size: 10MB (configurable)
- 📎 Allowed: pdf, jpg, jpeg, png, doc, docx

---

## 6️⃣ NOTIFICATION_DB - Email System

**Purpose**: Email notifications, queue, subscriptions

```
┌─────────────────────────────────────────────────────────────┐
│                    NOTIFICATION_DB                           │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  email_subscriptions                                        │
│  ├─ id (PK)                                                 │
│  ├─ report_id                                               │
│  ├─ email (UNIQUE per report)                              │
│  ├─ is_verified                                            │
│  ├─ verification_token                                     │
│  └─ last_notified_at                                       │
│                                                              │
│  notification_queue                                         │
│  ├─ id (PK)                                                 │
│  ├─ recipient_email                                         │
│  ├─ subject                                                 │
│  ├─ body (TEXT)                                            │
│  ├─ status (pending/sent/failed)                          │
│  ├─ attempts (retry counter)                               │
│  └─ sent_at                                                 │
│                                                              │
│  notification_log                                           │
│  ├─ id (PK)                                                 │
│  ├─ recipient_email                                         │
│  ├─ notification_type                                       │
│  ├─ status                                                  │
│  └─ sent_at                                                 │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

**Notification Types**:
- report_submitted, report_updated
- message_received, status_changed
- assignment_notification

---

## 7️⃣ SETTINGS_DB - Configuration

**Purpose**: Platform settings, languages, companies, reporter types

```
┌─────────────────────────────────────────────────────────────┐
│                      SETTINGS_DB                             │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  settings (Key-Value Store)                                │
│  ├─ id (PK)                                                 │
│  ├─ setting_key (UNIQUE)                                   │
│  ├─ setting_value                                          │
│  ├─ setting_type (string/integer/boolean/json)            │
│  └─ is_public                                              │
│                                                              │
│  languages                     companies                   │
│  ├─ id (PK)                    ├─ id (PK)                  │
│  ├─ code (UNIQUE)              ├─ code (UNIQUE)            │
│  ├─ name                       ├─ name                     │
│  ├─ native_name                └─ is_active                │
│  ├─ is_rtl                                                 │
│  └─ is_active                  reporter_types             │
│                                ├─ id (PK)                  │
│                                ├─ code (UNIQUE)            │
│                                ├─ name                     │
│                                └─ is_active                │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

**Languages** (5): English, Arabic (RTL), French, Spanish, German

**Companies** (22): ACME, BETA, GAMMA, DELTA, EPSI, ZETA, ETA, THETA, IOTA, KAPPA, LAMDA, MU, NU, XI, OMICR, PI, RHO, SIGMA, TAU, UPSI, OTHER, PREFER_NOT_TO_SAY

**Reporter Types** (5): EMPLOYEE, SUBCONTRACTOR, VENDOR, CUSTOMER, OTHER

---

## 🔗 Cross-Database Relationships

**Important**: PostgreSQL doesn't support cross-database foreign keys. All cross-database relationships are enforced at the **application level** (service-to-service communication).

```
┌────────────────────────────────────────────────────────────────┐
│              APPLICATION-LEVEL RELATIONSHIPS                    │
├────────────────────────────────────────────────────────────────┤
│                                                                 │
│  auth_db.users.id                                              │
│    ├──→ report_db.reports.assigned_to                         │
│    ├──→ report_db.internal_notes.user_id                      │
│    ├──→ report_db.report_assignments.assigned_by/assigned_to  │
│    └──→ report_db.report_timeline.user_id                     │
│                                                                 │
│  report_db.reports.id                                          │
│    ├──→ file_db.files.report_id                               │
│    ├──→ message_db.messages.report_id                         │
│    └──→ notification_db.email_subscriptions.report_id         │
│                                                                 │
│  form_db.forms.id                                              │
│    ├──→ report_db.reports.form_id                             │
│    └──→ file_db.files.question_id                             │
│                                                                 │
│  settings_db.companies.id                                      │
│    └──→ report_db.reports.company_id                          │
│                                                                 │
│  settings_db.reporter_types.id                                 │
│    └──→ report_db.reports.reporter_type_id                    │
│                                                                 │
└────────────────────────────────────────────────────────────────┘
```

---

## 📁 Database Files & Scripts

```
/mnt/speakup/database/
├── init/                       # Auto-run on first startup
│   ├── 01-create-databases.sql
│   ├── 02-auth-schema.sql
│   ├── 03-report-schema.sql
│   ├── 04-message-schema.sql
│   ├── 05-file-schema.sql
│   ├── 06-notification-schema.sql
│   ├── 07-settings-schema.sql
│   └── 08-form-builder-schema.sql
│
└── migrations/                 # Manual schema updates
    ├── 007_add_missing_file_columns.sql
    ├── 007_simplify_form_status.sql
    ├── 09-file-upload-questions.sql
    ├── 09-add-companies-reporter-types.sql
    └── 10-azure-blob-storage.sql
```

---

## 🚀 Quick Commands

### Access Database
```bash
# PostgreSQL CLI
docker exec -it speakup-postgres psql -U postgres

# Inside psql
\l              # List databases
\c auth_db      # Switch database
\dt             # List tables
\d users        # Table schema
```

### Backup/Restore
```bash
# Backup all
docker exec speakup-postgres pg_dumpall -U postgres > backup.sql

# Restore all
docker exec -i speakup-postgres psql -U postgres < backup.sql
```

### Check Status
```bash
# Database sizes
docker exec speakup-postgres psql -U postgres -c "
SELECT datname, pg_size_pretty(pg_database_size(datname)) AS size
FROM pg_database WHERE datname LIKE '%_db';"

# Connection count
docker exec speakup-postgres psql -U postgres -c "
SELECT datname, count(*) FROM pg_stat_activity GROUP BY datname;"
```

---

## 🔐 Security Features

✅ **Password**: Bcrypt hashing (cost 12)
✅ **SQL Injection**: PDO prepared statements
✅ **Access Control**: RBAC with 4 roles, 10 permissions
✅ **Sessions**: JWT tokens (1hr access, 30-day refresh)
✅ **Account Protection**: Lock after 5 failed attempts
✅ **Audit Trail**: Timeline events + activity logs
✅ **Data Isolation**: Separate database per service

---

## 📈 Performance Features

✅ **Indexes**: All PKs, FKs, frequently filtered columns
✅ **Connection Pooling**: PDO persistent connections
✅ **Soft Deletes**: No data loss, query performance
✅ **JSONB**: Flexible data storage with indexing
✅ **Triggers**: Auto-update timestamps

---

## 📊 Data Summary

| Database | Tables | Purpose |
|----------|--------|---------|
| **auth_db** | 7 | Users, roles, sessions, credentials |
| **report_db** | 8 | Reports, categories, timeline, notes |
| **form_db** | 7 | Forms, questions, translations, versions |
| **message_db** | 2 | Messages, templates |
| **file_db** | 1 | File metadata (local + Azure) |
| **notification_db** | 3 | Email queue, subscriptions, logs |
| **settings_db** | 4 | Settings, languages, companies, types |

**Total**: 7 databases, 32 tables, 100+ columns

---

## 🎯 Key Concepts

**Microservices Architecture**:
- Each service owns its database
- No direct cross-database queries
- Application-level relationships via APIs

**Form Versioning**:
- Reports reference specific form version
- Old reports always show original questions
- Changes don't affect historical data

**Multi-Language Support**:
- All form questions have translations
- RTL support for Arabic, Hebrew, etc.
- 40+ languages supported

**Dual Authentication**:
- Compliance: email + password
- Reporters: 8-digit report# + password

---

**Last Updated**: 2025-01-06
**PostgreSQL**: 15-alpine
**Platform**: SpeakUp Whistleblowing System
**For detailed documentation**: See `DATABASE_DOCUMENTATION.md`
