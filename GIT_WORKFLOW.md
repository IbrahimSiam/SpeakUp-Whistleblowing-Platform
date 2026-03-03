# Git Workflow for SpeakUp Platform

## Simplified Trunk-Based Workflow

This workflow is optimized for microservices architecture with Docker and CI/CD practices.

### Branch Structure

```
main (production)
├── feature/auth-jwt-refresh
├── feature/report-export-pdf
├── feature/analytics-dashboard
├── hotfix/security-patch-v1.2.1
└── develop (optional integration/staging)
    ├── feature/messaging-attachments
    └── feature/form-builder-conditions
```

### Visual Flow Diagram

```
main         o---o---o---o---o---o---o---o---o---o
              \   \       \       /   /   /
               \   \       \     /   /   /
feature/A       o---o---o---o---/   /   /
                     \             /   /
feature/B             o---o---o---/   /
                                     /
hotfix/patch                   o---o


Optional Staging Branch:

develop       o---o---o---o---o---o---o---o---o
(optional)     \   \       \       /   /
                \   \       \     /   /
feature/C        o---o---o---o---/   /
                         \           /
feature/D                 o---o---o-/
```

### Branch Types

- **main**: Production code (always deployable)
- **feature/\***: Short-lived feature branches (2-3 days max)
- **hotfix/\***: Emergency production fixes
- **develop** (optional): Integration testing before production

---

## Why This Workflow for SpeakUp?

### ✅ Advantages for Your Project

1. **Microservices-Friendly**
   - Each service can be deployed independently
   - Docker containers make rollbacks easy
   - No need for complex release branches

2. **Faster Development Cycle**
   - Feature branches merge directly to main
   - Shorter feedback loops
   - Better for CI/CD pipeline

3. **Easier for Team**
   - Fewer branches to manage
   - Less mental overhead
   - Clear PR review process

4. **Docker + Containers**
   - Easy to test feature branches in containers
   - Can deploy specific service versions
   - Rollback is just redeploying previous container

### ⚠️ When to Add `develop` Branch

Add staging/develop if you need:
- Integration testing across all 9 services before production
- QA team approval step
- Client demo environment
- Scheduled release windows

---

## Workflow Steps

### 1. Feature Development

```bash
# Create feature branch from main (or develop if using staging)
git checkout main
git pull origin main
git checkout -b feature/messaging-attachments

# Work on feature
git add .
git commit -m "Add file attachment support to messaging service"

# Push and create Pull Request
git push origin feature/messaging-attachments
```

### 2. Code Review & Merge

```bash
# After PR approval, merge to main
# (Done via GitHub/GitLab PR interface)

# Delete feature branch after merge
git branch -d feature/messaging-attachments
```

### 3. Hotfix for Production

```bash
# Create hotfix branch from main
git checkout main
git checkout -b hotfix/auth-token-expiry

# Fix the issue
git commit -m "Fix JWT token expiry calculation"

# Merge back to main immediately
git checkout main
git merge hotfix/auth-token-expiry

# If using develop, merge there too
git checkout develop
git merge hotfix/auth-token-expiry
```

---

## Branch Naming Conventions

### Feature Branches
```
feature/service-name-description
feature/auth-2fa-support
feature/report-bulk-export
feature/messaging-read-receipts
feature/analytics-date-range
```

### Hotfix Branches
```
hotfix/critical-description
hotfix/sql-injection-report-api
hotfix/jwt-expiry-bug
hotfix/cors-user-portal
```

### Service-Specific Features (Microservices)
```
feature/auth/password-reset-email
feature/report/advanced-filtering
feature/messaging/file-attachments
feature/form-builder/conditional-logic
feature/compliance-portal/audit-log
feature/user-portal/arabic-rtl
```

---

## Pull Request Workflow

### 1. Create Feature Branch
```bash
git checkout main
git pull origin main
git checkout -b feature/auth/2fa-totp
```

### 2. Develop & Commit
```bash
# Make changes to services/auth
docker-compose restart auth-service
# Test the feature

git add services/auth/
git commit -m "Add TOTP-based 2FA to auth service

- Install phpgangsta/googleauthenticator library
- Add 2fa_secret column to users table
- Create /api/auth/2fa/setup endpoint
- Create /api/auth/2fa/verify endpoint
- Update login flow to check 2FA status"
```

### 3. Push & Create PR
```bash
git push origin feature/auth/2fa-totp
```

Create PR with template:
```markdown
## Description
Adds TOTP-based two-factor authentication for compliance team users.

## Changes
- Added Google Authenticator library
- New database column: users.2fa_secret
- New endpoints: /api/auth/2fa/setup, /api/auth/2fa/verify
- Updated login flow in AuthService.php

## Testing
- [ ] Setup 2FA for admin user
- [ ] Verify 2FA code works
- [ ] Test login with 2FA enabled
- [ ] Test login with wrong code (should fail)
- [ ] Test 2FA disable functionality

## Services Affected
- auth-service (Port 3001)

## Database Changes
- Migration: add 2fa_secret column to auth_db.users

## Documentation
- Updated API.md with new endpoints
```

### 4. Review & Merge
```bash
# After PR approval and CI passes
# Merge via GitHub/GitLab interface
# Select "Squash and merge" or "Merge commit"

# Delete remote branch (automatic in GitHub)
# Delete local branch
git checkout main
git pull origin main
git branch -d feature/auth/2fa-totp
```

### 5. Deploy
```bash
# Rebuild and restart affected service
docker-compose build auth-service
docker-compose up -d auth-service

# Verify deployment
curl http://localhost:3001/health
```

---

## CI/CD Integration

### GitHub Actions Example

```yaml
# .github/workflows/main.yml
name: CI/CD Pipeline

on:
  push:
    branches: [ main, develop ]
  pull_request:
    branches: [ main, develop ]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3

      - name: Build services
        run: docker-compose build

      - name: Run tests
        run: |
          docker-compose up -d postgres
          docker-compose run auth-service composer test
          docker-compose run report-service composer test

      - name: Lint PHP
        run: |
          docker-compose run auth-service composer lint

  deploy:
    needs: test
    if: github.ref == 'refs/heads/main'
    runs-on: ubuntu-latest
    steps:
      - name: Deploy to production
        run: |
          # Your deployment script
          echo "Deploying to production..."
```

---

## Commit Message Format

Follow Conventional Commits:

```
<type>(<scope>): <subject>

<body>

<footer>
```

### Types:
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style (formatting, no logic change)
- `refactor`: Code refactoring
- `test`: Adding tests
- `chore`: Maintenance tasks

### Examples:

```bash
# Feature
git commit -m "feat(auth): add JWT refresh token endpoint"

# Bug fix
git commit -m "fix(report): correct status validation in update API"

# Documentation
git commit -m "docs(readme): update installation instructions"

# Multiple services
git commit -m "feat(messaging,notification): add email notification for new messages

- Messaging service publishes message event
- Notification service subscribes and sends email
- Add message_notifications table
- Configure SMTP settings in .env"

# Breaking change
git commit -m "feat(auth)!: change JWT payload structure

BREAKING CHANGE: JWT payload now includes 'type' field to distinguish
between compliance users and anonymous reporters. Existing tokens will
be invalidated."
```

---

## Emergency Hotfix Process

### Critical Production Bug

```bash
# 1. Create hotfix branch from main
git checkout main
git pull origin main
git checkout -b hotfix/sql-injection-report-search

# 2. Fix the issue
# Edit services/report/src/Controllers/ReportController.php
git add services/report/
git commit -m "fix(report): sanitize search query to prevent SQL injection

Security fix for report search endpoint. All user input now uses
prepared statements with parameter binding.

Severity: CRITICAL"

# 3. Push and create URGENT PR
git push origin hotfix/sql-injection-report-search

# 4. Fast-track review and merge
# (Skip normal review process if needed)

# 5. Deploy immediately
docker-compose build report-service
docker-compose up -d report-service

# 6. Verify fix
curl http://localhost:3002/api/reports?search=test

# 7. Tag the hotfix
git tag -a v1.2.1 -m "Hotfix: SQL injection in report search"
git push origin v1.2.1

# 8. If using develop branch, merge hotfix there too
git checkout develop
git merge hotfix/sql-injection-report-search
git push origin develop
```

---

## Repository Setup Guide

### Initialize Git Repository

```bash
# 1. Navigate to project root
cd "/mnt/d/Speak Up Platform - Whistleblowing Platform"

# 2. Initialize Git
git init

# 3. .gitignore is already created
# (Note: .env is NOT ignored - it will be committed)

# 4. Add all files including .env
git add .

# 5. Create initial commit
git commit -m "chore: initial commit - SpeakUp whistleblowing platform

Microservices architecture with:
- 9 backend services (Auth, Report, Messaging, File, Notification, Analytics, User Management, Settings, Form Builder)
- 2 frontend portals (User Portal, Compliance Portal)
- PostgreSQL with database-per-service pattern
- Docker Compose orchestration
- Environment configuration included"

# 6. Create main branch (if not already)
git branch -M main

# 7. Add remote repository (replace with your repo URL)
git remote add origin https://github.com/yourusername/speakup-platform.git

# 8. Push to remote
git push -u origin main

# 9. (Optional) Create develop branch for staging
git checkout -b develop
git push -u origin develop
git checkout main
```

---

## Daily Workflow Example

### Developer: Sarah (Working on Analytics Dashboard)

```bash
# Morning: Start new feature
git checkout main
git pull origin main
git checkout -b feature/analytics/dashboard-filters

# Work on feature
cd services/analytics-service
# Edit code, test locally
docker-compose restart analytics-service

# Commit progress
git add .
git commit -m "feat(analytics): add date range filter component"

# Lunch break: Push work-in-progress
git push origin feature/analytics/dashboard-filters

# Afternoon: Continue work
git add .
git commit -m "feat(analytics): connect filter UI to API endpoint"

# End of day: Push completed feature
git push origin feature/analytics/dashboard-filters
# Create PR for team review
```

### Developer: Ahmed (Reviewing Sarah's PR)

```bash
# Pull Sarah's branch for local testing
git fetch origin
git checkout feature/analytics/dashboard-filters

# Test the feature
docker-compose build analytics-service
docker-compose up -d analytics-service
curl http://localhost:3006/api/analytics/reports?start_date=2025-01-01&end_date=2025-10-23

# Review looks good, approve PR on GitHub
# Sarah merges to main

# Update local main
git checkout main
git pull origin main
```

---

## Environment Variables Strategy

### Simple Approach (Private Repository)

Since this is a **private repository**, you can commit the `.env` file directly with your credentials.

### Setup Process

#### On Development Machine:
```bash
# 1. Clone the repository (includes .env file)
git clone https://github.com/yourusername/speakup-platform.git
cd speakup-platform

# 2. Edit .env if needed
nano .env

# 3. Start the services
docker-compose up -d
```

#### On Production Server:
```bash
# 1. Clone the repository (includes .env file)
git clone https://github.com/yourusername/speakup-platform.git
cd speakup-platform

# 2. Edit .env for production values if needed
nano .env
# Update: DB_PASSWORD, SMTP credentials, domain names, etc.

# 3. Deploy
docker-compose up -d
```

### Committing .env File

Since your repository is private, you can commit `.env`:

```bash
# 1. Remove .env from .gitignore (if it's there)
nano .gitignore
# Delete or comment out the line: .env

# 2. Add .env to Git
git add .env

# 3. Commit
git commit -m "chore: add environment configuration"

# 4. Push
git push origin main
```

Now whenever you or your team clones the repository, the `.env` file comes with it automatically.

### Updating Configuration

When you need to change environment variables:

```bash
# 1. Edit .env
nano .env

# 2. Commit changes
git add .env
git commit -m "chore: update database password"
git push origin main

# 3. On production server, pull updates
git pull origin main

# 4. Restart services
docker-compose restart
```

---

## Best Practices

### ✅ DO

- Keep feature branches **short-lived** (1-3 days max)
- **Pull from main** daily to avoid conflicts
- **Delete branches** after merging
- Write **descriptive commit messages**
- **Test locally** before pushing
- Create **small, focused PRs** (one feature per PR)
- Use **draft PRs** for work-in-progress
- **Tag releases** with semantic versioning (v1.0.0, v1.1.0)
- **Commit `.env`** with your configuration (private repo)

### ❌ DON'T

- Don't commit `vendor/` directories
- Don't create long-lived feature branches (>1 week)
- Don't push directly to main (use PRs)
- Don't merge without testing
- Don't merge without code review (except hotfixes)
- Don't rebase public branches (main, develop)

---

## Microservices-Specific Tips

### 1. Service-Scoped Branches
```bash
# Good: Clear which service is affected
feature/auth/password-policy
feature/report/bulk-delete
feature/messaging/websocket-support

# Avoid: Vague names
feature/fix-bug
feature/improvements
```

### 2. Multi-Service Features
```bash
# Branch name shows all affected services
feature/report-messaging-integration

# Commit messages clarify each service's changes
git commit -m "feat(report): add message_count field to reports API"
git commit -m "feat(messaging): add report_id index for performance"
```

### 3. Database Migrations
```bash
# Include migration scripts in feature branch
feature/auth/2fa-support
├── services/auth/src/...
└── database/migrations/2025_10_23_add_2fa_to_users.sql

# Commit migration separately
git add database/migrations/
git commit -m "chore(auth): add 2fa_secret column migration"
```

### 4. Independent Service Deployment
```bash
# Deploy only changed service
git diff main --name-only
# Output: services/auth/src/Controllers/AuthController.php

# Build and deploy only auth-service
docker-compose build auth-service
docker-compose up -d auth-service
```

---

## Summary

**For SpeakUp Platform:**

```
✅ Simplified Workflow
  - main branch (production)
  - feature/* branches (short-lived)
  - hotfix/* branches (emergency fixes)
  - develop branch (optional, if you need staging)
```

**Key Benefits:**
- Simple and easy to understand
- Perfect for microservices with Docker
- Supports CI/CD best practices
- Fast development cycle
- Independent service deployments

**Next Steps:**
1. Initialize Git repository
2. Create `.gitignore` file
3. Make initial commit
4. Set up GitHub/GitLab repository
5. Configure branch protection rules (require PR reviews for main)
6. Set up CI/CD pipeline
7. Start using feature branches!
