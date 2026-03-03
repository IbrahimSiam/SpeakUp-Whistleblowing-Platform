# Azure Application Gateway Setup for SpeakUp Monitoring

This guide explains how to configure Azure Application Gateway to route traffic from `monitor.example.com` to your Grafana monitoring dashboard.

## Overview

**Architecture:**
```
Internet → Azure Application Gateway → Backend Pool (VM IP: YOUR-SERVER-IP:80) → Nginx → Grafana
```

**Domain:** `monitor.example.com`
**Backend Server IP:** `YOUR-SERVER-IP`
**Backend Port:** `80` (Nginx)
**Health Check:** `/health`

## Prerequisites

- ✅ Grafana configured with domain: `monitor.example.com`
- ✅ Nginx configured to proxy Grafana
- ✅ Azure Application Gateway created
- ✅ DNS A record: `monitor.example.com` → Application Gateway Public IP

## Step-by-Step Configuration

### 1. Backend Pool Configuration

**Name:** `speakup-monitoring-backend`

**Backend Target:**
- Type: `IP address or FQDN`
- Target: `YOUR-SERVER-IP`

### 2. Backend Settings (HTTP Settings)

**Name:** `monitoring-http-settings`

| Setting | Value |
|---------|-------|
| Protocol | `HTTP` |
| Port | `80` |
| Cookie-based affinity | `Disabled` |
| Connection draining | `Disabled` (optional) |
| Request timeout | `20 seconds` |
| Override backend path | Leave empty |
| Use custom probe | `Yes` (see probe config below) |

**Advanced Settings:**
- Override with new host name: `No` (preserve original host header)
- Host name override: Leave blank

### 3. Health Probe Configuration

**Name:** `monitoring-health-probe`

| Setting | Value |
|---------|-------|
| Protocol | `HTTP` |
| Host | `monitor.example.com` |
| Pick host name from backend settings | `No` |
| Path | `/health` |
| Interval (seconds) | `30` |
| Timeout (seconds) | `30` |
| Unhealthy threshold | `3` |

**Expected Response:**
- Status code: `200`
- Response body: `healthy`

### 4. Listener Configuration

**Name:** `monitoring-listener`

| Setting | Value |
|---------|-------|
| Listener name | `monitoring-listener` |
| Frontend IP | `Public` |
| Protocol | `HTTP` (or HTTPS if SSL configured) |
| Port | `80` (or `443` for HTTPS) |
| Listener type | `Basic` |
| Error page URL | `No` |

**For HTTPS Listener (Recommended):**
| Setting | Value |
|---------|-------|
| Protocol | `HTTPS` |
| Port | `443` |
| HTTPS settings | Choose your SSL certificate |
| Certificate | Upload or select from Key Vault |

### 5. Routing Rule Configuration

**Name:** `monitoring-routing-rule`

| Setting | Value |
|---------|-------|
| Rule name | `monitoring-routing-rule` |
| Priority | `100` (adjust based on your setup) |
| Listener | `monitoring-listener` |
| Backend target | `speakup-monitoring-backend` |
| Backend settings | `monitoring-http-settings` |

### 6. DNS Configuration

**DNS Record:**
| Type | Name | Value |
|------|------|-------|
| A | `monitor` | `<Application Gateway Public IP>` |

Or use CNAME:
| Type | Name | Value |
|------|------|-------|
| CNAME | `monitor` | `<Application Gateway DNS name>` |

**Verify DNS:**
```bash
nslookup monitor.example.com
# Should return Application Gateway Public IP
```

## Testing the Setup

### 1. Test Backend Server Health (Direct Access)

```bash
# SSH to your VM and test locally
curl -I http://YOUR-SERVER-IP/health
# Expected: HTTP/1.1 200 OK

# Test Grafana through Nginx
curl -I -H "Host: monitor.example.com" http://YOUR-SERVER-IP/
# Expected: HTTP/1.1 200 OK or 302 redirect to /login
```

### 2. Test from Your Local Machine

```bash
# Test DNS resolution
nslookup monitor.example.com

# Test HTTP access
curl -I http://monitor.example.com
# Expected: HTTP/1.1 200 OK or redirect to /login

# Test full page load
curl http://monitor.example.com
```

### 3. Test in Browser

Open: `http://monitor.example.com` (or `https://` if SSL configured)

Expected:
- Grafana login page should appear
- Username: `admin`
- Password: `admin`

### 4. Check Application Gateway Health

In Azure Portal:
1. Go to Application Gateway
2. Navigate to **Backend health**
3. Verify: `speakup-monitoring-backend` shows **Healthy** (green)

## Troubleshooting

### Backend shows "Unhealthy" in Azure Portal

**Cause 1: Health probe failing**
```bash
# Test health endpoint directly
curl -v http://YOUR-SERVER-IP/health

# Check Nginx logs
docker-compose logs nginx | grep health
```

**Cause 2: NSG (Network Security Group) blocking traffic**
- Ensure NSG allows inbound traffic on port 80 from Application Gateway subnet
- Check VM NSG rules: `Application Gateway → VM on port 80` should be allowed

**Cause 3: Wrong health probe configuration**
- Verify probe path is `/health`
- Verify probe host is `monitor.example.com` or backend IP
- Verify probe protocol is `HTTP`

### 502 Bad Gateway Error

**Check Nginx is running:**
```bash
docker-compose ps nginx
# Should show "Up"
```

**Check Grafana is running:**
```bash
docker-compose ps grafana
# Should show "Up"
```

**Check Nginx can reach Grafana:**
```bash
docker exec speakup-nginx wget -O- http://grafana:3000/api/health
# Should return {"database":"ok"}
```

**Check Nginx configuration:**
```bash
docker exec speakup-nginx nginx -t
# Should show "syntax is ok"
```

### Page loads but CSS/JS broken

**Issue:** Grafana not using correct base URL

**Fix:** Verify Grafana environment variables in `docker-compose.yml`:
```yaml
- GF_SERVER_ROOT_URL=http://monitor.example.com
- GF_SERVER_DOMAIN=monitor.example.com
```

Restart Grafana:
```bash
docker-compose restart grafana
```

### Login redirects fail

**Issue:** Cookie domain mismatch

**Fix:** Check Grafana is configured with correct domain in `docker-compose.yml`

### "Origin Not Allowed" errors

**Issue:** CORS or WebSocket issues

**Fix:** Ensure Nginx config has WebSocket support:
```nginx
proxy_http_version 1.1;
proxy_set_header Upgrade $http_upgrade;
proxy_set_header Connection "upgrade";
```

Already configured in `/mnt/speakup/nginx/conf.d/monitoring.conf`

## Security Recommendations

### 1. Restrict Access by IP (Recommended)

**Option A: At Nginx level**

Edit `/mnt/speakup/nginx/conf.d/monitoring.conf`:
```nginx
server {
    listen 80;
    server_name monitor.example.com;

    # Allow only your office/VPN IP
    allow YOUR.OFFICE.IP/32;
    allow 10.0.0.0/8;  # Azure internal network
    deny all;

    location / {
        # ... rest of config
    }
}
```

**Option B: At Application Gateway level (NSG)**

Create NSG rule on Application Gateway subnet:
- Allow HTTPS (443) from your office IP only
- Deny all other inbound traffic

### 2. Enable HTTPS/SSL

**Steps:**
1. Obtain SSL certificate for `monitor.example.com`
   - Use Azure Key Vault
   - Or upload PFX certificate to Application Gateway

2. Create HTTPS listener on port 443

3. Update Grafana config:
   ```yaml
   - GF_SERVER_ROOT_URL=https://monitor.example.com
   - GF_SERVER_PROTOCOL=https
   ```

4. Add HTTP to HTTPS redirect rule in Application Gateway

### 3. Change Default Grafana Password

**Important:** Change the default admin password immediately!

After first login to Grafana:
1. Go to **Configuration** → **Users**
2. Click on **admin** user
3. Click **Change password**
4. Set a strong password

Or via environment variable in `docker-compose.yml`:
```yaml
- GF_SECURITY_ADMIN_PASSWORD=YourStrongPassword123!
```

### 4. Enable Authentication

Consider integrating Grafana with:
- Azure Active Directory (OAuth)
- LDAP
- SAML

See: https://grafana.com/docs/grafana/latest/setup-grafana/configure-security/configure-authentication/

## Application Gateway Architecture

```
┌─────────────────────────────────────────────────────────────┐
│ Internet                                                     │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
          ┌──────────────────────────────┐
          │ Azure Application Gateway    │
          │ monitor.example.com  │
          │ Public IP: XX.XX.XX.XX      │
          └──────────────┬───────────────┘
                         │ HTTPS/443 or HTTP/80
                         ▼
          ┌──────────────────────────────┐
          │ Backend Pool                 │
          │ YOUR-SERVER-IP:80            │
          └──────────────┬───────────────┘
                         │
                         ▼
┌────────────────────────────────────────────────────────────┐
│ Azure Linux VM (YOUR-SERVER-IP)                             │
│                                                             │
│  ┌──────────────────┐                                      │
│  │ Nginx Container  │ :80                                  │
│  │ (speakup-nginx) │                                      │
│  └────────┬─────────┘                                      │
│           │                                                 │
│           │ Proxy Pass                                     │
│           ▼                                                 │
│  ┌──────────────────┐      ┌──────────────────┐          │
│  │ Grafana          │      │ Prometheus       │          │
│  │ :3000            │◄─────│ :9090            │          │
│  └──────────────────┘      └──────────────────┘          │
│                                                             │
│  ┌──────────────────┐      ┌──────────────────┐          │
│  │ cAdvisor         │      │ Node Exporter    │          │
│  │ :8082            │      │ :9100            │          │
│  └──────────────────┘      └──────────────────┘          │
└────────────────────────────────────────────────────────────┘
```

## Nginx Configuration Files

**Location:** `/mnt/speakup/nginx/conf.d/`

**Monitoring config:** `monitoring.conf`
```nginx
server {
    listen 80;
    server_name monitor.example.com;

    location / {
        proxy_pass http://grafana:3000;
        # ... proxy headers
    }

    location /health {
        return 200 "healthy\n";
    }
}
```

## Port Reference

| Service | Internal Port | External Port via Nginx | Purpose |
|---------|--------------|------------------------|---------|
| Nginx | 80 | 80 | Reverse proxy (Application Gateway backend) |
| Grafana | 3000 | Via Nginx | Dashboard UI (proxied via Nginx) |
| Prometheus | 9090 | Not exposed | Metrics storage (internal only) |
| cAdvisor | 8082 | Not exposed | Container metrics (internal only) |
| Node Exporter | 9100 | Not exposed | System metrics (internal only) |

## Firewall Rules Needed

**Azure NSG Rules for VM:**

| Priority | Name | Port | Protocol | Source | Destination | Action |
|----------|------|------|----------|--------|-------------|--------|
| 100 | Allow-AppGateway-HTTP | 80 | TCP | Application Gateway Subnet | VM IP | Allow |
| 110 | Allow-AppGateway-HTTPS | 443 | TCP | Application Gateway Subnet | VM IP | Allow |
| 1000 | Deny-Direct-Access | 80,443 | TCP | Internet | VM IP | Deny |

**Note:** Direct access to Grafana port 3000, Prometheus 9090, etc. should NOT be allowed from Internet.

## Summary Checklist

- [ ] Backend pool created with VM IP `YOUR-SERVER-IP`
- [ ] HTTP settings configured with port `80`
- [ ] Health probe configured with path `/health`
- [ ] Listener created for `monitor.example.com`
- [ ] Routing rule created linking listener to backend
- [ ] DNS A record pointing to Application Gateway public IP
- [ ] NSG allows Application Gateway to VM on port 80
- [ ] Tested health probe returns 200 OK
- [ ] Backend health shows "Healthy" in Azure Portal
- [ ] Accessed `http://monitor.example.com` successfully
- [ ] Grafana login page loads correctly
- [ ] Changed default admin password
- [ ] (Optional) Configured HTTPS with SSL certificate
- [ ] (Optional) Restricted access by IP whitelist

## Next Steps

1. Configure SSL/HTTPS on Application Gateway
2. Set up Azure Active Directory authentication for Grafana
3. Create custom Grafana dashboards for specific services
4. Configure alerting (email/Slack notifications)
5. Set up automated backups of Grafana dashboards

## Support

For issues:
- Check Application Gateway → Backend health
- Check VM logs: `docker-compose logs nginx grafana`
- Review this document's troubleshooting section
- Check Azure Application Gateway diagnostics logs
