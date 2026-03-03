# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

SpeakUp is a comprehensive whistleblowing platform built with microservices architecture using PHP 8.2+, PostgreSQL, and Docker. The platform allows anonymous whistleblowers to submit reports through a public portal, while compliance teams manage and investigate reports through a separate administrative portal.

## Architecture

### Microservices Structure (Database-per-Service Pattern)

The system follows a microservices architecture where each service has its own database schema in PostgreSQL:

**Backend Services** (PHP 8.2+ with Slim Framework)
- **Auth Service** (Port 3001): Authentication for compliance team + anonymous reporters
- **Report Service** (Port 3002): CRUD operations for reports and report answers
- **Form Builder Service** (Port 3009): Dynamic form management (admins can modify report questions)
- **Messaging Service** (Port 3003): Communication between reporters and compliance team
- **File Service** (Port 3004): File uploads/downloads with metadata management
- **Notification Service** (Port 3005): Email notifications via PHPMailer
- **Analytics Service** (Port 3006): Dashboard statistics and report analytics
- **User Management Service** (Port 3007): CRUD for compliance team users
- **Settings Service** (Port 3008): Platform configuration and settings

**Frontend Services** (PHP server-side rendering)
- **User Portal** (Port 8080): Public interface for anonymous whistleblowers
- **Compliance Portal** (Port 8081): Internal interface for compliance teams

**Infrastructure**
- **PostgreSQL** (Port 5432): Separate database per service
- **Docker & Docker Compose**: All services are containerized

### Communication Pattern

Services use **direct service-to-service communication** (no API Gateway). Each service exposes its own REST API endpoints. Frontend portals make direct HTTP requests to backend services using environment variables for service URLs (e.g., `AUTH_SERVICE_URL=http://auth-service:3001`).

### Database Architecture

Each microservice has its own PostgreSQL database:
- `auth_db`: Users, roles, permissions, sessions, report credentials
- `report_db`: Reports, report answers, categories, tags, assignments, timeline
- `form_db`: Dynamic forms, questions, sections, translations
- `message_db`: Messages between reporters and compliance team
- `file_db`: File metadata (actual files stored in Docker volume)
- `notification_db`: Email queue and notification logs
- `settings_db`: Platform settings and languages

## Common Development Commands

### Docker Operations

```bash
# Start all services
docker-compose up -d

# Stop all services
docker-compose down

# View logs for specific service
docker-compose logs -f auth-service
docker-compose logs -f report-service

# Restart a specific service
docker-compose restart auth-service

# Rebuild a service after code changes
docker-compose build auth-service
docker-compose up -d auth-service

# Check service status
docker-compose ps

# Access PostgreSQL
docker exec -it speakup-postgres psql -U postgres
# Inside psql:
\c auth_db          # Connect to specific database
\dt                 # List tables
\d users            # Describe table schema
\q                  # Quit
```

### Service Development

```bash
# Install PHP dependencies for a service
cd services/auth
composer install

# Run tests for a service
docker-compose exec auth-service composer test

# Access a service container shell
docker exec -it speakup-auth-service sh
```

### Database Operations

```bash
# Backup all databases
docker exec speakup-postgres pg_dumpall -U postgres > backup.sql

# Restore databases
docker exec -i speakup-postgres psql -U postgres < backup.sql

# Run database initialization scripts
# Scripts in database/init/ run automatically on first container start
```

## Key Architectural Decisions

### Authentication & Authorization

**Two Authentication Flows:**
1. **Compliance Team**: Traditional email + password login, JWT tokens with role-based access control
2. **Anonymous Reporters**: Report number (8 digits) + password, JWT with report-specific access

**JWT Implementation:**
- Access tokens: 1 hour expiration
- Refresh tokens: 30 days expiration
- JWT secret stored in environment variable
- Token validation handled by AuthMiddleware in each service

**RBAC Roles:**
- `super_admin`: Full system access
- `compliance_manager`: Manage reports and users
- `investigator`: View/update assigned reports only
- `viewer`: Read-only access

### Dynamic Form System

The Form Builder Service allows compliance admins to modify report questions without code changes. This is critical for the platform's flexibility:

- Forms are versioned - when a report is submitted, it references the specific form version used
- Old reports always display with their original questions, even if the form changes later
- Supports 15+ question types (text, textarea, select, radio, checkbox, file upload, etc.)
- Multi-language translations for questions and options
- Conditional logic for showing/hiding questions based on answers

### Security Features

- Bcrypt password hashing (cost factor 12)
- Failed login attempt tracking with account locking after 5 attempts
- Session management with token expiration
- Anonymous reporting preserves reporter identity
- Audit logging via `report_timeline` and `user_activity_log`
- CORS middleware in each service for cross-origin requests

### Service Structure Pattern

Each backend service follows this structure:
```
service-name/
├── Dockerfile
├── composer.json
├── public/
│   └── index.php           # Entry point with Slim app initialization
├── src/
│   ├── Controllers/        # Request handlers (business logic)
│   ├── Models/            # Database operations (CRUD)
│   ├── Services/          # Business logic layer
│   ├── Middleware/        # Auth, CORS, validation
│   ├── Database/          # PDO connection manager
│   └── routes.php         # API route definitions
├── config/
│   └── config.php         # Service configuration
└── tests/                 # PHPUnit tests
```

## PDF Export Implementation

**Current Implementation**: Browser-based PDF generation
- Location: `compliance-portal/public/pages/export-pdf.php`
- Method: HTML with print styles + auto-triggered browser print dialog
- No external PDF library currently used (TCPDF, mPDF, Dompdf)
- Generates formatted HTML with embedded logo (base64), report details, messages, and internal notes
- User saves as PDF via browser's "Save as PDF" option

**To upgrade to server-side PDF generation:**
```bash
# Option 1: Install TCPDF
composer require tecnickcom/tcpdf

# Option 2: Install mPDF
composer require mpdf/mpdf

# Option 3: Install Dompdf
composer require dompdf/dompdf
```

Then modify `export-pdf.php` to use the library instead of HTML output.

## Important File Locations

### Configuration Files
- `/.env`: Environment variables (DB credentials, JWT secret, SMTP config)
- `/docker-compose.yml`: Service orchestration
- `/database/init/*.sql`: Database initialization scripts (run on first startup)

### Documentation
- `/README.md`: Quick start guide and API endpoints
- `/MICROSERVICES_ARCHITECTURE_PLAN.md`: Detailed architecture specification
- `/FORM_BUILDER_SERVICE_PLAN.md`: Dynamic forms specification
- `/FRONTEND_PAGES_LAYOUT_PLAN.md`: UI/UX specifications
- `/PROJECT_SUMMARY.md`: Complete project overview
- `/IMPLEMENTATION_STATUS.md`: Development progress tracker

### Frontend Pages
- User Portal: `/user-portal/public/pages/`
- Compliance Portal: `/compliance-portal/public/pages/`
- Shared includes: `/compliance-portal/includes/` (auth-check.php, api.php, sidebar.php)

### Service Entry Points
Each service has: `services/{service-name}/public/index.php`

## API Response Format

All services follow a consistent JSON response format:

**Success:**
```json
{
  "success": true,
  "data": { ... },
  "meta": {
    "timestamp": "2025-10-23T10:30:00Z"
  }
}
```

**Error:**
```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "Human readable message",
    "details": { ... }
  },
  "meta": {
    "timestamp": "2025-10-23T10:30:00Z"
  }
}
```

## Working with Services

### Adding a New Endpoint

1. Define route in `src/routes.php`:
```php
$app->post('/api/resource', [ResourceController::class, 'create']);
```

2. Create controller method in `src/Controllers/ResourceController.php`:
```php
public function create(Request $request, Response $response): Response
{
    $data = $request->getParsedBody();
    // Validation
    // Call model/service
    // Return JSON response
}
```

3. Add model method in `src/Models/Resource.php` if needed
4. Restart the service: `docker-compose restart service-name`

### Testing API Endpoints

Services communicate internally via Docker network. For external testing:
```bash
# Get JWT token first
TOKEN=$(curl -s -X POST http://localhost:3001/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"Admin@123"}' \
  | jq -r '.data.token')

# Use token in subsequent requests
curl -X GET http://localhost:3002/api/reports \
  -H "Authorization: Bearer $TOKEN"
```

## Default Credentials

**Compliance Portal:**
- Email: `admin@example.com`
- Password: `Admin@123`
- Role: Super Admin

**Reporter Login:**
- Report Number: Generated on report submission (8 digits)
- Password: Set by reporter during submission

## Troubleshooting

### Service Won't Start
```bash
# Check logs
docker-compose logs service-name

# Common issues:
# - Database not ready: Wait for postgres health check
# - Port conflict: Change port in docker-compose.yml
# - Missing dependencies: Run composer install in service directory
```

### Database Connection Errors
- Verify environment variables in `.env` match docker-compose.yml
- Ensure PostgreSQL container is healthy: `docker-compose ps`
- Check database exists: `docker exec -it speakup-postgres psql -U postgres -l`

### CORS Issues
- Each service has CorsMiddleware in `src/Middleware/CorsMiddleware.php`
- Verify middleware is added to Slim app in `public/index.php`
- Check allowed origins in CORS configuration

## Multi-language Support

The platform supports 40+ languages via database-driven translations:
- Language selection on user portal landing page
- Form questions and options have translations in `form_question_translations` and `form_option_translations` tables
- Supported languages stored in `settings_db.languages` table
- RTL support for Arabic, Hebrew, Farsi, Urdu

## Development Status

**Completed:**
- Complete database schemas for all services
- Auth Service backend (models, services, JWT)
- Docker infrastructure
- Visual mockups for both portals
- Architecture documentation

**In Progress:**
- Backend service controllers and routes
- Frontend portal implementation
- Integration between services

**Pending:**
- End-to-end testing
- Production deployment configuration
- Security audit
- Performance optimization

## Code Standards

- Follow PSR-12 PHP coding standards
- Use type hints for all method parameters and return types
- All database queries use prepared statements (PDO)
- Password hashing with bcrypt, cost factor 12
- JWT tokens for authentication (avoid sessions where possible)
- Log all errors with appropriate context
- Input validation on both client and server side
