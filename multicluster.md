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

## 3. Step 2 — Copy Shared Kubernetes Secrets & Initial DB Before First Deploy

> [!IMPORTANT]
> In `.github/workflows/ci-cd.yml`, if `helpdesk-secrets` does not exist in the `helpdesk` namespace, the workflow **auto-generates a random `APP_KEY` and `DB_PASSWORD`** and initializes an empty database. You **must** copy `helpdesk-secrets` from Site-A to Site-B **before** running CI/CD on Site-B so encrypted sessions, cookies, and DB credentials match on both clusters.

1. **Check decoded MySQL credentials on Site-A (`node-alpha`)** *(optional verification)*:
   ```bash
   kubectl get secret helpdesk-secrets -n helpdesk -o jsonpath='{.data.DB_USERNAME}' | base64 -d; echo ""
   kubectl get secret helpdesk-secrets -n helpdesk -o jsonpath='{.data.DB_PASSWORD}' | base64 -d; echo ""
   kubectl get secret helpdesk-secrets -n helpdesk -o jsonpath='{.data.MYSQL_ROOT_PASSWORD}' | base64 -d; echo ""
   ```

2. **Export clean `helpdesk-secrets.yaml` and DB dump from Site-A (`node-alpha`)** *(uses `$MYSQL_ROOT_PASSWORD` inside the pod so you don't have to type it)*:
   ```bash
   kubectl get secret helpdesk-secrets -n helpdesk -o yaml | grep -vE 'uid:|resourceVersion:|creationTimestamp:' > helpdesk-secrets.yaml

   kubectl exec -n helpdesk deployment/helpdesk-mysql -- sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction --triggers --routines --events helpdesk' > site-a-helpdesk.sql

   scp helpdesk-secrets.yaml site-a-helpdesk.sql opsuser@100.64.20.22:~/
   ```

3. **Apply on Site-B (`node-beta`)** *(if Site-B already auto-created a blank MySQL PVC/secret, reset them first)*:
   ```bash
   kubectl create namespace helpdesk --dry-run=client -o yaml | kubectl apply -f -
   kubectl delete deployment helpdesk-mysql -n helpdesk --ignore-not-found
   kubectl delete pvc helpdesk-mysql-pvc -n helpdesk --ignore-not-found
   kubectl delete secret helpdesk-secrets -n helpdesk --ignore-not-found

   kubectl apply -f ~/helpdesk-secrets.yaml -n helpdesk
   rm -f ~/helpdesk-secrets.yaml
   ```

4. **Recreate MySQL on Site-B, restore the dump, and restart backend pods**:
   ```bash
   kubectl apply -k /home/opsuser/actions-runner/_work/helpdesk-repo/helpdesk-repo/k8s/
   kubectl rollout status deployment/helpdesk-mysql -n helpdesk --timeout=120s

   kubectl exec -i -n helpdesk deployment/helpdesk-mysql -- sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" helpdesk' < ~/site-a-helpdesk.sql
   kubectl rollout restart deployment/helpdesk-backend deployment/helpdesk-worker deployment/helpdesk-scheduler -n helpdesk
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

Because `k8s/service.yaml` exposes `helpdesk-frontend` as `type: NodePort` on port **`30080`** on **both** clusters:

- **Cloudflare Tunnel Route stays 100% the SAME**:
  - **Public Hostname**: `helpdesk.example.com`
  - **Service URL**: `http://127.0.0.1:30080`
  - You do **not** need to edit or add another route in Cloudflare Zero Trust.
- **How `cloudflared` works on each site**:
  1. **Site-A (`node-alpha`)**: `cloudflared` runs with your Tunnel token and forwards traffic to Site-A's local `http://127.0.0.1:30080`.
  2. **Site-B (`node-beta`)**: `cloudflared` is installed with the **exact same Tunnel token**, so when started it also forwards traffic to Site-B's local `http://127.0.0.1:30080`.
  3. **Active-Passive Rule**: Keep `cloudflared` **stopped** on Site-B (`sudo systemctl stop cloudflared`) while Site-A is healthy — if both run simultaneously with the same token without Cloudflare Load Balancing, Cloudflare splits traffic across both connectors (which would send writes to a read-only Replica!). Start `cloudflared` on Site-B only when failing over.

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

## 8. Pre-Flight Checklist

- [ ] `tailscale ping` shows direct UDP (`pong`) between `100.64.10.11` and `100.64.20.22`
- [ ] `ufw` restricts `3306` / `30306` to `tailscale0` only
- [ ] `helpdesk-secrets` (`APP_KEY`, `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`) copied from Site-A to Site-B before first CI/CD run
- [ ] MySQL GTID replication running with `Seconds_Behind_Source: 0`
- [ ] `rsync` cron job syncing `uploads/` and `attachments/` every 2 minutes
- [ ] GitHub runners on both sites show **Idle** with custom labels (`site-a`, `site-b`)
- [ ] `sudo -n k3s ctr version` and `kubectl get nodes` succeed without password prompts on both nodes
