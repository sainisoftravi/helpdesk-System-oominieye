# OomniEye Helpdesk & Project Management System

Customized Helpdesk, Ticketing, and Project/Task Management platform built on Laravel 12 (PHP 8.4), Nginx, MySQL 8.0, and Redis, packaged for automated deployment on **Docker Compose** and **Kubernetes (k3s)** with **Cloudflare Tunnel** and **GitHub Actions CI/CD**.

Repository: `https://github.com/<your-org>/<your-repo>.git`

---

## Custom Features & Enhancements Included

- **Tiered Container Architecture**:
  - **Frontend** (`Dockerfile.frontend`, `nginx:1.27-alpine`): Lightweight static/reverse-proxy image serving `public/` assets and proxying PHP to `backend:9000`.
  - **Backend** (`Dockerfile.backend`, `php:8.4-fpm-bookworm`): Pre-tuned with **PHP OPcache** (`validate_timestamps=0`, `256MB`) and **PHP-FPM** (`pm.max_children=20`).
  - **Database & Cache**: MySQL 8.0 + Redis 7 with persistent PVCs/volumes.
  - **Background Workers**: Dedicated `worker` (`queue:work`) and `scheduler` (`schedule:work` every minute).
- **Kubernetes Autoscaling (HPA)**: `k8s/hpa.yaml` scales `helpdesk-frontend` (`2–4` pods) and `helpdesk-backend` (`2–5` pods) automatically at 70% CPU with zero-downtime `RollingUpdate`.
- **Complete OomniEye Branding**: Custom OomniEye logo (`public/lb-faveo/media/images/logo.png`), tab titles, cleaned footer & `lang/en/lang.php` UI strings, and cache-busting query params.
- **Expanded & Custom SLA Plans**: Preset SLA durations (`15 Minutes` up to `30 Days`) plus **Custom...** (any Minutes/Hours/Days), with `Name (Grace period)` shown in Department dropdowns.
- **Custom Ticket Statuses (e.g. `IN Progress`)**:
  - **Create New Status** & **Delete** UI under **Admin Panel → Tickets → Status**.
  - Custom active statuses appear in the ticket **Change status** menu, **Dashboard** summary cards (green icon), and **Agent Sidebar** with live counts and clickable filters.
- **Enhanced Agent Management (`/agents`)**:
  - Added **Super Admin** role (`Super Admin` / `Admin` / `Agent` radio buttons), **Change Password** for Admins/Agents, **Permanent Agent Deletion**, **Gender** (`Male`/`Female`), **Work Shift**, and dedicated **Project Management Role** (`Project Admin` / `Project Member` radio buttons, separate from Ticket Portal Admin) on Create/Edit Agent forms.
  - Agents list table displays **Email, Mobile, Role, Project Role, Group, Department, Assigned Team, and Shift**.
- **Project & Task Management** (`/projects`, `/my-tasks`, `/projects/dashboard`, `/projects/triggers`, `/projects/shifts`):
  - **Projects & Tasks**: Auto-generated read-only codes (`PRJ-001`, `PRJ-001-T01`), **Kanban Board View** (drag-and-drop status columns) + **List View**, **File Attachments** on tasks & comments, **Trash / Restore & Configurable Retention** (`/projects/trash`), **Multi-Owner Projects & Tasks** and **Multi-Assignee Tasks** (filtered by Department) using **Select2 searchable multi-select dropdowns**, Creation Date/Time stamps (`Asia/Kolkata`), Rich-Text Descriptions, and responsive UI (`← Back` + toggleable `+ Create Task`).
  - **Shorthand Duration & Auto End Date**: Create tasks with Start/End Dates OR shorthand Duration (`1h`, `2h`, `1d`, `2d`); when the assigned user starts work (**Start Today**, Start Date, or `In Progress`), **End Date** auto-calculates from the owner's Duration.
  - **User-Driven Completion % & Role Visibility**: Workers enter exact **Completion (%)** (`0–100`) with **`XX% Done` / `YY% Pending`** tags; **Project Admins** see all projects/tasks and Dashboard/Triggers, while **Project Members** see only assigned/owned projects and tasks.
  - **Project Dashboard, Reports & Automated Triggers**: Filterable KPIs (Open/Running/Closed/Overdue), Project Health, User Workload, **CSV Export**, **Print/PDF**, **One-Click Email Report**, and scheduled **Automated Triggers** (`projects:run-triggers`).
  - **Country-Wise Work Shifts & Comment Reminders**: Manage country/timezone shifts & working weekdays under **Admin Panel → Staff → Work Shifts** (with Edit support) and configure **Owner/Project-Admin-only Before-Shift-End Comment Reminders**.
  - Full feature & usage catalog in [`Features.md`](Features.md) and technical architecture in [`docs/PROJECT_MANAGEMENT_FEATURES_AND_PLAN.md`](docs/PROJECT_MANAGEMENT_FEATURES_AND_PLAN.md).
- **Zero-Touch Automated Migrations**: `docker/entrypoint.sh` and `.github/workflows/ci-cd.yml` automatically run `php artisan migrate --force` on startup/deploy.

---

## Method 1: Deploy Anywhere with Docker & Docker Compose

### Prerequisites
- Docker Engine & Docker Compose v2 (`docker compose`)

### Steps
```bash
# 1. Clone the repository
git clone https://github.com/<your-org>/<your-repo>.git
cd helpdesk-System-oominieye

# 2. Generate an APP_KEY and DB password
export APP_KEY="base64:$(openssl rand -base64 32)"
export DB_PASSWORD="StrongDBPasswordHere"
export MYSQL_ROOT_PASSWORD="StrongRootPasswordHere"

# 3. Build and start all services (frontend, backend, worker, scheduler, mysql, redis)
docker compose up -d --build

# 4. Verify running containers
docker compose ps
```

- Open `http://localhost:8080` (or `http://localhost:8080/probe.php` for initial server checks).
- On a fresh database, complete the web setup wizard once (DB Host: `mysql`, Port: `3306`, DB Name: `helpdesk`, User: `helpdesk`), then save `.env` to the persistent volume:
  ```bash
  docker compose exec backend cp /var/www/html/.env /var/www/html/storage/app/.env
  ```

---

## Method 2: Deploy on Kubernetes (k3s) + GitHub Actions CI/CD

### 1. Server Prerequisites (One-Time Setup on Any Fresh Ubuntu/Linux Server)
```bash
# Install Docker and k3s
curl -fsSL https://get.docker.com | sh
curl -sfL https://get.k3s.io | sh -

# Allow your runner user (e.g. deploy-user) to run docker and k3s without password prompt
sudo usermod -aG docker $USER
echo "$USER ALL=(ALL) NOPASSWD: /usr/local/bin/k3s" | sudo tee /etc/sudoers.d/github-runner-k3s
sudo chmod 440 /etc/sudoers.d/github-runner-k3s
```

### 2. Register GitHub Actions Self-Hosted Runner
1. On GitHub, go to **Repo → Settings → Actions → Runners → New self-hosted runner** (`Linux x64`).
2. Follow GitHub's commands to download and configure the runner on your server, then install it as a service:
   ```bash
   sudo ./svc.sh install
   sudo ./svc.sh start
   ```

### 3. Deploy Automatically
Push to `main` (or click **Actions → Fast Tiered Build & Deploy to k3s → Run workflow**). The pipeline automatically:
1. Detects whether `frontend`, `backend`, or both changed (so logo/CSS updates only rebuild `frontend` in ~10s).
2. Builds the Docker images and imports them into `k3s ctr -n k8s.io`.
3. Creates namespace `helpdesk` and auto-generates `helpdesk-secrets` (if not already present).
4. Applies `k8s/` manifests (`Deployment`, `Service`, `PVC`, `MySQL`, `Redis`, `HPA`).
5. Runs `php artisan migrate --force` and `php artisan optimize:clear` automatically.

### 4. Expose with Cloudflare Tunnel (No Port Forwarding Needed)
In Cloudflare Zero Trust → **Networks → Tunnels → Published application routes**:
- **Hostname**: `helpdesk.xyz.com` (or your domain; update `APP_URL` in `k8s/configmap.yaml` and `k8s/ingress.yaml`)
- **Service URL**:
  - If `cloudflared` runs on the host server: `http://127.0.0.1:30080`
  - If `cloudflared` runs as a Pod inside k3s: `http://helpdesk-frontend.helpdesk.svc.cluster.local:80`

### 5. Useful Kubernetes Commands
```bash
# Check pods, services, and autoscaler (HPA)
sudo k3s kubectl get pods,svc,hpa -n helpdesk

# View live logs
sudo k3s kubectl logs -n helpdesk deployment/helpdesk-backend -f
sudo k3s kubectl logs -n helpdesk deployment/helpdesk-worker -f
sudo k3s kubectl logs -n helpdesk deployment/helpdesk-scheduler -f

# Print auto-generated DB password (needed once during initial web installer)
sudo k3s kubectl get secret helpdesk-secrets -n helpdesk -o jsonpath='{.data.DB_PASSWORD}' | base64 -d; echo
```

---

## Troubleshooting & Solutions Reference

| Issue | Root Cause | Solution Applied |
| :--- | :--- | :--- |
| **`npm run production` failed in Docker** | `resources/js/app.js` doesn't exist; assets are pre-built in `public/`. | Removed Node build stage from `Dockerfile` / `Dockerfile.frontend`. |
| **`ext-exif` missing on `composer install`** | `unisharp/laravel-filemanager` requires `ext-exif`. | Added `exif` to `install-php-extensions` in `Dockerfile.backend`. |
| **`Could not scan for classes inside "database"`** | `composer.json` classmap scans `database/` before `COPY . .`. | Used `--no-autoloader` on `composer install`, then `composer dump-autoload` after `COPY . .`. |
| **`Class "Barryvdh\Debugbar\ServiceProvider" not found`** | Dev-only provider hardcoded in `config/app.php`. | Removed Debugbar provider/alias from `config/app.php` (auto-discovered in dev only). |
| **`ImagePullBackOff` on k3s** | `k3s ctr` imports need `-n k8s.io` and `:latest` tag. | Pipeline saves & imports both `:<sha>` and `:latest` into `k3s ctr -n k8s.io`. |
| **Cloudflare `502 Bad Gateway`** | `localhost` resolved to IPv6 `::1` or HTTPS mismatch. | Use `http://127.0.0.1:30080` as the Cloudflare Tunnel Service URL. |
| **Redirect loop (`ERR_TOO_MANY_REDIRECTS`) or Installer after rebuild** | `WelcomepageController`, `Install`, and `AuthController` checked `file_exists('.env')` while `IsInstalled` checked `isInstall()`. | Unified all checks to `isInstall()` (honors `DB_INSTALL=1`) and auto-symlinks `storage/app/.env` in `entrypoint.sh`. |
| **`[CLOSED] IMAP connection broken` on SiteGround** | PHP `ext-imap` (`libc-client`) does not send TLS SNI, so SiteGround's domain proxy resets port `993`. | Use the direct SiteGround mail hostname (e.g. `giowm1124.siteground.biz`, Port `993`, `SSL`, Validate Certs checked). |
| **`Can't open mailbox ... /ssl/: invalid remote specification`** | `MailController::fetch()` passed an empty `$cert` flag when Validate Certs was checked. | Guarded `$server->setFlag($cert)` in `MailController.php` to skip empty flags. |
| **Agent password / notification emails not sending** | `PhpMailController` defaults to the `database` queue while `helpdesk-worker` was listening on `redis`. | Set `QUEUE_CONNECTION=database` in `k8s/configmap.yaml` and `docker-compose.yml`. |
| **Infinite email/ticket reply loop on `#DT-00-0002`** | `Admin User` (`id=1`) had the same email (`support@...`) that `ticket:fetch` monitors. | Use a separate email on all Staff/User accounts; keep `support@...` only in **Email → Emails**. |
| **`lang.` prefix on custom departments/statuses** | Missing translation keys in `lang/en/lang.php`. | Added `\Lang::has(...)` fallback in `agent.blade.php`. |
| **Logo not updating after push** | `/public/lb-faveo/media/` was in `.gitignore` and Cloudflare caches `.png` files. | Tracked `public/lb-faveo/media/` in Git and added `?v=2` cache-busting on `logo.png`. |
