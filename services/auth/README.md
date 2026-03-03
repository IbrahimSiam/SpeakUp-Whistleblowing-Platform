# Auth Service API Documentation

## Overview

The Auth Service handles authentication and authorization for both compliance team members and anonymous reporters in the SpeakUp platform.

**Base URL**: `http://localhost:3001`
**Port**: 3001
**Database**: auth_db (PostgreSQL)

---

## API Endpoints

### Public Endpoints (No Authentication Required)

#### 1. Health Check
Check if service is running.

```http
GET /health
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "status": "healthy",
    "service": "auth-service",
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

---

#### 2. Compliance Team Login
Authenticate compliance team member.

```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "admin@example.com",
  "password": "Admin@123"
}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "email": "admin@example.com",
      "first_name": "System",
      "last_name": "Admin",
      "role": "super_admin",
      "permissions": [
        "view_all_reports",
        "create_report",
        "update_report",
        "delete_report",
        "assign_report",
        "manage_users",
        "view_analytics",
        "manage_forms",
        "manage_settings"
      ]
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "expires_in": 1698240000
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

**Error Response** (401 Unauthorized):
```json
{
  "success": false,
  "error": {
    "code": "INVALID_CREDENTIALS",
    "message": "Invalid email or password"
  }
}
```

**Error Response** (400 Bad Request) - Account Locked:
```json
{
  "success": false,
  "error": {
    "code": "LOGIN_ERROR",
    "message": "Too many failed attempts. Account locked for 30 minutes."
  }
}
```

---

#### 3. Reporter Login
Authenticate anonymous reporter with report number and password.

```http
POST /api/auth/reporter-login
Content-Type: application/json

{
  "report_number": "12345678",
  "password": "user-password"
}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "reporter": {
      "report_number": "12345678",
      "report_id": 42
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "expires_in": 1698240000
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

**Error Response** (401 Unauthorized):
```json
{
  "success": false,
  "error": {
    "code": "INVALID_CREDENTIALS",
    "message": "Invalid report number or password"
  }
}
```

---

#### 4. Create Report Credentials
Generate report number and store password for anonymous reporter.

```http
POST /api/auth/create-credentials
Content-Type: application/json

{
  "password": "SecurePassword123!"
}
```

**Response** (201 Created):
```json
{
  "success": true,
  "data": {
    "report_number": "87654321",
    "created_at": "2025-10-22T10:30:00+00:00"
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

**Error Response** (400 Bad Request) - Weak Password:
```json
{
  "success": false,
  "error": {
    "code": "WEAK_PASSWORD",
    "message": "Password must be at least 8 characters long"
  }
}
```

---

#### 5. Refresh Token
Get new access token using refresh token.

```http
POST /api/auth/refresh
Content-Type: application/json

{
  "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "expires_in": 1698240000
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

**Error Response** (401 Unauthorized):
```json
{
  "success": false,
  "error": {
    "code": "INVALID_TOKEN",
    "message": "Invalid or expired refresh token"
  }
}
```

---

### Protected Endpoints (Authentication Required)

All protected endpoints require an `Authorization` header with a Bearer token:

```
Authorization: Bearer <access_token>
```

---

#### 6. Validate Token
Validate current access token and get payload.

```http
GET /api/auth/validate
Authorization: Bearer <access_token>
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "valid": true,
    "payload": {
      "user_id": 1,
      "email": "admin@example.com",
      "role": "super_admin",
      "permissions": ["view_all_reports", "..."],
      "type": "compliance"
    }
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

**Error Response** (401 Unauthorized):
```json
{
  "success": false,
  "error": {
    "code": "INVALID_TOKEN",
    "message": "Token is invalid or expired"
  }
}
```

---

#### 7. Get Current User Info
Get current authenticated user information.

```http
GET /api/auth/me
Authorization: Bearer <access_token>
```

**Response** (200 OK) - Compliance User:
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "email": "admin@example.com",
      "first_name": "System",
      "last_name": "Admin",
      "role_id": 1,
      "role_name": "super_admin",
      "is_active": true,
      "last_login": "2025-10-22T10:30:00+00:00",
      "created_at": "2025-10-22T08:00:00+00:00",
      "updated_at": "2025-10-22T10:30:00+00:00"
    },
    "permissions": [
      "view_all_reports",
      "create_report",
      "update_report",
      "delete_report",
      "assign_report",
      "manage_users",
      "view_analytics",
      "manage_forms",
      "manage_settings"
    ]
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

**Response** (200 OK) - Reporter:
```json
{
  "success": true,
  "data": {
    "report_credential_id": 1,
    "report_number": "12345678",
    "report_id": 42,
    "type": "reporter"
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

---

#### 8. Logout
Logout and invalidate current session.

```http
POST /api/auth/logout
Authorization: Bearer <access_token>
```

**Response** (200 OK):
```json
{
  "success": true,
  "data": {
    "message": "Logged out successfully"
  },
  "meta": {
    "timestamp": "2025-10-22T10:30:00+00:00"
  }
}
```

---

## Authentication Flow

### Compliance Team Flow

1. **Login**: POST `/api/auth/login` with email and password
2. **Receive**: Access token (1 hour) and refresh token (30 days)
3. **Use**: Include access token in `Authorization: Bearer <token>` header
4. **Refresh**: When access token expires, use refresh token to get new access token
5. **Logout**: POST `/api/auth/logout` to invalidate session

### Anonymous Reporter Flow

1. **Create Credentials**: POST `/api/auth/create-credentials` with password
2. **Receive**: Unique report number (save this!)
3. **Login**: POST `/api/auth/reporter-login` with report number and password
4. **Receive**: Access token (1 hour) and refresh token (30 days)
5. **Use**: Include access token in `Authorization: Bearer <token>` header
6. **Refresh**: When access token expires, use refresh token
7. **Logout**: POST `/api/auth/logout` to invalidate session

---

## Security Features

### Password Requirements
- Minimum 8 characters
- Hashed using bcrypt with cost factor of 12
- Never stored or transmitted in plain text

### Account Locking
- After 5 failed login attempts, account is locked for 30 minutes
- Failed attempts counter resets on successful login

### Token Management
- **Access tokens**: Valid for 1 hour
- **Refresh tokens**: Valid for 30 days
- Tokens are stateless (JWT) but sessions are tracked in database
- Logout invalidates both tokens by removing session

### Session Tracking
- IP address and user agent logged
- Last activity timestamp updated on each request
- Expired sessions automatically cleaned up

---

## Error Codes

| Code | Description |
|------|-------------|
| `VALIDATION_ERROR` | Missing or invalid request parameters |
| `INVALID_CREDENTIALS` | Wrong email/password or report number/password |
| `WEAK_PASSWORD` | Password doesn't meet requirements |
| `LOGIN_ERROR` | Account locked or deactivated |
| `MISSING_TOKEN` | Authorization header missing |
| `INVALID_TOKEN` | Token is invalid or expired |
| `UNAUTHORIZED` | Authentication required |
| `CREATION_ERROR` | Failed to create credentials |
| `REFRESH_ERROR` | Failed to refresh token |
| `LOGOUT_ERROR` | Failed to logout |

---

## Rate Limiting

*To be implemented at API Gateway level*

- 100 requests per minute per IP address
- 10 login attempts per hour per IP address

---

## Testing with cURL

### Login as Admin
```bash
curl -X POST http://localhost:3001/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "Admin@123"
  }'
```

### Create Report Credentials
```bash
curl -X POST http://localhost:3001/api/auth/create-credentials \
  -H "Content-Type: application/json" \
  -d '{
    "password": "SecurePass123!"
  }'
```

### Validate Token
```bash
curl -X GET http://localhost:3001/api/auth/validate \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

### Get Current User
```bash
curl -X GET http://localhost:3001/api/auth/me \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

### Logout
```bash
curl -X POST http://localhost:3001/api/auth/logout \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

---

## Database Schema

### users table
- Stores compliance team members
- Includes roles, permissions, and security features

### report_credentials table
- Stores anonymous reporter credentials
- Links to report via report_id

### sessions table
- Tracks active sessions for both user types
- Stores tokens, IP addresses, and user agents

### roles & permissions tables
- RBAC implementation
- 4 default roles: super_admin, compliance_manager, investigator, viewer

---

## Development

### Local Development
```bash
# Install dependencies
composer install

# Start service
composer start

# Run tests
composer test
```

### Docker Development
```bash
# Build container
docker build -t speakup-auth-service .

# Run container
docker run -p 3001:3001 speakup-auth-service
```

---

## Environment Variables

```env
DB_HOST=postgres
DB_PORT=5432
DB_NAME=auth_db
DB_USER=postgres
DB_PASSWORD=postgres

JWT_SECRET=your-secret-key
JWT_ALGORITHM=HS256
JWT_EXPIRATION=3600

CORS_ALLOWED_ORIGINS=*
CORS_ALLOWED_METHODS=GET,POST,PUT,PATCH,DELETE,OPTIONS
CORS_ALLOWED_HEADERS=Content-Type,Authorization,X-Requested-With
```

---

## Dependencies

- **Slim Framework 4**: Microframework for PHP
- **firebase/php-jwt**: JWT implementation
- **vlucas/phpdotenv**: Environment variables
- **monolog/monolog**: Logging

---

**Service Version**: 1.0
**Last Updated**: 2025-10-22
**Status**: Production Ready
