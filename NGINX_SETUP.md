# Nginx Reverse Proxy Setup for SpeakUp Platform

## Architecture Options

### Recommended: Nginx in Docker Container ✅

This setup keeps everything containerized and portable.

---

## Option 1: Nginx Container (Recommended) ✅

### Architecture Diagram

```
Internet (Port 80/443)
    ↓
Azure VM Public IP
    ↓
Nginx Container (Port 80/443)
    ↓
    ├─→ User Portal Container (Port 8080)
    └─→ Compliance Portal Container (Port 8081)
```

### Benefits

- ✅ Everything in containers (consistent architecture)
- ✅ Easy to recreate on new VM
- ✅ Managed with docker-compose
- ✅ No OS dependency
- ✅ Portable across environments
- ✅ Free (no extra Azure costs)

---

## Implementation Steps

### Step 1: Create Nginx Configuration Directory

```bash
# On your local machine or VM
cd "/mnt/d/Speak Up Platform - Whistleblowing Platform"
mkdir -p nginx/conf.d
mkdir -p nginx/ssl
```

### Step 2: Create Nginx Configuration File

Create file: `nginx/nginx.conf`

```nginx
user nginx;
worker_processes auto;
error_log /var/log/nginx/error.log warn;
pid /var/run/nginx.pid;

events {
    worker_connections 1024;
}

http {
    include /etc/nginx/mime.types;
    default_type application/octet-stream;

    log_format main '$remote_addr - $remote_user [$time_local] "$request" '
                    '$status $body_bytes_sent "$http_referer" '
                    '"$http_user_agent" "$http_x_forwarded_for"';

    access_log /var/log/nginx/access.log main;

    sendfile on;
    tcp_nopush on;
    keepalive_timeout 65;
    gzip on;

    # Include all configuration files
    include /etc/nginx/conf.d/*.conf;
}
```

### Step 3: Create Virtual Host Configurations

#### User Portal Configuration

Create file: `nginx/conf.d/user-portal.conf`

```nginx
# User Portal - Public Interface
server {
    listen 80;
    server_name speakup.yourdomain.com;  # Change to your domain

    # Redirect HTTP to HTTPS (after SSL is configured)
    # return 301 https://$server_name$request_uri;

    location / {
        proxy_pass http://user-portal;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;

        # WebSocket support (if needed later)
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
    }
}

# HTTPS Configuration (uncomment after SSL setup)
# server {
#     listen 443 ssl http2;
#     server_name speakup.yourdomain.com;
#
#     ssl_certificate /etc/nginx/ssl/certificate.crt;
#     ssl_certificate_key /etc/nginx/ssl/private.key;
#     ssl_protocols TLSv1.2 TLSv1.3;
#     ssl_ciphers HIGH:!aNULL:!MD5;
#
#     location / {
#         proxy_pass http://user-portal;
#         proxy_set_header Host $host;
#         proxy_set_header X-Real-IP $remote_addr;
#         proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
#         proxy_set_header X-Forwarded-Proto $scheme;
#     }
# }
```

#### Compliance Portal Configuration

Create file: `nginx/conf.d/compliance-portal.conf`

```nginx
# Compliance Portal - Admin Interface
server {
    listen 80;
    server_name admin.speakup.yourdomain.com;  # Change to your domain

    # IP Whitelist (optional - restrict to office IPs)
    # allow 203.0.113.0/24;  # Your office IP range
    # deny all;

    location / {
        proxy_pass http://compliance-portal;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;

        # Longer timeout for admin operations
        proxy_connect_timeout 600s;
        proxy_send_timeout 600s;
        proxy_read_timeout 600s;
    }
}

# HTTPS Configuration (uncomment after SSL setup)
# server {
#     listen 443 ssl http2;
#     server_name admin.speakup.yourdomain.com;
#
#     ssl_certificate /etc/nginx/ssl/certificate.crt;
#     ssl_certificate_key /etc/nginx/ssl/private.key;
#     ssl_protocols TLSv1.2 TLSv1.3;
#     ssl_ciphers HIGH:!aNULL:!MD5;
#
#     location / {
#         proxy_pass http://compliance-portal;
#         proxy_set_header Host $host;
#         proxy_set_header X-Real-IP $remote_addr;
#         proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
#         proxy_set_header X-Forwarded-Proto $scheme;
#     }
# }
```

### Step 4: Update docker-compose.yml

Add Nginx service to your `docker-compose.yml`:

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
      - "443:443"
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

### Step 5: Update Portal Ports (Optional)

Since Nginx will handle external traffic, you can make portals internal-only:

```yaml
# User Portal - Internal only
user-portal:
  # Remove or comment out ports section
  # ports:
  #   - "8080:80"
  # Nginx will access via internal network

# Compliance Portal - Internal only
compliance-portal:
  # Remove or comment out ports section
  # ports:
  #   - "8081:80"
  # Nginx will access via internal network
```

---

## Deployment

### Deploy All Services

```bash
# Clone repository
cd /mnt/speakup
git clone https://github.com/your-org/SpeakUp-Whistleblowing-Platform.git .

# Deploy
docker-compose up -d

# Check Nginx is running
docker-compose logs nginx

# Verify all services
docker-compose ps
```

### Access Your Application

```
User Portal:       http://your-vm-ip (or http://speakup.yourdomain.com)
Compliance Portal: http://admin.speakup.yourdomain.com
```

---

## SSL/TLS Setup (Production)

### Option A: Let's Encrypt (Free SSL) ✅

```bash
# Add certbot to docker-compose
certbot:
  image: certbot/certbot
  container_name: speakup-certbot
  volumes:
    - ./nginx/ssl:/etc/letsencrypt
    - ./nginx/certbot-webroot:/var/www/certbot
  command: certonly --webroot -w /var/www/certbot --email admin@yourdomain.com --agree-tos --no-eff-email -d speakup.yourdomain.com -d admin.speakup.yourdomain.com
```

Update Nginx config:
```nginx
# Add to user-portal.conf
location /.well-known/acme-challenge/ {
    root /var/www/certbot;
}
```

Get certificate:
```bash
docker-compose run --rm certbot
```

### Option B: Azure Application Gateway SSL

If using Azure Application Gateway, SSL terminates there (easier).

---

## Option 2: Azure Application Gateway (Alternative)

### When to Use

- Need Web Application Firewall (WAF)
- Need load balancing across multiple VMs
- Want Azure-managed SSL
- Have budget ($150-200/month)

### Setup via Azure Portal

1. **Create Application Gateway**
   - Resource Group: Your RG
   - Name: speakup-appgw
   - Tier: Standard_v2 or WAF_v2
   - Virtual Network: Same as VM

2. **Configure Backend Pools**
   - Pool 1: User Portal
     - Target: VM IP (YOUR-SERVER-IP:8080)
   - Pool 2: Compliance Portal
     - Target: VM IP (YOUR-SERVER-IP:8081)

3. **Configure HTTP Settings**
   - User Portal: Port 8080, HTTP
   - Compliance Portal: Port 8081, HTTP

4. **Configure Listeners**
   - Listener 1: Port 80/443, Host: speakup.yourdomain.com
   - Listener 2: Port 80/443, Host: admin.speakup.yourdomain.com

5. **Configure Rules**
   - Rule 1: Listener 1 → User Portal Backend
   - Rule 2: Listener 2 → Compliance Portal Backend

### Benefits

- ✅ Managed SSL certificates
- ✅ DDoS protection
- ✅ Web Application Firewall
- ✅ Auto-scaling support
- ✅ Health probes

### Drawbacks

- ❌ ~$150-200/month cost
- ❌ More complex setup
- ❌ Overkill for single VM

---

## Option 3: Nginx on VM (Not Recommended)

### If You Really Want Local Nginx

```bash
# Install Nginx on Ubuntu
sudo apt update
sudo apt install -y nginx

# Create configuration
sudo nano /etc/nginx/sites-available/speakup

# Enable site
sudo ln -s /etc/nginx/sites-available/speakup /etc/nginx/sites-enabled/

# Test and reload
sudo nginx -t
sudo systemctl reload nginx
```

**Issues:**
- ❌ Configuration tied to VM
- ❌ Lost if VM corrupts
- ❌ Manual management
- ❌ Harder to recreate

---

## Comparison Table

| Feature | Nginx Container | Application Gateway | Nginx on VM |
|---------|----------------|---------------------|-------------|
| **Cost** | FREE | $150-200/month | FREE |
| **Setup Time** | 10 minutes | 1-2 hours | 30 minutes |
| **Portability** | ✅ High | ❌ Tied to Azure | ❌ Tied to VM |
| **Disaster Recovery** | ✅ Easy | ✅ Managed | ⚠️ Manual |
| **SSL Management** | Manual/Let's Encrypt | ✅ Managed | Manual/Let's Encrypt |
| **WAF** | ❌ No | ✅ Yes | ❌ No |
| **Load Balancing** | ❌ Single VM | ✅ Multi-VM | ❌ Single VM |
| **Recommended** | ✅✅ **BEST** | ⚠️ If budget | ❌ Not recommended |

---

## Recommendation

### For Your Project: **Nginx in Container** ✅

**Why:**
1. **Consistent architecture** - everything containerized
2. **Easy disaster recovery** - clone repo + docker-compose up
3. **Portable** - move to any VM in minutes
4. **Free** - no extra costs
5. **Simple** - managed with docker-compose

**When to use Application Gateway:**
- You need WAF protection
- You have multiple VMs
- You have budget for it
- You want Azure-managed SSL

---

## Next Steps

1. ✅ Add Nginx configuration files to repository
2. ✅ Update docker-compose.yml
3. ✅ Commit and push to GitHub
4. ✅ Clone on Azure VM
5. ✅ Deploy with docker-compose up -d
6. ✅ Access via http://vm-ip

**Ready to add Nginx configuration to your repository?** 🚀
