# Monitoring Setup for SpeakUp Platform

## Overview

This document describes the monitoring stack implementation for the SpeakUp whistleblowing platform. The monitoring solution uses **Grafana**, **Prometheus**, **cAdvisor**, and **Node Exporter** to provide comprehensive monitoring of all microservices running in Docker containers.

## Architecture

### Components

1. **Prometheus** (Port 9090)
   - Time-series database for metrics collection
   - Scrapes metrics from all exporters every 15 seconds
   - Stores data with configurable retention period

2. **Grafana** (Port 3000)
   - Visualization and dashboarding platform
   - Pre-configured with Prometheus datasource
   - Pre-loaded with Docker monitoring dashboards
   - Default credentials: admin/admin (change on first login)

3. **cAdvisor** (Port 8080)
   - Container Advisor by Google
   - Provides container-level metrics (CPU, memory, network, disk I/O)
   - Monitors all Docker containers automatically

4. **Node Exporter** (Port 9100)
   - System-level metrics exporter
   - Provides host machine metrics (CPU, memory, disk, network)
   - Monitors the Azure Linux VM itself

## Directory Structure

```
/mnt/speakup/                          # Project root (Git-tracked)
├── monitoring/                         # Monitoring configuration files
│   ├── prometheus/
│   │   └── prometheus.yml             # Prometheus configuration
│   ├── grafana/
│   │   ├── provisioning/
│   │   │   ├── datasources/
│   │   │   │   └── datasources.yml    # Auto-provision Prometheus datasource
│   │   │   └── dashboards/
│   │   │       └── dashboards.yml     # Auto-load dashboard files
│   │   └── dashboards/
│   │       ├── docker-monitoring.json # Docker container metrics dashboard
│   │       └── system-monitoring.json # System/VM metrics dashboard
│   └── README.md                       # This file
├── docker-compose.yml                  # Updated with monitoring services
└── .env                                # Environment variables

/mnt/monitoring-data/                   # Data storage (NOT in Git)
├── prometheus-data/                    # Prometheus time-series data
└── grafana-data/                       # Grafana configuration and dashboards
```

## What is Git-Tracked vs Data Storage

### Git-Tracked (Portable Configuration)
- All files in `/mnt/speakup/monitoring/`
- `docker-compose.yml` with monitoring services
- `.env` configuration
- Dashboard JSON files
- This README

### Data Disk Storage (Persistent Data)
- `/mnt/monitoring-data/prometheus-data/` - Metrics time-series data
- `/mnt/monitoring-data/grafana-data/` - User settings, custom dashboards
- Docker volumes reference these directories

## Installation Steps

### Step 1: Create Data Directories

```bash
# Create persistent data directories on data disk
sudo mkdir -p /mnt/monitoring-data/prometheus-data
sudo mkdir -p /mnt/monitoring-data/grafana-data

# Set proper permissions (Prometheus runs as user 65534, Grafana as 472)
sudo chown -R 65534:65534 /mnt/monitoring-data/prometheus-data
sudo chown -R 472:472 /mnt/monitoring-data/grafana-data
```

### Step 2: Create Monitoring Configuration Files

All configuration files are already in the `monitoring/` directory:
- `monitoring/prometheus/prometheus.yml` - Prometheus scrape configuration
- `monitoring/grafana/provisioning/datasources/datasources.yml` - Auto-connect Prometheus
- `monitoring/grafana/provisioning/dashboards/dashboards.yml` - Auto-load dashboards
- `monitoring/grafana/dashboards/*.json` - Pre-built Grafana dashboards

### Step 3: Update docker-compose.yml

The monitoring services are already added to `docker-compose.yml`:
- `prometheus` service
- `grafana` service
- `cadvisor` service
- `node-exporter` service

### Step 4: Start Monitoring Stack

```bash
# Navigate to project directory
cd /mnt/speakup

# Start all services (including monitoring)
docker-compose up -d

# Or start only monitoring services
docker-compose up -d prometheus grafana cadvisor node-exporter

# Check status
docker-compose ps | grep -E "(prometheus|grafana|cadvisor|node-exporter)"

# View logs
docker-compose logs -f grafana
docker-compose logs -f prometheus
```

### Step 5: Access Monitoring Dashboards

1. **Grafana Web UI**: http://YOUR_SERVER_IP:3000
   - Username: `admin`
   - Password: `admin` (you'll be prompted to change on first login)

2. **Prometheus Web UI**: http://YOUR_SERVER_IP:9090
   - Query metrics directly
   - Check target health status

3. **cAdvisor Web UI**: http://YOUR_SERVER_IP:8080
   - View real-time container metrics

## Pre-Configured Dashboards

### 1. Docker Container Monitoring Dashboard
- **Metrics Displayed:**
  - Container CPU usage (per container)
  - Container memory usage (per container)
  - Container network traffic (RX/TX)
  - Container disk I/O
  - Container restart count
  - Running containers count

### 2. System Monitoring Dashboard
- **Metrics Displayed:**
  - Host CPU usage
  - Host memory usage
  - Host disk usage
  - Host network traffic
  - System load average
  - Disk I/O performance

## Monitoring Your Microservices

### Container Metrics Available

For each of your 13 services, you can monitor:

1. **speakup-auth-service**
2. **speakup-report-service**
3. **speakup-messaging-service**
4. **speakup-file-service**
5. **speakup-notification-service**
6. **speakup-analytics-service**
7. **speakup-user-management-service**
8. **speakup-settings-service**
9. **speakup-form-builder-service**
10. **speakup-user-portal**
11. **speakup-compliance-portal**
12. **speakup-postgres**
13. **speakup-nginx**

**Metrics per container:**
- CPU usage percentage
- Memory usage (MB/GB)
- Memory limit
- Network RX/TX bytes
- Disk read/write bytes
- Container uptime
- Restart count

## Alerting (Optional - Future Enhancement)

Grafana supports alerting via:
- Email notifications
- Slack webhooks
- Microsoft Teams
- PagerDuty
- Custom webhooks

**Example Alert Rules:**
- Container down for > 5 minutes
- Container CPU > 80% for > 5 minutes
- Container memory > 90% for > 2 minutes
- Disk usage > 85%

## Data Retention

**Prometheus:**
- Default retention: 15 days
- Configurable via `--storage.tsdb.retention.time` flag
- Can be changed in `docker-compose.yml` command section

**Grafana:**
- Stores dashboard configurations indefinitely
- User settings persist in `/mnt/monitoring-data/grafana-data/`

## Backup and Restore

### Backup Monitoring Data

```bash
# Backup Prometheus data
sudo tar -czf prometheus-backup-$(date +%Y%m%d).tar.gz /mnt/monitoring-data/prometheus-data/

# Backup Grafana data (includes users, dashboards, settings)
sudo tar -czf grafana-backup-$(date +%Y%m%d).tar.gz /mnt/monitoring-data/grafana-data/
```

### Restore Monitoring Data

```bash
# Stop monitoring services
docker-compose stop prometheus grafana

# Restore Prometheus data
sudo tar -xzf prometheus-backup-YYYYMMDD.tar.gz -C /

# Restore Grafana data
sudo tar -xzf grafana-backup-YYYYMMDD.tar.gz -C /

# Start monitoring services
docker-compose start prometheus grafana
```

## Deploying to a New Server

To deploy the monitoring stack on a new server:

1. **Clone the repository**
   ```bash
   git clone <repo-url>
   cd speakup
   ```

2. **Create data directories**
   ```bash
   sudo mkdir -p /mnt/monitoring-data/prometheus-data
   sudo mkdir -p /mnt/monitoring-data/grafana-data
   sudo chown -R 65534:65534 /mnt/monitoring-data/prometheus-data
   sudo chown -R 472:472 /mnt/monitoring-data/grafana-data
   ```

3. **Start services**
   ```bash
   docker-compose up -d
   ```

4. **Access Grafana**
   - Navigate to http://NEW_SERVER_IP:3000
   - Login with admin/admin
   - Dashboards are automatically loaded

## Troubleshooting

### Prometheus Not Collecting Metrics

```bash
# Check Prometheus logs
docker-compose logs prometheus

# Check Prometheus targets status
# Visit: http://YOUR_SERVER_IP:9090/targets
# All targets should show "UP" status

# Check if Prometheus can reach cAdvisor
docker-compose exec prometheus wget -O- http://cadvisor:8080/metrics
```

### Grafana Dashboard Not Loading

```bash
# Check Grafana logs
docker-compose logs grafana

# Check datasource connection
# Visit: http://YOUR_SERVER_IP:3000/datasources
# Test connection to Prometheus

# Verify dashboard files are mounted
docker-compose exec grafana ls -la /etc/grafana/provisioning/dashboards/
docker-compose exec grafana ls -la /var/lib/grafana/dashboards/
```

### cAdvisor Not Showing Container Metrics

```bash
# Check cAdvisor logs
docker-compose logs cadvisor

# Verify cAdvisor can access Docker socket
docker-compose exec cadvisor ls -la /var/run/docker.sock

# Test cAdvisor web UI
curl http://localhost:8080/containers/
```

### Permission Denied Errors

```bash
# Fix Prometheus permissions
sudo chown -R 65534:65534 /mnt/monitoring-data/prometheus-data

# Fix Grafana permissions
sudo chown -R 472:472 /mnt/monitoring-data/grafana-data

# Restart services
docker-compose restart prometheus grafana
```

## Port Reference

| Service        | Port | Access URL                          |
|----------------|------|-------------------------------------|
| Grafana        | 3000 | http://YOUR_SERVER_IP:3000         |
| Prometheus     | 9090 | http://YOUR_SERVER_IP:9090         |
| cAdvisor       | 8080 | http://YOUR_SERVER_IP:8080         |
| Node Exporter  | 9100 | http://YOUR_SERVER_IP:9100/metrics |

**Note:** Port 8080 conflicts with User Portal. cAdvisor will use port 8082 instead.

## Security Considerations

1. **Grafana Credentials**
   - Change default admin password immediately
   - Consider using environment variables for credentials

2. **Firewall Rules**
   - Only expose Grafana port 3000 to trusted IPs
   - Keep Prometheus (9090), cAdvisor (8082), Node Exporter (9100) internal

3. **HTTPS/SSL**
   - Consider using Nginx reverse proxy with SSL for Grafana
   - Use Let's Encrypt for free SSL certificates

4. **Authentication**
   - Enable Grafana OAuth/LDAP integration for team access
   - Configure read-only viewers vs admin users

## Resource Usage

**Expected resource consumption:**

| Service       | CPU (avg) | Memory (avg) | Disk Space        |
|---------------|-----------|--------------|-------------------|
| Prometheus    | 0.5-2%    | 200-500 MB   | ~1GB per week     |
| Grafana       | 0.1-0.5%  | 100-200 MB   | ~100MB            |
| cAdvisor      | 0.5-1%    | 100-150 MB   | Minimal           |
| Node Exporter | 0.1%      | 20-30 MB     | Minimal           |

**Total overhead:** ~2-4% CPU, ~500MB-1GB RAM

## Metrics Scrape Intervals

- **cAdvisor (containers):** Every 15 seconds
- **Node Exporter (system):** Every 15 seconds
- **Prometheus self-monitoring:** Every 15 seconds

Can be adjusted in `monitoring/prometheus/prometheus.yml`

## Next Steps

After monitoring is set up:

1. ✅ Verify all containers are being monitored
2. ✅ Create custom dashboards for specific microservices
3. ⏳ Set up alerting rules for critical issues
4. ⏳ Configure email/Slack notifications
5. ⏳ Add custom metrics from application code
6. ⏳ Set up automated backup of monitoring data

## Support and Documentation

- **Prometheus Documentation:** https://prometheus.io/docs/
- **Grafana Documentation:** https://grafana.com/docs/
- **cAdvisor GitHub:** https://github.com/google/cadvisor
- **Node Exporter GitHub:** https://github.com/prometheus/node_exporter

## Changelog

- **2025-10-24:** Initial monitoring setup documentation created
