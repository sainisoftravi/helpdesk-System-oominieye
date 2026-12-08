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
