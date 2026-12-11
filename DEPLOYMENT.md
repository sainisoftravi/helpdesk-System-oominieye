# Oominieye Helpdesk — Docker, Docker Compose & Kubernetes (k3s) Deployment Guide

Repository: `https://github.com/<your-org>/<your-repo>.git`  
Public URL (Cloudflare Tunnel): `https://helpdesk.xyz.com`

---

## 1. Run Locally or on Any Server with Docker & Docker Compose

### Build and Start All Services (`web`, `worker`, `scheduler`, `mysql`, `redis`)
```bash
# 1. Generate an APP_KEY (Linux/macOS)
export APP_KEY="base64:$(openssl rand -base64 32)"

# 2. Build the image and start all containers in background
docker compose up -d --build

# 3. Check container status
docker compose ps
```

### Useful Docker Compose Commands
```bash
# View live logs
docker compose logs -f frontend backend

# Run Artisan commands inside the backend container
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan cache:clear

# Stop all containers (keeps database & uploaded files in volumes)
docker compose down

# Stop and DELETE all volumes (fresh reset)
docker compose down -v
```

Access the app in your browser at `http://localhost:8080` (or `http://localhost:8080/probe.php` for server requirements check).

---

## 2. Deploy on Kubernetes (k3s)

### Automatic Deployment via GitHub Actions
Every push to `main` automatically triggers `.github/workflows/ci-cd.yml` on your self-hosted runner (`your-self-hosted-runner`), which:
1. Builds `oomnieye-helpdesk:<commit-sha>` with Docker.
2. Imports the image into k3s containerd (`k3s ctr images import -`).
3. Creates `helpdesk-secrets` automatically if it does not exist yet.
4. Applies `k8s/` manifests (`kubectl apply -k k8s/`) and rolls out `helpdesk-web`, `helpdesk-worker`, and `helpdesk-scheduler`.

### Manual Kubernetes (k3s) Commands
If you want to build, import, or deploy manually on the k3s server:

```bash
# 1. Build Frontend & Backend Docker images on the server
docker build -f Dockerfile.frontend -t oomnieye-helpdesk-frontend:latest .
docker build -f Dockerfile.backend -t oomnieye-helpdesk-backend:latest .

# 2. Import images into k3s containerd
docker save oomnieye-helpdesk-frontend:latest | sudo k3s ctr images import -
docker save oomnieye-helpdesk-backend:latest | sudo k3s ctr images import -

# 3. Create namespace and secrets (first time only)
sudo k3s kubectl apply -f k8s/namespace.yaml
sudo k3s kubectl create secret generic helpdesk-secrets \
  -n helpdesk \
  --from-literal=APP_KEY="base64:$(openssl rand -base64 32)" \
  --from-literal=DB_USERNAME="helpdesk" \
  --from-literal=DB_PASSWORD="StrongDBPasswordHere" \
  --from-literal=MYSQL_ROOT_PASSWORD="StrongRootPasswordHere" \
  --from-literal=REDIS_PASSWORD=""

# 4. Deploy all Kubernetes resources
sudo k3s kubectl apply -k k8s/
```

### Kubernetes Troubleshooting & Management Commands
```bash
# Check pods, services, PVCs, and ingress
sudo k3s kubectl get pods,svc,pvc,ingress -n helpdesk

# Watch pods starting up
sudo k3s kubectl get pods -n helpdesk -w

# View logs for frontend, backend, worker, or mysql
sudo k3s kubectl logs -n helpdesk deployment/helpdesk-frontend -f
sudo k3s kubectl logs -n helpdesk deployment/helpdesk-backend -f
sudo k3s kubectl logs -n helpdesk deployment/helpdesk-worker -f
sudo k3s kubectl logs -n helpdesk deployment/helpdesk-mysql -f

# Open a shell inside the backend pod
sudo k3s kubectl exec -it -n helpdesk deployment/helpdesk-backend -- bash

# Run database migrations manually
sudo k3s kubectl exec -it -n helpdesk deployment/helpdesk-backend -- php artisan migrate --force

# Restart frontend/backend deployments after config changes
sudo k3s kubectl rollout restart deployment/helpdesk-frontend deployment/helpdesk-backend -n helpdesk

# Read decoded DB credentials from helpdesk-secrets
kubectl get secret helpdesk-secrets -n helpdesk -o jsonpath='{.data.DB_USERNAME}' | base64 -d; echo ""
kubectl get secret helpdesk-secrets -n helpdesk -o jsonpath='{.data.DB_PASSWORD}' | base64 -d; echo ""
kubectl get secret helpdesk-secrets -n helpdesk -o jsonpath='{.data.MYSQL_ROOT_PASSWORD}' | base64 -d; echo ""

# Export secrets (clean metadata) & dump MySQL without typing password manually
kubectl get secret helpdesk-secrets -n helpdesk -o yaml | grep -vE 'uid:|resourceVersion:|creationTimestamp:' > helpdesk-secrets.yaml
kubectl exec -n helpdesk deployment/helpdesk-mysql -- sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction --triggers --routines --events helpdesk' > helpdesk-backup.sql

# Restore MySQL dump into another cluster's helpdesk-mysql pod
kubectl exec -i -n helpdesk deployment/helpdesk-mysql -- sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" helpdesk' < helpdesk-backup.sql
```

> For multi-cluster / DR setup (copying secrets, resetting an empty DR MySQL PVC, GTID replication, `rsync`, and matrix CI/CD runners), see [multicluster.md](multicluster.md).

---

## 3. Cloudflare Tunnel Configuration (`cloudflared`)

In Cloudflare Zero Trust → **Networks → Tunnels → Published application routes**:
- **Subdomain**: `oomnieye-helpdesk`
- **Domain**: `xyz.com`
- **Service URL**:
  - If `cloudflared` runs on the k3s host server: `http://localhost:30080`
  - If `cloudflared` runs inside k3s as a Pod: `http://helpdesk-frontend.helpdesk.svc.cluster.local:80`

Verify locally on the server before testing the public URL:
```bash
curl -I http://localhost:30080/probe.php
```

---

## 4. Customizing Logo & Branding

- **Main Logo**: `public/lb-faveo/media/images/logo.png`
- **Installer Logo**: `public/lb-faveo/media/installer/faveo.png`
- **Favicon**: `public/favicon.ico`
- **App Name**: `storage/faveoconfig.ini` and `APP_NAME` in `k8s/configmap.yaml` / `docker-compose.yml`
