# Nginx Configuration Summary - SpeakUp Platform

## Overview

This document summarizes the Nginx reverse proxy setup for the SpeakUp SpeakUp Whistleblowing Platform.

---

## Architecture

### Nginx in Docker Container ✅

```
Internet
    ↓
Azure VM Public IP (YOUR-SERVER-IP)
    ↓
┌─────────────────────────────────────┐
│   Nginx Container                   │
│   - Port 80 (HTTP)                  │
│   - Port 8081 (Compliance Portal)   │
└─────────────────────────────────────┘
         ↓                    ↓
    Port 80              Port 8081
         ↓                    ↓
┌──────────────────┐  ┌──────────────────┐
│  User Portal     │  │ Compliance       │
│  Container       │  │ Portal Container │
│  (Internal)      │  │ (Internal)       │
└──────────────────┘  └──────────────────┘
```

---

## File Structure

```
nginx/
├── nginx.conf                      # Main Nginx configuration
├── conf.d/
│   ├── user-portal.conf           # Public whistleblower interface
│   └── compliance-portal.conf     # Admin compliance interface
└── ssl/                           # SSL certificates (empty for now)
```

---

## Configuration Details

### Main Configuration (nginx.conf)

**Location:** `nginx/nginx.conf`

**Key Settings:**
- Worker processes: Auto (based on CPU cores)
- Worker connections: 1024
- Gzip compression: Enabled
- Security headers: Enabled
  - X-Frame-Options: SAMEORIGIN
  - X-Content-Type-Options: nosniff
  - X-XSS-Protection: Enabled

### User Portal Configuration

**Location:** `nginx/conf.d/user-portal.conf`

**Upstream:** `user-portal:80`

**Settings:**
- Listen Port: 80 (HTTP)
- Server Name: `_` (accepts all hostnames)
- Client Max Body Size: 10M
- Proxy Timeouts: 60 seconds

**Routes:**
- `/` → User Portal Container
- `/health` → Health check endpoint

**Access URL:**
```
http://YOUR_VM_IP
```

### Compliance Portal Configuration

**Location:** `nginx/conf.d/compliance-portal.conf`

**Upstream:** `compliance-portal:80`

**Settings:**
- Listen Port: 8081 (HTTP)
- Server Name: `_` (accepts all hostnames)
- Client Max Body Size: 50M (larger for file uploads)
- Proxy Timeouts: 600 seconds (10 minutes for long operations)

**Optional Features:**
- IP Whitelist (commented out, can be enabled)

**Access URL:**
```
http://YOUR_VM_IP:8081
```

---

## Docker Compose Integration

Add this to your `docker-compose.yml`:

```yaml
services:
  # ... existing services ...

  # Nginx Reverse Proxy
  nginx:
    image: nginx:alpine
    container_name: speakup-nginx
    restart: unless-stopped
    ports:
      - "80:80"
      - "8081:8081"
    volumes:
      - ./nginx/nginx.conf:/etc/nginx/nginx.conf:ro
      - ./nginx/conf.d:/etc/nginx/conf.d:ro
      - ./nginx/ssl:/etc/nginx/ssl:ro
      - nginx-logs:/var/log/nginx
    depends_on:
      - user-portal
      - compliance-portal
    networks:
      - speakup-network
    healthcheck:
      test: ["CMD", "nginx", "-t"]
      interval: 30s
      timeout: 10s
      retries: 3

volumes:
  # ... existing volumes ...
  nginx-logs:
```

---

## Access URLs

### Development/Testing

```
User Portal (Public):      http://YOUR-SERVER-IP
Compliance Portal (Admin): http://YOUR-SERVER-IP:8081
```

### Production (After Domain Setup)

```
User Portal:       https://speakup.yourdomain.com
Compliance Portal: https://admin.speakup.yourdomain.com
```

---

## Port Mapping

| Service | Container Port | Host Port | Access |
|---------|---------------|-----------|--------|
| User Portal | 80 | 80 | Public |
| Compliance Portal | 80 | 8081 | Internal/Admin |
| Auth Service | 3001 | - | Internal only |
| Report Service | 3002 | - | Internal only |
| Messaging Service | 3003 | - | Internal only |
| File Service | 3004 | - | Internal only |
| Notification Service | 3005 | - | Internal only |
| Analytics Service | 3006 | - | Internal only |
| User Management | 3007 | - | Internal only |
| Settings Service | 3008 | - | Internal only |
| Form Builder | 3009 | - | Internal only |
| PostgreSQL | 5432 | - | Internal only |

**Note:** Only Nginx ports (80, 8081) are exposed to the internet. All backend services are internal only (more secure).

---

## Security Features

### Current Setup

✅ **Security Headers:**
- X-Frame-Options: SAMEORIGIN (prevents clickjacking)
- X-Content-Type-Options: nosniff (prevents MIME sniffing)
- X-XSS-Protection: Enabled (XSS attack protection)

✅ **Internal Services:**
- All backend services accessible only via internal Docker network
- No direct external access to databases or APIs

✅ **File Upload Limits:**
- User Portal: 10MB max
- Compliance Portal: 50MB max

### Optional Security Enhancements

#### 1. IP Whitelist for Compliance Portal

Uncomment in `nginx/conf.d/compliance-portal.conf`:

```nginx
# Allow only specific IPs
allow 10.0.0.0/8;        # Internal network
allow 203.0.113.0/24;    # Your office IP range
deny all;
```

#### 2. Rate Limiting

Add to `nginx/nginx.conf`:

```nginx
http {
    # Rate limiting zone (100 requests per minute per IP)
    limit_req_zone $binary_remote_addr zone=general:10m rate=100r/m;

    # Apply to all servers
    limit_req zone=general burst=20;
}
```

#### 3. Basic Authentication (Temporary)

For compliance portal before production:

```bash
# Create password file
docker exec speakup-nginx htpasswd -c /etc/nginx/.htpasswd admin

# Add to compliance-portal.conf
location / {
    auth_basic "Compliance Portal";
    auth_basic_user_file /etc/nginx/.htpasswd;
    proxy_pass http://compliance-portal;
}
```

---

## SSL/TLS Setup (Production)

### Option 1: Let's Encrypt (Free SSL) ✅

**Step 1: Update Nginx Configuration**

Uncomment HTTPS sections in:
- `nginx/conf.d/user-portal.conf`
- `nginx/conf.d/compliance-portal.conf`

**Step 2: Add Certbot to docker-compose.yml**

```yaml
certbot:
  image: certbot/certbot
  container_name: speakup-certbot
  volumes:
    - ./nginx/ssl:/etc/letsencrypt
    - ./nginx/certbot-webroot:/var/www/certbot
  entrypoint: "/bin/sh -c 'trap exit TERM; while :; do certbot renew; sleep 12h & wait $${!}; done;'"
```

**Step 3: Get Certificate**

```bash
docker-compose run --rm certbot certonly \
  --webroot -w /var/www/certbot \
  --email admin@yourdomain.com \
  --agree-tos \
  --no-eff-email \
  -d speakup.yourdomain.com \
  -d admin.speakup.yourdomain.com
```

**Step 4: Update Nginx SSL Paths**

```nginx
ssl_certificate /etc/letsencrypt/live/speakup.yourdomain.com/fullchain.pem;
ssl_certificate_key /etc/letsencrypt/live/speakup.yourdomain.com/privkey.pem;
```

**Step 5: Restart Nginx**

```bash
docker-compose restart nginx
```

### Option 2: Azure Application Gateway SSL

Let Azure handle SSL termination (easier but costs $150-200/month).

---

## Deployment Steps

### 1. Clone Repository

```bash
# SSH to Azure VM
ssh -i /path/to/key.pem your-username@YOUR-SERVER-IP

# Navigate to data disk
cd /mnt/speakup

# Clone repository
git clone https://github.com/your-org/SpeakUp-Whistleblowing-Platform.git .
```

### 2. Verify Nginx Configuration

```bash
# Check Nginx config files
ls -la nginx/
ls -la nginx/conf.d/

# View configuration
cat nginx/nginx.conf
cat nginx/conf.d/user-portal.conf
```

### 3. Deploy All Services

```bash
# Start all services including Nginx
docker-compose up -d

# Check Nginx status
docker-compose ps nginx

# View Nginx logs
docker-compose logs nginx

# Test Nginx configuration
docker exec speakup-nginx nginx -t
```

### 4. Verify Access

```bash
# Test user portal
curl http://localhost

# Test compliance portal
curl http://localhost:8081

# From external machine
curl http://YOUR-SERVER-IP
curl http://YOUR-SERVER-IP:8081
```

---

## Monitoring & Logs

### View Nginx Logs

```bash
# Real-time access logs
docker-compose logs -f nginx

# Access log (inside container)
docker exec speakup-nginx tail -f /var/log/nginx/access.log

# Error log
docker exec speakup-nginx tail -f /var/log/nginx/error.log
```

### Check Nginx Status

```bash
# Container status
docker-compose ps nginx

# Nginx process inside container
docker exec speakup-nginx ps aux | grep nginx

# Test configuration
docker exec speakup-nginx nginx -t

# Reload configuration (without downtime)
docker exec speakup-nginx nginx -s reload
```

### Performance Metrics

```bash
# Connection count
docker exec speakup-nginx netstat -an | grep :80 | wc -l

# Active requests
docker exec speakup-nginx ps aux | grep nginx
```

---

## Troubleshooting

### Issue 1: Cannot Access Portal

**Symptoms:**
- Browser shows "Connection refused"
- `curl http://vm-ip` fails

**Solution:**
```bash
# Check Nginx is running
docker-compose ps nginx

# Check logs
docker-compose logs nginx

# Restart Nginx
docker-compose restart nginx

# Check Azure NSG allows port 80
# Azure Portal → VM → Networking → Inbound rules
```

### Issue 2: 502 Bad Gateway

**Symptoms:**
- Nginx returns 502 error
- "upstream prematurely closed connection"

**Solution:**
```bash
# Check backend containers are running
docker-compose ps

# Check backend service logs
docker-compose logs user-portal
docker-compose logs compliance-portal

# Verify network connectivity
docker exec speakup-nginx ping user-portal
docker exec speakup-nginx ping compliance-portal

# Restart backend services
docker-compose restart user-portal compliance-portal
```

### Issue 3: SSL Certificate Errors

**Symptoms:**
- "Certificate not valid"
- HTTPS not working

**Solution:**
```bash
# Check certificate files exist
docker exec speakup-nginx ls -la /etc/nginx/ssl/

# Verify certificate
docker exec speakup-nginx openssl x509 -in /etc/nginx/ssl/certificate.crt -text -noout

# Test SSL configuration
docker exec speakup-nginx nginx -t

# Regenerate Let's Encrypt certificate
docker-compose run --rm certbot renew --force-renewal
```

### Issue 4: Slow Response

**Symptoms:**
- Pages load slowly
- Timeout errors

**Solution:**
```bash
# Check proxy timeouts in nginx config
# Increase if needed:
proxy_connect_timeout 300s;
proxy_send_timeout 300s;
proxy_read_timeout 300s;

# Restart Nginx
docker-compose restart nginx

# Check backend service performance
docker stats
```

---

## Maintenance

### Update Nginx Configuration

```bash
# 1. Edit configuration files
nano nginx/conf.d/user-portal.conf

# 2. Test configuration
docker exec speakup-nginx nginx -t

# 3. Reload (no downtime)
docker exec speakup-nginx nginx -s reload

# Or restart container
docker-compose restart nginx
```

### Update Nginx Version

```bash
# Update docker-compose.yml
nginx:
  image: nginx:1.25-alpine  # Update version

# Pull new image
docker-compose pull nginx

# Restart with new image
docker-compose up -d nginx
```

### Rotate Logs

```bash
# Configure log rotation
docker exec speakup-nginx sh -c "echo '
/var/log/nginx/*.log {
    daily
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 nginx nginx
    sharedscripts
    postrotate
        docker exec speakup-nginx nginx -s reopen
    endscript
}
' > /etc/logrotate.d/nginx"
```

---

## Benefits Summary

### ✅ Why Nginx in Container?

1. **Portable** - Works on any machine with Docker
2. **Consistent** - Same setup in dev/staging/production
3. **Easy Recovery** - Recreate in minutes if VM fails
4. **Version Control** - Configuration tracked in Git
5. **No OS Dependency** - Survives OS updates/corruption
6. **Free** - No additional Azure costs
7. **Simple Management** - One `docker-compose` command

### ✅ vs Other Options

| Feature | Nginx Container | Azure App Gateway | Nginx on VM |
|---------|----------------|-------------------|-------------|
| **Cost** | FREE | $150-200/month | FREE |
| **Setup Time** | 10 minutes | 1-2 hours | 30 minutes |
| **Portability** | ✅ High | ❌ Locked to Azure | ❌ Locked to VM |
| **Recovery** | ✅ 5 minutes | ✅ Managed | ⚠️ 30+ minutes |
| **SSL** | Manual/Free | ✅ Managed | Manual/Free |
| **WAF** | ❌ No | ✅ Yes | ❌ No |

---

## Quick Reference

### Common Commands

```bash
# Start all services
docker-compose up -d

# Stop all services
docker-compose down

# Restart Nginx
docker-compose restart nginx

# View logs
docker-compose logs -f nginx

# Test configuration
docker exec speakup-nginx nginx -t

# Reload configuration
docker exec speakup-nginx nginx -s reload

# Check status
docker-compose ps nginx

# Access Nginx shell
docker exec -it speakup-nginx sh
```

### Configuration Files

```bash
# Main config
nginx/nginx.conf

# User portal
nginx/conf.d/user-portal.conf

# Compliance portal
nginx/conf.d/compliance-portal.conf

# SSL certificates (after setup)
nginx/ssl/certificate.crt
nginx/ssl/private.key
```

### Access URLs

```bash
# Local (from VM)
http://localhost              # User portal
http://localhost:8081         # Compliance portal

# External (from internet)
http://YOUR-SERVER-IP          # User portal
http://YOUR-SERVER-IP:8081     # Compliance portal

# Production (after domain setup)
https://speakup.yourdomain.com       # User portal
https://admin.speakup.yourdomain.com # Compliance portal
```

---

## Next Steps

1. ✅ Nginx configuration created
2. ⏭️ Clone repository to Azure VM
3. ⏭️ Deploy with `docker-compose up -d`
4. ⏭️ Test access from browser
5. ⏭️ Configure domain names (optional)
6. ⏭️ Setup SSL/TLS (production)
7. ⏭️ Enable IP whitelist for compliance portal (optional)

---

**Your Nginx reverse proxy is ready to deploy!** 🚀
