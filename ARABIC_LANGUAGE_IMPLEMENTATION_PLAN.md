# Arabic Language Implementation Plan

## Overview
This document outlines the implementation plan for adding Arabic language support to the SpeakUp whistleblowing platform using a **language-tagged forms approach**. Each language will have its own separate form created by the compliance team, stored in the same database with a `language_code` identifier.

## Approach: Language-Tagged Forms (Same Database)

### Core Concept
- Compliance team creates **separate forms for each language** (English and Arabic)
- All forms stored in the **same database** (`form_db`)
- Forms are distinguished by `language_code` field ('en', 'ar', etc.)
- One active form per language at any time
- No translation layer needed - compliance team creates native content

### Advantages
✅ **Simple to implement** - minimal code changes (just add one column)
✅ **No translation complexity** - native content creation per language
✅ **Cultural flexibility** - Arabic forms can have different questions if culturally appropriate
✅ **Easy to understand** - compliance team creates exactly what users see
✅ **Scalable** - can add Urdu, French, etc. using same pattern
✅ **Reuses existing infrastructure** - no new microservices or tables needed

---

## User Flow

### Current Flow (English Only)
1. Landing page → Language Selection
2. Language Selection → **Create Credentials**
3. Create Credentials → Report Form (English)
4. Submit Report → Success

### New Flow (English + Arabic)
1. Landing page → Language Selection
2. User selects **English** → Create Credentials (stays in English) → Report Form (English)
3. User selects **Arabic** → Create Credentials (stays in English) → Report Form (Arabic)

### Important Note: Create Credentials Page Will NOT Be Translated
**Page:** `user-portal/public/pages/create-credentials.php`

**Reason:** This page is displayed AFTER language selection but BEFORE report submission. It contains:
- Company selection dropdown
- Reporter type selection
- Password creation
- Credentials disclaimer

**Decision:** This page will remain in **English only** regardless of language selection. The Arabic translation will apply ONLY to the report form itself.

**Rationale:**
- Credential creation is a technical step that happens between language selection and form submission
- Company names and reporter types are proper nouns (unlikely to need translation)
- Simplifies implementation - focus translation effort on the actual report form
- Can be translated later if needed

---

## Implementation Details

### Phase 1: Database Changes

**File:** `database/init/08-form-builder-schema.sql` (or create migration)

```sql
-- Add language_code column to forms table
ALTER TABLE forms ADD COLUMN language_code VARCHAR(5) DEFAULT 'en';

-- Add index for performance (filtering by language + active status)
CREATE INDEX idx_forms_language_active ON forms(language_code, is_active);

-- Add comment for documentation
COMMENT ON COLUMN forms.language_code IS 'ISO 639-1 language code (en, ar, ur, etc.)';
```

**Notes:**
- `language_code` defaults to 'en' for backward compatibility with existing forms
- Index improves query performance when filtering active forms by language
- Existing English forms will automatically have `language_code = 'en'`

---

### Phase 2: Backend API Changes

#### 2.1 Update Form Model

**File:** `services/form-builder/src/Models/Form.php`

**Modify `getActive()` method to accept language parameter:**

```php
/**
 * Get active form for specific language
 *
 * @param string $languageCode ISO 639-1 language code (default: 'en')
 * @return array|null
 */
public static function getActive(string $languageCode = 'en'): ?array
{
    $db = Database::getConnection();

    $sql = "SELECT * FROM forms
            WHERE is_active = true
            AND language_code = :language_code
            ORDER BY created_at DESC
            LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->execute([':language_code' => $languageCode]);

    $result = $stmt->fetch();
    return $result ?: null;
}
```

**Add new method to get all forms filtered by language:**

```php
/**
 * Get all forms for specific language
 *
 * @param string $languageCode
 * @param array $filters Additional filters (status, is_active, etc.)
 * @return array
 */
public static function getAllByLanguage(string $languageCode, array $filters = []): array
{
    $db = Database::getConnection();

    $sql = "SELECT * FROM forms WHERE language_code = :language_code";
    $params = [':language_code' => $languageCode];

    if (!empty($filters['status'])) {
        $sql .= " AND status = :status";
        $params[':status'] = $filters['status'];
    }

    if (!empty($filters['is_active'])) {
        $sql .= " AND is_active = :is_active";
        $params[':is_active'] = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN);
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
```

**Update `create()` method to include language_code:**

```php
public static function create(array $data): ?int
{
    $db = Database::getConnection();

    $sql = "INSERT INTO forms (name, description, language_code, created_by, created_at, updated_at)
            VALUES (:name, :description, :language_code, :created_by, NOW(), NOW())
            RETURNING id";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':name' => $data['name'],
        ':description' => $data['description'] ?? null,
        ':language_code' => $data['language_code'] ?? 'en', // Default to English
        ':created_by' => $data['created_by'] ?? null,
    ]);

    $result = $stmt->fetch();
    return $result ? (int)$result['id'] : null;
}
```

#### 2.2 Update Form Service

**File:** `services/form-builder/src/Services/FormService.php`

**Modify `getActiveFormStructure()` to accept language:**

```php
/**
 * Get active form structure for specific language
 *
 * @param string $languageCode ISO 639-1 language code
 * @return array|null
 */
public function getActiveFormStructure(string $languageCode = 'en'): ?array
{
    $form = Form::getActive($languageCode);
    if (!$form) {
        return null;
    }

    return $this->getFormStructure($form['id']);
}
```

#### 2.3 Update Form Controller

**File:** `services/form-builder/src/Controllers/FormController.php`

**Modify `getActive()` to accept language query parameter:**

```php
/**
 * Get active form (with optional language filter)
 * GET /api/forms/active?language=ar
 */
public function getActive(Request $request, Response $response): Response
{
    try {
        // Get language from query parameter (default to English)
        $queryParams = $request->getQueryParams();
        $languageCode = $queryParams['language'] ?? 'en';

        // Validate language code (basic validation)
        if (!in_array($languageCode, ['en', 'ar', 'ur'])) {
            $languageCode = 'en'; // Fallback to English for invalid codes
        }

        $form = $this->formService->getActiveFormStructure($languageCode);

        if (!$form) {
            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'No active form found for language: ' . $languageCode,
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(404);
        }

        $payload = json_encode([
            'success' => true,
            'data' => [
                'form' => $form,
                'language' => $languageCode,
            ],
        ]);

        $response->getBody()->write($payload);
        return $response->withHeader('Content-Type', 'application/json');

    } catch (\Exception $e) {
        error_log('Error getting active form: ' . $e->getMessage());

        $payload = json_encode([
            'success' => false,
            'error' => [
                'message' => 'Failed to retrieve active form',
            ],
        ]);

        $response->getBody()->write($payload);
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(500);
    }
}

/**
 * Create new form
 * POST /api/forms
 */
public function create(Request $request, Response $response): Response
{
    try {
        $data = $request->getParsedBody();

        // Validate required fields
        if (empty($data['name'])) {
            $payload = json_encode([
                'success' => false,
                'error' => [
                    'message' => 'Form name is required',
                ],
            ]);

            $response->getBody()->write($payload);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(400);
        }

        // Include language_code in form creation
        $formData = [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'language_code' => $data['language_code'] ?? 'en',
            'created_by' => $request->getAttribute('user_id'),
        ];

        $formId = $this->formService->createForm($formData);

        if (!$formId) {
            throw new \Exception('Failed to create form');
        }

        $payload = json_encode([
            'success' => true,
            'data' => [
                'id' => $formId,
                'message' => 'Form created successfully',
            ],
        ]);

        $response->getBody()->write($payload);
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);

    } catch (\Exception $e) {
        error_log('Error creating form: ' . $e->getMessage());

        $payload = json_encode([
            'success' => false,
            'error' => [
                'message' => 'Failed to create form',
            ],
        ]);

        $response->getBody()->write($payload);
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(500);
    }
}
```

---

### Phase 3: Frontend Changes

#### 3.1 Update User Portal API Helper

**File:** `user-portal/includes/api.php`

**Modify `getActiveForm()` to pass language:**

```php
/**
 * Get active form from Form Builder Service
 *
 * @param string $language Language code from session
 * @return array API response
 */
function getActiveForm($language = 'en') {
    $url = FORM_BUILDER_SERVICE_URL . '/api/forms/active?language=' . urlencode($language);
    return apiRequest($url, 'GET');
}
```

#### 3.2 Update Report Form Page

**File:** `user-portal/public/pages/report-form.php`

**Modify to pass language when fetching form:**

```php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

if (!isset($_SESSION['report_number'])) {
    header('Location: /pages/language-selection.php');
    exit;
}

// Get selected language from session (default to English)
$selectedLanguage = $_SESSION['language'] ?? 'en';

$error = null;
$form = getActiveForm($selectedLanguage); // Pass language to API

// ... rest of the code remains the same
```

#### 3.3 Enable Arabic in Language Selection

**File:** `user-portal/public/pages/language-selection.php`

**Change Arabic from disabled to enabled:**

```php
<?php
require_once __DIR__ . '/../../config/config.php';

// List of supported languages
$languages = [
    ['code' => 'en', 'name' => 'English', 'native' => 'English', 'enabled' => true],
    ['code' => 'ar', 'name' => 'Arabic', 'native' => 'العربية', 'enabled' => true], // Changed to true
    ['code' => 'ur', 'name' => 'Urdu', 'native' => 'اردو', 'enabled' => false],
];

// ... rest remains the same
```

---

### Phase 4: Compliance Portal Changes

#### 4.1 Update Forms List Page

**File:** `compliance-portal/public/pages/forms.php`

**Add language display and filter:**

```php
// Near the top, add language filter logic
$languageFilter = $_GET['language'] ?? 'all'; // 'all', 'en', 'ar'

// When fetching forms, display language badge
foreach ($forms as $form) {
    $languageBadge = match($form['language_code']) {
        'en' => '<span class="badge badge-primary">English</span>',
        'ar' => '<span class="badge badge-success">العربية (Arabic)</span>',
        default => '<span class="badge badge-secondary">' . $form['language_code'] . '</span>',
    };

    echo '<td>' . $languageBadge . '</td>';
}

// Add filter dropdown in the UI
?>
<div class="form-group">
    <label>Filter by Language:</label>
    <select onchange="window.location.href='?language=' + this.value">
        <option value="all" <?= $languageFilter === 'all' ? 'selected' : '' ?>>All Languages</option>
        <option value="en" <?= $languageFilter === 'en' ? 'selected' : '' ?>>English Only</option>
        <option value="ar" <?= $languageFilter === 'ar' ? 'selected' : '' ?>>Arabic Only</option>
    </select>
</div>
```

#### 4.2 Update Form Creation/Edit Page

**File:** `compliance-portal/public/pages/form-builder.php` (or wherever forms are created)

**Add language selection dropdown:**

```php
<!-- Add this field in the form creation/edit form -->
<div class="form-group">
    <label class="form-label">
        Form Language <span class="required">*</span>
    </label>
    <select name="language_code" class="form-input" required>
        <option value="en" <?= ($form['language_code'] ?? 'en') === 'en' ? 'selected' : '' ?>>
            English
        </option>
        <option value="ar" <?= ($form['language_code'] ?? '') === 'ar' ? 'selected' : '' ?>>
            العربية (Arabic)
        </option>
    </select>
    <div class="form-help">
        Select the language in which this form will be displayed to users.
    </div>
</div>
```

**When submitting form creation:**

```php
// Include language_code in the form data sent to API
$formData = [
    'name' => $_POST['name'],
    'description' => $_POST['description'],
    'language_code' => $_POST['language_code'] ?? 'en', // Include language
];

// Send to Form Builder API
$result = createForm($formData);
```

---

### Phase 5: Optional Enhancements

#### 5.1 Static UI Text Translation (Minimal)

Create a simple translation array for static UI elements on the report form page.

**File:** `user-portal/lang/translations.php`

```php
<?php

return [
    'en' => [
        // Page titles
        'page_title' => 'Submit Your Report',
        'page_subtitle' => 'Your Voice. Our Commitment',
        'form_intro' => 'Before sharing your concern, please fill in the information below.',

        // Buttons
        'submit_button' => 'Submit Report',
        'next_button' => 'Next',
        'back_button' => 'Back',
        'cancel_button' => 'Cancel',

        // Messages
        'required_field' => 'This field is required',
        'success_message' => 'Your report has been submitted successfully',
        'error_message' => 'Failed to submit report. Please try again.',

        // Form fields
        'file_upload' => 'Upload File',
        'file_upload_help' => 'Maximum file size: 10MB',
    ],

    'ar' => [
        // Page titles
        'page_title' => 'قدم تقريرك',
        'page_subtitle' => 'صوتك. التزامنا',
        'form_intro' => 'قبل مشاركة مخاوفك، يرجى ملء المعلومات أدناه.',

        // Buttons
        'submit_button' => 'إرسال التقرير',
        'next_button' => 'التالي',
        'back_button' => 'رجوع',
        'cancel_button' => 'إلغاء',

        // Messages
        'required_field' => 'هذا الحقل مطلوب',
        'success_message' => 'تم إرسال تقريرك بنجاح',
        'error_message' => 'فشل إرسال التقرير. يرجى المحاولة مرة أخرى.',

        // Form fields
        'file_upload' => 'تحميل ملف',
        'file_upload_help' => 'الحد الأقصى لحجم الملف: 10 ميجابايت',
    ],
];
```

**Usage in report-form.php:**

```php
<?php
// Load translations
$translations = require_once __DIR__ . '/../../lang/translations.php';
$lang = $_SESSION['language'] ?? 'en';
$t = $translations[$lang] ?? $translations['en'];

// Use in HTML
?>
<h1><?= $t['page_title'] ?></h1>
<h2><?= $t['page_subtitle'] ?></h2>
<button type="submit"><?= $t['submit_button'] ?></button>
```

#### 5.2 RTL Support for Arabic (Optional)

**File:** `user-portal/public/css/style.css` (or create separate `rtl.css`)

```css
/* RTL Support for Arabic */
html[lang="ar"] {
    direction: rtl;
    text-align: right;
}

html[lang="ar"] .form-label {
    text-align: right;
}

html[lang="ar"] .form-input {
    text-align: right;
}

html[lang="ar"] .btn {
    text-align: center;
}

/* Flip margins/padding for RTL */
html[lang="ar"] .form-group {
    margin-left: 0;
    margin-right: 0;
}
```

**Update header.php to include lang attribute:**

```php
<?php
$lang = $_SESSION['language'] ?? 'en';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <!-- ... -->
</head>
```

---

## Pages NOT Translated (Out of Scope)

The following pages will remain in **English only** for this implementation:

1. **`create-credentials.php`** - Credential creation page (as discussed)
2. **Landing page** - Initial welcome page
3. **Success page** - Post-submission confirmation
4. **Login page** - Reporter login with report number
5. **All Compliance Portal pages** - Admin interface remains English

**Rationale:**
- Focus translation effort on the core report form (highest user impact)
- These pages contain technical/administrative content
- Can be translated in future phases if needed

---

## Implementation Checklist

### Database
- [ ] Add `language_code` column to `forms` table
- [ ] Create index on `(language_code, is_active)`
- [ ] Update existing forms to have `language_code = 'en'`
- [ ] Run migration on production database

### Backend (Form Builder Service)
- [ ] Update `Form::getActive()` to accept language parameter
- [ ] Update `Form::create()` to include language_code
- [ ] Add `Form::getAllByLanguage()` method
- [ ] Update `FormService::getActiveFormStructure()` to accept language
- [ ] Update `FormController::getActive()` to read language from query params
- [ ] Update `FormController::create()` to save language_code
- [ ] Test API endpoints with language parameter
- [ ] Restart form-builder service

### Frontend (User Portal)
- [ ] Update `api.php::getActiveForm()` to pass language parameter
- [ ] Update `report-form.php` to pass session language to API
- [ ] Enable Arabic in `language-selection.php`
- [ ] Create `lang/translations.php` for static UI text (optional)
- [ ] Add RTL CSS support (optional)
- [ ] Test language selection flow

### Compliance Portal
- [ ] Add language dropdown to form creation page
- [ ] Add language badge display in forms list
- [ ] Add language filter to forms list
- [ ] Update form creation API call to include language_code
- [ ] Test creating English and Arabic forms

### Testing
- [ ] Test creating English form in compliance portal
- [ ] Test creating Arabic form in compliance portal
- [ ] Test activating one English form and one Arabic form
- [ ] Test user selects English → sees English form
- [ ] Test user selects Arabic → sees Arabic form
- [ ] Test submitting report in English
- [ ] Test submitting report in Arabic
- [ ] Verify reports display correct language in admin panel
- [ ] Test edge cases (no active form for language, invalid language code)

### Deployment
- [ ] Run database migration on production
- [ ] Deploy form-builder service changes
- [ ] Deploy user portal changes
- [ ] Deploy compliance portal changes
- [ ] Create initial Arabic form in production
- [ ] Smoke test on production

---

## Testing Scenarios

### Scenario 1: English User Journey
1. User visits landing page
2. Selects "English"
3. Redirected to create-credentials.php (English)
4. Creates credentials
5. Sees report form in **English**
6. Submits report successfully

### Scenario 2: Arabic User Journey
1. User visits landing page
2. Selects "العربية (Arabic)"
3. Redirected to create-credentials.php (English - not translated)
4. Creates credentials
5. Sees report form in **Arabic**
6. Submits report successfully

### Scenario 3: Compliance Team Creates Arabic Form
1. Admin logs into compliance portal
2. Goes to Forms page
3. Clicks "Create New Form"
4. Selects "Language: Arabic"
5. Enters form name in Arabic
6. Adds sections and questions in Arabic
7. Sets form as active
8. Verifies Arabic form appears for Arabic-speaking users

### Scenario 4: Multiple Active Forms
1. Admin activates one English form
2. Admin activates one Arabic form
3. English users see only English form
4. Arabic users see only Arabic form
5. Both forms work independently

---

## Rollback Plan

If issues occur after deployment:

1. **Disable Arabic in language selection:**
   - Set `enabled => false` for Arabic in `language-selection.php`
   - Users will only see English option

2. **Deactivate Arabic forms:**
   - In compliance portal, set Arabic forms to inactive
   - Fallback to English form for all users

3. **Database rollback:**
   ```sql
   -- If needed, remove language_code column
   ALTER TABLE forms DROP COLUMN language_code;
   ```

---

## Future Enhancements (Out of Scope for Initial Release)

1. **Full RTL Support** - Complete right-to-left layout for Arabic
2. **Translate Create Credentials Page** - Add translations for credential creation flow
3. **Translate Success/Error Pages** - Post-submission pages
4. **Add More Languages** - Urdu, French, Spanish, etc.
5. **Translation Management UI** - Allow compliance team to manage static translations
6. **Language-Specific Validation** - Different validation rules per language
7. **Reporting by Language** - Analytics dashboard filtered by language
8. **Auto-Detection** - Detect user's browser language and pre-select

---

## Timeline Estimate

| Phase | Tasks | Estimated Time |
|-------|-------|----------------|
| **Phase 1** | Database changes | 1 hour |
| **Phase 2** | Backend API changes | 3-4 hours |
| **Phase 3** | Frontend changes | 2-3 hours |
| **Phase 4** | Compliance portal changes | 2-3 hours |
| **Phase 5** | Optional enhancements (translations, RTL) | 2-4 hours |
| **Testing** | All scenarios | 2-3 hours |
| **Total** | | **12-18 hours** |

---

## Success Criteria

✅ Compliance team can create forms in English and Arabic
✅ Forms are stored in same database with language_code field
✅ User selects Arabic → sees Arabic form
✅ User selects English → sees English form
✅ Only one active form per language at a time
✅ Reports are submitted successfully in both languages
✅ Create-credentials page remains in English (as intended)
✅ No breaking changes to existing English forms/reports

---

## Notes and Considerations

1. **No Translation Layer** - This approach does NOT use translation tables. Each form is created natively in its target language.

2. **Compliance Team Responsibility** - The compliance team is responsible for creating accurate, culturally appropriate forms in each language.

3. **Data Consistency** - Since forms can differ between languages, reporting/analytics may need language-aware filtering.

4. **Language Code Validation** - Consider adding a `languages` table in the future to validate language codes against a whitelist.

5. **Form Versioning** - Existing form versioning applies per language (each language's forms are versioned independently).

6. **Scalability** - This approach scales well: adding French means creating a French form with `language_code = 'fr'` and enabling it in language selection.

---

## Questions and Decisions

| Question | Decision |
|----------|----------|
| Should create-credentials.php be translated? | **No** - remains English only |
| Should we use RTL layout for Arabic? | **Optional** - Phase 5 enhancement |
| How many active forms per language? | **One** - only one active form per language code |
| Should we translate error messages? | **Optional** - can use English initially |
| Should we validate language codes? | **Yes** - basic validation in API (en, ar, ur only) |

---

## Contact and Support

For questions or issues during implementation:
- Review this document
- Check existing Form Builder Service code
- Refer to `CLAUDE.md` for architecture details
- Test changes in Docker environment before production deployment

---

**Document Version:** 1.0
**Last Updated:** 2025-11-11
**Status:** Ready for Review
