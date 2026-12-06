# Project & Task Management — Features, Architecture & Future Plan

Complete reference for the Project & Task Management module built into the OomniEye Helpdesk System.

---

## 1. Core Project & Task Features

### Projects (`/projects`)
- **Auto-Generated Read-Only Project Code**: Automatically generated on creation (`PRJ-001`, `PRJ-002`, ...) and displayed as plain header text (`Project Code : PRJ-001`) rather than an editable input.
- **Department Scoping**: Selecting a Department on a project automatically filters task **Assign To** options to active agents/admins in that department.
- **Creation Timestamp**: Shows exact Project Creation Date & Time (`d M Y H:i`) on Create, Edit, All Projects, and Project Detail pages.
- **Rich-Text Description**: Built-in Summernote toolbar (Bold, Italic, Underline, Font Size, Color, Bulleted List, Numbered List, Alignment).
- **Owner-Only Deletion**: Only the Project Owner (`owner_id === Auth::id()`) sees and can use the **Delete Project** action.

### Tasks (`/projects/{id}`, `/projects/tasks/{taskId}`, `/my-tasks`)
- **Auto-Generated Read-Only Task Code**: Automatically generated per project (`PRJ-001-T01`, `PRJ-001-T02`, ...) and displayed as plain header text (`Task Code : PRJ-001-T01`).
- **Multi-User Task Assignment**:
  - Tasks can be assigned to **multiple users** via the `project_task_assignees` pivot table (`project_tasks.assigned_to` is kept synced with the primary assignee for backward compatibility).
  - **Assignee Change Permission**: Only the **Task Owner (`created_by`)** or an **Admin (`role === 'admin'`)** can modify assigned users on an existing task.
  - **Owner-Only Task Deletion**: Only the Task Owner (`created_by === Auth::id()`) sees and can delete a task.
- **Dates & Duration**: Start Date, End Date, auto-calculated Duration (Days), and Estimated Hours.
- **Creation Timestamp**: Shows exact Task Creation Date & Time (`d M Y H:i`) across Project Tasks, Task Details, My Tasks, and Dashboard.
- **Task Comments & Notifications**:
  - Assigned users and the task owner can post comments on `/projects/tasks/{taskId}`.
  - Task assignments and new comments automatically create **in-app alerts** (`project_notifications`) and send **email notifications** via `PhpMailController`.

---

## 2. User-Driven Task Completion % & Project Progress %

### Task Completion & Pending %
- **No hardcoded 50% assumption**: Changing status from `To Do` to `In Progress` or `In Review` preserves the worker's entered percentage.
- Workers enter their exact **Completion (%)** (`0–100`) on the task. Marking a task `Completed` sets it to `100%`.
- **Task Pending %** = `100 - Task Completion %`.
- Displayed as `XX% Done` and `YY% Pending` badges + progress bar on all task views.

### Project Completion & Pending %
- Calculated dynamically as the **average completion % across all tasks** in the project:
  $$\text{Project Completion \%} = \text{round}\left(\frac{\sum \text{Task Completion \%}}{\text{Total Tasks}}\right)$$
  $$\text{Project Pending \%} = 100\% - \text{Project Completion \%}$$
- Displayed as a progress bar + `YY% Pending` status badge on All Projects, Project Detail, and Dashboard.

---

## 3. Project Management Dashboard, Filters & Reports (`/projects/dashboard`)

- **Summary KPIs**:
  - Total Projects + breakdown (`Active`, `On Hold`, `Completed`, `Archived`).
  - Total Tasks + breakdown: **Open** (`todo`), **Running** (`in_progress` + `review`), **Closed** (`completed`), and **Overdue**.
- **Project-Wise Task Status Table**: Code, Project, Department, **Health Badge** (`On Track`, `At Risk`, `Delayed`), Total, Open, Running, Closed, Overdue, Done %, and Pending %.
- **User Workload Table**: Total assigned, Open, Running, Closed, and Overdue tasks per user.
- **Multi-Criteria Filters**: Department, Project, Project Status, Task Status, Assigned User, Priority, Date Range (`date_from` / `date_to`), and `Overdue Only`.
- **Download CSV Report** (`/projects/dashboard/export`): Streams UTF-8 BOM CSV containing both the **Project-Wise Summary** and **Detailed Task List**.
- **Print / PDF View**: Print-friendly layout via `window.print()`.
- **One-Click Send Report** (`/projects/dashboard/send-report`): Sends the formatted HTML status report to **Me**, **Project Owners**, **Owners & Assignees**, **All Admins**, or **Custom Emails**.

---

## 4. Automated Triggers (`/projects/triggers`)

Configured via `project_report_triggers` and executed every 15 minutes by `php artisan projects:run-triggers` (registered in `app/Console/Kernel.php`):
1. **Scheduled Project & Task Status Digest** (`status_digest`): Daily/Weekly/Monthly email with project-wise Open/Running/Closed/Overdue counts and user workload.
2. **Overdue Task Alert** (`overdue_alert`): Alerts assignees and project owner when tasks pass `end_date` and are not completed.
3. **Due-Soon Reminder** (`due_soon`): Alerts `N` days before `end_date`.
4. **Stale / No-Update Task Alert** (`stale_task`): Alerts when non-completed tasks have no updates for `N` days.
- Includes **Run Now** (one-click manual execution), **Pause/Enable**, and **Delete** controls.

---

## 5. Country-Wise Work Shifts & Task Comment Status Reminders

### Work Shifts & Business Hours (`/projects/shifts` & Admin Agent Create/Edit)
- Stored in `work_shifts` (`name`, `country`, `timezone`, `start_time`, `end_time`, `working_days`) and linked to `users.work_shift_id`.
- Supports teams across different countries/timezones with custom working weekdays (`Mon–Sun`) and official shift hours.
- Assignable when creating/editing an agent in **Admin Panel → Agents** or directly from `/projects/shifts`.

### Owner/Admin-Only Task Comment Status Reminders
- **Hidden from working users**: Reminder settings on a task are visible and editable **only by the Task/Project Owner or Admin**.
- **Reminder Timing Modes**:
  - **Before Shift Ends (Once per working day)** *(Default)*: Fires once per working day within `N` minutes before the assigned user's shift `end_time` in their local timezone (only if the task is not completed and that user hasn't already commented today).
  - **Every X Hours During Shift** *(Optional)*: Periodic reminder strictly within the user's shift hours and working weekdays.

---

## 6. Database Tables & Key Files

### Migrations
- `2026_12_06_000001_create_projects_table.php`
- `2026_12_06_000002_create_project_tasks_table.php`
- `2026_12_06_000003_create_project_task_comments_table.php`
- `2026_12_06_000004_create_project_notifications_table.php`
- `2026_12_06_000005_add_task_code_to_project_tasks_table.php`
- `2026_12_06_000006_create_project_task_assignees_table.php`
- `2026_12_06_000007_create_project_report_triggers_table.php`
- `2026_12_06_000008_create_work_shifts_table.php`

### Models & Services
- `app/Model/helpdesk/Project/Project.php`
- `app/Model/helpdesk/Project/ProjectTask.php`
- `app/Model/helpdesk/Project/ProjectTaskComment.php`
- `app/Model/helpdesk/Project/ProjectNotification.php`
- `app/Model/helpdesk/Project/ProjectReportTrigger.php`
- `app/Model/helpdesk/Project/WorkShift.php`
- `app/Services/ProjectReportService.php`
- `app/Console/Commands/RunProjectTriggers.php`

### Controllers & Views
- `app/Http/Controllers/Agent/helpdesk/ProjectController.php`
- `app/Http/Controllers/Agent/helpdesk/ProjectTaskController.php`
- `app/Http/Controllers/Agent/helpdesk/ProjectDashboardController.php`
- `app/Http/Controllers/Agent/helpdesk/ProjectTriggerController.php`
- `app/Http/Controllers/Agent/helpdesk/WorkShiftController.php`
- `resources/views/themes/default1/agent/helpdesk/projects/` (`index`, `create`, `edit`, `show`, `task-show`, `my-tasks`, `dashboard`, `triggers`, `shifts`, `_rich_editor`)

---

## 7. Future Phase 2 Enhancements (Backlog)
- **Task Activity / Audit Timeline**: Log every status change, completion % update, reassignment, and date change.
- **Sub-Tasks / Checklists**: Break a task into checkable sub-items.
- **Project Milestones**: Group tasks under milestones with target dates.
- **Time Tracking / Actual Work Logs**: Log actual hours worked per day against estimated Duration.
- **Task Dependencies (`Blocked By`)**: Mark blocking relationships between tasks.

*(Implemented from Phase 2: **File Attachments** on tasks & comments and **Kanban Board View** with drag-and-drop.)*
