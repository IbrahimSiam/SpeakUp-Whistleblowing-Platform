# Azure VM Disk Setup Guide

## Overview

This guide explains how to configure Azure VM disks for the SpeakUp SpeakUp Whistleblowing Platform to ensure data safety and optimal performance.

---

## Disk Architecture

### Azure VM Disk Configuration

```
Azure VM (YourVMName)
├── OS Disk (sdb - 30GB)
│   ├── /dev/sdb1 → / (root)
│   ├── Operating System (Ubuntu 22.04 LTS)
│   ├── System files
│   └── Applications
│
├── Data Disk 1 (sdc - 16GB) ✅ PRIMARY DATA STORAGE
│   ├── /dev/sdc1 → /mnt
│   ├── /mnt/docker (Docker root)
│   ├── /mnt/speakup (Application code)
│   └── /mnt/volumes (Database volumes)
│
└── Data Disk 2 (sda - 16GB) ⚠️ AVAILABLE FOR EXPANSION
    └── /dev/sda (unmounted - reserve for future use)
```

---

## Why Separate Data Disk?

### Benefits:

1. **Data Safety** ✅
   - If OS disk fails → Data disk remains intact
   - Can detach and reattach data disk to new VM
   - OS updates/crashes don't affect data

2. **Easy Backup** ✅
   - Backup entire data disk with one snapshot
   - Restore data to new VM quickly
   - Point-in-time recovery

3. **Performance** ✅
   - Separate IOPS for OS and data
   - No contention between system and database
   - Can use different disk types (Premium SSD for data)

4. **Scalability** ✅
   - Expand data disk without affecting OS
   - Add more data disks if needed
   - Migrate to larger disk easily

---

## Current Disk Layout

### OS Disk (sdb - 30GB)

```bash
Filesystem: /dev/sdb1
Mount Point: /
Size: 30GB
Usage: System files, applications, logs
```

**Contains:**
- Ubuntu 22.04 LTS
- System binaries
- Installed packages
- Temporary files

### Data Disk 1 (sdc - 16GB)

```bash
Filesystem: /dev/sdc1
Mount Point: /mnt
Size: 16GB
Usage: Docker + Application + Database
```

**Contains:**
```
/mnt/
├── docker/              (Docker images, containers, networks)
├── speakup/           (Application source code)
└── volumes/            (PostgreSQL database files)
```

### Data Disk 2 (sda - 16GB)

```bash
Filesystem: /dev/sda
Mount Point: Not mounted
Size: 16GB
Status: Available for future use
```

**Potential Uses:**
- Additional database storage
- Backup storage
- Log storage
- File upload storage

---

## Setup Instructions

### Step 1: Check Current Disk Configuration

```bash
# SSH to Azure VM
ssh -i /path/to/key.pem your-username@YOUR-SERVER-IP

# Check mounted disks
df -h

# Check all available disks
lsblk

# Check disk usage
sudo du -sh /mnt/*
```

### Step 2: Configure Docker to Use Data Disk

**Create Docker daemon configuration:**

```bash
# Stop Docker
sudo systemctl stop docker
sudo systemctl stop containerd

# Create Docker config directory
sudo mkdir -p /etc/docker

# Configure Docker to use data disk
sudo tee /etc/docker/daemon.json > /dev/null <<'EOF'
{
  "data-root": "/mnt/docker",
  "storage-driver": "overlay2",
  "log-driver": "json-file",
  "log-opts": {
    "max-size": "10m",
    "max-file": "3"
  }
}
EOF

# Create Docker directory on data disk
sudo mkdir -p /mnt/docker

# Move existing Docker data (if any)
if [ -d /var/lib/docker ]; then
  sudo rsync -aP /var/lib/docker/ /mnt/docker/
fi

# Restart Docker
sudo systemctl start containerd
sudo systemctl start docker

# Verify new location
sudo docker info | grep "Docker Root Dir"
# Output: Docker Root Dir: /mnt/docker
```

### Step 3: Create Application Directory Structure

```bash
# Create directories on data disk
sudo mkdir -p /mnt/speakup
sudo mkdir -p /mnt/volumes
sudo mkdir -p /mnt/backups

# Set ownership
sudo chown -R your-username:your-username /mnt/speakup
sudo chown -R your-username:your-username /mnt/volumes
sudo chown -R your-username:your-username /mnt/backups

# Verify
ls -la /mnt/
```

Expected output:
```
drwxr-xr-x  your-username your-username  docker/
drwxr-xr-x  your-username your-username  speakup/
drwxr-xr-x  your-username your-username  volumes/
drwxr-xr-x  your-username your-username  backups/
```

### Step 4: Update Docker Compose to Use Data Disk Volumes

When cloning the repository to `/mnt/speakup`, update `docker-compose.yml`:

```yaml
version: '3.8'

services:
  postgres:
    image: postgres:15
    volumes:
      # Use data disk for database files
      - /mnt/volumes/postgres:/var/lib/postgresql/data
    environment:
      POSTGRES_PASSWORD: ${DB_PASSWORD}

  auth-service:
    build: ./services/auth
    volumes:
      # Application code from data disk
      - /mnt/speakup/services/auth:/var/www/html
    depends_on:
      - postgres
```

---

## Disk Monitoring

### Check Disk Usage Regularly

```bash
# Overall disk usage
df -h

# Specific directories
du -sh /mnt/docker
du -sh /mnt/speakup
du -sh /mnt/volumes

# Docker disk usage
sudo docker system df

# Detailed breakdown
sudo docker system df -v
```

### Set Up Disk Usage Alerts (Optional)

```bash
# Install monitoring tools
sudo apt install -y sysstat ncdu

# Check disk I/O
iostat -x 5 3

# Interactive disk usage explorer
sudo ncdu /mnt
```

---

## Backup Strategy

### Option 1: Azure Disk Snapshots (Recommended)

**Via Azure Portal:**
1. Go to: Azure Portal → Virtual Machines → YourVMName
2. Select: Disks
3. Click on data disk (sdc)
4. Click: Create snapshot
5. Name: `speakup-data-snapshot-YYYY-MM-DD`
6. Click: Create

**Via Azure CLI:**
```bash
# Install Azure CLI
curl -sL https://aka.ms/InstallAzureCLIDeb | sudo bash

# Login
az login

# Create snapshot
az snapshot create \
  --resource-group your-resource-group \
  --name speakup-data-snapshot-$(date +%Y%m%d) \
  --source /subscriptions/YOUR_SUB_ID/resourceGroups/YOUR_RG/providers/Microsoft.Compute/disks/data-disk-name
```

### Option 2: Database Backups to Disk

```bash
# Create backup directory
mkdir -p /mnt/backups/database

# Backup PostgreSQL (run inside container)
docker exec speakup-postgres pg_dumpall -U postgres > /mnt/backups/database/backup-$(date +%Y%m%d).sql

# Compress backup
gzip /mnt/backups/database/backup-$(date +%Y%m%d).sql

# Keep only last 30 days
find /mnt/backups/database -name "*.sql.gz" -mtime +30 -delete
```

### Option 3: Automated Daily Backups

```bash
# Create backup script
sudo tee /usr/local/bin/speakup-backup.sh > /dev/null <<'EOF'
#!/bin/bash
BACKUP_DIR="/mnt/backups"
DATE=$(date +%Y%m%d)

# Backup database
docker exec speakup-postgres pg_dumpall -U postgres | gzip > $BACKUP_DIR/database/backup-$DATE.sql.gz

# Backup application code
tar -czf $BACKUP_DIR/code/speakup-$DATE.tar.gz -C /mnt speakup

# Cleanup old backups (keep 30 days)
find $BACKUP_DIR/database -name "*.sql.gz" -mtime +30 -delete
find $BACKUP_DIR/code -name "*.tar.gz" -mtime +30 -delete

echo "Backup completed: $DATE"
EOF

# Make executable
sudo chmod +x /usr/local/bin/speakup-backup.sh

# Add to crontab (daily at 2 AM)
(crontab -l 2>/dev/null; echo "0 2 * * * /usr/local/bin/speakup-backup.sh >> /var/log/speakup-backup.log 2>&1") | crontab -
```

---

## Disaster Recovery

### Scenario 1: OS Disk Fails

**Steps to recover:**

1. **Create new Azure VM**
2. **Detach data disk from old VM**
   ```bash
   az vm disk detach \
     --resource-group your-rg \
     --vm-name YourVMName \
     --name data-disk-sdc
   ```

3. **Attach data disk to new VM**
   ```bash
   az vm disk attach \
     --resource-group your-rg \
     --vm-name NewVM \
     --name data-disk-sdc
   ```

4. **Mount disk on new VM**
   ```bash
   sudo mount /dev/sdc1 /mnt
   ```

5. **Install Docker and configure**
   ```bash
   sudo apt install -y docker.io docker-compose
   sudo systemctl start docker
   ```

6. **Deploy application**
   ```bash
   cd /mnt/speakup
   docker-compose up -d
   ```

**Recovery Time:** ~15-30 minutes
**Data Loss:** Zero (all data on data disk)

### Scenario 2: Data Corruption

**Steps to recover:**

1. **Stop services**
   ```bash
   cd /mnt/speakup
   docker-compose down
   ```

2. **Restore from snapshot**
   ```bash
   # Via Azure Portal
   # 1. Create new disk from snapshot
   # 2. Attach to VM
   # 3. Mount at /mnt
   ```

3. **Restart services**
   ```bash
   docker-compose up -d
   ```

### Scenario 3: Accidental Deletion

**Steps to recover:**

```bash
# Restore from latest backup
cd /mnt/backups/database
gunzip backup-latest.sql.gz

# Stop PostgreSQL
docker-compose stop postgres

# Restore database
docker exec -i speakup-postgres psql -U postgres < backup-latest.sql

# Restart
docker-compose up -d
```

---

## Expanding Data Disk

### When to Expand?

Monitor disk usage:
```bash
df -h /mnt
```

If usage > 80%, consider expanding.

### Option 1: Expand Existing Disk (sdc)

**Via Azure Portal:**
1. Stop VM (or ensure disk supports online resize)
2. Go to: Disks → Select sdc
3. Click: Size + performance
4. Increase size (e.g., 16GB → 32GB)
5. Save

**Resize filesystem:**
```bash
# Check current size
df -h /mnt

# Resize partition (if needed)
sudo growpart /dev/sdc 1

# Resize filesystem
sudo resize2fs /dev/sdc1

# Verify
df -h /mnt
```

### Option 2: Add Second Data Disk (sda)

**Format and mount sda:**
```bash
# Create partition
sudo parted /dev/sda mklabel gpt
sudo parted /dev/sda mkpart primary ext4 0% 100%

# Format
sudo mkfs.ext4 /dev/sda1

# Create mount point
sudo mkdir -p /mnt/data2

# Mount
sudo mount /dev/sda1 /mnt/data2

# Add to /etc/fstab for auto-mount
echo "/dev/sda1 /mnt/data2 ext4 defaults,nofail 0 2" | sudo tee -a /etc/fstab

# Use for additional storage
sudo mkdir -p /mnt/data2/uploads
sudo mkdir -p /mnt/data2/logs
```

---

## Best Practices

### 1. Regular Monitoring

```bash
# Daily checks
df -h /mnt
sudo docker system df

# Weekly checks
du -sh /mnt/*
sudo docker system prune -a --volumes -f
```

### 2. Automated Cleanup

```bash
# Clean old Docker images weekly
0 3 * * 0 docker system prune -a -f

# Clean old logs
0 4 * * * find /mnt/speakup -name "*.log" -mtime +7 -delete
```

### 3. Performance Optimization

```bash
# Use Premium SSD for data disk (if budget allows)
# Premium SSD: Better IOPS, lower latency

# Enable read-ahead for better performance
sudo blockdev --setra 256 /dev/sdc
```

### 4. Security

```bash
# Encrypt data disk (optional)
# Use Azure Disk Encryption

# Set proper permissions
sudo chmod 700 /mnt/docker
sudo chmod 750 /mnt/speakup
sudo chmod 700 /mnt/volumes
```

---

## Troubleshooting

### Issue 1: Disk Full

**Symptoms:**
```bash
df -h /mnt
# Filesystem      Size  Used Avail Use% Mounted on
# /dev/sdc1        16G   16G     0 100% /mnt
```

**Solution:**
```bash
# Clean Docker
sudo docker system prune -a --volumes -f

# Check what's using space
sudo du -sh /mnt/* | sort -h

# Remove old backups
find /mnt/backups -mtime +7 -delete

# Or expand disk (see above)
```

### Issue 2: Permission Denied

**Symptoms:**
```bash
docker-compose up
# Error: permission denied
```

**Solution:**
```bash
# Fix ownership
sudo chown -R your-username:your-username /mnt/speakup
sudo chown -R your-username:your-username /mnt/volumes

# Fix permissions
sudo chmod -R 755 /mnt/speakup
sudo chmod -R 700 /mnt/volumes
```

### Issue 3: Disk Not Mounting

**Symptoms:**
```bash
ls /mnt
# Empty
```

**Solution:**
```bash
# Check if disk is attached
lsblk

# Mount manually
sudo mount /dev/sdc1 /mnt

# Add to /etc/fstab for auto-mount
echo "/dev/sdc1 /mnt ext4 defaults,nofail 0 2" | sudo tee -a /etc/fstab
```

---

## Summary

### Current Configuration

```
✅ Docker Root: /mnt/docker (Data Disk)
✅ Application: /mnt/speakup (Data Disk)
✅ Database: /mnt/volumes (Data Disk)
✅ Backups: /mnt/backups (Data Disk)

Benefits:
- Data survives OS failures
- Easy backup and restore
- Scalable storage
- Better performance
```

### Quick Reference Commands

```bash
# Check disk usage
df -h /mnt

# Check Docker location
sudo docker info | grep "Docker Root Dir"

# List all disks
lsblk

# Backup database
docker exec speakup-postgres pg_dumpall -U postgres > /mnt/backups/backup.sql

# Clean Docker
sudo docker system prune -a --volumes -f
```

---

## Next Steps

1. ✅ Disk setup complete
2. ⏭️ Clone repository to `/mnt/speakup`
3. ⏭️ Deploy application with `docker-compose`
4. ⏭️ Set up automated backups
5. ⏭️ Configure monitoring

---

**Your data is now safe on the data disk!** 🎉
