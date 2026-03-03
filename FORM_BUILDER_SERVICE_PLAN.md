# Form Builder Service - Dynamic Report Questions

## Overview
This service allows compliance admins to create, modify, and manage report form questions dynamically without code changes. The report form will be generated based on the admin's configuration.

---

## 1. Form Builder Service (NEW)

### Purpose
Manage dynamic form questions and form structure for whistleblowing reports.

### Responsibilities
- CRUD operations for form questions
- Question ordering and grouping
- Question types management (text, dropdown, radio, checkbox, file upload, etc.)
- Conditional logic for questions
- Form versioning (track changes over time)
- Multi-language support for questions
- Form templates

### API Endpoints

```
GET    /api/forms                              - Get all forms
GET    /api/forms/{id}                         - Get specific form
POST   /api/forms                              - Create new form
PUT    /api/forms/{id}                         - Update form
DELETE /api/forms/{id}                         - Delete form
POST   /api/forms/{id}/publish                 - Publish form (make active)
POST   /api/forms/{id}/duplicate               - Duplicate form

GET    /api/forms/{formId}/questions           - Get all questions in form
POST   /api/forms/{formId}/questions           - Add question to form
PUT    /api/forms/{formId}/questions/{id}      - Update question
DELETE /api/forms/{formId}/questions/{id}      - Delete question
PATCH  /api/forms/{formId}/questions/reorder   - Reorder questions

GET    /api/forms/{formId}/sections            - Get form sections/pages
POST   /api/forms/{formId}/sections            - Add section
PUT    /api/forms/{formId}/sections/{id}       - Update section
DELETE /api/forms/{formId}/sections/{id}       - Delete section

GET    /api/forms/active                       - Get currently active form
GET    /api/forms/{formId}/preview             - Preview form
GET    /api/forms/{formId}/versions            - Get form version history
```

### Technology
- **PHP**: 8.2+ (Slim Framework or Laravel)
- **Port**: 3009
- **Database**: `form_db` (PostgreSQL)

---

## 2. Database Schema for Form Builder

### Tables Structure

#### **forms** table
Stores form metadata and versions.

```sql
CREATE TABLE forms (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    version INTEGER DEFAULT 1,
    is_active BOOLEAN DEFAULT false,
    status VARCHAR(50) DEFAULT 'draft', -- draft, published, archived
    created_by INTEGER REFERENCES users(id),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    published_at TIMESTAMP
);

-- Only one form can be active at a time
CREATE UNIQUE INDEX idx_active_form ON forms(is_active) WHERE is_active = true;
```

#### **form_sections** table
Organize questions into sections/pages (multi-step forms).

```sql
CREATE TABLE form_sections (
    id SERIAL PRIMARY KEY,
    form_id INTEGER REFERENCES forms(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    order_index INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_form_sections_form_id ON form_sections(form_id);
```

#### **form_questions** table
Store individual questions.

```sql
CREATE TABLE form_questions (
    id SERIAL PRIMARY KEY,
    form_id INTEGER REFERENCES forms(id) ON DELETE CASCADE,
    section_id INTEGER REFERENCES form_sections(id) ON DELETE CASCADE,
    question_key VARCHAR(100) NOT NULL, -- Unique identifier for the question
    question_type VARCHAR(50) NOT NULL, -- text, textarea, select, radio, checkbox, file, date, etc.
    label TEXT NOT NULL, -- Question text (in default language)
    placeholder TEXT,
    help_text TEXT, -- Additional help/instructions
    is_required BOOLEAN DEFAULT false,
    order_index INTEGER NOT NULL,
    validation_rules JSON, -- e.g., {"min_length": 10, "max_length": 500}
    conditional_logic JSON, -- Show/hide based on other answers
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),

    UNIQUE(form_id, question_key)
);

CREATE INDEX idx_form_questions_form_id ON form_questions(form_id);
CREATE INDEX idx_form_questions_section_id ON form_questions(section_id);
```

#### **form_question_options** table
For questions with predefined options (dropdown, radio, checkbox).

```sql
CREATE TABLE form_question_options (
    id SERIAL PRIMARY KEY,
    question_id INTEGER REFERENCES form_questions(id) ON DELETE CASCADE,
    option_value VARCHAR(255) NOT NULL,
    option_label TEXT NOT NULL, -- Display text
    order_index INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_question_options_question_id ON form_question_options(question_id);
```

#### **form_question_translations** table
Multi-language support for questions.

```sql
CREATE TABLE form_question_translations (
    id SERIAL PRIMARY KEY,
    question_id INTEGER REFERENCES form_questions(id) ON DELETE CASCADE,
    language_code VARCHAR(10) NOT NULL, -- en, ar, fr, etc.
    label TEXT NOT NULL,
    placeholder TEXT,
    help_text TEXT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),

    UNIQUE(question_id, language_code)
);

CREATE INDEX idx_question_translations_question_id ON form_question_translations(question_id);
```

#### **form_option_translations** table
Multi-language support for options.

```sql
CREATE TABLE form_option_translations (
    id SERIAL PRIMARY KEY,
    option_id INTEGER REFERENCES form_question_options(id) ON DELETE CASCADE,
    language_code VARCHAR(10) NOT NULL,
    option_label TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT NOW(),

    UNIQUE(option_id, language_code)
);
```

---

## 3. Question Types Supported

### Basic Types
1. **text** - Single line text input
2. **textarea** - Multi-line text input
3. **email** - Email input with validation
4. **number** - Numeric input
5. **phone** - Phone number input
6. **date** - Date picker
7. **time** - Time picker
8. **datetime** - Date and time picker

### Choice Types
9. **select** - Dropdown selection (single choice)
10. **radio** - Radio buttons (single choice)
11. **checkbox** - Checkboxes (multiple choice)
12. **multiselect** - Multi-select dropdown

### File Types
13. **file** - Single file upload
14. **files** - Multiple file uploads

### Special Types
15. **heading** - Section heading (not a question)
16. **paragraph** - Informational text (not a question)
17. **divider** - Visual separator

---

## 4. Validation Rules (JSON Format)

Example validation rules stored in `validation_rules` column:

```json
{
  "required": true,
  "min_length": 10,
  "max_length": 500,
  "pattern": "^[A-Za-z0-9]+$",
  "min_value": 0,
  "max_value": 100,
  "allowed_extensions": ["pdf", "jpg", "png"],
  "max_file_size": 5242880,
  "custom_error_message": "Please provide a detailed description"
}
```

---

## 5. Conditional Logic (JSON Format)

Show/hide questions based on previous answers:

```json
{
  "show_if": {
    "question_key": "management_involved",
    "operator": "equals",
    "value": "yes"
  }
}
```

**Supported operators**:
- `equals`
- `not_equals`
- `contains`
- `greater_than`
- `less_than`
- `is_empty`
- `is_not_empty`

**Complex conditions** (AND/OR):
```json
{
  "show_if": {
    "operator": "AND",
    "conditions": [
      {
        "question_key": "category",
        "operator": "equals",
        "value": "fraud"
      },
      {
        "question_key": "amount",
        "operator": "greater_than",
        "value": 10000
      }
    ]
  }
}
```

---

## 6. Updated Report Service

### Changes to Report Service

The Report Service needs to be updated to handle dynamic forms.

#### New Endpoints

```
GET    /api/reports/form                       - Get active report form
POST   /api/reports/validate                   - Validate report data against form
```

#### Updated report_answers table

Instead of hardcoded questions, store answers dynamically:

```sql
CREATE TABLE report_answers (
    id SERIAL PRIMARY KEY,
    report_id INTEGER REFERENCES reports(id) ON DELETE CASCADE,
    question_id INTEGER REFERENCES form_questions(id),
    question_key VARCHAR(100) NOT NULL,
    answer TEXT, -- Store as JSON for complex answers
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_report_answers_report_id ON report_answers(report_id);
CREATE INDEX idx_report_answers_question_id ON report_answers(question_id);
```

#### Store form version with report

Update `reports` table to track which form version was used:

```sql
ALTER TABLE reports ADD COLUMN form_id INTEGER REFERENCES forms(id);
ALTER TABLE reports ADD COLUMN form_version INTEGER;
```

---

## 7. Form Builder UI - Compliance Portal

### New Page: Form Builder Interface

Create a visual form builder for admins.

#### Features:

1. **Form Management**
   - List all forms
   - Create new form
   - Edit existing form
   - Duplicate form
   - Delete form
   - Publish/Activate form
   - Version history

2. **Form Designer** (Drag & Drop)
   - Add questions from question type palette
   - Drag to reorder questions
   - Group questions into sections
   - Set question properties (label, type, required, etc.)
   - Add validation rules
   - Set conditional logic
   - Multi-language editor

3. **Form Preview**
   - Live preview of form
   - Test form submission
   - Preview in different languages

4. **Form Settings**
   - Form name and description
   - Success message
   - Email notifications
   - Submission limits

---

## 8. Visual Mockup - Form Builder Interface

Let me create a mockup for the form builder interface:

```
┌─────────────────────────────────────────────────────────────────┐
│  SpeakUp - Form Builder                           [Save] [Publish] │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌─────────────────┐  ┌────────────────────────────────────┐  │
│  │ Question Types  │  │  Form Preview                       │  │
│  ├─────────────────┤  ├────────────────────────────────────┤  │
│  │                 │  │                                     │  │
│  │ 📝 Text Input   │  │  Section 1: Basic Information      │  │
│  │ 📄 Text Area    │  │  ─────────────────────────────────  │  │
│  │ ▼  Dropdown     │  │                                     │  │
│  │ ○  Radio        │  │  Q1: Category *                     │  │
│  │ ☑  Checkbox     │  │  [Select category...        ▼]     │  │
│  │ 📧 Email        │  │                                     │  │
│  │ 📅 Date         │  │  Q2: Description *                  │  │
│  │ 📎 File Upload  │  │  [Text area...]                    │  │
│  │ ──  Divider     │  │                                     │  │
│  │                 │  │  [+ Add Question]                   │  │
│  └─────────────────┘  │                                     │  │
│                       │  Section 2: Details                 │  │
│  ┌─────────────────┐  │  ─────────────────────────────────  │  │
│  │ Form Structure  │  │                                     │  │
│  ├─────────────────┤  │  Q3: Witnesses? *                   │  │
│  │                 │  │  ○ Yes  ○ No                        │  │
│  │ Section 1       │  │                                     │  │
│  │  ├─ Question 1  │  │  [+ Add Section]                    │  │
│  │  ├─ Question 2  │  │                                     │  │
│  │  └─ Question 3  │  └────────────────────────────────────┘  │
│  │                 │                                          │
│  │ Section 2       │  ┌────────────────────────────────────┐  │
│  │  ├─ Question 4  │  │  Question Properties               │  │
│  │  └─ Question 5  │  ├────────────────────────────────────┤  │
│  │                 │  │                                     │  │
│  │ [+ Add Section] │  │  Label: [Category            ]     │  │
│  │                 │  │  Type:  [Dropdown           ▼]     │  │
│  └─────────────────┘  │  Required: ☑                       │  │
│                       │                                     │  │
│                       │  Options:                           │  │
│                       │  • Fraud                [Edit] [×]  │  │
│                       │  • Harassment          [Edit] [×]  │  │
│                       │  • Safety              [Edit] [×]  │  │
│                       │  [+ Add Option]                     │  │
│                       │                                     │  │
│                       │  Conditional Logic:                 │  │
│                       │  [ ] Show only if...               │  │
│                       │                                     │  │
│                       │  Validation:                        │  │
│                       │  Min length: [  ]  Max: [  ]       │  │
│                       │                                     │  │
│                       │  [Save Question]                    │  │
│                       └────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 9. Implementation Flow

### Admin Creates/Edits Form:

1. Admin logs into Compliance Portal
2. Goes to **Form Builder** section
3. Creates new form or edits existing
4. Adds/removes/modifies questions using drag-and-drop
5. Sets question properties (type, validation, conditional logic)
6. Adds translations for multiple languages
7. Previews form
8. Publishes form (makes it active)

### User Submits Report:

1. User Portal requests active form: `GET /api/forms/active`
2. Form Builder Service returns form structure with all questions
3. User Portal renders form dynamically based on structure
4. User fills out form
5. Frontend validates based on validation rules
6. User submits form
7. Report Service validates again and stores answers with `form_id` and `form_version`

### Compliance Views Report:

1. Report is displayed with questions and answers from the form version used at submission time
2. Even if form changes later, old reports show original questions

---

## 10. Updated Microservices Architecture

### New Service Added:

**Form Builder Service** (Port 3009)
- Manages dynamic form questions
- Handles form versioning
- Supports multi-language forms

### Updated Services:

**Report Service** (Port 3002)
- Now fetches form structure from Form Builder Service
- Validates submissions against dynamic form
- Stores form version with each report

**Settings Service** (Port 3008)
- Form Builder is now separate, Settings handles other configurations

---

## 11. API Communication Flow

### Create Report Flow:

```
User Portal
    │
    ├─→ GET /api/forms/active (Form Builder Service)
    │   └─→ Returns form structure
    │
    ├─→ User fills form
    │
    └─→ POST /api/reports (Report Service)
        ├─→ Validates against form structure
        ├─→ Stores report with form_id and version
        └─→ Returns report number
```

### View Report Flow:

```
Compliance Portal
    │
    └─→ GET /api/reports/{id} (Report Service)
        ├─→ Gets report data
        ├─→ Gets form structure from form_id/version
        │   └─→ GET /api/forms/{formId} (Form Builder Service)
        └─→ Returns report with questions and answers
```

---

## 12. Example Form JSON Response

When User Portal requests the active form:

```json
{
  "success": true,
  "data": {
    "form": {
      "id": 1,
      "name": "Whistleblowing Report Form",
      "version": 2,
      "sections": [
        {
          "id": 1,
          "name": "Basic Information",
          "description": "Please provide basic details about the incident",
          "order": 1,
          "questions": [
            {
              "id": 1,
              "key": "category",
              "type": "select",
              "label": "Please select the category that best defines the issue",
              "placeholder": "Select an option",
              "required": true,
              "options": [
                {
                  "value": "fraud",
                  "label": "Fraud or Corruption"
                },
                {
                  "value": "harassment",
                  "label": "Harassment or Discrimination"
                },
                {
                  "value": "safety",
                  "label": "Safety Violation"
                }
              ],
              "validation": {
                "required": true
              },
              "order": 1
            },
            {
              "id": 2,
              "key": "description",
              "type": "textarea",
              "label": "Please describe the incident in detail",
              "placeholder": "Provide as much detail as possible",
              "help_text": "Include dates, locations, and people involved",
              "required": true,
              "validation": {
                "required": true,
                "min_length": 50,
                "max_length": 2000
              },
              "order": 2
            }
          ]
        },
        {
          "id": 2,
          "name": "Additional Details",
          "order": 2,
          "questions": [
            {
              "id": 3,
              "key": "witnesses",
              "type": "radio",
              "label": "Were there any witnesses?",
              "required": true,
              "options": [
                {"value": "yes", "label": "Yes"},
                {"value": "no", "label": "No"},
                {"value": "unknown", "label": "I don't know"}
              ],
              "order": 1
            },
            {
              "id": 4,
              "key": "witness_names",
              "type": "textarea",
              "label": "Please provide witness names",
              "required": false,
              "conditional_logic": {
                "show_if": {
                  "question_key": "witnesses",
                  "operator": "equals",
                  "value": "yes"
                }
              },
              "order": 2
            }
          ]
        }
      ]
    }
  }
}
```

---

## 13. Folder Structure Updates

```
services/
│
├── form-builder/                    # NEW SERVICE
│   ├── Dockerfile
│   ├── public/
│   │   └── index.php
│   ├── src/
│   │   ├── Controllers/
│   │   │   ├── FormController.php
│   │   │   ├── QuestionController.php
│   │   │   ├── SectionController.php
│   │   │   └── ValidationController.php
│   │   ├── Models/
│   │   │   ├── Form.php
│   │   │   ├── FormSection.php
│   │   │   ├── FormQuestion.php
│   │   │   └── QuestionOption.php
│   │   ├── Services/
│   │   │   ├── FormService.php
│   │   │   ├── QuestionService.php
│   │   │   ├── ValidationService.php
│   │   │   └── FormVersionService.php
│   │   └── routes.php
│   ├── config/
│   ├── tests/
│   └── composer.json
```

---

## 14. Docker Compose Update

Add the new service to `docker-compose.yml`:

```yaml
  form-builder-service:
    build: ./services/form-builder
    ports:
      - "3009:3009"
    environment:
      - DB_HOST=postgres
      - DB_NAME=form_db
      - DB_USER=postgres
      - DB_PASSWORD=secret
    depends_on:
      - postgres
```

---

## 15. Compliance Portal - New Pages

### Add these pages to Compliance Portal:

1. **Form Builder Dashboard** (`form-builder/dashboard.php`)
   - List all forms
   - Create new form
   - Edit/Delete forms
   - Form statistics

2. **Form Designer** (`form-builder/designer.php`)
   - Drag-and-drop form builder
   - Question properties panel
   - Form preview
   - Save/Publish buttons

3. **Form Settings** (`form-builder/settings.php`)
   - Form metadata
   - Success messages
   - Notification settings

4. **Form Versions** (`form-builder/versions.php`)
   - View form history
   - Compare versions
   - Restore previous versions

---

## 16. Benefits of This Approach

✅ **No Code Changes**: Admins can modify forms without developers
✅ **Version Control**: Track all form changes over time
✅ **Historical Accuracy**: Old reports show original questions
✅ **Multi-language**: Easy to add translations
✅ **Flexible**: Support for complex conditional logic
✅ **Validation**: Built-in validation rules
✅ **User-Friendly**: Drag-and-drop interface for admins

---

## Next Steps

1. ✅ Review Form Builder Service design
2. ⬜ Approve database schema
3. ⬜ Create detailed mockups for Form Builder UI
4. ⬜ Implement Form Builder Service
5. ⬜ Update Report Service to use dynamic forms
6. ⬜ Build Form Builder UI in Compliance Portal
7. ⬜ Create default form as seed data

---

**Document Version**: 1.0
**Date**: 2025-10-22
**Status**: Draft - Awaiting Review
