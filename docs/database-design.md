# ICT inventory data design

P013.1 adds one immutable asset identifier to `devices`. See the [QR architecture](architecture/qr-asset-tracking.md) for schema, backfill, rollback, and access rules.

## P007 catalog and devices

- `device_types` contains the seven approved classifications. A stable catalog key groups them into Laptops, PCs, Printers, and Projectors and lets the seeder find a renamed record.
- `device_models` belongs to a device type. A composite unique index enforces one normalized brand and model-name pair per type. A nullable seed key identifies the original Dell models after manual edits.
- `devices` belongs to a model, project and registering user. The project supplies contractor ownership. The model supplies brand and type. Device records store identifiers, recipient information, timestamps, and a nullable archive timestamp.
- Foreign keys restrict deletion of referenced parents. Project changes check archived device dependencies, while project and dashboard counts exclude archived devices.
- Running numbers stay reserved per project. Serial matches use trimmed, case-insensitive comparison across active and archived inventory and require confirmation on registration or changes. Stored identifiers retain leading zeros and punctuation.

## Initial catalog

| Type | Computer specifications | Initial model |
| --- | --- | --- |
| Laptop Low End | Required | Dell Latitude 5430 |
| PC Low End | Required | Dell OptiPlex 3000 |
| Laptop High End | Required | Dell Precision 3470 |
| PC High End | Required | Dell OptiPlex 5000 |
| Printer Mono | Null | Pending model registration |
| Printer Colour | Null | Pending model registration |
| Projector | Null | Pending model registration |

Processor, RAM and storage are recorded per physical device. No technical specifications are assumed for the seeded models.


## P008 project assignments

The user_project_access table links a regular user to a project and records the assigning Super Admin and timestamps. A unique user/project pair prevents duplicates. Foreign keys restrict deletion of referenced users, projects and assigning accounts. New grants require an enabled regular user and a non-archived project under an active, non-archived contractor.

Use Project::visibleTo($user) and Device::visibleTo($user) as the base queries for details, lists, counts, searches and options. These scopes evaluate current account and assignment state. Regular users see only assigned, eligible projects. Contractor Admins see projects for their active contractor. Super Admins can query across contractors.

Disabled accounts and inactive contractors suppress effective access while preserving stored grants. Reactivation can make retained grants effective again. Revocation deletes only the pivot row. Changing a regular user to an administrative role removes that user's regular-user assignments inside the role change transaction. Project deletion and ownership transfer are blocked while assignments exist.

The editor submits explicit grant and revoke deltas. A revision derived from the full saved assignment set rejects stale writes. Unchanged rows keep their original assigning account and timestamps. The directory reports effective access separately from stored assignments. P008 manages grants only; the regular-user project and inventory pages apply the grant scope. Effective grants permit project/device viewing and asset registration without project mutation or asset update/delete.

## P009 Contractor Admin dashboard

The contractor dashboard uses the existing schema. The dashboard gate requires an enabled contractor_admin assigned to an active, non-archived contractor. The controller derives the company from the authenticated account and uses Project::visibleTo with an explicit contractor match. Devices are selected only through those project IDs. Aggregates and recent records exclude archived projects and devices.

Computer and printer subtypes use the P007 catalog mapping. Laptops combine the two laptop types, PCs combine the two PC types, printers combine the two printer types, and projectors use the projector type. Project chart rows and the recent-project device counts use the same eligible projects. The recent-device table omits recipient names and phone numbers.

Successful Contractor Admin sign-ins, eligible return visits to Login, and eligible visits to the generic dashboard converge on /contractor/dashboard. The dashboard is read-only.

## P009.1 Contractor Admin My Projects

The same contractor eligibility gate protects `/contractor/projects` and its dialog and mutation endpoints. Directory rows, search, filters, pagination, project details and project/device totals use the authenticated company's scope. The creator's display name is the only creator account field shown in project details.

Contractor Admins may view, create and soft-delete their own projects. Ownership and creator are derived from the current authenticated account. Creation reuses the existing title, agency and contract number validation. Contract numbers are reserved within the same contractor after soft deletion. Deletion checks active and archived devices and all existing project access assignments under a project lock. Project editing and ownership transfer remain Super Admin operations.

Both workspaces read the existing projects and devices tables. The Super Admin directory and totals and the Contractor Admin dashboard therefore reflect project changes without copying records or requiring a migration.


## P009.2 Contractor Admin hardware inventory

The company-scoped directory at /contractor/inventory uses the existing account eligibility gate and project ownership rules. Contractor Admins can view, register and soft-delete devices on eligible company projects. The server reads the current account and project under locks on writes. The shared device catalog is read-only in this workspace, and all device updates remain Super Admin operations.

The existing type flag requires processor, RAM and storage for computers and clears these fields for printers and projectors. Running numbers remain reserved within the project after soft deletion. A matching serial in the same company can be explicitly confirmed. Any cross-company match requires Super Admin review and returns a generic validation message without record details.

Contractor Dashboard, My Projects and Super Admin inventory read the same device records. Soft deletion updates active counts without removing device history or project assignments.

## P010 User Dashboard

The read-only dashboard at /user/dashboard requires an active account with the user role. Existing sign-in routes direct each role to its own dashboard. The legacy dashboard route redirects authenticated regular users to P010.

Each request applies current project assignments and the P008 eligibility rules before querying projects or devices. The assigned project count uses effective grants. Device counts and the project chart include active devices in those projects. The distribution uses the existing four hardware groups derived from the seven catalog types. Recent records are limited to five per table and exclude recipient names and contact numbers. Grants can span contractors. Revocation takes effect on the next protected request. Users without effective grants see zeros and guidance to contact an administrator.

The dashboard reuses the responsive workspace and has a single read route. The existing logout flow remains available. P010.1 and P010.2 are tracked as separate user pages. P010.2 includes the approved asset-registration action described below.

## P010.1 Assigned Projects

The regular-user directory at /user/projects and its project detail route use P008 effective assignments on every request. Searches, filter choices, pagination and totals apply the same scope. The access date comes from the current user's assignment. Device totals exclude archived devices, and the detail panel shows the seven catalog classifications and four hardware groups without listing individual devices or recipients.

The User Dashboard and sidebar link to Assigned Projects. The directory and detail route are read-only for project records. Effective assignments allow viewing and registering assets; they do not allow project changes or asset edits/deletions. Revocation removes the affected project and asset scope from subsequent requests.

## P010.2 Regular User ICT Hardware Inventory

Regular users access /user/inventory through the same effective assignments as the User Dashboard and Assigned Projects. The directory filters, search, counts and details all scope devices before retrieval. Direct links to unassigned or revoked projects and devices return 404. The page exposes GET routes and one POST registration action only. Registration rechecks the active account, effective project assignment and contractor status inside the write transaction. The selected contractor must match the assigned project; creator and project ownership are derived server-side. No user update, delete, project mutation, device transfer or catalog-management routes exist.

Recipients are visible only within authorized records. Phone numbers are absent from the directory and search and masked in the detail dialog. The detail shows at most the last four digits, fully masks numbers of four digits or fewer, and omits account attribution. No new schema is needed. Registration uses the existing `devices` table and creator relationship. Running numbers remain unique within a project. Regular-user serial conflicts return a generic message and direct the user to Super Admin; global match details and duplicate confirmation are not exposed.
