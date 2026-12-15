# Features & Usage Guide — OomniEye Helpdesk & Project Management System

Complete catalog of all custom features added to this platform, along with how to use each feature.

---

## 1. Infrastructure, Deployment & Branding

| Feature Name | Usage & Where to Find It |
| --- | --- |
| **Tiered Docker & Kubernetes (k3s) Deployment** | Deploy anywhere with `docker compose up -d --build` (`docker-compose.yml`) or automatically to Kubernetes via `.github/workflows/ci-cd.yml` (`k8s/`). Includes Nginx frontend, PHP 8.4-FPM + OPcache backend, MySQL 8.0, Redis 7, queue `worker`, and `scheduler`. |
| **Zero-Touch Automated Migrations** | `docker/entrypoint.sh` and `.github/workflows/ci-cd.yml` automatically run `php artisan migrate --force` and clear/warm caches on every container startup or deploy. |
| **Kubernetes Autoscaling (HPA)** | `k8s/hpa.yaml` automatically scales `helpdesk-frontend` (`2–4` pods) and `helpdesk-backend` (`2–5` pods) at 70% CPU with zero-downtime `RollingUpdate`. |
| **Complete OomniEye Branding** | Replaced old Faveo branding, footer version text, tab titles, and English UI strings (`lang/en/lang.php`) with **OomniEye Helpdesk** and custom logo (`public/lb-faveo/media/images/logo.png`). |

---

## 2. Helpdesk, SLA, Status & Agent Enhancements

| Feature Name | Usage & Where to Find It |
| --- | --- |
| **Expanded & Custom SLA Plans** | Go to **Admin Panel → Manage → SLA Plans**. Choose preset durations (`15 Minutes` to `30 Days`) or select **Custom...** to enter any Minutes/Hours/Days. Department dropdowns display `Name (Grace period)`. |
| **Custom Ticket Statuses (e.g. `IN Progress`)** | Go to **Admin Panel → Tickets → Status** to create or delete custom statuses. Active custom statuses appear in ticket **Change status**, **Dashboard** summary cards, and **Agent Sidebar** with live counts. |
| **Agent Gender Field** | Available on **Admin Panel → Staff → Agents → Create / Edit** (`Male` / `Female`) and synced with **Agent Profile Edit**. |
| **Expanded Agents List Table** | Go to **Admin Panel → Staff → Agents** (`/agents`). Shows **Name, User name, Email, Mobile, Role (Super Admin / Admin / Agent), Project Role, Status, Group, Department, Assigned Team, Shift, Created, Actions (Edit & Permanent Delete)**. |
| **Super Admin Role, Password Reset & Permanent Delete** | On **Create/Edit Agent**, a **Super Admin** can assign **Super Admin / Admin / Agent** roles, change passwords for any Admin or Agent, and permanently delete Agents or Admins (with safe cleanup of team/project links). Regular Admins can delete or reset passwords for Agents only. |
| **Dedicated Project Management Role** | Separate from Ticket Portal Admin! On **Create/Edit Agent** (right below Role & Gender), set **Project Management Role** to **Project Admin** (full access to create projects, view all projects/tasks, Dashboard, Reports, Triggers) or **Project Member** (sees only assigned/owned projects & tasks). |

---

## 3. Project & Task Management

| Feature Name | Usage & Where to Find It |
| --- | --- |
| **Auto-Generated Read-Only Project & Task Codes** | When creating a Project (`/projects/create`) or Task (`/projects/{id}`), codes (`PRJ-001`, `PRJ-001-T01`) are auto-generated and shown as plain header text (`Project Code : PRJ-001`, `Task Code : PRJ-001-T01`) — never editable. |
| **Multi-Owner Projects** | On **Create/Edit Project**, use the **Project Owner(s)** searchable Select2 multi-select dropdown to assign one or more Project Owners. |
| **Department-Filtered Multi-Assignee Tasks** | Selecting a Department on a Project filters task **Assign To** options to active users in that department. Use the **Select2 searchable multi-select dropdown** to assign one or more users. |
| **Multi-Owner Tasks (Default = Project Owner)** | On **Create Task**, **Task Owner(s)** defaults to the Project's Owner(s) and can be customized via a searchable Select2 multi-select dropdown. |
| **Owner & Project Admin Permissions** | - **Create Project**: Only **Project Admins**.<br>- **Create Task**: **Project Admins**, **Project Owner(s)**, and users explicitly added to **Users Allowed to Create Tasks** on that project (`project_task_creators`). When an authorized Project Member creates a task, it is auto-assigned to themselves.<br>- **Delete Project / Delete Task**: Only **Project/Task Owners**.<br>- **Edit Title, Priority, Description, Duration, Assignees, Task Owners, Reminders**: Allowed only for **Task Owner(s)** or **Project Admin**.<br>- **Start Date Lock**: Assigned Project Members can set **Start Date** once when blank; once set, it is locked.<br>- **Project/Task Visibility**: Only **Project Admin** sees all projects & tasks; **Project Members** only see projects/tasks assigned to or owned by them. |
| **Clean Project Detail Layout (`← Back` + Toggleable Form)** | Opening `/projects/{id}` shows **Project Tasks** immediately at the top with a **`← Back`** button. Click **`+ Create Task`** to open the task creation form when needed. |
| **Shorthand Duration (`1h`, `2h`, `1d`, `2d`) & Auto End Date** | Task Owners can create tasks using **Start & End Date** (auto-calculates Duration) OR **Duration** only (`1h`, `2h`, `1d`, `2d`, `1d 4h`). When an assigned user clicks **Start Today**, picks a **Start Date**, or sets status to **In Progress**, **End Date** auto-calculates from the owner's Duration. |
| **User-Driven Completion % & Pending % Tags** | Workers enter exact **Completion (%)** (`0–100`) on tasks (no hardcoded 50% on `In Progress`). Both tasks and projects display **`XX% Done`** and **`YY% Pending`** tags. Project Completion % = average of all task completion percentages. |
| **Project & Task Creation Timestamps** | Exact **Created** date and time (`d M Y H:i`) is shown on Create, Edit, All Projects, Project Detail, Task Details, My Tasks, and Dashboard. |
| **Rich-Text Task & Project Descriptions** | Summernote toolbar with Bold, Italic, Underline, Font Size, Color, Bulleted List, Numbered List, and Alignment on Project & Task descriptions. |
| **Task Comments & Full Event Notifications** | In-app (`project_notifications`) + email alerts fire automatically on **Project Created**, **Project Status Changed**, **Task Assigned**, **Task Status / Priority / Completion % Updated**, and **Task Comment Posted** (notifying Assignees, Task Owners, and Project Owners). |
| **File Attachments (Tasks & Comments)** | Upload screenshots, PDFs, Office docs, logs, or ZIPs (up to 10 MB each) on **Create Task**, **Task Details**, and **Task Comments** (`project_task_attachments`), with image thumbnail previews, authenticated download, and permission-checked delete. |
| **Kanban Board View** | Inside any project (`/projects/{id}?view=board`), switch between **List** and **Board** views. Drag and drop task cards across **To Do**, **In Progress**, **In Review**, and **Completed** columns to update status immediately. |
| **My Tasks & Alerts (`/my-tasks`)** | Personal workspace showing recent task alerts (assignment, comments, updates, reminders) and all tasks assigned to the logged-in user. |
| **Trash / Restore & Retention (`/projects/trash`)** | Deleted projects and tasks move safely to **Trash** (`SoftDeletes`). Owners and Project Admins can **Restore** accidentally deleted items or **Delete Permanently**. Project Admins can configure **Retention Days** (`0 = Keep Forever`, or `N` days auto-purge). |
| **Responsive UI** | All Project, Task, Dashboard, Trigger, and Work Shift pages adapt cleanly across mobile, tablet, and desktop screens. |

---

## 4. Project Dashboard, Reports, Triggers & Country-Wise Work Shifts

| Feature Name | Usage & Where to Find It |
| --- | --- |
| **Project Management Dashboard (`/projects/dashboard`)** | *(Project Admin only)* Real-time KPI cards (Total/Active/On Hold/Completed projects; Open/Running/Closed/Overdue tasks), Project-Wise Health (`On Track`, `At Risk`, `Delayed`) & Progress, User Workload breakdown, and multi-criteria filters (Department, Project, Status, Priority, Assigned User, Date Range, Overdue Only). |
| **Download CSV & Print/PDF Reports** | On `/projects/dashboard`, click **Download CSV Report** to export filtered Project-Wise Summary + Detailed Task List (Excel UTF-8 BOM), or **Print / PDF** for a clean printable report. |
| **One-Click Send Report** | On `/projects/dashboard`, select recipients (**Send to Me**, **Project Owners**, **Owners & Assignees**, **All Admins**, or **Custom Emails**) and click **Send Report Now** to email the full status report immediately. |
| **Automated Triggers (`/projects/triggers`)** | *(Project Admin only)* Create scheduled/event triggers (`status_digest`, `overdue_alert`, `due_soon`, `stale_task`) with Daily/Weekly/Monthly schedules, **Run Now** testing, and Pause/Enable controls. Executed automatically every 15 minutes via `php artisan projects:run-triggers`. |
| **Country-Wise Work Shifts & Working Days (`/projects/shifts`)** | Accessible from **Admin Panel → Staff → Work Shifts**. Create, **Edit**, and Delete shifts with Country, IANA Timezone, Shift Start/End hours, and Working Weekdays (`Mon–Sun`). Assign shifts to team members from the Shifts page or **Create/Edit Agent**. |
| **Owner/Admin-Only Before-Shift-End Comment Reminders** | On Task Details (hidden from working users), **Task Owners** or **Project Admins** can enable **Status Comment Reminder** in **Before User's Shift Ends** mode (fires once per working day `N` minutes before that user's shift ends in their local timezone if they haven't commented that day) or **Every X Hours During Shift**. |
| **Inline `Deleted (N)` Filter & Alert Clear** | Projects list (near **Completed**) and Project Tasks list (near **Board**) display a red **`Deleted (N)`** button to view and restore soft-deleted items. On **My Tasks**, click **Clear** in **My Task Alerts** to clear alert history. |
| **Unified Admin Panel → Project Management** | Retention settings and Automated Triggers are unified under **Admin Panel → Project Management**. |

---

## 5. Ticket Workflow, SLA, Reporting, Visibility & Multi-Cluster HA

| Feature Name | Usage & Where to Find It |
| --- | --- |
| **`IN Progress` Status Preservation & Due Date SLA Picker** | Replying/commenting on an `IN Progress` ticket keeps its `IN Progress` status. Agents can update a ticket's Due Date using a quick **Hours / SLA Plan picker** or custom date/time, with timezone-accurate comparisons. |
| **Aligned Due Today vs Overdue & Timezone Accuracy** | **Due Today** shows tickets whose SLA breached today; **Overdue** shows tickets breached before today (both synced across Dashboard counts, sidebar lists, badges, and reports). |
| **Agent Ticket Visibility Scope** | Assigned tickets are visible only to the assigned agent (plus Admins/Super Admins), keeping each agent's workspace focused and private. |
| **Assigned To, Requester, Created & Due Dates in Lists & Details** | **Ticket Details** and all ticket list tables (**Inbox, IN Progress, Unassigned, Due Today, Overdue, My Tickets, Closed, Trash**) display **Assigned To**, **Requester (Client Name + Email)**, **Created Date**, and **Due Date**. |
| **Sequential Ticket Numbers & CC Modal Fix** | Ticket numbers remain strictly incremental even after deletions. Collaborator (**CC**) autocomplete dropdown renders cleanly above the modal backdrop. |
| **Redesigned Per-Ticket PDF & Ticket Report** | Per-ticket **Generate PDF** includes company logo, SLA banner, full ticket metadata, and styled timeline. **Ticket Report** includes **Department** & **User** filters, **Open / IN Progress / Overdue / Due Today** KPIs, user-wise table, and branded PDF export. |
| **Department-Scoped Alerts, Transfer & Country Auto-Assignment** | New ticket alerts notify only the target department's team. Agents can transfer tickets across departments in the **Assign** modal (agent list filters by selected department). Team-based **Country** auto-assignment routes tickets automatically. |
| **Agent `/newticket` User Search & Quick Add User** | When creating tickets on behalf of callers/WhatsApp users, search active users/agents/admins by name, email, or mobile to autofill details (including Country & Code), or use **Quick Add User** inline if the customer doesn't exist yet. |
| **Client Portal & Performance Optimizations** | Fixed client `/create-ticket` embedded child fields, resized header logo, and exposed `IN Progress` status in **My Tickets**. Memoized helpers/layouts, consolidated dashboard chart queries, cached config/routes/views, and added DB indexes. |
| **Multi-Cluster Active-Passive HA & CI/CD** | Independent K3s clusters connected over private mesh VPN with MySQL GTID replication, `rsync` media sync, same-token Cloudflare Tunnel failover, and matrix GitHub Actions deployment. See [multicluster.md](multicluster.md). |

---

## 6. Director Role, Daily/Weekly Reports, Security, Queue & Ticket Operations (With Use Cases & Examples)

| Feature Name | Where to Find It | Use Case | Example |
| --- | --- | --- | --- |
| **Department-Scoped Director / Company Owner Role** | **Admin Panel → Staff → Agents → Create / Edit** (`Role = Director` + **Visible Departments (Director)** checkboxes) | Give company leadership full visibility into **Dashboard**, **Tickets**, **Create Ticket**, and **Reports** without exposing **Admin Panel** settings or assigning support tickets to them. | Create **Director A** with no departments checked → sees all departments (`Oomnieye Technical Desk`, `Oomnieye IOT TEAM`), has **Report** in the top navbar, can open any `/thread/{id}` and create tickets, and never sees **Admin Panel**. Create **Director B** with only `Oomnieye IOT TEAM` checked → sees only IOT TEAM across Dashboard, Sidebar, Tickets, and Reports. |
| **Executive / Director Alert Muting (`mute_ticket_alerts`)** | **Admin Panel → Staff → Agents → Create / Edit** (`Mute Ticket & Reply Email Alerts`, auto-checked for `Director`) | Prevent Directors/Owners from receiving flood emails for every random customer ticket or agent reply, while still emailing them for tickets they personally create and scheduled summary reports. | When a customer creates `#DT-00-0040` in `Oomnieye Technical Desk`, the team agents receive the alert, **Director A** does not. When **Director A** creates `#DT-00-0041` for themselves, **Director A** receives the confirmation and status/reply updates. |
| **Daily & Weekly Branded Ticket Summary Reports** | **Admin Panel → Settings → Cron / Email Summary** | Automatically send branded Daily and Weekly ticket summary emails (with company logo, KPI cards, and department-wise + user-wise tables) to management and external stakeholders. | Enable **Daily Summary** + **Weekly Summary**, check **Include Department Leads** (so each department's Lead receives their own department's summary), and add external emails like `ceo@example.com` (All Departments) or `iot-head@example.com` (`Oomnieye IOT TEAM` only). |
| **Department-Grouped Ticket Report & KPI Consistency** | **Top Navbar → Report** (`/report`) & **Export PDF** | Ensure every Department's KPI banner (`Open`, `IN Progress`, `Overdue`, `Due Today`, `Created`, `Reopened`, `Closed`) matches the sum of its User-Wise Breakdown rows, and reflect transferred tickets under their current department immediately. | If `#DT-00-0025` is transferred from `Oomnieye IOT TEAM` to `Oomnieye Technical Desk` (assigned to `Govind`), `#DT-00-0025` immediately disappears from IOT TEAM and appears only under Technical Desk in `/report` and PDF exports. |
| **Mandatory Target-Department Agent on Department Transfer** | **Ticket Details → Assign** modal (`/thread/{id}`) | Prevent tickets from being transferred into another department without an owner in the receiving team. | Changing **Department** from `Oomnieye Technical Desk` to `Oomnieye IOT TEAM` requires picking an IOT TEAM agent (e.g., `Divakar Pandiyan (Oomnieye IOT TEAM)`). Submitting with `-- Unassigned --` or an agent from another department returns a `422` validation message. |
| **Change Requester (Client) on Existing Ticket** | **Ticket Details → Requester (Client) → Change** button | Fix tickets created by an agent/caller under the wrong customer or requester without recreating the ticket. | An agent accidentally created `#DT-00-0030` under `Ravi Saini`. Clicking **Change** next to Requester opens a searchable user picker to reassign the ticket's requester to the actual customer and logs an internal audit note. |
| **Account Unlock for Locked Users, Agents & Admins** | **Admin Panel → Staff → Agents** & **Agent Panel → Users → User Directory** (`Unlock` action) | Unlock accounts locked out after too many failed login attempts (`Too many failed login attempts`) without waiting or touching the database. | A user or agent gets locked out on `/auth/login`. An Admin (or Super Admin for Admins) clicks **Unlock** in the user/agent table to immediately clear the lockout counter and timestamp. |
| **Country Selection on `/create-ticket` & Workflow Auto-Routing** | **Client Portal → Submit a ticket** (`/create-ticket`) & **Admin Panel → Manage → Workflow** | Allow logged-in users/agents to either leave Country unselected (routes via their enrolled Country) or pick a specific Country (`India`, `Saudi Arabia`, `United Arab Emirates`) to route to that country's team/agent via case-insensitive workflow rules. | An India-based user needs support for a UAE site: they select `United Arab Emirates` in **Country** on `/create-ticket`; the workflow rule matches `country = United Arab Emirates` (case-insensitive) and routes the ticket to the UAE team. |
| **Sequential Ticket Number Format Fix** | `SettingsController::checkCurrentFormat()` | Prevent ticket numbers from resetting to `0000` and filling old gaps (e.g. `#DT-00-0028` appearing after `#DT-00-0036`). | When the highest existing ticket is `#DT-00-0036` (`DT-##-####`), `checkCurrentFormat()` validates `#` digits and `$` letters properly so the next generated ticket is `#DT-00-0037` instead of scanning from `0001`. |
| **Async Email Queue Preservation** | `PhpMailController::setQueue()` + `helpdesk-worker` pod/container | Keep ticket creation fast (~instant redirect) by dispatching confirmation and department alert emails to the `database` queue instead of blocking the HTTP request on synchronous SMTP calls. | With `QUEUE_CONNECTION=database` in Kubernetes/Docker, `setQueue()` no longer lets the seeded `sync` row override `database`, so **Submit / Create Ticket** returns immediately while `helpdesk-worker` sends emails in the background. |
| **Dashboard `IN Progress` Label Fix** | **Dashboard** (`/dashboard` → Statistics table) | Display human-readable status headers instead of raw translation keys like `lang.in progress`. | The Statistics table checks both lowercase and snake_case translation keys and falls back to the status name (`IN Progress`). |
| **ZAP Security Hardening, Local HTTP & Read/Write MySQL Split** | Security headers middleware, `FormController` / KB search, `k8s-overlays/` | Harden against OWASP ZAP findings (CSP, HSTS, `Referrer-Policy`, `Permissions-Policy`, SQL wildcard escaping), allow plain HTTP on `localhost:30080` / LAN without forced HTTPS, and support local MySQL read replicas (`DB_READ_HOST`) with primary writes (`DB_HOST`). | Running ZAP against `https://oomnieye-helpdesk.labstackops.top` sees hardened security headers and safe `/user/search` queries; Chennai cluster reads locally from `helpdesk-mysql` while writing to UAE primary over Tailscale (`30306`). |
