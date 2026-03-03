# CI/CD Deployment Options for SpeakUp Platform

## Question: GitHub Actions vs ArgoCD?

Should we use simple CI/CD to push code to Azure server, or provision ArgoCD to monitor the main branch?

---

## Option 1: Simple CI/CD (GitHub Actions → Azure) ✅ RECOMMENDED

**Push-based deployment**

### Pros:
- ✅ **Much simpler** to set up (30 minutes)
- ✅ No extra tools to install/maintain
- ✅ Works directly from GitHub/GitLab
- ✅ Good for small teams
- ✅ Deploy when you want (on push, manual trigger)
- ✅ Works with Docker Compose (no conversion needed)
- ✅ Lower cost (no Kubernetes cluster required)

### Cons:
- ❌ Manual intervention if deployment fails
- ❌ No automatic rollback
- ❌ Server needs credentials to pull from Git
- ⚠️ **Requires firewall configuration** (see solutions below)

### How It Works:

```
Developer → Push to GitHub → GitHub Actions → SSH to Azure → Pull & Deploy
```

---

## 🔥 IMPORTANT: Azure Firewall Solutions

Your Azure VM is behind a firewall, so GitHub Actions can't access it directly. Here are **3 solutions**:

### Solution 1: Allow GitHub Actions IP Ranges (Simple) ✅

**Pros:** Simple, no extra infrastructure
**Cons:** GitHub IPs can change, need to update occasionally

#### Step-by-Step:

1. **Get GitHub Actions IP ranges**
```bash
curl https://api.github.com/meta | jq -r '.actions[]'
# Returns IPs like: 13.64.0.0/16, 13.65.0.0/16, etc.
```

2. **Add to Azure NSG (Network Security Group)**
```bash
# Via Azure Portal:
# 1. Go to: Azure VM → Networking → Inbound port rules
# 2. Add rule:
#    - Source: IP Addresses
#    - Source IP: 13.64.0.0/16, 13.65.0.0/16, 13.66.0.0/16, 13.67.0.0/16
#    - Destination port: 22 (SSH)
#    - Protocol: TCP
#    - Action: Allow
#    - Name: AllowGitHubActions

# Via Azure CLI:
az network nsg rule create \
  --resource-group your-rg \
  --nsg-name your-nsg \
  --name AllowGitHubActionsSSH \
  --priority 100 \
  --source-address-prefixes 13.64.0.0/16 13.65.0.0/16 13.66.0.0/16 13.67.0.0/16 \
  --destination-port-ranges 22 \
  --access Allow \
  --protocol Tcp
```

3. **Update regularly** (GitHub IPs change occasionally)
```yaml
# Add to workflow to check IPs
- name: Check GitHub IPs
  run: curl https://api.github.com/meta | jq '.actions'
```

---

### Solution 2: Self-Hosted GitHub Runner (Best for Private Networks) ✅✅ RECOMMENDED

**Pros:** No firewall changes needed, more secure, faster builds
**Cons:** Need to maintain runner VM/container

**Resource Usage:**
- **Idle (waiting for jobs):** ~50-100 MB RAM, ~0% CPU
- **During deployment:** ~200-500 MB RAM, ~10-30% CPU (depends on build)
- **Disk space:** ~500 MB for runner + workspace
- **Very lightweight!** Can run on same VM as your application

#### How It Works:
```
GitHub → Self-Hosted Runner (inside Azure) → Deploy locally → No firewall needed!
```

The runner runs **inside your Azure network**, so it can access your VM without opening firewall ports.

#### Setup Steps:

**Option A: Runner on the Same VM (Simplest)**

```bash
# 1. SSH to your Azure VM
ssh azureuser@your-azure-vm

# 2. Create runner directory
mkdir -p ~/actions-runner && cd ~/actions-runner

# 3. Download GitHub Actions runner
curl -o actions-runner-linux-x64-2.311.0.tar.gz -L https://github.com/actions/runner/releases/download/v2.311.0/actions-runner-linux-x64-2.311.0.tar.gz
tar xzf ./actions-runner-linux-x64-2.311.0.tar.gz

# 4. Configure runner (get token from GitHub)
# Go to: GitHub Repo → Settings → Actions → Runners → New self-hosted runner
# Copy the token shown there

./config.sh --url https://github.com/yourusername/speakup-platform --token YOUR_TOKEN_HERE

# 5. Install as service
sudo ./svc.sh install
sudo ./svc.sh start

# 6. Check status
sudo ./svc.sh status
```

**Option B: Runner in Docker (Cleaner)**

```bash
# 1. Create docker-compose.yml for runner
cat > docker-compose.runner.yml << 'EOF'
version: '3.8'
services:
  github-runner:
    image: myoung34/github-runner:latest
    environment:
      REPO_URL: https://github.com/yourusername/speakup-platform
      RUNNER_NAME: azure-runner
      RUNNER_TOKEN: YOUR_TOKEN_HERE
      RUNNER_WORKDIR: /tmp/runner
    volumes:
      - /var/run/docker.sock:/var/run/docker.sock
      - /var/www/speakup:/workspace
    restart: unless-stopped
EOF

# 2. Start runner
docker-compose -f docker-compose.runner.yml up -d

# 3. Check logs
docker-compose -f docker-compose.runner.yml logs -f
```

**Updated Workflow for Self-Hosted Runner:**

```yaml
# .github/workflows/deploy.yml
name: Deploy to Azure

on:
  push:
    branches: [ main ]

jobs:
  deploy:
    runs-on: self-hosted  # ← Changed from ubuntu-latest
    steps:
      - name: Checkout code
        uses: actions/checkout@v3

      - name: Deploy
        run: |
          cd /var/www/speakup
          git pull origin main
          docker-compose build
          docker-compose up -d
          docker-compose ps
```

**No SSH needed!** The runner is already inside your network.

---

### Solution 3: Azure Bastion + Jump Host (Enterprise)

**Pros:** Most secure, works with strict firewall policies
**Cons:** More expensive, more complex

#### Architecture:
```
GitHub → Azure Bastion → Jump Host → Private VM → Deploy
```

This is overkill for most projects but mentioned for completeness.

---

### Solution 4: Pull-Based Deployment (Webhook)

Instead of GitHub pushing to Azure, Azure pulls from GitHub.

**How It Works:**
```
GitHub webhook → Azure VM receives webhook → VM pulls code → Deploy
```

#### Setup:

**1. Install webhook listener on Azure VM:**

```bash
# Install webhook
sudo apt install webhook

# Create webhook script
cat > /var/www/deploy-webhook.sh << 'EOF'
#!/bin/bash
cd /var/www/speakup
git pull origin main
docker-compose build
docker-compose up -d
EOF

chmod +x /var/www/deploy-webhook.sh

# Create webhook config
cat > /etc/webhook.conf << 'EOF'
[
  {
    "id": "deploy-speakup",
    "execute-command": "/var/www/deploy-webhook.sh",
    "command-working-directory": "/var/www/speakup",
    "pass-arguments-to-command": [],
    "trigger-rule": {
      "match": {
        "type": "payload-hmac-sha256",
        "secret": "YOUR_WEBHOOK_SECRET",
        "parameter": {
          "source": "header",
          "name": "X-Hub-Signature-256"
        }
      }
    }
  }
]
EOF

# Start webhook service
webhook -hooks /etc/webhook.conf -verbose -port 9000 &
```

**2. Expose webhook port in Azure NSG:**

```bash
# Allow port 9000 from GitHub webhook IPs
az network nsg rule create \
  --resource-group your-rg \
  --nsg-name your-nsg \
  --name AllowGitHubWebhooks \
  --priority 110 \
  --source-address-prefixes 140.82.112.0/20 143.55.64.0/20 \
  --destination-port-ranges 9000 \
  --access Allow \
  --protocol Tcp
```

**3. Configure GitHub webhook:**
- Go to: Repository → Settings → Webhooks → Add webhook
- Payload URL: `http://your-azure-vm-ip:9000/hooks/deploy-speakup`
- Content type: `application/json`
- Secret: `YOUR_WEBHOOK_SECRET`
- Events: `Just the push event`

---

### Solution 5: Azure DevOps (Microsoft Native)

Use Azure DevOps instead of GitHub Actions - it's already integrated with Azure.

```yaml
# azure-pipelines.yml
trigger:
  branches:
    include:
      - main

pool:
  vmImage: 'ubuntu-latest'

steps:
- task: SSH@0
  inputs:
    sshEndpoint: 'azure-vm-connection'
    runOptions: 'inline'
    inline: |
      cd /var/www/speakup
      git pull origin main
      docker-compose up -d --build
```

Azure DevOps has built-in service connections to Azure VMs.

---

## Comparison of Firewall Solutions

| Solution | Setup Time | Security | Cost | RAM Usage | Recommended |
|----------|-----------|----------|------|-----------|-------------|
| **Allow GitHub IPs** | 10 min | Medium | Free | 0 MB | ⚠️ OK for dev |
| **Self-Hosted Runner** | 30 min | High | Free | 50-500 MB | ✅✅ **BEST** |
| **Azure Bastion** | 2 hours | Very High | $140/month | 0 MB | ❌ Overkill |
| **Webhook Pull** | 1 hour | Medium | Free | 20-50 MB | ✅ Good alternative |
| **Azure DevOps** | 1 hour | High | Free | 0 MB | ✅ If using Azure only |

---

## Self-Hosted Runner: Resource Consumption Details

### Memory (RAM) Usage:

```
Runner Process:
├── Idle (waiting for jobs):        50-100 MB
├── Checking out code:              150-200 MB
├── Running deployment script:      200-300 MB
└── Building Docker images:         300-500 MB (depends on service size)

Peak Usage: ~500 MB during Docker builds
Average: ~100 MB (mostly idle)
```

### CPU Usage:

```
Idle:                    0-1% CPU
Code checkout:           5-10% CPU
Running commands:        10-20% CPU
Docker builds:           20-50% CPU (short bursts)
```

### Disk Space:

```
Runner binaries:         ~200 MB
Workspace (temp files):  ~300 MB
Total:                   ~500 MB
```

### Real Example on Azure VM:

```bash
# Check runner resource usage
ps aux | grep Runner.Listener
# Output: Runner.Listener  0.2  1.5  98432  ...
#         (0.2% CPU, 1.5% RAM = ~98 MB on 8GB VM)

# During deployment
ps aux | grep Runner.Worker
# Output: Runner.Worker    15.0  5.2  425600  ...
#         (15% CPU, 5.2% RAM = ~425 MB on 8GB VM)
```

### Recommendation by VM Size:

| Azure VM Size | RAM | Can Run Runner? | Recommended |
|---------------|-----|-----------------|-------------|
| **B1s** | 1 GB | ⚠️ Tight (70% used) | Not recommended |
| **B1ms** | 2 GB | ✅ Yes (25% used) | Minimum |
| **B2s** | 4 GB | ✅ Yes (12% used) | Good |
| **B2ms** | 8 GB | ✅✅ Yes (6% used) | Comfortable |
| **B4ms** | 16 GB | ✅✅ Yes (3% used) | Plenty of room |

**For SpeakUp (9 services + runner):**
- Minimum: **B2ms (8 GB)** ✅
- Recommended: **B4ms (16 GB)** ✅✅

---

## Can I Run Everything on One VM?

**Yes!** You can run on the **same VM**:
- ✅ All 9 microservices (Docker containers)
- ✅ PostgreSQL database
- ✅ GitHub Actions Runner
- ✅ 2 Frontend portals

### Example Resource Breakdown (16 GB VM):

```
PostgreSQL:              1-2 GB RAM
9 Backend Services:      3-5 GB RAM (300-500 MB each)
2 Frontend Portals:      1-2 GB RAM
GitHub Runner (idle):    0.1 GB RAM
GitHub Runner (active):  0.5 GB RAM
System + Docker:         2 GB RAM
-----------------------------------
Total Used:              8-12 GB RAM
Total Available:         16 GB RAM
Free:                    4-8 GB RAM ✅ Comfortable!
```

### Monitor Resources:

```bash
# Install monitoring
sudo apt install htop

# Check memory
free -h
#              total        used        free
# Mem:          15Gi        8.2Gi       4.1Gi  ✅ Good!

# Check per-process
htop
# Look for "Runner.Listener" and "Runner.Worker"

# Check runner specifically
ps aux | grep -i runner | grep -v grep
# Shows exact RAM/CPU usage
```

---

## My Recommendation for Azure Firewall

### Use Self-Hosted GitHub Runner ✅✅

**Why:**
1. **No firewall changes needed** - runner is inside your network
2. **More secure** - no inbound SSH port exposed
3. **Faster** - no network latency
4. **Free** - no extra costs
5. **Simple** - install once, forget

### Quick Setup (5 minutes):

```bash
# On your Azure VM
cd ~
mkdir actions-runner && cd actions-runner

# Download runner (get latest from GitHub)
curl -o actions-runner-linux-x64.tar.gz -L \
  https://github.com/actions/runner/releases/download/v2.311.0/actions-runner-linux-x64-2.311.0.tar.gz
tar xzf actions-runner-linux-x64.tar.gz

# Configure (get token from: GitHub Repo → Settings → Actions → Runners)
./config.sh --url https://github.com/yourusername/speakup-platform --token YOUR_TOKEN

# Install as service
sudo ./svc.sh install
sudo ./svc.sh start

# Verify
sudo ./svc.sh status
```

**Update your workflow:**
```yaml
jobs:
  deploy:
    runs-on: self-hosted  # ← Just change this line!
```

Done! No firewall changes, no SSH, no complexity. 🎉

---

## Quick Answer: RAM Usage Summary

### GitHub Self-Hosted Runner Resource Usage:

```
┌─────────────────────────────────────────┐
│ GitHub Runner RAM Consumption           │
├─────────────────────────────────────────┤
│ 💤 Idle (99% of time):     50-100 MB   │
│ ⚙️  Deploying (1% of time): 200-500 MB │
│                                         │
│ 📊 Average Impact: ~100 MB              │
│                                         │
│ ✅ Very lightweight!                    │
│ ✅ Safe to run on same VM               │
└─────────────────────────────────────────┘
```

### Can You Run It?

| Your Azure VM RAM | Runner Impact | Can Run? |
|-------------------|---------------|----------|
| **4 GB or less** | ⚠️ 5-12% RAM | Tight |
| **8 GB** | ✅ 1-6% RAM | Yes |
| **16 GB** | ✅ 0.3-3% RAM | Easy |
| **32 GB+** | ✅ <1% RAM | No problem |

### Bottom Line:

**The runner uses VERY LITTLE resources:**
- Most of the time it's **sleeping** (50-100 MB)
- Only uses more RAM during **deployment** (2-5 minutes)
- **Much lighter** than a microservice
- **Safe to install** on your existing VM

**Example:** If your VM has 16 GB RAM and uses 10 GB for services, the runner adds only **100 MB** (~0.6% more). Negligible! 👍

### Simple Implementation:

```yaml
# .github/workflows/deploy.yml
name: Deploy to Azure

on:
  push:
    branches: [ main ]

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - name: Deploy to Azure Server
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.AZURE_HOST }}
          username: ${{ secrets.AZURE_USER }}
          key: ${{ secrets.SSH_PRIVATE_KEY }}
          script: |
            cd /var/www/speakup
            git pull origin main
            docker-compose build
            docker-compose up -d
            docker-compose ps
```

### Setup Steps:

1. **Generate SSH key on Azure VM**
```bash
ssh-keygen -t rsa -b 4096 -C "github-actions"
cat ~/.ssh/id_rsa.pub >> ~/.ssh/authorized_keys
cat ~/.ssh/id_rsa  # Copy this to GitHub secrets
```

2. **Add secrets to GitHub**
   - Go to: Repository → Settings → Secrets and variables → Actions
   - Add:
     - `AZURE_HOST`: Your Azure VM IP (e.g., 20.123.45.67)
     - `AZURE_USER`: SSH username (e.g., azureuser)
     - `SSH_PRIVATE_KEY`: Private key from step 1

3. **Create workflow file**
   - Create: `.github/workflows/deploy.yml`
   - Copy the YAML above

4. **Push to main branch**
   - Deployment happens automatically! 🚀

---

## Option 2: ArgoCD (GitOps)

**Pull-based deployment**

### Pros:
- ✅ Automatic sync with Git
- ✅ Self-healing (auto-fixes if something breaks)
- ✅ Rollback with one click
- ✅ Nice UI to see deployment status
- ✅ More secure (no credentials in CI/CD)
- ✅ Audit trail of all changes
- ✅ Industry best practice for GitOps

### Cons:
- ❌ **Much more complex** to set up (2-3 days)
- ❌ Requires Kubernetes (AKS on Azure = $$$)
- ❌ Need to convert docker-compose to Kubernetes manifests
- ❌ Learning curve for team
- ❌ Overkill for simple projects
- ❌ More infrastructure to maintain

### How It Works:

```
Developer → Push to GitHub → ArgoCD detects change → Pulls & deploys to Kubernetes
```

### Requirements:

1. **Azure Kubernetes Service (AKS)**
   - Minimum 2-3 nodes
   - Cost: ~$150-300/month

2. **Convert docker-compose to Kubernetes**
   - Need Deployment, Service, ConfigMap, Secret manifests
   - For 9 services = 36+ YAML files

3. **Install ArgoCD**
```bash
kubectl create namespace argocd
kubectl apply -n argocd -f https://raw.githubusercontent.com/argoproj/argo-cd/stable/manifests/install.yaml
```

4. **Configure ArgoCD Application**
```yaml
apiVersion: argoproj.io/v1alpha1
kind: Application
metadata:
  name: speakup
  namespace: argocd
spec:
  project: default
  source:
    repoURL: https://github.com/yourusername/speakup-platform.git
    targetRevision: main
    path: k8s/
  destination:
    server: https://kubernetes.default.svc
    namespace: speakup
  syncPolicy:
    automated:
      prune: true
      selfHeal: true
```

---

## Comparison Table

| Feature | GitHub Actions SSH | ArgoCD |
|---------|-------------------|---------|
| **Setup Time** | 30 minutes | 2-3 days |
| **Complexity** | Low | High |
| **Infrastructure** | Docker Compose on VM | Kubernetes Cluster |
| **Monthly Cost** | ~$50-100 (VM only) | ~$200-400 (AKS + VM) |
| **Requires Kubernetes** | ❌ No | ✅ Yes |
| **Works with Docker Compose** | ✅ Yes | ❌ No (need conversion) |
| **Auto Rollback** | ❌ Manual | ✅ Automatic |
| **Self-Healing** | ❌ No | ✅ Yes |
| **UI Dashboard** | GitHub UI | ArgoCD UI |
| **Learning Curve** | Easy | Steep |
| **Good for Small Teams** | ✅ Yes | ❌ Overkill |
| **Scalability** | Medium | High |
| **Deployment Speed** | Fast | Fast |
| **Rollback Speed** | Manual | One-click |

---

## Recommendation: Start Simple, Scale Later

### Phase 1: Start with GitHub Actions (Now) ✅

**Why:**
- Your project uses Docker Compose (not Kubernetes yet)
- Small team - don't need complex GitOps
- Faster time to production
- Lower cost
- Easier to debug

**Implementation:**
```bash
# Simple deployment flow
1. Developer commits to main
2. GitHub Actions triggers
3. SSH to Azure VM
4. Pull latest code
5. Rebuild containers
6. Restart services
7. Done! ✅
```

### Phase 2: Migrate to ArgoCD (Later, if needed)

**When to migrate:**
- ✅ Team grows (5+ developers)
- ✅ Multiple environments (dev/staging/prod)
- ✅ Need frequent deployments (10+ per day)
- ✅ Need automatic rollback
- ✅ Budget for Kubernetes infrastructure

---

## Alternative: Hybrid Approach

Use GitHub Actions but deploy to Azure Container Instances or App Service:

### Option A: Azure Container Instances
```yaml
# .github/workflows/deploy-aci.yml
- name: Deploy to Azure Container Instances
  uses: azure/aci-deploy@v1
  with:
    resource-group: speakup-rg
    dns-name-label: speakup
    image: yourregistry.azurecr.io/speakup:latest
    registry-login-server: yourregistry.azurecr.io
    registry-username: ${{ secrets.ACR_USERNAME }}
    registry-password: ${{ secrets.ACR_PASSWORD }}
```

### Option B: Azure App Service (Web App for Containers)
```yaml
# .github/workflows/deploy-appservice.yml
- name: Deploy to Azure App Service
  uses: azure/webapps-deploy@v2
  with:
    app-name: speakup-app
    images: yourregistry.azurecr.io/speakup:latest
```

---

## Detailed Setup Guide: GitHub Actions SSH Deployment

### Step-by-Step Implementation:

#### 1. Prepare Azure VM

```bash
# SSH to your Azure VM
ssh azureuser@your-azure-vm-ip

# Install Docker and Docker Compose (if not already)
sudo apt update
sudo apt install -y docker.io docker-compose git

# Add user to docker group
sudo usermod -aG docker $USER

# Create project directory
sudo mkdir -p /var/www/speakup
sudo chown $USER:$USER /var/www/speakup

# Clone repository (first time)
cd /var/www/speakup
git clone https://github.com/yourusername/speakup-platform.git .

# Test manual deployment
docker-compose up -d
```

#### 2. Generate SSH Keys

```bash
# On Azure VM
ssh-keygen -t rsa -b 4096 -C "github-actions" -f ~/.ssh/github_actions_rsa

# Add public key to authorized_keys
cat ~/.ssh/github_actions_rsa.pub >> ~/.ssh/authorized_keys

# Copy private key (you'll add this to GitHub)
cat ~/.ssh/github_actions_rsa
# Copy the entire output including -----BEGIN and -----END lines
```

#### 3. Configure GitHub Secrets

1. Go to your GitHub repository
2. Click: **Settings** → **Secrets and variables** → **Actions**
3. Click: **New repository secret**
4. Add these secrets:

| Secret Name | Value | Example |
|-------------|-------|---------|
| `AZURE_HOST` | Azure VM IP address | `20.123.45.67` |
| `AZURE_USER` | SSH username | `azureuser` |
| `SSH_PRIVATE_KEY` | Private key from step 2 | `-----BEGIN RSA PRIVATE KEY-----...` |

#### 4. Create GitHub Actions Workflow

Create file: `.github/workflows/deploy.yml`

```yaml
name: Deploy to Azure

on:
  push:
    branches: [ main ]
  workflow_dispatch:  # Allow manual trigger

jobs:
  deploy:
    runs-on: ubuntu-latest

    steps:
      - name: Checkout code
        uses: actions/checkout@v3

      - name: Deploy to Azure VM
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.AZURE_HOST }}
          username: ${{ secrets.AZURE_USER }}
          key: ${{ secrets.SSH_PRIVATE_KEY }}
          script: |
            echo "🚀 Starting deployment..."
            cd /var/www/speakup

            echo "📥 Pulling latest code..."
            git pull origin main

            echo "🛠️  Building Docker images..."
            docker-compose build

            echo "🔄 Restarting services..."
            docker-compose up -d

            echo "✅ Checking service status..."
            docker-compose ps

            echo "🎉 Deployment completed!"

      - name: Verify deployment
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.AZURE_HOST }}
          username: ${{ secrets.AZURE_USER }}
          key: ${{ secrets.SSH_PRIVATE_KEY }}
          script: |
            cd /var/www/speakup
            docker-compose ps | grep -q "Up" && echo "✅ Services are running" || echo "❌ Some services are down"
```

#### 5. Test Deployment

```bash
# On your local machine
git add .
git commit -m "feat: add CI/CD deployment"
git push origin main

# Watch the deployment in GitHub:
# Go to: Repository → Actions tab
```

#### 6. (Optional) Add Deployment Notifications

```yaml
# Add to deploy.yml
      - name: Notify on Success
        if: success()
        uses: appleboy/telegram-action@master
        with:
          to: ${{ secrets.TELEGRAM_CHAT_ID }}
          token: ${{ secrets.TELEGRAM_TOKEN }}
          message: |
            ✅ Deployment successful!
            Repository: ${{ github.repository }}
            Commit: ${{ github.sha }}
            Author: ${{ github.actor }}
```

---

## Advanced: Multi-Service Deployment

For deploying only changed services:

```yaml
name: Smart Deploy

on:
  push:
    branches: [ main ]

jobs:
  detect-changes:
    runs-on: ubuntu-latest
    outputs:
      auth: ${{ steps.changes.outputs.auth }}
      report: ${{ steps.changes.outputs.report }}
    steps:
      - uses: actions/checkout@v3
      - uses: dorny/paths-filter@v2
        id: changes
        with:
          filters: |
            auth:
              - 'services/auth/**'
            report:
              - 'services/report/**'

  deploy-auth:
    needs: detect-changes
    if: needs.detect-changes.outputs.auth == 'true'
    runs-on: ubuntu-latest
    steps:
      - uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.AZURE_HOST }}
          username: ${{ secrets.AZURE_USER }}
          key: ${{ secrets.SSH_PRIVATE_KEY }}
          script: |
            cd /var/www/speakup
            git pull origin main
            docker-compose build auth-service
            docker-compose up -d auth-service

  deploy-report:
    needs: detect-changes
    if: needs.detect-changes.outputs.report == 'true'
    runs-on: ubuntu-latest
    steps:
      - uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.AZURE_HOST }}
          username: ${{ secrets.AZURE_USER }}
          key: ${{ secrets.SSH_PRIVATE_KEY }}
          script: |
            cd /var/www/speakup
            git pull origin main
            docker-compose build report-service
            docker-compose up -d report-service
```

---

## Rollback Strategy (GitHub Actions)

```bash
# Manual rollback
ssh azureuser@azure-vm

cd /var/www/speakup

# View commit history
git log --oneline -10

# Rollback to specific commit
git reset --hard abc1234

# Restart services
docker-compose down
docker-compose up -d
```

Or create a rollback workflow:

```yaml
# .github/workflows/rollback.yml
name: Rollback

on:
  workflow_dispatch:
    inputs:
      commit:
        description: 'Commit SHA to rollback to'
        required: true

jobs:
  rollback:
    runs-on: ubuntu-latest
    steps:
      - uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.AZURE_HOST }}
          username: ${{ secrets.AZURE_USER }}
          key: ${{ secrets.SSH_PRIVATE_KEY }}
          script: |
            cd /var/www/speakup
            git reset --hard ${{ github.event.inputs.commit }}
            docker-compose down
            docker-compose up -d
```

---

## When to Upgrade to ArgoCD?

### Indicators you need ArgoCD:

1. **Team Size**
   - ✅ More than 5 developers
   - ✅ Multiple teams working on different services

2. **Deployment Frequency**
   - ✅ Deploying 10+ times per day
   - ✅ Need automated rollback

3. **Infrastructure**
   - ✅ Already using Kubernetes
   - ✅ Multi-cloud or hybrid cloud

4. **Requirements**
   - ✅ Need compliance audit trail
   - ✅ Need approval workflows
   - ✅ Need automatic drift detection

---

## Cost Comparison

### GitHub Actions + Azure VM
```
Azure VM (B2s): $30-50/month
GitHub Actions: Free (2000 minutes/month)
Total: ~$50/month
```

### ArgoCD + AKS
```
AKS Cluster (2 nodes): $150-250/month
Azure Container Registry: $5-20/month
GitHub Actions: Free
Total: ~$200-300/month
```

**Difference:** 4-6x more expensive for ArgoCD

---

## Final Recommendation

### For SpeakUp Platform: Use GitHub Actions ✅

**Reasoning:**
1. Small team (1-3 developers)
2. Using Docker Compose (not Kubernetes)
3. Private repository
4. Budget-conscious
5. Need quick setup

**Implementation Plan:**
1. Week 1: Set up GitHub Actions SSH deployment
2. Week 2: Add health checks and notifications
3. Week 3: Add rollback workflow
4. Later: Consider ArgoCD if requirements change

---

## Questions to Decide?

Ask yourself:

1. **Do you need Kubernetes?**
   - No → GitHub Actions
   - Yes → Consider ArgoCD

2. **How often will you deploy?**
   - 1-5 times/day → GitHub Actions
   - 10+ times/day → ArgoCD

3. **Team size?**
   - 1-5 people → GitHub Actions
   - 5+ people → ArgoCD

4. **Budget?**
   - Limited → GitHub Actions
   - Flexible → ArgoCD

5. **Setup time?**
   - Need it fast → GitHub Actions
   - Can wait 2-3 days → ArgoCD

---

## Summary

| Aspect | GitHub Actions | ArgoCD |
|--------|---------------|---------|
| **Best For** | Small teams, Docker Compose | Large teams, Kubernetes |
| **Setup** | 30 minutes | 2-3 days |
| **Cost** | $50/month | $200-300/month |
| **Complexity** | Low | High |
| **Our Choice** | ✅ **RECOMMENDED** | Consider later |

**Start simple with GitHub Actions. Upgrade to ArgoCD when you actually need it!** 🚀
