# Git Quick Start Guide - SpeakUp Platform

## Simple Setup (Private Repository)

### First Time Setup

```bash
# 1. Initialize Git
cd "/mnt/d/Speak Up Platform - Whistleblowing Platform"
git init
git branch -M main

# 2. Add all files (including .env)
git add .

# 3. Commit
git commit -m "chore: initial commit - SpeakUp platform"

# 4. Add your private GitHub/GitLab repository
git remote add origin https://github.com/yourusername/speakup-platform.git

# 5. Push
git push -u origin main
```

That's it! Your `.env` file with credentials is now in your private repository.

---

## Daily Work

### Create New Feature

```bash
# 1. Create feature branch
git checkout -b feature/your-feature-name

# 2. Make changes, then commit
git add .
git commit -m "feat: description of your changes"

# 3. Push
git push origin feature/your-feature-name

# 4. Create Pull Request on GitHub/GitLab
# 5. After merge, delete branch
git checkout main
git pull
git branch -d feature/your-feature-name
```

### Quick Changes

```bash
# Make changes
git add .
git commit -m "fix: description"
git push origin main
```

---

## On Production Server

```bash
# 1. Clone (includes .env automatically)
git clone https://github.com/yourusername/speakup-platform.git
cd speakup-platform

# 2. Edit .env if needed for production
nano .env
# Update passwords, domains, etc.

# 3. Start services
docker-compose up -d
```

### Update Production

```bash
# Pull latest changes
git pull origin main

# Restart services
docker-compose restart

# Or rebuild if needed
docker-compose build
docker-compose up -d
```

---

## Common Commands

```bash
# Check status
git status

# View changes
git diff

# View commit history
git log --oneline

# Switch branches
git checkout branch-name

# Pull latest changes
git pull origin main

# Push changes
git push origin branch-name

# Restart specific service
docker-compose restart auth-service

# View logs
docker-compose logs -f auth-service
```

---

## Branch Naming

```
feature/service-name-description
feature/auth-2fa
feature/report-export
feature/messaging-attachments

hotfix/critical-bug-description
hotfix/sql-injection-fix
hotfix/login-error
```

---

## Commit Messages

```bash
# Feature
git commit -m "feat(auth): add 2FA support"

# Bug fix
git commit -m "fix(report): correct date validation"

# Update
git commit -m "chore(env): update SMTP credentials"

# Documentation
git commit -m "docs(readme): add deployment steps"
```

---

## Simple Workflow

```
main branch
    │
    ├── feature/new-feature-1
    │   └── (work, commit, push, merge)
    │
    ├── feature/new-feature-2
    │   └── (work, commit, push, merge)
    │
    └── hotfix/urgent-fix
        └── (work, commit, push, merge)
```

---

## Summary

**Your repository is PRIVATE, so:**
- ✅ Commit `.env` with credentials
- ✅ Simple clone and deploy
- ✅ No complex secret management needed
- ✅ Easy updates with `git pull`

**Keep it simple!**
