# How to Change Monitoring Domain

This guide explains how to change the Grafana monitoring domain if you move to a different server or change your domain name.

## Current Configuration

**Current Domain:** `monitor.example.com`
**Configured in:** `.env` file (environment variables)

## Why Use Environment Variables?

We use environment variables so you **DON'T have to edit** `docker-compose.yml` or Nginx config files when you change domains or move to a new server. Just update the `.env` file!

## Step-by-Step: Change Monitoring Domain

### 1. Edit the `.env` File

Open `/mnt/speakup/.env` and find these lines (around line 189):

```bash
# Grafana Configuration
GRAFANA_DOMAIN=monitor.example.com
GRAFANA_PROTOCOL=http
```

**Change the domain:**
```bash
GRAFANA_DOMAIN=your-new-domain.com
GRAFANA_PROTOCOL=http  # or https if using SSL
```

**Example:**
```bash
GRAFANA_DOMAIN=monitoring.mycompany.com
GRAFANA_PROTOCOL=https
```

### 2. Update Nginx Configuration

Edit `/mnt/speakup/nginx/conf.d/monitoring.conf` and change the `server_name`:

**Find this line:**
```nginx
server_name monitor.example.com;
```

**Change to:**
```nginx
server_name your-new-domain.com;
```

### 3. Restart Services

```bash
cd /mnt/speakup

# Restart Grafana to pick up new domain
docker-compose restart grafana

# Restart Nginx to pick up new server_name
docker-compose restart nginx
```

### 4. Verify Changes

```bash
# Check Grafana environment variables
docker exec speakup-grafana env | grep GF_SERVER

# Expected output:
# GF_SERVER_ROOT_URL=http://your-new-domain.com
# GF_SERVER_DOMAIN=your-new-domain.com

# Test Nginx configuration
curl -I -H "Host: your-new-domain.com" http://localhost/health
# Expected: HTTP/1.1 200 OK
```

### 5. Update Azure Application Gateway

In Azure Portal, update:
1. **Backend Health Probe:**
   - Change Host to: `your-new-domain.com`

2. **Listener:**
   - Change Host name to: `your-new-domain.com`

3. **DNS:**
   - Add A record: `your-new-domain.com` → Application Gateway Public IP

### 6. Test Access

```bash
# Test from your local machine
curl -I http://your-new-domain.com

# Access in browser
open http://your-new-domain.com
```

## Quick Reference

### Files to Update

| File | What to Change | Example |
|------|---------------|---------|
| `.env` | `GRAFANA_DOMAIN=` | `GRAFANA_DOMAIN=monitor.company.com` |
| `.env` | `GRAFANA_PROTOCOL=` | `GRAFANA_PROTOCOL=https` (if using SSL) |
| `nginx/conf.d/monitoring.conf` | `server_name` | `server_name monitor.company.com;` |

### Commands

```bash
# Restart services
docker-compose restart grafana nginx

# Verify configuration
docker exec speakup-grafana env | grep GF_SERVER
docker exec speakup-nginx nginx -t

# Test health endpoint
curl -I -H "Host: NEW-DOMAIN" http://localhost/health
```

## Deployment to New Server

When deploying to a completely new server with a new domain:

### 1. Clone Repository
```bash
git clone <your-repo>
cd speakup
```

### 2. Create Data Directories
```bash
sudo mkdir -p /mnt/monitoring-data/{prometheus-data,grafana-data}
sudo chown -R 65534:65534 /mnt/monitoring-data/prometheus-data
sudo chown -R 472:472 /mnt/monitoring-data/grafana-data
```

### 3. Update .env File
```bash
nano .env

# Change:
GRAFANA_DOMAIN=your-new-server-domain.com
GRAFANA_PROTOCOL=http  # or https
```

### 4. Update Nginx Config
```bash
nano nginx/conf.d/monitoring.conf

# Change server_name to your new domain
```

### 5. Start Services
```bash
docker-compose up -d
```

### 6. Configure Azure Application Gateway
- Point to new server IP
- Use new domain name
- Update DNS records

## Enable HTTPS

To switch from HTTP to HTTPS:

### 1. Update .env
```bash
GRAFANA_PROTOCOL=https
```

### 2. Configure SSL on Azure Application Gateway
- Upload SSL certificate
- Create HTTPS listener (port 443)
- Update routing rule

### 3. Restart Grafana
```bash
docker-compose restart grafana
```

### 4. Verify
```bash
docker exec speakup-grafana env | grep GF_SERVER
# Should show: GF_SERVER_ROOT_URL=https://your-domain.com
```

## Using Different Domains for Different Environments

You can use different domains for dev/staging/production:

### Development Server
```bash
# .env
GRAFANA_DOMAIN=monitor-dev.company.com
GRAFANA_PROTOCOL=http
```

### Staging Server
```bash
# .env
GRAFANA_DOMAIN=monitor-staging.company.com
GRAFANA_PROTOCOL=https
```

### Production Server
```bash
# .env
GRAFANA_DOMAIN=monitor.company.com
GRAFANA_PROTOCOL=https
```

## Troubleshooting

### Issue: CSS/JS not loading after domain change

**Cause:** Grafana still using old domain

**Fix:**
```bash
# Stop and remove Grafana container
docker-compose stop grafana
docker rm speakup-grafana

# Start fresh
docker-compose up -d grafana

# Verify environment variables
docker exec speakup-grafana env | grep GF_SERVER
```

### Issue: 502 Bad Gateway

**Cause:** Nginx can't reach Grafana

**Fix:**
```bash
# Check Grafana is running
docker-compose ps grafana

# Test connection
docker exec speakup-nginx wget -O- http://grafana:3000/api/health
```

### Issue: Backend "Unhealthy" in Azure Portal

**Cause:** Health probe using wrong domain

**Fix:**
- Update health probe host in Azure Application Gateway
- Or change Nginx config to accept health checks from any host:
  ```nginx
  location /health {
      # Accept health checks from any host
      access_log off;
      return 200 "healthy\n";
      add_header Content-Type text/plain;
  }
  ```

## Summary

✅ **Easy to change:** Just edit `.env` file
✅ **Portable:** Works on any server
✅ **No code changes:** docker-compose.yml uses variables
✅ **Git-friendly:** Each environment has its own `.env`

**Key files:**
1. `.env` → Change `GRAFANA_DOMAIN` and `GRAFANA_PROTOCOL`
2. `nginx/conf.d/monitoring.conf` → Change `server_name`
3. Restart: `docker-compose restart grafana nginx`

That's it! 🎉
