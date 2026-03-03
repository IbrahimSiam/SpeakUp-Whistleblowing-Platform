# Speak Up Platform - Microservices Architecture Plan

## Table of Contents
1. [Architecture Overview](#architecture-overview)
2. [Microservices Breakdown](#microservices-breakdown)
3. [Technology Stack](#technology-stack)
4. [Service Communication](#service-communication)
5. [Database Architecture](#database-architecture)
6. [Service Communication (Direct Communication - No API Gateway)](#6-service-communication-direct-communication---no-api-gateway)
7. [Security & Authentication](#security--authentication)
8. [Deployment Architecture](#deployment-architecture)
9. [Folder Structure](#folder-structure)
10. [Development Workflow](#development-workflow)

---

## 1. Architecture Overview

### High-Level Architecture Diagram

```
    ┌────────────────┐                 ┌────────────────┐
    │  User Portal   │                 │  Compliance    │
    │  (Port 8080)   │                 │  Portal        │
    │  - PHP         │                 │  (Port 8081)   │
    │  - HTML/CSS/JS │                 │  - PHP         │
    └───────┬────────┘                 └────────┬───────┘
            │                                   │
            │     Direct Service Communication  │
            │                                   │
            └─────────┬───────────┬─────────────┘
                      │           │
         ┌────────────┼───────────┼────────────┐
         │            │           │            │
    ┌────▼─────┐ ┌───▼──────┐ ┌──▼──────┐ ┌──▼──────┐
    │ Auth     │ │ Report   │ │Messaging│ │ File    │
    │ Service  │ │ Service  │ │ Service │ │ Service │
    │ :3001    │ │ :3002    │ │ :3003   │ │ :3004   │
    └────┬─────┘ └─────┬────┘ └────┬────┘ └────┬────┘
         │            │            │            │
    ┌────▼─────┐ ┌───▼──────┐ ┌──▼──────┐ ┌──▼──────┐
    │Notific.  │ │Analytics │ │UserMgmt │ │Settings │
    │Service   │ │ Service  │ │ Service │ │ Service │
    │ :3005    │ │ :3006    │ │ :3007   │ │ :3008   │
    └────┬─────┘ └─────┬────┘ └────┬────┘ └────┬────┘
         │            │            │            │
         │       ┌────▼────┐       │            │
         │       │  Form   │       │            │
         │       │ Builder │       │            │
         │       │ :3009   │       │            │
         │       └────┬────┘       │            │
         │            │            │            │
    ┌────▼────────────▼────────────▼────────────▼────┐
    │          PostgreSQL Database (Port 5432)       │
    │  ┌────────┐ ┌────────┐ ┌────────┐ ┌─────────┐│
    │  │Auth DB │ │Report  │ │Message │ │ File DB ││
    │  │        │ │  DB    │ │  DB    │ │         ││
    │  └────────┘ └────────┘ └────────┘ └─────────┘│
    │  ┌────────┐ ┌────────┐ ┌────────┐ ┌─────────┐│
    │  │Notif DB│ │Settings│ │Form DB │ │(Others) ││
    │  │        │ │  DB    │ │        │ │         ││
    │  └────────┘ └────────┘ └────────┘ └─────────┘│
    └────────────────────────┬───────────────────────┘
                             │
                    ┌────────▼─────────┐
                    │  File Storage    │
                    │  (Local/S3)      │
                    └──────────────────┘
```

### Microservices Benefits
- **Scalability**: Each service can scale independently
- **Maintainability**: Easier to update and maintain individual services
- **Fault Isolation**: Issues in one service don't affect others
- **Technology Flexibility**: Can use different tech stacks per service
- **Team Autonomy**: Different teams can work on different services

---

## 2. Microservices Breakdown

### 2.1 Frontend Services

#### A. User Portal Service
**Purpose**: Public-facing interface for whistleblowers

**Responsibilities**:
- Serve landing page, forms, and user dashboard
- Handle language selection and localization
- Manage anonymous user sessions
- Display report status and communications

**Technology**: PHP (frontend templates), HTML/CSS/JavaScript

**Port**: 8080

**Dependencies**: Auth Service, Report Service, Messaging Service

---

#### B. Compliance Portal Service
**Purpose**: Internal interface for compliance team

**Responsibilities**:
- Serve compliance dashboard and analytics
- Handle report management interface
- User management for compliance team
- Settings and configuration interface

**Technology**: PHP (frontend templates), HTML/CSS/JavaScript

**Port**: 8081

**Dependencies**: Auth Service, Report Service, Messaging Service, Analytics Service

---

### 2.2 Backend Services (RESTful APIs)

#### A. Auth Service
**Purpose**: Handle all authentication and authorization

**Responsibilities**:
- User authentication (compliance team login)
- Anonymous reporter authentication (report number + password)
- Session management
- Token generation (JWT)
- Password hashing and validation
- Role-based access control (RBAC)

**API Endpoints**:
```
POST   /api/auth/login              - User/Compliance login
POST   /api/auth/logout             - Logout
POST   /api/auth/validate-token     - Validate JWT token
POST   /api/auth/refresh-token      - Refresh JWT token
POST   /api/auth/create-credentials - Generate report number & hash password
GET    /api/auth/user               - Get current user info
```

**Technology**: PHP (Slim Framework or Laravel)

**Port**: 3001

**Database**: `auth_db` (PostgreSQL)

**Tables**:
- `users` - Compliance team users
- `sessions` - Active sessions
- `report_credentials` - Report numbers and hashed passwords
- `roles` - User roles
- `permissions` - Role permissions

---

#### B. Report Service
**Purpose**: Manage all report-related operations

**Responsibilities**:
- Create new reports
- Update report status
- Assign reports to investigators
- Retrieve report details
- Search and filter reports
- Report categorization
- Timeline/audit logging

**API Endpoints**:
```
POST   /api/reports                 - Create new report
GET    /api/reports                 - List all reports (with filters)
GET    /api/reports/{id}            - Get report details
PUT    /api/reports/{id}            - Update report
DELETE /api/reports/{id}            - Delete report (soft delete)
PATCH  /api/reports/{id}/status     - Update report status
PATCH  /api/reports/{id}/assign     - Assign report to user
GET    /api/reports/{id}/timeline   - Get report timeline
POST   /api/reports/{id}/notes      - Add internal note
GET    /api/reports/{id}/notes      - Get internal notes
GET    /api/reports/categories      - Get all categories
```

**Technology**: PHP (Slim Framework or Laravel)

**Port**: 3002

**Database**: `report_db` (PostgreSQL)

**Tables**:
- `reports` - Main report data
- `report_details` - Additional report information
- `categories` - Report categories
- `report_timeline` - Activity log
- `internal_notes` - Compliance team notes
- `report_assignments` - Assignment tracking

---

#### C. Messaging Service
**Purpose**: Handle communication between reporters and compliance team

**Responsibilities**:
- Send messages from compliance to reporter
- Receive messages from reporter
- Store message history
- Mark messages as read
- Support for message templates
- Real-time notifications (optional)

**API Endpoints**:
```
POST   /api/messages                         - Send message
GET    /api/messages/report/{reportId}      - Get all messages for report
GET    /api/messages/{id}                   - Get message details
PATCH  /api/messages/{id}/read              - Mark as read
GET    /api/messages/templates              - Get message templates
POST   /api/messages/templates              - Create template
```

**Technology**: PHP (Slim Framework or Laravel)

**Port**: 3003

**Database**: `message_db` (PostgreSQL)

**Tables**:
- `messages` - All messages
- `message_templates` - Predefined templates
- `message_read_status` - Read receipts

---

#### D. File Service
**Purpose**: Handle file uploads and downloads

**Responsibilities**:
- Upload evidence files
- Download files securely
- File validation (type, size)
- Virus scanning (optional)
- File metadata management
- Thumbnail generation for images

**API Endpoints**:
```
POST   /api/files/upload                    - Upload file
GET    /api/files/{id}                      - Download file
GET    /api/files/report/{reportId}         - Get all files for report
DELETE /api/files/{id}                      - Delete file
GET    /api/files/{id}/metadata             - Get file metadata
```

**Technology**: PHP (Slim Framework or Laravel)

**Port**: 3004

**Database**: `file_db` (PostgreSQL)

**Tables**:
- `files` - File metadata
- `file_scans` - Virus scan results

**Storage**: Local filesystem or S3-compatible storage

---

#### E. Notification Service
**Purpose**: Handle email and in-app notifications

**Responsibilities**:
- Send email notifications
- Email subscription management
- In-app notification management
- Notification preferences
- Email templates

**API Endpoints**:
```
POST   /api/notifications/email              - Send email
POST   /api/notifications/subscribe          - Subscribe to notifications
DELETE /api/notifications/unsubscribe        - Unsubscribe
GET    /api/notifications/preferences        - Get notification preferences
PUT    /api/notifications/preferences        - Update preferences
```

**Technology**: PHP (with PHPMailer or similar)

**Port**: 3005

**Database**: `notification_db` (PostgreSQL)

**Tables**:
- `email_subscriptions` - Email notification subscriptions
- `notification_queue` - Pending notifications
- `notification_log` - Sent notifications

---

#### F. Analytics Service
**Purpose**: Generate reports and analytics

**Responsibilities**:
- Generate statistics
- Create charts and graphs data
- Export reports (PDF, Excel)
- Dashboard metrics
- Trend analysis

**API Endpoints**:
```
GET    /api/analytics/dashboard             - Dashboard stats
GET    /api/analytics/reports-by-category   - Reports by category
GET    /api/analytics/reports-by-status     - Reports by status
GET    /api/analytics/timeline              - Reports over time
GET    /api/analytics/response-times        - Average response times
POST   /api/analytics/export                - Export data
```

**Technology**: PHP (with charting libraries)

**Port**: 3006

**Database**: Reads from all databases

**Tables**: Read-only access to other service databases

---

#### G. User Management Service
**Purpose**: Manage compliance team users

**Responsibilities**:
- CRUD operations for compliance users
- Role assignment
- Permission management
- User activity tracking

**API Endpoints**:
```
POST   /api/users                           - Create user
GET    /api/users                           - List all users
GET    /api/users/{id}                      - Get user details
PUT    /api/users/{id}                      - Update user
DELETE /api/users/{id}                      - Delete user
PATCH  /api/users/{id}/activate             - Activate user
PATCH  /api/users/{id}/deactivate           - Deactivate user
GET    /api/users/{id}/activity             - User activity log
```

**Technology**: PHP (Slim Framework or Laravel)

**Port**: 3007

**Database**: `auth_db` (PostgreSQL) - shared with Auth Service

**Tables**:
- `users`
- `roles`
- `permissions`
- `user_activity_log`

---

#### H. Settings Service
**Purpose**: Manage platform configuration

**Responsibilities**:
- Organization settings
- Category management
- Language settings
- Email template management
- System configuration

**API Endpoints**:
```
GET    /api/settings                        - Get all settings
PUT    /api/settings                        - Update settings
GET    /api/settings/categories             - Get categories
POST   /api/settings/categories             - Create category
PUT    /api/settings/categories/{id}        - Update category
DELETE /api/settings/categories/{id}        - Delete category
```

**Technology**: PHP (Slim Framework or Laravel)

**Port**: 3008

**Database**: `settings_db` (PostgreSQL)

**Tables**:
- `settings` - Platform settings
- `categories` - Report categories
- `email_templates` - Email templates
- `languages` - Supported languages

---

## 3. Technology Stack

### Frontend
- **PHP**: 8.2+ (server-side rendering)
- **HTML5/CSS3**: Responsive layouts
- **JavaScript**: Vanilla JS or lightweight framework (Alpine.js)
- **Bootstrap 5** or **Tailwind CSS**: UI framework

### Backend (API Services)
- **PHP**: 8.2+
- **Framework Options**:
  - **Slim Framework 4**: Lightweight, perfect for microservices
  - **Laravel 11**: Full-featured (if needed)
  - **Lumen**: Laravel micro-framework
- **PSR Standards**: PSR-7, PSR-15, PSR-17

### Database
- **PostgreSQL 15+**: Primary database
- **Database Per Service Pattern**: Each service has its own schema/database

### API Gateway
- **Nginx**: Reverse proxy and load balancer
- **PHP Routing**: Custom gateway or API Platform

### Authentication
- **JWT (JSON Web Tokens)**: For API authentication
- **bcrypt/Argon2**: Password hashing

### File Storage
- **Local Filesystem**: Initial implementation
- **AWS S3** or **Azure Blob Storage**: Future scaling option

### Email
- **PHPMailer**: Email sending
- **SMTP**: Email server

### Caching (Optional)
- **Redis**: Session storage, caching
- **APCu**: PHP opcode cache

### Message Queue (Optional)
- **RabbitMQ** or **Redis Queue**: For async operations

### Logging
- **Monolog**: PHP logging library
- **ELK Stack** (Elasticsearch, Logstack, Kibana): Centralized logging

### Monitoring
- **Prometheus**: Metrics collection
- **Grafana**: Visualization
- **Sentry**: Error tracking

---

## 4. Service Communication

### Communication Patterns

#### A. Synchronous Communication (REST APIs)
- Frontend services call backend services via REST APIs
- Backend services can call each other via REST
- Uses HTTP/HTTPS protocol

**Example**:
```
User Portal → API Gateway → Report Service → Database
```

#### B. Asynchronous Communication (Optional)
- Use message queues for non-critical operations
- Email sending, notifications, analytics updates

**Example**:
```
Report Service → RabbitMQ → Notification Service
```

### API Standards

#### Request Format
```json
{
  "data": {
    "field1": "value1",
    "field2": "value2"
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00Z"
  }
}
```

#### Response Format (Success)
```json
{
  "success": true,
  "data": {
    "id": 123,
    "field1": "value1"
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00Z"
  }
}
```

#### Response Format (Error)
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Invalid input data",
    "details": {
      "field1": "This field is required"
    }
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00Z"
  }
}
```

### Service Discovery
- Use environment variables for service URLs
- Docker Compose networking for local development
- Kubernetes service discovery for production

---

## 5. Database Architecture

### Database Per Service Pattern

Each microservice has its own database schema to ensure loose coupling.

```
┌─────────────────────────────────────────────┐
│         PostgreSQL Server                   │
├─────────────────────────────────────────────┤
│  ┌─────────────┐  ┌─────────────┐          │
│  │  auth_db    │  │  report_db  │          │
│  │             │  │             │          │
│  │ • users     │  │ • reports   │          │
│  │ • sessions  │  │ • timeline  │          │
│  │ • roles     │  │ • notes     │          │
│  └─────────────┘  └─────────────┘          │
│                                              │
│  ┌─────────────┐  ┌─────────────┐          │
│  │ message_db  │  │  file_db    │          │
│  │             │  │             │          │
│  │ • messages  │  │ • files     │          │
│  │ • templates │  │ • metadata  │          │
│  └─────────────┘  └─────────────┘          │
│                                              │
│  ┌──────────────┐  ┌──────────────┐        │
│  │notification  │  │ settings_db  │        │
│  │_db           │  │              │        │
│  │              │  │ • settings   │        │
│  │• email_subs  │  │ • categories │        │
│  └──────────────┘  └──────────────┘        │
└─────────────────────────────────────────────┘
```

### Database Schema Examples

#### Auth Database (auth_db)

**users table**:
```sql
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    role_id INTEGER REFERENCES roles(id),
    is_active BOOLEAN DEFAULT true,
    last_login TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);
```

**report_credentials table**:
```sql
CREATE TABLE report_credentials (
    id SERIAL PRIMARY KEY,
    report_number VARCHAR(8) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT NOW()
);
```

#### Report Database (report_db)

**reports table**:
```sql
CREATE TABLE reports (
    id SERIAL PRIMARY KEY,
    report_number VARCHAR(8) UNIQUE NOT NULL,
    category_id INTEGER REFERENCES categories(id),
    status VARCHAR(50) DEFAULT 'pending',
    priority VARCHAR(20) DEFAULT 'medium',
    assigned_to INTEGER,
    language VARCHAR(10),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);
```

**report_details table**:
```sql
CREATE TABLE report_details (
    id SERIAL PRIMARY KEY,
    report_id INTEGER REFERENCES reports(id),
    question_key VARCHAR(100),
    answer TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);
```

---

## 6. Service Communication (Direct Communication - No API Gateway)

### Communication Architecture

The architecture uses **direct service-to-service communication** instead of an API Gateway. This approach provides:

1. **Simplicity**: Reduced complexity with fewer moving parts
2. **Performance**: Direct communication without additional proxy layer
3. **Flexibility**: Each service exposes its own API endpoints
4. **Independence**: Services are truly decoupled

### Service Endpoints

All services are accessible via their individual ports:

- **Auth Service**: `http://auth-service:3001`
- **Report Service**: `http://report-service:3002`
- **Messaging Service**: `http://messaging-service:3003`
- **File Service**: `http://file-service:3004`
- **Notification Service**: `http://notification-service:3005`
- **Analytics Service**: `http://analytics-service:3006`
- **User Management Service**: `http://user-management-service:3007`
- **Settings Service**: `http://settings-service:3008`
- **Form Builder Service**: `http://form-builder-service:3009`

### Portal Configuration

**User Portal** (Port 8080):
- Communicates directly with Auth Service (3001)
- Communicates directly with Report Service (3002)

**Compliance Portal** (Port 8081):
- Communicates directly with Auth Service (3001)
- Communicates directly with Report Service (3002)
- Communicates directly with Analytics Service (3006)
- Communicates directly with User Management Service (3007)

### CORS Handling

Each service implements its own CORS middleware to handle cross-origin requests from the portals.

---

## 7. Security & Authentication

### Security Layers

#### 1. Transport Security
- **HTTPS Only**: All communications encrypted
- **TLS 1.3**: Modern encryption standards

#### 2. Authentication Flow

**A. Anonymous Reporter Authentication**:
```
1. User creates report → System generates report_number
2. User creates password → System hashes with bcrypt
3. User logs in → System validates credentials
4. System issues JWT token with report_number claim
5. User uses token for subsequent requests
```

**B. Compliance Team Authentication**:
```
1. User logs in with email/password
2. System validates credentials
3. Optional: 2FA verification
4. System issues JWT token with user_id, role claims
5. User uses token for subsequent requests
```

#### 3. Authorization (RBAC)

**Roles**:
- **Super Admin**: Full system access
- **Compliance Manager**: Manage reports, users
- **Investigator**: View/update assigned reports
- **Viewer**: Read-only access

**Permissions Matrix**:
```
┌─────────────────────┬───────┬─────────┬──────────────┬────────┐
│ Action              │ Admin │ Manager │ Investigator │ Viewer │
├─────────────────────┼───────┼─────────┼──────────────┼────────┤
│ View All Reports    │  ✓    │   ✓     │      ✗       │   ✓    │
│ View Assigned       │  ✓    │   ✓     │      ✓       │   ✓    │
│ Create Report       │  ✓    │   ✓     │      ✗       │   ✗    │
│ Update Report       │  ✓    │   ✓     │      ✓       │   ✗    │
│ Delete Report       │  ✓    │   ✗     │      ✗       │   ✗    │
│ Assign Report       │  ✓    │   ✓     │      ✗       │   ✗    │
│ Manage Users        │  ✓    │   ✗     │      ✗       │   ✗    │
│ View Analytics      │  ✓    │   ✓     │      ✗       │   ✗    │
└─────────────────────┴───────┴─────────┴──────────────┴────────┘
```

#### 4. Data Security
- **Encryption at Rest**: Database encryption
- **Encryption in Transit**: HTTPS/TLS
- **Password Hashing**: bcrypt or Argon2
- **Sensitive Data**: Encrypt PII fields
- **Audit Logging**: Log all access to sensitive data

#### 5. Input Validation
- Validate all inputs on both client and server
- Sanitize inputs to prevent XSS
- Use parameterized queries to prevent SQL injection
- Validate file uploads (type, size, content)

---

## 8. Deployment Architecture

### Docker Containerization

Each service runs in its own Docker container.

#### Docker Compose (Development)

```yaml
version: '3.8'

services:
  # API Gateway
  api-gateway:
    build: ./api-gateway
    ports:
      - "80:80"
    depends_on:
      - auth-service
      - report-service
      - messaging-service

  # Frontend Services
  user-portal:
    build: ./user-portal
    ports:
      - "8080:80"
    environment:
      - API_GATEWAY_URL=http://api-gateway

  compliance-portal:
    build: ./compliance-portal
    ports:
      - "8081:80"
    environment:
      - API_GATEWAY_URL=http://api-gateway

  # Backend Services
  auth-service:
    build: ./services/auth
    ports:
      - "3001:3001"
    environment:
      - DB_HOST=postgres
      - DB_NAME=auth_db
      - DB_USER=postgres
      - DB_PASSWORD=secret
      - JWT_SECRET=${JWT_SECRET}

  report-service:
    build: ./services/report
    ports:
      - "3002:3002"
    environment:
      - DB_HOST=postgres
      - DB_NAME=report_db

  messaging-service:
    build: ./services/messaging
    ports:
      - "3003:3003"
    environment:
      - DB_HOST=postgres
      - DB_NAME=message_db

  file-service:
    build: ./services/file
    ports:
      - "3004:3004"
    environment:
      - DB_HOST=postgres
      - DB_NAME=file_db
      - STORAGE_PATH=/var/data/uploads
    volumes:
      - file-storage:/var/data/uploads

  notification-service:
    build: ./services/notification
    ports:
      - "3005:3005"
    environment:
      - DB_HOST=postgres
      - SMTP_HOST=${SMTP_HOST}
      - SMTP_PORT=${SMTP_PORT}

  analytics-service:
    build: ./services/analytics
    ports:
      - "3006:3006"
    environment:
      - DB_HOST=postgres

  user-management-service:
    build: ./services/user-management
    ports:
      - "3007:3007"
    environment:
      - DB_HOST=postgres

  settings-service:
    build: ./services/settings
    ports:
      - "3008:3008"
    environment:
      - DB_HOST=postgres

  # Database
  postgres:
    image: postgres:15
    ports:
      - "5432:5432"
    environment:
      - POSTGRES_PASSWORD=secret
    volumes:
      - postgres-data:/var/lib/postgresql/data
      - ./database/init:/docker-entrypoint-initdb.d

  # Redis (Optional - for caching)
  redis:
    image: redis:7
    ports:
      - "6379:6379"

volumes:
  postgres-data:
  file-storage:
```

### Production Deployment (Kubernetes)

For production, deploy to Kubernetes for:
- Auto-scaling
- Load balancing
- High availability
- Rolling updates
- Health checks

---

## 9. Folder Structure

```
speak-up-platform/
│
├── docker-compose.yml
├── .env.example
├── README.md
├── MICROSERVICES_ARCHITECTURE_PLAN.md
│
├── api-gateway/
│   ├── Dockerfile
│   ├── nginx.conf
│   └── config/
│
├── user-portal/                      # User Frontend
│   ├── Dockerfile
│   ├── public/
│   │   ├── index.php
│   │   ├── assets/
│   │   │   ├── css/
│   │   │   ├── js/
│   │   │   └── images/
│   │   └── pages/
│   │       ├── landing.php
│   │       ├── language-selection.php
│   │       ├── create-credentials.php
│   │       ├── report-form.php
│   │       └── login.php
│   ├── src/
│   │   ├── config/
│   │   ├── helpers/
│   │   └── services/
│   └── composer.json
│
├── compliance-portal/                # Compliance Frontend
│   ├── Dockerfile
│   ├── public/
│   │   ├── index.php
│   │   ├── assets/
│   │   └── pages/
│   │       ├── dashboard.php
│   │       ├── reports-list.php
│   │       ├── report-details.php
│   │       └── analytics.php
│   ├── src/
│   └── composer.json
│
├── services/                         # Backend Microservices
│   │
│   ├── auth/                        # Auth Service
│   │   ├── Dockerfile
│   │   ├── public/
│   │   │   └── index.php
│   │   ├── src/
│   │   │   ├── Controllers/
│   │   │   │   ├── AuthController.php
│   │   │   │   └── CredentialsController.php
│   │   │   ├── Models/
│   │   │   │   ├── User.php
│   │   │   │   └── ReportCredentials.php
│   │   │   ├── Middleware/
│   │   │   │   └── AuthMiddleware.php
│   │   │   ├── Services/
│   │   │   │   ├── JWTService.php
│   │   │   │   └── PasswordService.php
│   │   │   ├── Database/
│   │   │   │   └── Connection.php
│   │   │   └── routes.php
│   │   ├── config/
│   │   │   └── config.php
│   │   ├── tests/
│   │   └── composer.json
│   │
│   ├── report/                      # Report Service
│   │   ├── Dockerfile
│   │   ├── public/
│   │   ├── src/
│   │   │   ├── Controllers/
│   │   │   │   ├── ReportController.php
│   │   │   │   ├── CategoryController.php
│   │   │   │   └── TimelineController.php
│   │   │   ├── Models/
│   │   │   │   ├── Report.php
│   │   │   │   ├── ReportDetail.php
│   │   │   │   └── Category.php
│   │   │   ├── Services/
│   │   │   │   ├── ReportService.php
│   │   │   │   └── ReportNumberGenerator.php
│   │   │   └── routes.php
│   │   ├── config/
│   │   ├── tests/
│   │   └── composer.json
│   │
│   ├── messaging/                   # Messaging Service
│   │   ├── Dockerfile
│   │   ├── public/
│   │   ├── src/
│   │   │   ├── Controllers/
│   │   │   │   └── MessageController.php
│   │   │   ├── Models/
│   │   │   │   └── Message.php
│   │   │   ├── Services/
│   │   │   │   └── MessageService.php
│   │   │   └── routes.php
│   │   └── composer.json
│   │
│   ├── file/                        # File Service
│   │   ├── Dockerfile
│   │   ├── public/
│   │   ├── src/
│   │   │   ├── Controllers/
│   │   │   │   └── FileController.php
│   │   │   ├── Services/
│   │   │   │   ├── FileUploadService.php
│   │   │   │   └── FileValidationService.php
│   │   │   └── routes.php
│   │   └── composer.json
│   │
│   ├── notification/                # Notification Service
│   │   ├── Dockerfile
│   │   ├── src/
│   │   │   ├── Controllers/
│   │   │   ├── Services/
│   │   │   │   └── EmailService.php
│   │   │   └── routes.php
│   │   └── composer.json
│   │
│   ├── analytics/                   # Analytics Service
│   │   ├── Dockerfile
│   │   ├── src/
│   │   │   ├── Controllers/
│   │   │   ├── Services/
│   │   │   │   └── AnalyticsService.php
│   │   │   └── routes.php
│   │   └── composer.json
│   │
│   ├── user-management/             # User Management Service
│   │   ├── Dockerfile
│   │   ├── src/
│   │   │   ├── Controllers/
│   │   │   ├── Models/
│   │   │   └── routes.php
│   │   └── composer.json
│   │
│   └── settings/                    # Settings Service
│       ├── Dockerfile
│       ├── src/
│       │   ├── Controllers/
│       │   ├── Models/
│       │   └── routes.php
│       └── composer.json
│
├── database/                         # Database Scripts
│   ├── init/
│   │   ├── 01-create-databases.sql
│   │   ├── 02-auth-schema.sql
│   │   ├── 03-report-schema.sql
│   │   ├── 04-message-schema.sql
│   │   ├── 05-file-schema.sql
│   │   ├── 06-notification-schema.sql
│   │   └── 07-settings-schema.sql
│   └── migrations/
│
├── shared/                           # Shared Code
│   ├── php/
│   │   ├── Database/
│   │   ├── Http/
│   │   ├── Validation/
│   │   └── Helpers/
│   └── config/
│
├── tests/                            # Integration Tests
│   ├── integration/
│   └── e2e/
│
├── docs/                             # Documentation
│   ├── api/
│   ├── architecture/
│   └── deployment/
│
└── scripts/                          # Utility Scripts
    ├── setup.sh
    ├── deploy.sh
    └── seed-data.php
```

---

## 10. Development Workflow

### Phase 1: Setup & Infrastructure (Week 1-2)
1. Set up version control (Git)
2. Create Docker configuration
3. Set up PostgreSQL with initial schemas
4. Create API Gateway with Nginx
5. Set up development environment

### Phase 2: Core Services (Week 3-6)
1. **Auth Service** (Week 3)
   - Implement authentication endpoints
   - JWT token generation
   - Password hashing

2. **Report Service** (Week 4-5)
   - CRUD operations
   - Report number generation
   - Status management

3. **Messaging Service** (Week 6)
   - Message send/receive
   - Message storage

### Phase 3: Supporting Services (Week 7-9)
1. **File Service** (Week 7)
2. **Notification Service** (Week 8)
3. **Analytics Service** (Week 9)

### Phase 4: Frontend Development (Week 10-14)
1. **User Portal** (Week 10-12)
   - All user-facing pages
   - Form validation
   - API integration

2. **Compliance Portal** (Week 13-14)
   - Dashboard
   - Report management
   - Analytics views

### Phase 5: Integration & Testing (Week 15-16)
1. Integration testing
2. End-to-end testing
3. Security testing
4. Performance testing

### Phase 6: Deployment & Launch (Week 17-18)
1. Production environment setup
2. Data migration
3. User training
4. Go-live

---

## Service Development Guidelines

### Each Service Should Have:

1. **Dockerfile**: For containerization
2. **composer.json**: PHP dependencies
3. **README.md**: Service documentation
4. **tests/**: Unit tests
5. **config/**: Configuration files
6. **routes.php**: API route definitions
7. **Controllers/**: Request handlers
8. **Services/**: Business logic
9. **Models/**: Data models
10. **Middleware/**: Request/response filters

### Code Standards:
- Follow PSR-12 coding standards
- Use type hints
- Document all public methods
- Write unit tests (minimum 70% coverage)
- Use dependency injection
- Implement proper error handling

---

## Environment Variables

Create `.env` file:

```env
# Database
DB_HOST=postgres
DB_PORT=5432
DB_USER=postgres
DB_PASSWORD=secret

# JWT
JWT_SECRET=your-super-secret-key-change-this
JWT_EXPIRATION=3600

# SMTP
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USER=noreply@example.com
SMTP_PASSWORD=smtp-password

# File Storage
STORAGE_TYPE=local
STORAGE_PATH=/var/data/uploads
MAX_FILE_SIZE=10485760

# API Gateway
API_GATEWAY_URL=http://api-gateway

# Services URLs
AUTH_SERVICE_URL=http://auth-service:3001
REPORT_SERVICE_URL=http://report-service:3002
MESSAGING_SERVICE_URL=http://messaging-service:3003
```

---

## API Documentation

Use **OpenAPI/Swagger** for API documentation.

Example for Report Service:

```yaml
openapi: 3.0.0
info:
  title: Report Service API
  version: 1.0.0
  description: Handles all report operations

servers:
  - url: http://localhost:3002
    description: Development server

paths:
  /reports:
    post:
      summary: Create a new report
      requestBody:
        required: true
        content:
          application/json:
            schema:
              $ref: '#/components/schemas/CreateReport'
      responses:
        '201':
          description: Report created successfully
```

---

## Monitoring & Logging

### Logging Strategy
- Each service logs to STDOUT
- Centralized logging with ELK stack
- Log levels: DEBUG, INFO, WARNING, ERROR, CRITICAL
- Include correlation IDs for request tracing

### Metrics
- Request count per endpoint
- Response times
- Error rates
- Database query times
- Memory usage

### Health Checks
Each service should expose:
- `GET /health` - Basic health check
- `GET /health/ready` - Readiness check
- `GET /health/live` - Liveness check

---

## Next Steps

1. ✅ Review this architecture plan
2. ⬜ Approve or request modifications
3. ⬜ Set up development environment
4. ⬜ Create detailed database schemas
5. ⬜ Implement Auth Service (first service)
6. ⬜ Set up CI/CD pipeline
7. ⬜ Begin iterative development

---

**Document Version**: 1.0
**Date**: 2025-10-22
**Status**: Draft - Awaiting Review
