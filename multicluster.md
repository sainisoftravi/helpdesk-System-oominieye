# Multi-Cluster High Availability (Active-Passive) Guide

> [!NOTE]
> All server names, IP addresses, usernames, domains, and runner labels in this guide are **sanitized examples** for reference. Replace them with your actual environment values when executing commands.

| Placeholder | Meaning | Example Value |
| --- | --- | --- |
| **Site-A** | Primary production site | `node-alpha` (`100.64.10.11`) |
| **Site-B** | Disaster Recovery / Standby site | `node-beta` (`100.64.20.22`) |
| **OS Runner User** | Non-root user running GitHub Actions | `opsuser` |
| **Domain** | Public Helpdesk URL | `helpdesk.example.com` |
| **Namespace** | Kubernetes namespace | `helpdesk` |

---

## 1. Architecture Overview (Two Independent K3s Clusters)

Instead of stretching one K3s cluster across two distant cities (which causes etcd latency and split-brain if the WAN drops), each site runs its own **independent single-node `control-plane` K3s cluster**:

```text
                Internet Users (helpdesk.example.com)
                                 │
                    Cloudflare Tunnel (Same Token)
                     ┌───────────┴───────────┐
                     ▼                       ▼
        [Site-A: node-alpha]            [Site-B: node-beta]
          100.64.10.11                    100.64.20.22
     ┌────────────────────┐          ┌────────────────────┐
     │ K3s: Frontend/PHP  │          │ K3s: Frontend/PHP  │
     │ MySQL (PRIMARY)    │══GTID═══▶│ MySQL (REPLICA)    │  (over Tailscale)
     │ Uploads/Media PV   │──rsync──▶│ Uploads/Media PV   │  (every 2 min)
     │ Runner: [site-a]   │          │ Runner: [site-b]   │
     └────────────────────┘          └────────────────────┘
```

### Why This Design Works
- **Zero Single Point of Failure**: If Site-A loses power or internet, Site-B has its own K3s API, local Docker images, local MySQL database, and local uploaded files.
- **Zero Paid Load Balancer Needed**: Running `cloudflared` with the **same Tunnel token** on both sites lets Cloudflare automatically route traffic to whichever connector is healthy (active-passive or regional).
- **Private Encrypted Data Sync**: Tailscale creates an encrypted WireGuard mesh between `100.64.10.11` and `100.64.20.22` without opening MySQL (`3306`) or SSH (`22`) to the public internet.

---

## 2. Step 1 — Private Mesh Network (Tailscale) & Firewall

1. Install and authenticate Tailscale on both `node-alpha` and `node-beta`.
2. Verify direct peer-to-peer UDP connectivity (avoid high-latency DERP relays where possible):
   ```bash
   # On Site-A (node-alpha)
   tailscale ping 100.64.20.22

   # On Site-B (node-beta)
   tailscale ping 100.64.10.11
   ```
   Expected output: `pong from ... via <public-ip>:<port> in <ms>`.

3. Allow MySQL traffic **only** over the `tailscale0` interface:
   ```bash
   sudo ufw allow in on tailscale0 to any port 3306 proto tcp
   sudo ufw allow in on tailscale0 to any port 30306 proto tcp
   ```

---

## 3. Step 2 — Shared Kubernetes Secrets (Automated via GitHub Secrets or Manual Copy)

> [!TIP]
> **Zero-Manual-Copy Method (Recommended for 3+ Clusters)**: Add `APP_KEY`, `DB_USERNAME`, `DB_PASSWORD`, and `MYSQL_ROOT_PASSWORD` under **GitHub Repo → Settings → Secrets and variables → Actions**. `.github/workflows/ci-cd.yml` automatically uses those secrets when creating `helpdesk-secrets` on any new cluster (falling back to random values only if unset), and `docker/entrypoint.sh` automatically seeds the default company logo into empty PVCs.

If copying secrets manually from an existing Site-A instead:

On **Site-A (`node-alpha`)**:
```bash
kubectl get secret helpdesk-secrets -n helpdesk -o yaml > helpdesk-secrets.yaml
```

Copy `helpdesk-secrets.yaml` to **Site-B (`node-beta`)** over Tailscale and apply it:
```bash
scp helpdesk-secrets.yaml opsuser@100.64.20.22:~/
```

On **Site-B (`node-beta`)**:
```bash
kubectl create namespace helpdesk --dry-run=client -o yaml | kubectl apply -f -
kubectl apply -f ~/helpdesk-secrets.yaml -n helpdesk
rm -f ~/helpdesk-secrets.yaml
```

---

## 4. Step 3 — MySQL Primary → Replica Replication (GTID)

### Example Scenario
- **10:00 AM**: Agent creates Ticket `#TKT-1042` on Site-A (`100.64.10.11`).
- **10:00:01 AM**: Site-A writes to its local MySQL Primary and streams the binary log over Tailscale to Site-B (`100.64.20.22`) Replica within ~1 second.
- **10:05 AM**: Site-A goes completely offline.
- **10:06 AM**: Site-B has all tickets up to `#TKT-1042`, promotes its MySQL to writable (`STOP REPLICA; RESET REPLICA ALL; SET GLOBAL read_only = OFF;`), and serves users seamlessly.

### Setup Commands
1. **Primary (`my.cnf` on Site-A)**:
   ```ini
   server-id = 1
   log_bin = mysql-bin
   binlog_format = ROW
   gtid_mode = ON
   enforce_gtid_consistency = ON
   ```
2. **Create replication user on Site-A**:
   ```sql
   CREATE USER 'repl'@'100.64.%.%' IDENTIFIED BY 'StrongReplPassword!';
   GRANT REPLICATION SLAVE ON *.* TO 'repl'@'100.64.%.%';
   FLUSH PRIVILEGES;
   ```
3. **Take consistent GTID snapshot from Site-A and restore to Site-B**:
   ```bash
   mysqldump -u root -p --all-databases --single-transaction --triggers --routines --events --set-gtid-purged=ON > backup.sql
   scp backup.sql opsuser@100.64.20.22:~/
   # On Site-B:
   mysql -u root -p < ~/backup.sql
   ```
4. **Replica (`my.cnf` on Site-B)**:
   ```ini
   server-id = 2
   gtid_mode = ON
   enforce_gtid_consistency = ON
   read_only = ON
   super_read_only = ON
   ```
5. **Start replication on Site-B**:
   ```sql
   CHANGE REPLICATION SOURCE TO
     SOURCE_HOST='100.64.10.11',
     SOURCE_PORT=3306,
     SOURCE_USER='repl',
     SOURCE_PASSWORD='StrongReplPassword!',
     SOURCE_AUTO_POSITION=1;
   START REPLICA;
   SHOW REPLICA STATUS\G
   ```
   Confirm `Replica_IO_Running: Yes`, `Replica_SQL_Running: Yes`, and `Seconds_Behind_Source: 0`.

### When Site-A Comes Back After an Outage
Do **not** immediately point traffic back to Site-A before syncing new writes created on Site-B during the outage:
1. Put Site-B temporarily in read-only or maintenance mode (or reverse-replicate Site-B → Site-A).
2. Sync the delta from Site-B back to Site-A (`mysqldump` or GTID reverse replication).
3. Verify row counts match, then switch Site-A back as Primary and Site-B as Replica.

---

## 5. Step 4 — File & Attachment Sync (`rsync` Over Tailscale)

Database replication does not copy uploaded attachments or company logos. Sync these directories from Site-A (`100.64.10.11`) to Site-B (`100.64.20.22`) every 2 minutes:

- `public/uploads`
- `public/lb-faveo/media/company`
- `storage/app/attachments`

Add a cron job on **Site-B (`node-beta`)** (run as `opsuser` with SSH key auth to Site-A):
```cron
*/2 * * * * rsync -az --delete opsuser@100.64.10.11:/var/lib/helpdesk/uploads/ /var/lib/helpdesk/uploads/
*/2 * * * * rsync -az --delete opsuser@100.64.10.11:/var/lib/helpdesk/attachments/ /var/lib/helpdesk/attachments/
```

---

## 6. Step 5 — Cloudflare Tunnel (Same Token Active-Passive)

1. Run `cloudflared` on **Site-A** pointing to Site-A's local frontend service (e.g., `http://127.0.0.1:8080`).
2. Run `cloudflared` on **Site-B** with the **exact same Tunnel token**, pointing to Site-B's local frontend service (`http://127.0.0.1:8080`).
3. Keep Site-B's tunnel stopped/standby during normal active-passive operation (or enable Cloudflare Load Balancing if you want automatic health-check failover without manual intervention).

---

## 7. Step 6 — GitHub Actions Self-Hosted Runners & Matrix CI/CD

### Why Both Sites Need a Runner + Custom Labels
Our CI/CD pipeline builds Docker images locally and imports them directly into each node's local K3s containerd (`k3s ctr -n k8s.io images import -`).
- If both runners share only `[self-hosted, Linux, X64]`, GitHub picks **only one** runner per push, leaving the other site on old code.
- Adding distinct labels (`site-a` on `node-alpha`, `site-b` on `node-beta`) lets a matrix job deploy to **both** clusters independently.

### Runner Permissions on Each Node (Critical!)
Run these on **both** `node-alpha` and `node-beta` for the runner user (`opsuser`) so automated jobs never fail with `sudo: a terminal is required` or `permission denied`:

```bash
# 1. Allow Docker without sudo
sudo usermod -aG docker opsuser

# 2. Allow passwordless sudo for k3s (needed for k3s ctr image import)
echo "opsuser ALL=(ALL) NOPASSWD: /usr/local/bin/k3s" | sudo tee /etc/sudoers.d/k3s-runner
sudo chmod 440 /etc/sudoers.d/k3s-runner

# 3. Allow kubectl without sudo
mkdir -p ~/.kube
sudo cp /etc/rancher/k3s/k3s.yaml ~/.kube/config
sudo chown opsuser:opsuser ~/.kube/config
chmod 600 ~/.kube/config

# 4. Verify non-interactive execution
sudo -n k3s ctr version
kubectl get nodes
```

### Matrix Workflow Pattern (`.github/workflows/ci-cd.yml`)
Use YAML block lists and **quote** `"${{ matrix.cluster }}"` inside `runs-on` (unquoted `${{ ... }}` inside `[...]` causes a GitHub Actions YAML syntax error):

```yaml
jobs:
  build-and-deploy:
    name: Build & Deploy (${{ matrix.cluster }})
    strategy:
      fail-fast: false
      matrix:
        cluster:
          - site-a
          - site-b
    runs-on:
      - self-hosted
      - Linux
      - X64
      - "${{ matrix.cluster }}"
    steps:
      - name: Checkout repository
        uses: actions/checkout@v4
        with:
          fetch-depth: 2
      # 1. Check local k3s ctr images + git diff to decide frontend/backend rebuild
      # 2. Build & import changed/missing images into local k3s (k8s.io namespace)
      # 3. Ensure helpdesk-secrets exists, apply k8s/, set image, rollout status, migrate & optimize:clear
```

Because `fail-fast: false` is set and each cluster runs end-to-end inside its own matrix job:
- On first deploy, `site-b` automatically detects its local images are missing and builds both frontend and backend, even if `site-a` already had them.
- If `site-a` is completely offline, `site-b` still builds and deploys cleanly without being blocked.

---

## 8. Automatic Failover Watchdog on Site-B (Zero Manual Intervention)

While **Site-A** is healthy, `cloudflared` on **Site-B** stays stopped so Cloudflare does not split requests onto a read-only Replica. A lightweight watchdog running **every 30 seconds on Site-B** handles failover automatically:

```text
Site-B Watchdog (every 30s)
   ├── Ping/HTTP check Site-A (http://100.64.10.11:30080/probe.php)
   ├── If UP -> Reset failure counter to 0 (do nothing)
   └── If DOWN 3 times in a row (~90s):
         1. Promote Site-B MySQL to writable (STOP REPLICA + read_only=OFF)
         2. Start cloudflared on Site-B (systemctl start cloudflared)
         3. Cloudflare routes 100% of users to Site-B automatically
```

### 1. Create `/usr/local/bin/site-b-failover.sh` on Site-B (`node-beta`)
```bash
#!/usr/bin/env bash
set -euo pipefail

PRIMARY_PROBE_URL="http://100.64.10.11:30080/probe.php"
FAIL_COUNT_FILE="/var/tmp/site_a_fail_count"
FAILOVER_LOCK="/var/tmp/site_b_promoted"
MAX_FAILS=3

# Already failed over — do not run twice
if [ -f "$FAILOVER_LOCK" ]; then
  exit 0
fi

# Check Site-A health over Tailscale
if curl -sf --max-time 5 "$PRIMARY_PROBE_URL" >/dev/null 2>&1; then
  echo 0 > "$FAIL_COUNT_FILE"
  exit 0
fi

FAILS=0
if [ -f "$FAIL_COUNT_FILE" ]; then
  FAILS=$(cat "$FAIL_COUNT_FILE" 2>/dev/null || echo 0)
fi
FAILS=$((FAILS + 1))
echo "$FAILS" > "$FAIL_COUNT_FILE"

if [ "$FAILS" -lt "$MAX_FAILS" ]; then
  logger -t helpdesk-failover "Site-A health check failed ($FAILS/$MAX_FAILS)"
  exit 0
fi

logger -t helpdesk-failover "Site-A down ($MAX_FAILS/$MAX_FAILS). Promoting Site-B MySQL and starting cloudflared..."

# 1. Promote Site-B MySQL Replica to writable Primary
kubectl exec -n helpdesk deployment/helpdesk-mysql -- sh -c \
  'mysql -u root -p"$MYSQL_ROOT_PASSWORD" -e "STOP REPLICA; RESET REPLICA ALL; SET GLOBAL super_read_only=OFF; SET GLOBAL read_only=OFF;"'

# 2. Start cloudflared on Site-B (uses same Tunnel token -> http://127.0.0.1:30080)
systemctl start cloudflared

touch "$FAILOVER_LOCK"
logger -t helpdesk-failover "Failover complete: Site-B is now active."
```

Make it executable:
```bash
sudo chmod +x /usr/local/bin/site-b-failover.sh
```

### 2. Run Every 30 Seconds via `systemd` Timer (or `root` cron)
Create `/etc/systemd/system/helpdesk-failover.service`:
```ini
[Unit]
Description=Helpdesk Auto-Failover Watchdog (Site-B)

[Service]
Type=oneshot
Environment=KUBECONFIG=/etc/rancher/k3s/k3s.yaml
ExecStart=/usr/local/bin/site-b-failover.sh
```

Create `/etc/systemd/system/helpdesk-failover.timer`:
```ini
[Unit]
Description=Run Helpdesk Auto-Failover Watchdog every 30s

[Timer]
OnBootSec=60s
OnUnitActiveSec=30s
AccuracySec=5s

[Install]
WantedBy=timers.target
```

Enable it once:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now helpdesk-failover.timer
```

> [!WARNING]
> **Prevent Split-Brain When Site-A Recovers**: On Site-A, disable auto-start of `cloudflared` after an outage or check `/var/tmp/site_b_promoted` before serving traffic on Site-A. Sync new tickets created on Site-B back to Site-A first, then remove `/var/tmp/site_b_promoted` and re-enable replication.

---

## 9. Pre-Flight Checklist

- [ ] `tailscale ping` shows direct UDP (`pong`) between `100.64.10.11` and `100.64.20.22`
- [ ] `ufw` restricts `3306` / `30306` to `tailscale0` only
- [ ] `helpdesk-secrets` (`APP_KEY`, `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`) copied from Site-A to Site-B before first CI/CD run
- [ ] MySQL GTID replication running with `Seconds_Behind_Source: 0`
- [ ] `rsync` cron job syncing `uploads/` and `attachments/` every 2 minutes
- [ ] GitHub runners on both sites show **Idle** with custom labels (`site-a`, `site-b`)
- [ ] `sudo -n k3s ctr version` and `kubectl get nodes` succeed without password prompts on both nodes
- [ ] `helpdesk-failover.timer` enabled on Site-B (`systemctl status helpdesk-failover.timer`)
