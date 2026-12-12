# P006 — Project Management implementation plan

Status: implemented, Pending Review (2026-12-12, Asia/Singapore)
Approval: developer-authorized single page plus approved projects migration and limited P003/P004 integration.

## Scope

- Route `/super-admin/projects` (`super-admin.projects.*`), active Super Admin only.
- One page: directory, summary cards, search, contractor/agency filters, sorting, pagination, and Add/View/Edit/Delete dialogs.
- Approved `projects` table only. No devices, user_project_access or audit_logs tables.

## Database

`2026_12_12_000003_create_projects_table.php`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| contractor_id | FK contractors.id | RESTRICT on delete, indexed |
| project_title | text | max 5000 in validation |
| contract_number | string(150) | indexed; unique per contractor with contractor_id |
| agency | string(255) | indexed |
| created_by | FK users.id, nullable | RESTRICT, derived server-side |
| timestamps, deleted_at | | soft deletion |

- Composite unique `(contractor_id, contract_number)`; soft-deleted rows keep their reservation.
- Application comparison is case-insensitive (`LOWER(contract_number)`), matching SQLite and MySQL regardless of index collation; stored values keep punctuation and leading zeros.
- `down()` drops the table only.

## Behaviour

- `Project` uses `SoftDeletes`; `contractor_id`, `project_title`, `contract_number`, `agency` are fillable, system fields are force-filled server-side.
- Create validates an active, non-deleted contractor; updates may keep an inactive contractor but reassignment requires an active target, an explicit confirmation and zero dependent device/access records.
- Deletion is soft, blocked while dependent device or access records exist. Dependent counts use `Schema::hasTable`, so missing future tables never raise query errors and the UI shows an honest unavailable state.
- P004 contractor directory shows real project counts and blocks deletion of contractors that still own project records (including soft-deleted projects).
- P003 dashboard shows the live project total and up to five recent projects.
- Sidebar gains the Projects item with an active state.

## Verification

- `php artisan test`: 75/75 passing, 453 assertions (11 project feature tests, 130 assertions).
- `php artisan migrate`: batch 5, projects table created on the development SQLite database.
- `npm run build`: passed.
- Browser (Chrome via Herd, `https://ict-inventory.test`): create, view, edit, validation and delete flows exercised; six widths show no horizontal overflow; no console errors. Temporary demo record soft-deleted afterwards; no seed data added.
