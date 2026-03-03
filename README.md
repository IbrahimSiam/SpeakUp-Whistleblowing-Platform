# SpeakUp - Speak Up Platform

A comprehensive whistleblowing platform built with microservices architecture using PHP, PostgreSQL, and RESTful APIs.

## Project Structure

```
speak-up-platform/
├── api-gateway/              # Nginx API Gateway
├── user-portal/              # Public user interface
├── compliance-portal/        # Compliance team interface
├── services/                 # Backend microservices
│   ├── auth/                # Authentication & Authorization
│   ├── report/              # Report management
│   ├── form-builder/        # Dynamic form builder
│   ├── messaging/           # Communication service
│   ├── file/                # File management
│   ├── notification/        # Email notifications
│   ├── analytics/           # Reports & analytics
│   ├── user-management/     # User CRUD operations
│   └── settings/            # Platform settings
├── database/                 # Database initialization scripts
├── mockups/                  # Visual mockups (HTML)
└── docs/                     # Documentation
```

## Quick Start

### Prerequisites

- Docker & Docker Compose
- Git

### Installation

1. **Clone the repository**:
   ```bash
   git clone <repository-url>
   cd speak-up-platform
   ```

2. **Create environment file**:
   ```bash
   cp .env.example .env
   ```

3. **Update .env file** with your configuration (especially change passwords and JWT secret)

4. **Start all services**:
   ```bash
   docker-compose up -d
   ```

5. **Check services are running**:
   ```bash
   docker-compose ps
   ```

### Access the Application

- **User Portal**: http://localhost:8080
- **Compliance Portal**: http://localhost:8081
- **API Gateway**: http://localhost:80

### Default Credentials

**Compliance Admin**:
- Email: `admin@example.com`
- Password: `Admin@123`

## Services

### Backend Services (APIs)

| Service | Port | Description |
|---------|------|-------------|
| Auth Service | 3001 | Authentication & authorization |
| Report Service | 3002 | Report management |
| Messaging Service | 3003 | Communication between reporters & compliance |
| File Service | 3004 | File uploads/downloads |
| Notification Service | 3005 | Email notifications |
| Analytics Service | 3006 | Reports & statistics |
| User Management | 3007 | User CRUD operations |
| Settings Service | 3008 | Platform configuration |
| Form Builder | 3009 | Dynamic form management |

### Frontend Services

| Service | Port | Description |
|---------|------|-------------|
| User Portal | 8080 | Public whistleblower interface |
| Compliance Portal | 8081 | Internal compliance team interface |

### Infrastructure

| Service | Port | Description |
|---------|------|-------------|
| PostgreSQL | 5432 | Database |
| Redis | 6379 | Cache & sessions |
| Nginx | 80/443 | API Gateway |

## Development

### Service Structure

Each microservice follows this structure:

```
service-name/
├── Dockerfile
├── composer.json
├── public/
│   └── index.php          # Entry point
├── src/
│   ├── Controllers/       # Request handlers
│   ├── Models/            # Data models
│   ├── Services/          # Business logic
│   ├── Middleware/        # Request/response filters
│   ├── Database/          # Database connection
│   └── routes.php         # Route definitions
├── config/
│   └── config.php
└── tests/
```

### Running Individual Services

```bash
# Start specific service
docker-compose up -d auth-service

# View logs
docker-compose logs -f auth-service

# Restart service
docker-compose restart auth-service

# Stop service
docker-compose stop auth-service
```

### Database Access

```bash
# Access PostgreSQL
docker exec -it speakup-postgres psql -U postgres

# Connect to specific database
\c auth_db

# List tables
\dt

# Exit
\q
```

### Running Tests

```bash
# Run tests for a specific service
docker-compose exec auth-service composer test
```

## API Documentation

### Authentication

All API requests require authentication (except login and report creation).

**JWT Token**:
```
Authorization: Bearer <your-jwt-token>
```

### Common Endpoints

#### Auth Service

```bash
# Compliance team login
POST /api/auth/login
{
  "email": "admin@example.com",
  "password": "Admin@123"
}

# Reporter login (with report number)
POST /api/auth/reporter-login
{
  "report_number": "12345678",
  "password": "user-password"
}

# Validate token
GET /api/auth/validate
Header: Authorization: Bearer <token>
```

#### Report Service

```bash
# Create new report
POST /api/reports
{
  "form_id": 1,
  "language": "en",
  "answers": [
    {
      "question_key": "category",
      "answer": "fraud"
    }
  ]
}

# Get all reports (compliance only)
GET /api/reports?status=pending&limit=10

# Get specific report
GET /api/reports/12345678
```

#### Form Builder Service

```bash
# Get active form
GET /api/forms/active

# Create new form (admin only)
POST /api/forms
{
  "name": "New Report Form",
  "description": "Updated form"
}

# Add question to form
POST /api/forms/1/questions
{
  "question_key": "new_question",
  "question_type": "text",
  "label": "Question label",
  "is_required": true
}
```

## Features

### Dynamic Form Builder
- Admins can add/modify/remove report questions without code changes
- Drag-and-drop interface
- 15+ question types supported
- Conditional logic
- Multi-language support
- Form versioning

### Security Features
- JWT authentication
- Role-based access control (RBAC)
- Password hashing (bcrypt)
- Anonymous reporting
- Audit logging
- Rate limiting
- HTTPS/TLS encryption

### Multi-language Support
- 40+ languages supported
- RTL support for Arabic, Hebrew, etc.
- Easy to add new languages

## Deployment

### Production Deployment

1. **Update environment variables** for production
2. **Set strong passwords** and JWT secret
3. **Configure SMTP** for email notifications
4. **Set up SSL certificates** for HTTPS
5. **Configure backups** for database
6. **Set up monitoring** (optional)

### Docker Production Build

```bash
# Build all services
docker-compose build

# Start in production mode
docker-compose up -d
```

### Kubernetes (Optional)

Kubernetes deployment manifests are available in the `k8s/` directory.

## Monitoring & Logs

### View Logs

```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f auth-service

# Last 100 lines
docker-compose logs --tail=100 auth-service
```

### Health Checks

All services expose health check endpoints:

```bash
# Check service health
curl http://localhost:3001/health
```

## Backup & Restore

### Database Backup

```bash
# Backup all databases
docker exec speakup-postgres pg_dumpall -U postgres > backup.sql

# Backup specific database
docker exec speakup-postgres pg_dump -U postgres auth_db > auth_db_backup.sql
```

### Restore Database

```bash
# Restore all databases
docker exec -i speakup-postgres psql -U postgres < backup.sql

# Restore specific database
docker exec -i speakup-postgres psql -U postgres auth_db < auth_db_backup.sql
```

## Troubleshooting

### Common Issues

1. **Services won't start**:
   ```bash
   # Check logs
   docker-compose logs

   # Rebuild containers
   docker-compose down
   docker-compose build --no-cache
   docker-compose up -d
   ```

2. **Database connection errors**:
   - Wait for PostgreSQL to fully start (check health status)
   - Verify database credentials in `.env`

3. **Port already in use**:
   - Change port mappings in `docker-compose.yml`
   - Stop conflicting services

4. **Permission errors**:
   ```bash
   # Fix permissions
   sudo chown -R $USER:$USER .
   ```

## Documentation

- **Architecture**: See `MICROSERVICES_ARCHITECTURE_PLAN.md`
- **Form Builder**: See `FORM_BUILDER_SERVICE_PLAN.md`
- **Frontend Pages**: See `FRONTEND_PAGES_LAYOUT_PLAN.md`
- **Project Summary**: See `PROJECT_SUMMARY.md`
- **Visual Mockups**: Open `mockups/index.html`

## Support

For issues, questions, or contributions:
1. Check existing documentation
2. Review logs for error messages
3. Create an issue with detailed information

## License

MIT License - see [LICENSE](LICENSE) file

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

---

**Version**: 1.0
**Last Updated**: 2026-03-03
