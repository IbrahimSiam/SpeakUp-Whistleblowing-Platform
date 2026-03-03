# SpeakUp Monitoring - Quick Reference

This directory contains the monitoring stack configuration for the SpeakUp platform.

## Quick Start

```bash
# Start monitoring services
docker-compose up -d prometheus grafana cadvisor node-exporter

# Check status
docker-compose ps | grep -E "(prometheus|grafana|cadvisor|node-exporter)"

# View logs
docker-compose logs -f grafana
docker-compose logs -f prometheus
```

## Access URLs

- **Grafana Dashboard**: http://YOUR_SERVER_IP:3000
  - Username: `admin`
  - Password: `admin` (change on first login)

- **Prometheus**: http://YOUR_SERVER_IP:9090
- **cAdvisor**: http://YOUR_SERVER_IP:8082
- **Node Exporter Metrics**: http://YOUR_SERVER_IP:9100/metrics

## Directory Structure

```
monitoring/
├── prometheus/
│   └── prometheus.yml              # Prometheus scrape configuration
├── grafana/
│   ├── provisioning/
│   │   ├── datasources/
│   │   │   └── datasources.yml    # Auto-provision Prometheus datasource
│   │   └── dashboards/
│   │       └── dashboards.yml     # Auto-load dashboard files
│   └── dashboards/
│       ├── docker-containers.json  # Container metrics dashboard
│       └── system-metrics.json     # System/VM metrics dashboard
└── README.md                       # This file
```

## Data Storage

Persistent data is stored outside the codebase:

- `/mnt/monitoring-data/prometheus-data/` - Metrics time-series data (15 days retention)
- `/mnt/monitoring-data/grafana-data/` - Grafana settings and user-created dashboards

## Pre-Configured Dashboards

### 1. SpeakUp - Docker Containers Monitoring
- Container CPU usage per service
- Container memory usage per service
- Container network traffic (RX/TX)
- Container disk I/O
- Running containers count
- Memory distribution pie chart

### 2. SpeakUp - System Metrics
- System CPU usage
- System memory usage
- Disk usage (root and /mnt data disk)
- Network traffic
- System load average
- System uptime

## Monitoring Your Services

The following SpeakUp services are automatically monitored:

- speakup-auth-service
- speakup-report-service
- speakup-messaging-service
- speakup-file-service
- speakup-notification-service
- speakup-analytics-service
- speakup-user-management-service
- speakup-settings-service
- speakup-form-builder-service
- speakup-user-portal
- speakup-compliance-portal
- speakup-postgres
- speakup-nginx

## Common Commands

```bash
# Restart monitoring services
docker-compose restart prometheus grafana

# Stop monitoring services
docker-compose stop prometheus grafana cadvisor node-exporter

# View resource usage
docker stats --no-stream | grep -E "(prometheus|grafana|cadvisor|node-exporter)"

# Check Prometheus targets
curl http://localhost:9090/api/v1/targets
```

## Troubleshooting

### Grafana shows "No data"
```bash
# Check if Prometheus is running
docker-compose ps prometheus

# Check Prometheus logs
docker-compose logs prometheus

# Verify Prometheus can reach cAdvisor
curl http://localhost:8082/metrics
```

### Permission errors
```bash
# Fix Prometheus permissions
sudo chown -R 65534:65534 /mnt/monitoring-data/prometheus-data

# Fix Grafana permissions
sudo chown -R 472:472 /mnt/monitoring-data/grafana-data

# Restart services
docker-compose restart prometheus grafana
```

## Resource Usage

Expected overhead:
- **Prometheus**: ~40-100 MB RAM, 0.1-0.5% CPU
- **Grafana**: ~100-150 MB RAM, 0.5-2% CPU
- **cAdvisor**: ~40-60 MB RAM, 1-2% CPU
- **Node Exporter**: ~8-20 MB RAM, <0.1% CPU

**Total**: ~200-350 MB RAM, ~2-5% CPU

## Documentation

For detailed setup instructions, deployment guide, and advanced configuration, see:
- [MONITORING_SETUP.md](../MONITORING_SETUP.md) - Complete monitoring documentation

## Backup

```bash
# Backup Prometheus data
sudo tar -czf prometheus-backup-$(date +%Y%m%d).tar.gz /mnt/monitoring-data/prometheus-data/

# Backup Grafana data
sudo tar -czf grafana-backup-$(date +%Y%m%d).tar.gz /mnt/monitoring-data/grafana-data/
```

## Port Reference

| Service        | Port | Purpose                    |
|----------------|------|----------------------------|
| Grafana        | 3000 | Web UI and dashboards     |
| Prometheus     | 9090 | Metrics storage and query |
| cAdvisor       | 8082 | Container metrics API     |
| Node Exporter  | 9100 | System metrics API        |
