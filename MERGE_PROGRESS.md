# IntelliOJT merge progress (UI design -> DB-connected project)

Base = IntelliOJTCOPY (real controllers/DB). Design taken from IntelliOJTUI.

## Done (stage 1)
- New migration `2026_11_11_000000_align_users_table` (adds `username`, makes `name` nullable); `User` model now has first/last name, `full_name`, `initials`, `student()`.
- Fixed typos in the faculty/progress_notes migration (`constrained`) and `Placement` fillable (`notes`).
- Sidebar, topbar, auth brand panel: UI design, with live counts (no hardcoded hours/students).
- Dashboard: UI design for all 5 roles, `DashboardController` builds every number from the DB.
- Placements page: UI design + the real placement logic (tabs, modal, complete/cancel).
- Routes: all pages need login; staff pages by role; faculty supervisors get view-only access to requirements/placements/monitoring/reports.

## Done (stage 2)
- Monitoring page: UI design (stat cards, progress list, early-intervention panel) on real data; risk filter and risk dropdown kept (dropdown hidden for faculty).
- Reports page: UI design (gradient snapshot + report cards) on the 4 real reports; preview table and CSV download kept (download hidden for faculty).

## Done (stage 3: coordinator pages complete)
- Requirements: UI phase tabs, progress bars, "Needs attention" list and student slide-over, now on real data. Validate / Mark received in the slide-over save to the DB. Kept: add/edit/delete requirement, record submission, review queue (approve/reject with remarks). Coordinator-only controls are hidden for faculty.
- Notifications: real inbox built from live records (pending submissions, unplaced students, at-risk students, evaluations to review). Read/unread is remembered in the browser (localStorage), not the DB. The "Delivery" toggles from the UI were dropped because nothing backs them.
- Student detail (students/show): the DB project's version already contains everything in the UI version plus progress notes, so it was left as is.

## Done (stage 4, partly: student module started)
- New migration `2026_12_05_000001_create_student_module_tables`: attendance time in/out + status, company city/work mode/about/focus, `weekly_tasks`, `task_entries`, `applications`. Models: WeeklyTask, TaskEntry, Application (+ relations on Student).
- Student > Requirements page is live: upload (PDF/JPG/PNG, 5 MB), resubmit after a rejection, "after OJT" items unlock at 90% of hours, recurring items (DTR/weekly) target the oldest missing period.
- Needs `php artisan storage:link` for uploaded files to open.

## Done (stage 5: company supervisor module)
- Migration `2026_12_05_000002_add_ratings_to_evaluations` (ratings, comment, recommendation).
- Company supervisor pages now save to the DB (their buttons call small JSON endpoints):
  - Verify attendance: verify one/many, flag, put back to pending.
  - Evaluate interns: save draft / submit the mid-term evaluation. Submitting sets status `submitted`, so it shows up for the coordinator's Evaluations page.
  - Applications: approve (needs an open slot; creates the placement and sets the student's company) or decline.
  - Assign tasks: each intern at the company is a track; assign 1-8 weeks, approve or request a revision on submitted proof, delete unstarted weeks. The "new track" button was removed because interns are listed automatically.
- Seeders: `ModuleDemoSeeder` (company details, supervisor accounts supervisor1@company.test ..., intern accounts, attendance times, weekly tasks, applications, coordinator@example.com) and a complete `DatabaseSeeder`. UserSeeder now gives admin@example.com the administrator role. All demo passwords are `password`, except admin@example.com which is `password123`.
- Decision still open: verifying attendance does NOT change a student's rendered hours.

## Next stages (in this order)
1. Student module, remaining pages: Attendance (clock in/out), Companies (browse + apply), Tasks (submit proof), Accomplishment (printable weekly report), Progress (forecast; the view already accepts `$assignedWeeks`), Notifications. Add their routes under the `student.` group in routes/web.php.
2. Decide how verified attendance should update rendered hours.
3. Run everything: composer install, php artisan migrate:fresh --seed, storage:link, then click through each role.

## Stage 6 – Student module (complete)
Controllers in `app/Http/Controllers/Student/`: Requirement, Attendance, Company, Tasks, Accomplishment, Progress, Notification.
- Tasks: real multipart submit (file/link/note + optional daily entries) -> `student.tasks.submit`.
- Accomplishment: built from approved weeks' daily entries (falls back to verified attendance + task title).
- Progress: forecast fed by WeeklyTask rows; compliance from requirement approvals; scores from the midterm evaluation. The "send catch-up plan" button still only updates the UI (`$catchUpUrl` not wired).
- Notifications: derived from reviews, tasks, attendance, schedule; "mark all read" stored in session.
- All `student.*` routes registered; sidebar has an Accomplishment link.
Still open: verified attendance does not update `students.rendered_hours`; "Request correction" button on attendance is a dead button; catch-up plan endpoint.
Final check by you: `composer install`, `php artisan migrate:fresh --seed`, `php artisan storage:link`, then log in as each role (student: joshua@student.test / password).

## Stage 7 – Predictive analysis
- `app/Support/ProgressForecast.php`: server port of the student "My progress" forecast. Per student: credits approved task hours to `students.rendered_hours`, sets `risk_level` (on_track / medium / high from projected hours by the placement end date), and sets risk signals (overdue tasks, revisions pending, late arrivals, no recent attendance, missing requirements).
- `php artisan ojt:forecast` runs it for all placed students and writes a `ForecastSnapshot` (success rate = share on track; confidence = share with 2+ approved weeks). Scheduled daily 00:00 (needs `php artisan schedule:work` or a cron). Also runs at the end of `migrate:fresh --seed`, and for one student whenever a supervisor approves/returns a weekly task.
- 
- Catch-up plans: new `catchup_plans` table; `student.progress.catchup` saves the request; coordinators see it in their notifications inbox.
- Students with no weekly tasks are skipped, so their risk level stays as seeded.
Still open: attendance "Request correction" button.

## Stage 8 – Requirements coverage (FR-01, FR-15, FR-17, NFR-13)
- Audit trail: `audit_logs` table; `AuditRequests` middleware (registered in `bootstrap/app.php`) records every successful non-GET action by a signed-in user, with a friendly label per route (`LABELS` in the middleware); sign-in and sign-out are logged in `LoginController`. Admin page `admin.audit.index` (filters + CSV export).
- Completion/clearance: `students.completed_at/completed_by`; `App\Support\Clearance` checks required hours, all required requirements approved, and a submitted evaluation. Page `completion.index` (coordinator/admin can Mark completed / Reopen; department head views). Completing closes the active placement.
- Department Head role: new `department_head` role (register/login/admin picker pick it up automatically). View-only: dashboard, students, companies, analytics, evaluations, placements, requirements, monitoring, reports (+CSV), completion. No inbox/schedule. Demo account depthead@example.com / password. It currently sees ALL programs; scope by `users.department` later if wanted.
Not done yet: faculty monitoring reports (FR-09), configurable evaluation criteria / risk indicators, email notifications and inboxes for other roles (FR-14), PDF/Excel export (NFR-14), backup/restore (NFR-12), privacy notice (NFR-04), attendance correction request.

## Stage 9 – Faculty monitoring reports + PDF/Excel export
- `monitoring_reports` table, `MonitoringReportController`, page `monitoring-reports.index`: faculty submit visit/check-in reports (date, type, standing, findings, recommendations) for their own students; coordinator, admin and department head read all. Added to the sidebar and as a 5th report ("Monitoring") in Reports.
- Reports download takes `?format=csv|xlsx|pdf`. XLSX and PDF need two packages (not in composer.lock): `composer require phpoffice/phpspreadsheet barryvdh/laravel-dompdf`. Without them those two links show an explanatory 501 message; CSV always works.
- Seeded demo monitoring reports.
Still not done: configurable evaluation criteria/risk indicators, email + other-role notifications, backup/restore, privacy notice, attendance correction request.

## Stage 10 – Notifications for every role + attendance corrections
- `InboxController` (`inbox.index`/`inbox.read`): derived notification inbox for faculty supervisor, company supervisor, administrator and department head (reuses the student inbox view). In the sidebar for those roles.
- Attendance corrections: table `attendance_corrections`; students use the "Request correction" modal on Attendance (`student.attendance.corrections.store`); company supervisors decide on `supervisor.corrections.index` (approve rewrites that day's log, recomputes hours and marks it verified). Audit labels added.
- Email delivery is NOT built (in-app only).
Still not done: configurable evaluation criteria / risk indicators, backup/restore, privacy notice, email notifications.

## Stage 11 – Configuration, privacy, backup (FR-11/13 settings, NFR-04, NFR-12)
- Admin Settings now has "Evaluation criteria" (one "Name | description" per line, 1-12; `App\Support\EvaluationCriteria`) and "Risk indicators" (medium/high coverage %, late-arrival count, days without attendance) used by `ProgressForecast`. Legacy rating keys (technical, attitude) are kept for the first two default criteria.
- Public `/privacy` Data Privacy Notice (generic RA 10173 template: have your Data Protection Officer review the wording); sign-up requires accepting it (`users.privacy_accepted_at`); linked from the login page.
- Backup/restore: `App\Support\Backup` writes gz JSON of all tables (not uploaded files) to `storage/app/backups`; admin page `admin.backups.index` (back up now, download, delete, restore with typed RESTORE; a safety backup is made first); `php artisan ojt:backup [--auto]` / `ojt:restore {file}`; nightly 01:00 auto backup keeps 14.
- Reminder: scheduled jobs (forecast, snapshots, backup) need `php artisan schedule:work` or a cron entry running `php artisan schedule:run` every minute.
Remaining: email notifications (needs mail settings), end-to-end testing by you.

## Stage 12 – Hours come from verified attendance (decision: attendance, per FR-07)
- Official rendered hours = `students.carried_hours` (hours before the system tracked attendance) + verified attendance hours. Updated whenever a supervisor verifies/flags/resets a day or approves a correction, and by `ojt:forecast`. Weekly tasks no longer change hours; they remain deliverables and risk signals (overdue, revision).
- `ProgressForecast::hours()` is the single source: verified, pending (clocked out but unverified), recent daily pace (last 14 days) and working days left until the placement end date. The forecast, student Progress and Tasks pages all use it. Without an end date or placement a student is skipped.
- Student Progress page: headline totals, "expected finish" and risk level use attendance pace; the per-task schedule and catch-up plans still use weekly tasks.
- Seeder turns each demo student's starting hours into carried hours, so demo numbers stay realistic.
- To onboard a student who already has hours, set `carried_hours` on their record (a form field for it is not built yet).

## Stage 13 – Private uploads and account basics
- Uploads now go to the private `local` disk (`storage/app/private`) via `App\Support\Files`; they open through `files.show` (`/files/{requirement|task|intent|letter}/{id}`), which checks: student = own files; coordinator/admin/department head = all; faculty = own students; company supervisor = their company's task proofs and applications. Older files on the public disk are still found. Because of this, `php artisan storage:link` is no longer needed for documents.
- Forgot / reset password (`password.request|email|reset|update`): with `MAIL_MAILER=log` the reset link is written to `storage/logs/laravel.log` (set real SMTP in `.env` to email it). Signed-in users can change their password under Account > Change password.
- Failed sign-ins, reset requests and password changes are written to the audit trail (event "security").
- Seeder prints the demo logins after `db:seed`. Only the first 3 students get intern accounts.

## Stage 14 – Automated tests
Pest feature tests in `tests/Feature` (sqlite in-memory, `RefreshDatabase`, helpers in `tests/Pest.php`):
- AccessControlTest – guests, role matrices, department head view-only, faculty/company scoping
- PagesRenderTest – every main page renders for every role (Analytics excluded: MySQL `DATE_FORMAT`)
- HoursAndForecastTest – hours = carried + verified attendance, forecast levels/thresholds, `ojt:forecast`
- CompletionTest – clearance check, complete/reopen
- PrivateFilesTest – private uploads by role/ownership
- AuditTrailTest – login, failed login (security), action rows, no GET logging
- AccountTest – change/reset password, privacy acceptance at sign-up, pending accounts
- SettingsAndBackupTest – evaluation criteria parsing, settings validation, backup/restore
Run: `php artisan test`. These were never executed in the build environment (no Composer there), so first-run failures are expected and informative.

## Stage 15 – Colleges, per-college coordinators and hours
- New `colleges` table (code, name, **required_hours**). Programs belong to a college and follow its hours unless the program sets its own (`Program::hours`). Migration also converts existing program "department" text into colleges.
- `users.college_id`: a coordinator / department head belongs to one college. `CollegeScope` (global scope on Student, Placement, Evaluation, RequirementSubmission, ScheduleEvent) limits them to that college's students and records everywhere (lists, counts, dashboards, files, route-model binding gives 404 for other colleges). Administrators, faculty, company supervisors and coordinators with no college are unaffected (an unassigned coordinator still sees everything; the Colleges page warns about this).
- `program_user` pivot: faculty supervisors are assigned to programs. A student's faculty supervisor must handle the student's program; the student form filters the dropdown (also fixes the old bug where the faculty option value was never saved).
- Student form: program is now required (decides college + hours); a college coordinator can only choose programs of their college.
- Admin pages: **Colleges** (hours, coordinators, "apply to current students") and **Programs** (college, optional own hours, faculty supervisors).
- ProgramSeeder loads the 7 colleges / 27 programs. College hours are placeholders (CICT 486, CTE 540, CAES 486, CET 500, CBAM 600, CMNS 300, CAHSS 300) – set the real ones in the UI.
- Demo seeding puts the demo coordinator + department head in CICT and all faculty on the CICT programs.
- Tests: `tests/Feature/CollegeScopingTest.php`.
Run `php artisan migrate` (or `migrate:fresh --seed`).

## Stage 16 – Merged the "stage20" changes with the colleges work
Brought in from IntelliOJT-stage20 (3-way merged against stage 14; routes, sidebar, layout and the Evaluation model merged cleanly):
student CSV import (admin) used as the eligible list for sign-up, DTR PDF, due-date calendar, evaluation PDF with signature / PNPKI, student evaluation pages, and their tests.
Adjusted so the two lines of work agree:
- Student import now requires a `program` per row (it decides college + hours) and uses the program's effective hours.
- Audit labels for colleges. New migration files do not clash (`..._create_colleges` and `..._add_signature_to_evaluations`).
Run `php artisan migrate`, then `php artisan test`.

## Stage 17 – Merged the "stage18" changes
3-way merged against stage 14. New from stage18: top-bar live search (`/search`, role-limited, and college-limited through `CollegeScope`), multi-word student search, plus its changes to companies, dashboard, completion, admin users and the topbar. Many stage18 files were identical to stage20 (DTR, due calendar, evaluation signing) and merged as no-ops.
Two clashes resolved by hand:
- Students list: kept both the "Import CSV" button (stage20) and the quick search box (stage18).
- Evaluation files: stage18 said interns never see evaluations; stage20 lets an intern open their own submitted evaluation and signed PDF. I kept the stage20 behaviour. If evaluations must stay confidential, change `UserRole::Student` in `FileController::canView` and remove the student evaluations route/menu.

## (Action-plan branch) Stage 15 – Early-warning analysis, action plans, suggested task order
Builds on Stage 7/12 (`ProgressForecast`). The risk LEVEL is still decided exactly as before (coverage vs the admin thresholds); this stage adds the WHY, the history, and what to do about it. Rule-based on purpose: with one cohort of a few dozen students a trained model would only memorise noise. `risk_snapshots` and plan outcomes are the history a statistical model could be trained on later.
- **Reasons + score** (`ProgressForecast::forStudent` now also returns `score` 0-100, `reasons` [{key,label,detail,weight}], `projected_finish`, `hours_short`, `needed_per_week`, `needs_extension`). Reasons: pace gap (up to 50), no recent attendance 15, overdue weeks 10-15, missing requirements 10, low evaluation (<3.5) 10, returned weeks 5, late arrivals 5, a falling week 5.
- **Daily snapshots** (`risk_snapshots`, one row per student per day, written by `refresh()`). Gives "better / worse than last week" (change of 5+ points). Shown on Monitoring (reason chips, trend, plan badge; intervention panel uses the top reason) and in a new "Risk analysis" card on the student detail page.
- **Action plans** (`App\Support\ActionCatalog` = the menu, `ActionPlans` = the engine; tables `action_plans`, `action_plan_items`). Student page `student.plan.index`: sees pace / needed pace / expected finish and the reasons in plain words (no risk label or score), picks 1-3 actions that answer those reasons, or writes one of their own. Starts immediately, except an action that needs the coordinator ("ask for a longer duty period") which waits as pending. Progress is MEASURED, not self-reported: hours per week, days logged, late arrivals, overdue weeks, returned weeks, missing requirements. Only manual actions (talk to supervisor, extension) need the student to say "I did this" and the coordinator to confirm. The plan is checked on every forecast refresh and closes when all targets are met (after 3 days) or on its review date, with outcome helped / not_helped (helped = all met, or the level improved). One open plan per student.
- **Coordinator page** `plans.index` (sidebar "Action plans", badge = pending): approve/decline, confirm manual actions, add one required action, close; shows the share of finished plans that helped. Read-only for the department head; faculty see only their own students.
- **Suggested task order** (`TaskSuggestions`, shown at the top of Student > Tasks): returned weeks first, then overdue (oldest first), then due soon, then later; a reason on each row. It only sorts the student's list: the supervisor's tasks and dates are never touched. Because hours are credited from verified attendance (Stage 12), the page does NOT claim that task order changes hours; it says clearing overdue/returned weeks removes risk signals.
- **Due date requests**: the student can ask for up to 3 more weeks on one open week (`student.tasks.reschedule`, one pending request per week). The company supervisor decides on `supervisor.reschedules.index` (sidebar "Due date requests", badge); only an approval changes `weekly_tasks.due_on`, then the forecast is refreshed. Fixed deadlines are handled by declining.
- Inbox items added for the student (plan pending/declined/review due/ended, request decisions), coordinator (plans waiting, plans that did not help) and company supervisor (pending due date requests). Audit labels added for every new action.
- Demo seeding (`DatabaseSeeder::seedPredictionDemo`): DEMO ONLY, invents a snapshot from 7 days ago and starts one plan so the pages are not empty.
- Tests: `tests/Feature/ActionPlanTest.php` (reasons, snapshots, trend, catalog, plan creation/measurement/closing, student/coordinator/supervisor pages and access, task order, due date requests). Never executed here (no PHP).
Setup after unzipping: `php artisan migrate` (or `migrate:fresh --seed`), then `npm run build` (new Tailwind classes in new views), then `php artisan test`.
Not built / decisions for you: supervisor flag for "fixed deadline" tasks (they simply decline today); an effort estimate per task (tasks are 40-hour weeks, so not needed); the old catch-up schedule on the Progress page still works separately and is linked from the plan page; email delivery is still in-app only.

## (Action-plan branch) Stage 16 – Fixed deadlines
- Migration `2026_12_13_000001_add_is_fixed_to_weekly_tasks` (`weekly_tasks.is_fixed`).
- Company supervisor, Assign tasks: a "Fixed deadline" checkbox when adding weeks, and a chip on every week that toggles it (`supervisor.assigntasks.fixed`, JSON). Not available once a week is approved.
- Student: a fixed week shows a "Fixed deadline" label in "What to do first" with no "Ask for more time" form, and `student.tasks.reschedule` refuses it on the server too.
- Locking a week declines any request still waiting on it ("This week has a fixed deadline."). A request that was already open when the week got locked cannot be approved either (it is declined with that note).
- Tests added to `tests/Feature/ActionPlanTest.php` (lock/unlock and scoping, fixed on create, student blocked, suggestions flag, waiting request answered, late approval declined). Not executed here (no PHP).
- Run `php artisan migrate` (adds the column).

## Stage 18 – Merged the action-plan / fixed-deadline branch
All of the action-plan branch (see its two sections above, originally numbered 15 and 16) was 3-way merged against stage 14. Extra migrations: `create_action_plan_tables`, `add_is_fixed_to_weekly_tasks`. Sidebar entries added: student "Action plan", company supervisor "Due date requests", staff "Action plans". Run `php artisan migrate`, `npm run build`, `php artisan test`.
Colleges integration: `ActionPlan`, `TaskRescheduleRequest` and `RiskSnapshot` carry `CollegeScope`, so coordinators only see plans, requests and risk history of their own college.

## Stage 19 – Overview dashboards rebuilt for every role
`DashboardController` + `dashboard.blade.php`. Every role now gets: clickable stat cards, a "Needs your attention" list (items with counts, each linking to the page that does the work, zero items hidden), quick-action buttons, a weekly performance chart whose length follows the period selector (4 / 8 / 16 weeks), and role lists:
- Administrator: pending approvals, colleges (students + average progress), recent audit activity; attention: pending accounts, coordinators without a college, faculty without programs, stale backup, stale forecast, failed sign-ins.
- Coordinator / Department head (college-scoped, college name in the header): students needing attention, progress by program, upcoming schedule (coordinator); attention: unplaced, submissions to review, evaluations, action plans, ready to complete, high risk.
- Faculty: students needing follow-up, due for a visit (no monitoring report in 30 days), upcoming events.
- Company supervisor: interns today with attendance status; attention: attendance, corrections, submitted weeks, due-date requests, applications, evaluations; weekly-hours chart.
- Student: progress ring, due soon (tasks, requirements, events), attention: clock in/out, weeks sent back, due weeks, requirements, action plan.
Removed the dead "more options" buttons. Tests: `tests/Feature/DashboardTest.php`.

## Stage 20 – Schedule: editable events and a better calendar
- Migration `2026_12_14_000001_add_created_by_to_schedule_events` (`schedule_events.created_by`). Run `php artisan migrate`.
- Edit and delete: `schedule.update` (PUT) and `schedule.destroy` (DELETE). Click any event (calendar, Today or Coming up) to open it. Coordinators can change any event in their college; faculty only events they added; events with no owner (seeded/older) are coordinator-only. Others get a view-only dialog.
- Faculty now see only events for their own students plus ones they created, and can only book their own students. Coordinators can only book students of their college.
- New: repeat weekly (up to 12 more weeks, each week its own event), "+" on a day header to add on that day, filter chips by event type, "Coming up" card (next 14 days), past events dimmed, warning (not a block) when the student is already booked at that time.
- Fixed: events before 8 AM or after 6 PM and weekend events were invisible. The grid now grows to fit them and Saturday/Sunday columns appear when something is booked.
- Audit labels for edit and delete. Tests: `tests/Feature/ScheduleTest.php`. Never executed here (no PHP).

## Stage 21 – Analytics rebuilt on live data
- The old page read seeded demo tables (forecast snapshots, competencies, interventions, risk signals) and used a MySQL-only `DATE_FORMAT`. It now reads the real records through `App\Support\AnalyticsReport` and never touches those tables (the models and `AnalyticsSeeder` are left in place, unused by this page).
- Scope: coordinators and department heads see their college (model scopes), faculty only their assigned students, administrators and interns have no access. Filters: program and period (4/8/16 weeks).
- Sections: key figures; risk over time (daily `risk_snapshots` sampled weekly, "Now" from the live level); why interns are at risk (reasons on each at-risk student's newest snapshot); weekly hours vs expected (40 h per placed intern); progress spread; by-program table; evaluation results per criterion with strongest/weakest and review backlog; action-plan effectiveness (helped / not helped); requirement and weekly-task compliance; partner companies; high-risk list.
- `analytics.export`: per-student CSV (UTF-8 BOM, formula-safe cells). Analytics added to the faculty menu.
- Tests: `tests/Feature/AnalyticsTest.php`. Never executed here (no PHP). No migration needed.

## Stage 22 – Department head merged into the administrator role
- `UserRole::DepartmentHead` is gone. Migration `2026_12_15_000001_merge_department_head_into_administrator` turns existing department head accounts into administrators and clears their college (administrators are not tied to a college). Not reversible. Run `php artisan migrate`.
- The administrator now keeps its own menu (Workspace, Administration) and gains a read-only "Oversight (view only)" section: Placements, Requirements, Completion, Monitoring, Monitoring reports, Action plans, Evaluations, Reports, Analytics. This supersedes Stage 18's removal of the coordinator pages from the admin menu (the department head's view-only pages now belong to the admin).
- Still coordinator-only (admin gets 403): Schedule, the coordinator notifications page, and every write action (placements, requirements, completion, plans, reports, evaluation reminders). The write buttons are hidden for the admin on those pages (`canManage` / `readOnly` no longer count administrators). Evaluation reminders are now limited to coordinators and faculty.
- The administrator's inbox now includes the old department head items (high/medium-risk count, students ready to complete, completions this month).
- Removed: department head from `CollegeScope` (only coordinators are limited to a college), colleges admin page (staff are coordinators only), file access, search, dashboard mapping, inbox, seeders (no more `depthead@example.com` demo login), privacy text.
- Tests updated: AccessControl, Analytics, ActionPlan, Dashboard, EvaluationSigning, PagesRender, PrivateFiles, Search. Never executed here (no PHP).

## Stage 23 – Holidays, rest-day work, verified-only DTR with preview
- Migration `2026_12_16_000001_create_holidays_and_rest_day_requests` (tables `holidays`, `rest_day_requests`; seeds the standard Philippine holidays for 2026-2028 except under test). Run `php artisan migrate`.
- Holidays (`App\Models\Holiday`, admin page System > Holidays): closed for attendance like weekends. Standard holidays include Holy Week (computed) and National Heroes Day; proclaimed ones (Eid, Chinese New Year, local) are added by the administrator.
- `App\Support\WorkCalendar` decides duty days. The forecast (`ProgressForecast`) no longer counts holidays and counts approved rest days.
- Rest-day work: an intern whose forecast is medium or high risk can ask (Attendance page) to work a weekend or holiday up to 30 days ahead. The company supervisor decides (Attendance > Rest-day work, also on the overview). Only an approved day opens the clock for that intern; otherwise the clock answers "attendance is closed".
- DTR: holidays are marked, rest-day work shows without undertime. New preview page (`student.attendance.dtr.preview`) shows every entry, unverified ones highlighted. The PDF export now contains verified, unflagged entries only and notes how many days were left out.
- Fixed: the clock panel showed a fixed date and "TechCore Solutions".
- Tests: `tests/Feature/RestDayTest.php`, `DtrExportTest.php` updated. Never executed here (no PHP vendor).

## Stage 24 – Supervisor evaluation form (ITIP-3), college partner companies, faculty management, bell, fixes
- Migrations `2026_12_16_000001_add_details_to_evaluations` (evaluations.details JSON) and `2026_12_17_000001_create_college_company_table` (college_company pivot, backfilled from existing placements). Run `php artisan migrate`.
- Company supervisor evaluation now follows the ITIP-3 form: Tasks 40%, Performance 40%, Attitude 20%; every row has period, outcome (Skilled/Passed/Not Suited/N/A) and a 1-5 rating; per-section comments; suitability and "would you hire" questions. `App\Support\EvaluationCriteria` holds the fixed form and the weighted score. The PDF mirrors the form. The admin "Evaluation criteria" setting was removed.
- Sign-up: college dropdown for faculty (also in admin Create user), live password checklist and strength, input tidying, clearer errors. Passwords need 8+ characters with a letter and a number.
- Companies are sorted per college (`college_company`). Coordinators manage "College companies" and "Faculty supervisors" (approve/suspend, programs handled, assign interns). Placements and student applications are limited to the college's partner companies. Companies index has a college filter and badges; admin company form has a colleges checklist.
- Topbar bell is a dropdown with an unread badge for all roles (JSON feed from each notifications/inbox page).
- Fixed: backup failing on stale tables (Backup::tables skips unreadable ones); duplicate week when adding a weekly task (AssignTasksController); `@json` inside the inbox "Mark all as read" attribute; student dashboard shows the assigned company.
- Not run here (no PHP vendor): only `php -l` checks.

## Stage 25 – Company profile and DTR "In Charge" name
- Migration `2026_12_18_000001_add_dtr_in_charge_to_companies` (companies.dtr_in_charge). Run `php artisan migrate`.
- Company supervisors get a "Company profile" page (`supervisor.company.edit`): name, industry, city, work mode, about, focus areas, primary supervisor and the DTR "In Charge" name. Capacity and rating stay with the OJT office.
- The DTR PDF prints `dtr_in_charge`, falling back to the primary supervisor.

## Stage 26 – Phase deadlines for requirements
- The coordinator sets one deadline per phase (Before / During / After OJT) on the Requirements page. Stored in settings as `requirement_deadline_{phase}`; no migration.
- A one-time requirement uses its own due date, otherwise its phase deadline (`Requirement::effective_due_on`). Used by the student requirements page, student dashboard, due calendar and the coordinator list. Monthly/weekly requirements still follow the schedule rules.

## Stage 27 – SMTP, email verification and email reminders
- Migration `2026_12_19_000001_add_email_preferences_to_users`: `users.email_reminders` (default on); existing accounts are marked email-verified so nobody is locked out. Run `php artisan migrate`.
- SMTP is configured in `.env` (`MAIL_*`, examples in `.env.example`). `php artisan ojt:mail-test you@example.com` checks it.
- Settings > Email: "Require email verification" (User implements MustVerifyEmail; signed link `verification.verify`; sign-in is blocked until verified, with a resend link on the login page; accounts created by an administrator count as verified) and "Send email reminders".
- Reminders: `php artisan ojt:send-reminders` (scheduled daily 07:30; `--dry` lists recipients, `--force` ignores the setting). One digest per person per day built by `App\Support\ReminderBuilder`: interns (requirements due/overdue within the reminder lead time, weekly tasks), company supervisors (items to verify/decide/review), coordinators (submissions and evaluations to review, pending faculty). People can opt out under Account > Email reminders. The server needs `php artisan schedule:run` every minute (cron / Task Scheduler).

## Stage 28 – UI text clean-up
- Removed the descriptive sub-line under every page title (46 pages) and a few helper notes. Kept the ones that carry real information (privacy header, DTR form number, student profile, CSV import and backup instructions).

## Stage 29 – Students list: filters, account status, bulk actions, export
- Filters: college, program, faculty supervisor (or none), company (or unplaced), account (has / no account yet), rows per page (10/25/50). Applied by `StudentController::filtered()`, shared by the page, the export and bulk actions.
- "No account yet" badge on each student and a tab with the count; "Copy sign-up link" button (student records have no email, so invitations cannot be emailed).
- Bulk actions for coordinators and administrators (tick rows): set or remove the faculty supervisor (skips students whose program the supervisor does not handle), move to another program (supervisors who do not handle it are released; required hours are not changed), delete. Routes `students.bulk`, `students.export`.
- Export CSV follows the current filters and includes college, program, company, supervisor, hours, risk and "Has account".

## Stage 30 – Mobile navigation
- Below the `lg` breakpoint the sidebar is now an off-canvas drawer: a menu button in the top bar opens it, the dimmed backdrop, Esc or choosing a link closes it. Page padding and the top bar spacing shrink on phones. Desktop layout is unchanged.

## Stage 31 – Reports: attendance, completion, search, filters, paging (FR-16)
- New reports: **Attendance** (days logged / verified / awaiting verification / flagged / late / absent, verified and awaiting hours, last log; optional From/To date range) and **Completion** (hours, requirements and evaluation clearance, status Completed / Ready / Not ready). At-risk students are the Risk filter of Student progress.
- The preview no longer stops at 50 rows: it pages 25 at a time. Every report has a search box (any column); reports with a natural status column (progress = risk, placements, evaluations, monitoring, completion) also get a filter. CSV, Excel and PDF exports follow the current search and filters.
- Faculty supervisors now only see their own students in every report (before, the preview listed all students).
- Tests: `tests/Feature/ReportsTest.php`. Not executed here (no PHP vendor). No migration.

## Stage 32 – Coordinator applications page (FR-04)
- New **Applications** page (`applications.index`) for coordinators, administrators and faculty supervisors: every application with student, company, submitted date, status, decision date, letter of intent / application letter links and the student's message. Search by student, student no. or company; status filter and counts; 20 per page.
- Review is read-only: the company supervisor still approves or declines (and the placement is created then). Coordinators are limited to their college's students; faculty supervisors to their own students. Sidebar link with a pending-count badge for coordinators.
- Tests: `tests/Feature/CoordinatorApplicationsTest.php`. Not executed (no PHP vendor). No migration.

## Stage 33 – Company contact and partnership details (FR-05)
- Migration `2026_12_20_000001_add_contact_and_partnership_to_companies`: contact_email, contact_phone, address, agreement_type (MOA / MOU / Letter of intent / Other), agreement_start, agreement_end, partnership_notes. **Run `php artisan migrate`.**
- Coordinators/admins edit all of it on the partner form (end date must not precede start). Company supervisors edit email, phone and street address on their profile; the agreement stays with the coordinator.
- Partner cards show email, phone, address and an agreement badge (active / ends within 60 days / expired / none); the partner search also matches email and address.
- Tests: `tests/Feature/CompanyDetailsTest.php`. Not executed (no PHP vendor).

## Stage 34 – Requirements per program (FR-03)
- Migration `2026_12_21_000001_create_program_requirement_table`. **Run `php artisan migrate`.** A requirement with no programs ticked applies to every program (existing data keeps working). Ticking programs limits it to them, with an optional own deadline per program (falls back to the requirement's / phase deadline).
- Coordinator requirement form: new "Applies to" box (program checkboxes, per-program date). The list shows a "BSIT, BSCS only" chip.
- Applied everywhere a student's requirements are counted: student requirements page (and upload is refused for other programs), clearance for completion, progress page, dashboard cards, reminders, due calendar, student profile checklist, risk forecast (pre-deployment gap), coordinator requirement counts/attention list, faculty overdue counts, reports and program compliance %.
- Not changed: the three phase deadlines stay global (a per-program date on a requirement overrides them). Office-staff calendar lists each requirement once, using the general deadline.
- Tests: `tests/Feature/ProgramRequirementsTest.php`. Not executed (no PHP vendor).

## Stage 35 – Configurable evaluation form (FR-11)
- Administration > **Evaluation form** (`admin.evaluation-form.*`): the administrator edits the sections (name, column heading, weight) and the rows to rate (add, rename, reorder, remove; up to 6 sections and 15 rows each). Weights must add up to 100%. "Reset to the ITIP-3 form" restores the standard layout. The form is stored in the `evaluation_form` setting; with nothing saved the ITIP-3 form is used, so no migration is needed.
- Period, outcome (Skilled/Passed/Not Suited/N/A), the suitability question and the hiring question stay fixed.
- Each evaluation keeps a copy of the form it was saved with (`evaluations.details.form`). Renaming a row keeps its key, so ratings stay attached. When the form is changed, evaluations that already have ratings but no copy (made before this stage) are given the old form first. The supervisor page, the student evaluations page, the student progress page, the PDF and the analytics criteria all read an evaluation against its own copy; drafts and new evaluations use the current form. Signed PDFs were never affected.
- `App\Support\EvaluationCriteria` now takes an optional form everywhere (`all`, `keys`, `sections`, `sectionAverage`, `score`) plus `form()`, `formFor($evaluation)`, `normalize()`.
- Tests: `tests/Feature/EvaluationFormTest.php`. Removed two stale tests in `SettingsAndBackupTest` that still called the old `EvaluationCriteria::parse` / `evaluation_criteria` setting. Not executed here (no PHP vendor).

## Stage 36 – Security hardening (NFR-03)
- **Headers** (`SecurityHeaders`, all web responses): nosniff, X-Frame-Options, referrer policy, permissions policy, a limited Content-Security-Policy (no framing, no base-tag or form hijacking; not a full script policy because pages use inline Alpine handlers), HSTS over HTTPS, and `no-store` on pages for signed-in people so "Back" after sign-out shows nothing private.
- **Sign-in lockout**: 5 wrong passwords for the same login from the same address lock it for 15 minutes (on top of the 6-per-minute route throttle); a successful sign-in clears the count; lockouts are written to the audit trail (`login.locked`).
- **Sessions**: changing a password (account page or reset link) signs out every other device (database session driver). Session cookie is HTTPS-only when `APP_URL` starts with `https://`, and session data is encrypted when `APP_ENV=production` (set `SESSION_SECURE_COOKIE` / `SESSION_ENCRYPT` to override). Lifetime stays 120 minutes.
- **Passwords**: one rule everywhere (8+ characters with letters and numbers) through `Password::defaults()`.
- **HTTPS**: links use https when `APP_URL` is https; `TRUSTED_PROXIES` (`*` or a list) makes HTTPS detection work behind a load balancer or reverse proxy.
- **Check**: `php artisan ojt:security-check` (also shows on Admin > Settings in production when something is unsafe): app key, environment, debug, HTTPS, cookie flags, session encryption and lifetime, bcrypt rounds, mail delivery, and example.com demo accounts that still use the password "password". Exit code 1 on a failure, so it can run in a deploy script.
- Not done (needs the network or a build step): Alpine is still loaded from the jsDelivr CDN without a subresource-integrity hash; serving it from `public/` would remove that dependency and allow a full script CSP.
- Tests: `tests/Feature/SecurityTest.php`. Not executed here (no PHP vendor). No migration.

## Stage 37 – Dashboards rebuilt for all five roles
One layout for every role: greeting, KPI row, "Needs your attention" beside one visual, then the role's overview. Every KPI and attention item opens the page behind it (filtered where a filter exists). Zero-count attention items stay hidden. The period selector and the weekly performance line chart are gone (nothing on them was a decision tool).
- `DashboardController` rewritten; `resources/views/dashboard.blade.php` plus the new partial `resources/views/dashboard/_block.blade.php` (block types: list, table, bars, ring, timeline).
- **Bug fixed**: `UserRole::Coordinator` was routed to the faculty method, so coordinators saw "their assigned students" (none) and the coordinator layout never ran. Coordinators now get their own.
- Administrator: KPIs pending approvals, active users (interns / staff), companies with open slots, interns without a company. Attention: approvals, deletions in the last 7 days, stale backup, coordinators without a college, colleges without a coordinator, programs without a faculty supervisor, failed sign-ins, stale forecast. Overview: one college table (interns, placed %, at risk, required hours).
- Coordinator: KPIs placed / total, documents to validate (oldest waiting), at risk (high shown separately), evaluations to review. Attention: review queue, evaluations, unplaced, action plans, interns with no attendance for 7 days, high risk, ready to complete. Visual: placement + requirements funnel per phase. Overview: who needs help first, upcoming schedule.
- Faculty: KPIs assigned, needs follow-up, average progress, no report in 14 days. Attention: high risk, open flags, reports due, evaluations to review, action plans, unplaced. Overview: intern table sorted by risk (hours %, last attendance, company, risk) and next scheduled visits.
- Company supervisor: KPIs present today, logs to verify, task proofs to review, pending applications. Attention: not clocked in, verify, corrections, due-date and rest-day requests, applications, evaluations. Overview: today's attendance board (in, out, hours), hours this week vs 40 h, interns not yet evaluated.
- Intern: big clock-in/out card (or today's status) beside the company and supervisor card. KPIs hours, projected completion (from `ProgressForecast`), requirements, 30-day attendance. Attention includes the supervisor's answers to corrections / rest-day / due-date requests from the last 7 days. Overview: progress ring, coming up, milestone timeline.
- New list filters the dashboard links to: `students.index?inactive=1` (placed, no attendance log for 7 days) and `faculty.students.index?risk=high|medium|on_track|follow`, `?flagged=1`, `?unplaced=1` (with a "Showing x of y" banner).
- Not done: the notification bell still has its own builders (InboxController, Coordinator and Student NotificationController), so it does not yet share a source with the attention list. The coordinator dashboard has no "due-date / correction requests" item because only company supervisors have a page to act on them.
- Tests: `tests/Feature/DashboardTest.php` rewritten. Not executed here (no PHP). No migration. Run `npm run build` (new Tailwind classes such as `h-1.5` / `h-2` in the bars) and `php artisan test`.

## Stage 39 – Dashboard "count(): Argument #1 must be of type Countable|array, null given"
- Cause: the stage 38 dashboard source has no `count()` that can receive null on line 40 (the line in the error). Laravel was running an **older compiled copy** of `dashboard.blade.php` from `storage/framework/views`: files extracted from a zip keep their old modification time, and Laravel only recompiles a view when its source is newer than the compiled file. After unzipping a new stage over a running copy, run `php artisan view:clear` (or `php artisan optimize:clear`).
- Everything in `resources/views` was re-saved in this zip so every view recompiles on the next request even without clearing.
- Hardening so a missing list can never break the page: `DashboardController::shape()` gives every role the same shape (stats, attention, side and blocks are arrays; block rows, columns and items are arrays, never null); the view uses `! empty()` / `?? []` instead of `count()`; `hub-tabs` guards its items. New test in `DashboardTest` renders the dashboard with no lists and with null table rows. Not executed here (no PHP).

## Stage 40 – Philippine partner companies per college, faculty supervisors for every college, seed fixes
- **Companies** (`CompanySeeder`): the six invented companies and 26 Faker companies are replaced by 59 real organisations that operate in the Philippines, grouped by the colleges whose students they could host (CICT 11, CTE 9, CAES 7, CET 13, CBAM 13, CMNS 11, CAHSS 10; some serve several colleges, e.g. Central Mindanao University or the Land Bank). Each has industry, city, work mode, a one-line description and focus areas. **Demo data:** the intern slots, the college partner links and the supervisor names (invented people, one demo login each) are made up. No contact details, agreements or ratings are seeded for real organisations; enter those under Companies.
- **Partner links were never seeded.** The `college_company` migration only backfills from existing placements, which does nothing on `migrate:fresh --seed`, so no college had any partner company even though placements and student applications are limited to partners. `CompanySeeder` now attaches every company to its colleges.
- **Students** (`StudentSeeder`): placed only at CICT's partner companies and never above a company's slots (140 slots for 123 students). The three students from the design sit at Globe, PLDT and Smart.
- **Faculty supervisors** (`FacultySeeder`): 15 accounts, 3 for CICT (the existing `maria.reyes`, `daniel.cruz`, `liza.bautista` @faculty.test) and 2 for each other college, each with `college_id`, `department` = the college name and the programs of their own college. Before, three accounts had no college and `DatabaseSeeder` gave every faculty member the CICT programs. Students are shared among the faculty of their own college. Password for all: `password`.
- **Logins are listed** after seeding: the table now includes the administrator (`password123`) and the faculty, and shows the first three of the company supervisors (the rest are `supervisor4@company.test` ... in the same pattern; the table used to omit faculty and the admin).
- `ModuleDemoSeeder` no longer overwrites the company details with its generic cycle (it only fills a company that has none). Supervisor logins follow company order: `supervisor1@company.test` is Globe Telecom's.
- Fixes found on the way: **My progress** showed "TechCore Solutions / Supervisor: Ramon Diaz" to every student (hard-coded); it now shows the student's own company and supervisor. The supervisor Attendance page showed "4 assigned interns / TechCore Solutions"; it now shows the real count and company. The Companies page showed "0.0 / Needs attention" when no company has a rating; it now shows a dash and "No ratings entered yet".
- Tests: `tests/Feature/DemoSeedTest.php` (every college has partners and faculty, no contact/rating invented, seeding twice is safe, students sit at partner companies within capacity, faculty handle only their own college's programs, the CICT coordinator sees CICT faculty and partners, no placeholder company text, a full `db:seed` smoke test that also checks the listed logins). Never executed here (no PHP).
- To see it: `php artisan migrate:fresh --seed`, then `php artisan test`.
- Not done: coordinator accounts for the other six colleges (only the CICT coordinator is seeded, and `DatabaseSeeder` assigns every coordinator to CICT), and students for other colleges, so only CICT has interns.

## Stage 48 – Faculty per company, company details page, Excel import template
- **Faculty supervisors are assigned per partner company, not per program.** New pivot `company_user` (migration `2026_12_28_000001_create_company_user_table`; it also turns each existing assignment into the companies where that supervisor's interns are placed, so nothing is lost). On College > Faculty supervisors the "Programs handled" box is now "Companies followed": ticking a company gives that supervisor every intern placed there, and a company has one supervisor per college (ticking it takes it from a colleague, unticking releases the interns). New placements (coordinator placement, or a company approving an application) pick up the company's supervisor automatically through `App\Support\FacultyAssignment`. The student form no longer has a supervisor field (it shows the supervisor read-only); bulk "assign supervisor" only works for interns placed at that supervisor's companies. The admin dashboard item is now "Companies without a faculty supervisor". `FacultySeeder` shares each college's partner companies among its supervisors in turn. The `program_user` table stays (shared calendar events still use it as a fallback).
- **Company details could not be opened**: the "View details" link pointed at a `companies.show` route that did not exist. New page `companies/{company}` for administrators, coordinators and faculty: contact, agreement, about, partner colleges, company and faculty supervisors, and the interns placed there (a faculty supervisor sees only the interns they follow). Administrators also get an Edit button.
- **Import students**: the template is now an Excel workbook (`eligible-students-template.xlsx`) with a Students sheet (header + 10 sample students, programs taken from your own program list) and a Programs sheet listing valid codes and notes. The importer reads .xlsx as well as .csv. Excel is written and read by `App\Support\SimpleXlsx`, which needs only PHP's `zip` extension (no composer package). Without the zip extension the template falls back to CSV.
- Tests: `FacultyCompaniesTest`, extra cases in `StudentImportTest`; `DemoSeedTest`, `CollegeScopingTest` and `DashboardTest` updated for company-based assignment. Not executed (no PHP vendor). Run `php artisan migrate`, then `php artisan test`.

## Stage 49 – Open slots: seeded and set by the company supervisor
- `FreshStartSeeder` no longer sets every company to 0 slots: each keeps a starting 5 (`FreshStartSeeder::STARTING_SLOTS`), so applications and placements can be tested straight after a fresh start. `CompanySeeder` (the demo) adds 2 extra slots per company (`OPEN_HEADROOM`), so some places stay open after the demo interns are placed. Re-run the seeder (`migrate:fresh --seed`, or the fresh-start seeder) to get them.
- Company profile (company supervisor): new required field **Open slots for interns**. The supervisor types how many places are still open; capacity is stored as interns already placed plus that number. The field starts at the current open count.
- Student Companies page: Apply button on every card, "No open slots" / "Applied" states.
- Tests: new case in `CompanyDetailsTest`. Not executed (no PHP vendor).

## Stage 50 – Notifications for every role
- **What was wrong** (found by reading the notification chain, not by running it): the daily email reminders did nothing for faculty supervisors and administrators (`ReminderBuilder` only handled students, company supervisors and coordinators); they were off by default, mail defaults to `MAIL_MAILER=log` (emails are only written to `storage/logs/laravel.log`) and the daily run depends on `schedule:work` / cron, which nothing starts on a typical local or small server; nothing told the administrator any of this. The "Delivery" card on the intern and staff notification page had three toggles that saved nothing. Interns were never told about a placement, an accepted/declined application, a new weekly task or a submitted evaluation, and a company supervisor was not told about a new intern.
- **Fixes**: reminders for faculty (high-risk interns, interns with no monitoring report in 14 days, submitted evaluations) and administrators (accounts awaiting approval, unplaced students, evaluations awaiting review). `RunDueReminders` middleware: when no scheduler has sent today's reminders, the first visit after 7:35 AM sends them after the response. Admin > Settings now has a **Notification emails** panel (switch on? mail server? last run? how many opted in?) with **Send me a test email** and **Send reminders now**. The fake Delivery card is replaced by a real per-person **Email reminders** switch (`<x-email-reminder-switch>`, saves to `users.email_reminders`) on the student/staff page and the coordinator page. New in-app items for interns (placement, application answer, new task, evaluation, completion) and company supervisors (new intern), each with a link; the bell now links students to the right page.
- To actually receive emails: set a real `MAIL_*` server in `.env`, turn on "Send email reminders" in Settings, and run `php artisan schedule:work` (or let the first-visit fallback do it). Use the test button to confirm.
- Tests: `tests/Feature/NotificationDeliveryTest.php`. Not executed (no PHP vendor). No migration.

## Stage 51
- `HistoricalRatingSeeder`: 4 to 8 ratings per company from the previous two school years (`company_ratings.student_id` is now nullable, new `batch` column). `FreshStartSeeder` and `DatabaseSeeder` both call it. Re-running replaces only the historical ones.
- Students see the rating count and a "What previous interns said" list (anonymous, newest first, max 5) in the company panel; staff see the batch on the ratings page.
- Needs `php artisan migrate`.

## Stage 52
- Company supervisors set each intern's start date (new page Start dates, `supervisor.starts.*`). New placements (approved application, coordinator placement) have `awaiting_start = true`, and the intern cannot clock in (`Placement::startBlock`) until the date is set and reached. Placements made before this stay open. Once an intern has logs the date is fixed.
- Needs `php artisan migrate` (placements: awaiting_start, logs_activated_at, activated_by).

## Stage 54
- Evaluations open only when the intern has completed the required hours (`Student::hasCompletedHours()`): `Supervisor\EvaluationController` refuses save and sign with a message, and the page shows a locked panel with the hours left. A submitted evaluation stays readable. Evaluation tests now use students at their full hours.
- Company supervisors get an intern profile (`supervisor.interns.show`, `Supervisor\InternController`): details, hours, attendance, tasks, evaluation status. No risk level, documents or coordinator notes. Linked from Start dates and the evaluation form. Admin, coordinator, faculty and department head keep `students.show`.
- Also restores `CompanyController::ratings()` (stage 53).

## Stage 55 — assign to many interns, at-risk demo pair, supervisor-approved catch-up
- Assign Tasks: "Assign to" list with Select all; one request creates the task for every ticked intern (`also` ids). Interns of other companies are ignored; an intern who would go over the required hours is skipped and named.
- `CatchupRearranger` turns the plan an at-risk intern chose into new dates (revisions, then overdue, in progress, upcoming; paced by the plan's weekly hours). Stored on `catchup_plans.proposal`; nothing changes until the company supervisor agrees (Due date requests page, "Agree and rearrange"). Declined plans change nothing. The intern sees the answer on My progress.
- Migration `2026_12_31_000001_add_approval_to_catchup_plans`.
- `RiskDemoSeeder`: Olivia Ontrack (ontrack@student.test) and Andrei Atrisk (atrisk@student.test), both BSIT, same company, tasks for all 13 weeks. Password "password". Company supervisor riskdemo.supervisor@company.test. Safe to run again.
- Tests: `tests/Feature/CatchupApprovalTest.php`.

## Stage 59 — predictive analysis improvements (from the FR/NFR review)
- Settings > Risk indicator weights: every indicator can be switched off or weighted (`RiskIndicators`), plus the two escalation scores.
- New inputs (FR-12): latest faculty visit standing, evaluation score drop, late streak (early sign).
- Level can now be raised one step by the concern score (hours alone no longer decide it). `forStudent` returns `base_level` and `escalated`.
- Confidence (low/medium/high from logged days), best and worst finish dates, "early estimate" label.
- A level set by hand holds for 7 days (`students.risk_override_*`), then the nightly forecast takes over.
- `risk_snapshots.worsened/previous_level/confidence`: the coordinator gets one "got worse" notification on the day, not a repeat daily.
- Analytics > "How accurate were we?" (`PredictionAccuracy`): flagged-ahead hit rate, flagged-then-recovered, plan outcomes.
- Migration `2027_01_02_000001_add_prediction_improvements`. Tests: `PredictionImprovementsTest`.

## Stage 60 — fixes
- Analytics 500 (`Illegal offset type` in PredictionAccuracy): risk_level comes back as an enum; now read as its value.
- Dropdown "No supervisor (remove)" is now "No supervisor"; "(10 sample students)" removed beside the template link.
- Administrators no longer see the Insights group (Monitoring, Reports, Analytics) in the menu.

## Stage 61
- Action plans nav icon is now a flag (it matched Insights).
- Evaluations removed from the administrator menu.
- The evaluation form editor moved from the administrator to coordinators (routes `evaluation-form.*`; one form shared by all colleges). Administrators can no longer open it.
- Edit college dialog: helper text trimmed.

## Stage 67
Student Companies page: Apply buttons hidden once assigned to a company (list + modal); apply() returns 422 if already assigned. Test: tests/Feature/AppliedPlacementTest.php. No migration. Only php -l run.
