# Speak Up Platform - Frontend Pages Layout Plan

## Project Overview
- **Platform Name**: SpeakUp (Speak Up Platform)
- **Type**: Whistleblowing Platform
- **Architecture**: Microservices (Frontend + Backend + PostgreSQL DB)
- **Technology**: PHP (Frontend & Backend), RESTful API
- **Portals**: 2 portals (User Portal + Compliance Portal)

---

## Color Scheme & Branding
- **Primary Color**: Dark Green (#0D5249 or similar)
- **Secondary Color**: Teal/Cyan for links and highlights
- **Background**: White/Light gray
- **Accent**: Green for buttons
- **Logo**: Your Organization branding (customizable per organization)

---

## 1. USER PORTAL - Pages Layout

### 1.1 Landing Page (Home)
**File**: `index.php` or `home.php`

**Layout Components**:
- Left Panel (40% width):
  - Decorative pattern/branding (dark green with geometric lines)
  - "by SpeakUp" footer branding

- Right Panel (60% width):
  - Organization logo (centered at top)
  - Platform name: "SpeakUp"
  - "SpeakUp information" link (teal color)
  - Tagline: "Start a trusted conversation by creating a new report"
  - Primary CTA Button: "+ New report" (green, full width)
  - Secondary Button: "🔒 Log in" (white/outlined, full width)

**Functionality**:
- Navigation to language selection or login
- Info modal/page for platform information

---

### 1.2 Language Selection Page
**File**: `language-selection.php`

**Layout Components**:
- Header: "Select the language in which you want to leave your message"
- Grid Layout: 2 columns
- Language buttons (full width, green background):
  - Display format: "Language Name - Native Name"
  - Examples: "English - English", "Arabic - العربية", etc.
- Scrollable list for multiple language options
- Scrollbar on right side

**Supported Languages** (from image):
- English, Afrikaans, Albanian, Arabic, Armenian, Azeri
- Basque, Bengali, Bosnian, Bulgarian, Burmese, Cantonese
- (Add more as needed)

**Functionality**:
- Language selection affects entire platform UI
- Store language preference in session/cookie
- Redirect to report creation or login based on previous selection

---

### 1.3 Report Number & Password Creation Page
**File**: `create-credentials.php`

**Layout Components**:
- Header: "SpeakUp" (green)
- Instructions section:
  - "To keep your report safe and secure, please write down your report number and create a password."
  - "It's important to log back in later to check for a response to your report."

- Report Number Display:
  - Label: "Report number"
  - 8-digit number in individual boxes (read-only)
  - Copy button (green icon) on the right

- Password Creation Section:
  - Label: "Create a password"
  - Password input field (with requirements)
  - Password generator suggestion: "Fill generated password" with example (e.g., "IH3xP97#LmVF")
  - Refresh icon to generate new password
  - Password visibility toggle
  - Password strength indicator

- Action Button:
  - "Create password" (green button)

**Functionality**:
- Auto-generate unique 8-digit report number
- Password generator with strong password suggestions
- Copy to clipboard functionality
- Password validation (strength requirements)
- Store credentials securely (hashed password)

---

### 1.4 New Report Form Page (Multi-step)
**File**: `new-report.php` or `report-form.php`

**Layout Components**:
- Header: "New report"
- Horizontal line separator

- Form Container (centered, white card):
  - Form Title: "Before sharing your concern, please fill in the information below"

  - Form Fields (dropdown selects):
    1. "Please select the category that best defines the issue that you are raising.*"
    2. "How did you become aware of this violation?*"
    3. "Has anyone else witnessed this incident or become aware of it?*"
    4. "To your knowledge, has this concern been brought to Management's attention?*"
    5. "Do you suspect or know that a member of Legal & Compliance team is involved?*"
    6. "Do you suspect or know that a member of Senior Management is involved?*"
    7. "To your knowledge, has anyone attempted to conceal this issue or took steps to conceal it?*"

  - All fields: Placeholder "Select an option from the list"
  - Required fields marked with asterisk (*)

**Additional Pages/Sections** (Multi-step form):
- Step 2: Detailed incident description
  - Date/time of incident
  - Location
  - Detailed description textarea
  - People involved

- Step 3: Evidence upload
  - File upload functionality (documents, images, audio)
  - Multiple file support

- Step 4: Personal information (optional/anonymous)
  - Name (optional)
  - Contact information (optional)
  - Relationship to organization

- Step 5: Review and submit
  - Summary of all entered information
  - Confirmation checkbox
  - Submit button

**Functionality**:
- Form validation for required fields
- Progress indicator (step 1 of 5, etc.)
- Save draft functionality
- File upload with size/type restrictions
- Form submission via RESTful API

---

### 1.5 Submission Confirmation Page
**File**: `submission-success.php`

**Layout Components**:
- White card container (centered)

- Success Message Section:
  - "Thank you for sharing your concern." (teal color)
  - "You can expect a response within one week." (teal color)
  - "Your report number is: [08143006]" (teal color, bold number)

- Notification Section:
  - Subheading: "Never miss a reply" (bold)
  - Description: "To be notified of a reply to your report, leave your email."
  - Privacy note: "We don't share your email address with your organisation."
  - Button: "Receive notification emails" (green, full width)

- Exit Action:
  - Link: "Exit SpeakUp" (gray text)

**Functionality**:
- Display generated report number
- Optional email notification signup
- Clear session data on exit
- Option to download/print report summary

---

### 1.6 Login Page
**File**: `login.php`

**Layout Components**:
- Left Panel: Decorative branding (same as landing)
- Right Panel:
  - Logo and "SpeakUp" header
  - Form fields:
    - Report Number input (8 digits)
    - Password input (with visibility toggle)
  - "Login" button (green)
  - "Forgot report number?" link
  - "Need help?" link

**Functionality**:
- Authentication via API
- Session management
- Redirect to report status/dashboard

---

### 1.7 User Dashboard (After Login)
**File**: `user-dashboard.php`

**Layout Components**:
- Header: Report number, logout option
- Main Content:
  - Report status indicator
  - Report details (read-only view)
  - Messages/responses from compliance team
  - Message input to reply to compliance team

**Functionality**:
- View report status (Submitted, Under Review, Closed, etc.)
- Two-way messaging with compliance team
- View case history/timeline
- Upload additional evidence

---

## 2. COMPLIANCE PORTAL - Pages Layout

### 2.1 Compliance Login Page
**File**: `compliance/login.php`

**Layout Components**:
- Organization logo
- "Compliance Portal" heading
- Email/username input
- Password input
- "Login" button
- "Forgot password?" link
- Different branding/styling from user portal

**Functionality**:
- Role-based authentication (compliance team only)
- MFA support (optional)
- Session management with timeout

---

### 2.2 Compliance Dashboard
**File**: `compliance/dashboard.php`

**Layout Components**:
- Top Navigation Bar:
  - Logo and portal name
  - User profile dropdown
  - Notifications icon
  - Logout

- Sidebar Navigation:
  - Dashboard (overview)
  - All Reports
  - Assigned to Me
  - Pending Review
  - In Progress
  - Closed Reports
  - Statistics/Analytics
  - Settings
  - User Management (admin only)

- Main Content Area:
  - Statistics Cards:
    - Total reports
    - Pending reports
    - In progress
    - Closed this month
  - Recent reports table
  - Charts/graphs (reports by category, timeline)

**Functionality**:
- Overview of all whistleblowing cases
- Quick filters and search
- Real-time updates
- Export functionality

---

### 2.3 Reports List Page
**File**: `compliance/reports-list.php`

**Layout Components**:
- Header with filters:
  - Search bar (by report number, keyword)
  - Status filter dropdown
  - Category filter dropdown
  - Date range picker
  - Sort options

- Reports Table:
  - Columns:
    - Report Number
    - Submission Date
    - Category
    - Status
    - Priority/Severity
    - Assigned To
    - Last Activity
    - Actions (View, Assign, Close)
  - Pagination controls
  - Bulk actions checkbox

**Functionality**:
- Advanced filtering and search
- Sort by any column
- Bulk assignment/status update
- Export to CSV/Excel

---

### 2.4 Report Details Page
**File**: `compliance/report-details.php`

**Layout Components**:
- Header Section:
  - Report number (large, prominent)
  - Status badge
  - Priority indicator
  - Submission date/time
  - Action buttons: Assign, Change Status, Flag, Print, Export

- Tabs Navigation:
  - Overview
  - Details
  - Evidence
  - Messages
  - Timeline
  - Notes (internal)

- Overview Tab:
  - Summary of incident
  - Category and sub-category
  - Key details from form
  - Assigned investigator
  - Due date

- Details Tab:
  - All form responses
  - Incident description
  - People involved
  - Locations and dates

- Evidence Tab:
  - Uploaded files gallery
  - Download all option
  - Preview functionality

- Messages Tab:
  - Conversation thread with reporter
  - Message input with templates
  - Read receipts

- Timeline Tab:
  - Chronological activity log
  - Status changes
  - Assignments
  - Messages sent/received

- Notes Tab (Internal Only):
  - Private notes for compliance team
  - Investigation notes
  - Rich text editor

- Right Sidebar:
  - Quick actions
  - Case assignment
  - Status management
  - Tags/labels
  - Related cases

**Functionality**:
- Secure messaging with anonymous reporter
- Document management
- Case assignment workflow
- Status tracking (Submitted → Under Review → Investigating → Resolved → Closed)
- Internal collaboration tools
- Audit trail

---

### 2.5 Messaging Interface
**File**: `compliance/messages.php` (or integrated in report details)

**Layout Components**:
- Message thread (chat-style)
  - Reporter messages (anonymous, left side)
  - Compliance team messages (right side)
  - Timestamps
  - Read status indicators

- Message Composer:
  - Rich text editor
  - Template selector (common responses)
  - Attach files
  - Send button

**Functionality**:
- Real-time or near-real-time messaging
- Message templates for common responses
- File attachments
- Message history/archive

---

### 2.6 Analytics & Reports Page
**File**: `compliance/analytics.php`

**Layout Components**:
- Date range selector
- Export options (PDF, Excel)

- Charts and Graphs:
  - Reports by category (pie/bar chart)
  - Reports timeline (line graph)
  - Resolution time average
  - Reports by department/location
  - Status distribution

- Summary Tables:
  - Top categories
  - Response time metrics
  - Investigator performance

**Functionality**:
- Interactive charts
- Custom date ranges
- Export functionality
- Drill-down capabilities

---

### 2.7 User Management Page (Admin)
**File**: `compliance/user-management.php`

**Layout Components**:
- Header with "Add New User" button
- Users Table:
  - Name
  - Email
  - Role (Admin, Investigator, Viewer)
  - Status (Active/Inactive)
  - Last Login
  - Actions (Edit, Deactivate, Delete)

- User Form Modal:
  - Name, email, role selection
  - Password generation
  - Permissions/access levels

**Functionality**:
- CRUD operations for compliance users
- Role-based access control
- Activity logging
- Password management

---

### 2.8 Settings Page
**File**: `compliance/settings.php`

**Layout Components**:
- Tabs for different settings:
  - General (organization name, logo)
  - Categories (manage incident categories)
  - Email Templates
  - Notifications
  - Security
  - Integrations

**Functionality**:
- Platform configuration
- Customize categories and workflows
- Email template management
- Notification preferences

---

## 3. SHARED COMPONENTS

### 3.1 Navigation Header Component
- Logo
- Portal name
- User menu
- Notifications
- Logout

### 3.2 Footer Component
- Copyright information
- "Powered by SpeakUp" branding
- Privacy policy link
- Terms of service link
- Contact information

### 3.3 Modal Components
- Confirmation dialogs
- Information modals (SpeakUp information)
- Alert messages
- Form modals

### 3.4 Form Components
- Text inputs
- Dropdowns/selects
- Text areas
- File upload widget
- Date pickers
- Password field with generator

### 3.5 Notification Components
- Toast notifications (success, error, info, warning)
- In-app notification center

---

## 4. RESPONSIVE DESIGN CONSIDERATIONS

### Mobile Layout (< 768px)
- Single column layout
- Hamburger menu for navigation
- Stacked forms
- Touch-friendly buttons (min 44px height)
- Simplified tables (card view)

### Tablet Layout (768px - 1024px)
- Two-column layout where appropriate
- Collapsible sidebar
- Adjusted spacing

### Desktop Layout (> 1024px)
- Full layout as designed
- Fixed sidebar navigation
- Maximum content width: 1400px

---

## 5. SECURITY & PRIVACY CONSIDERATIONS

### User Portal
- No user registration required (anonymous)
- Secure report number generation
- Password hashing (bcrypt/argon2)
- HTTPS only
- No tracking cookies
- Optional email (kept separate from report)

### Compliance Portal
- Multi-factor authentication (optional)
- Role-based access control (RBAC)
- Session timeout
- IP whitelisting (optional)
- Audit logging
- Data encryption at rest and in transit

---

## 6. ACCESSIBILITY (WCAG 2.1 AA)

- Semantic HTML
- ARIA labels
- Keyboard navigation support
- Screen reader compatibility
- Color contrast ratios (4.5:1 minimum)
- Focus indicators
- Alt text for images
- Form field labels

---

## 7. INTERNATIONALIZATION (i18n)

- Multi-language support (25+ languages from image)
- RTL support for Arabic, Hebrew, etc.
- Language switcher on all pages
- Translated email templates
- Date/time localization
- Currency localization (if applicable)

---

## 8. PAGE FLOW DIAGRAMS

### User Portal Flow
```
Landing Page (index.php)
    ├─→ New Report
    │       ├─→ Language Selection (language-selection.php)
    │       ├─→ Create Credentials (create-credentials.php)
    │       ├─→ Report Form (new-report.php)
    │       └─→ Submission Success (submission-success.php)
    │
    └─→ Login (login.php)
            └─→ User Dashboard (user-dashboard.php)
                    ├─→ View Report Status
                    ├─→ Messages with Compliance
                    └─→ Upload Additional Evidence
```

### Compliance Portal Flow
```
Compliance Login (compliance/login.php)
    └─→ Dashboard (compliance/dashboard.php)
            ├─→ Reports List (compliance/reports-list.php)
            │       └─→ Report Details (compliance/report-details.php)
            │               ├─→ View Details
            │               ├─→ Messages
            │               ├─→ Evidence
            │               └─→ Timeline
            │
            ├─→ Analytics (compliance/analytics.php)
            ├─→ User Management (compliance/user-management.php)
            └─→ Settings (compliance/settings.php)
```

---

## 9. API ENDPOINTS (RESTful)

### User Portal APIs
- `POST /api/reports` - Create new report
- `POST /api/auth/login` - User login with report number
- `GET /api/reports/{reportNumber}` - Get report details
- `POST /api/reports/{reportNumber}/messages` - Send message
- `GET /api/reports/{reportNumber}/messages` - Get messages
- `POST /api/reports/{reportNumber}/evidence` - Upload evidence
- `POST /api/notifications/subscribe` - Email notification signup

### Compliance Portal APIs
- `POST /api/compliance/auth/login` - Compliance login
- `GET /api/compliance/reports` - List all reports (with filters)
- `GET /api/compliance/reports/{id}` - Get report details
- `PUT /api/compliance/reports/{id}` - Update report status
- `POST /api/compliance/reports/{id}/assign` - Assign investigator
- `POST /api/compliance/reports/{id}/messages` - Send message to reporter
- `GET /api/compliance/reports/{id}/timeline` - Get activity timeline
- `POST /api/compliance/reports/{id}/notes` - Add internal notes
- `GET /api/compliance/analytics` - Get analytics data
- `GET /api/compliance/users` - User management
- `POST /api/compliance/users` - Create user
- `PUT /api/compliance/users/{id}` - Update user
- `DELETE /api/compliance/users/{id}` - Delete user

---

## 10. DATABASE SCHEMA CONSIDERATIONS

### Key Tables (PostgreSQL)
- `reports` - Main report data
- `report_messages` - Communication thread
- `report_evidence` - Uploaded files metadata
- `report_timeline` - Activity/audit log
- `compliance_users` - Compliance team members
- `categories` - Incident categories
- `languages` - Supported languages
- `email_notifications` - Notification subscriptions
- `internal_notes` - Private compliance notes
- `settings` - Platform configuration

---

## NEXT STEPS

1. **Review this layout plan** - Provide feedback and adjustments
2. **Design mockups** - Create detailed UI/UX designs based on samples
3. **Database schema design** - Detail all tables and relationships
4. **API specification** - Complete API documentation with request/response formats
5. **Project structure** - Define folder structure and file organization
6. **Development phases** - Break down implementation into sprints

---

**Document Version**: 1.0
**Date**: 2025-10-22
**Status**: Draft - Awaiting Review
