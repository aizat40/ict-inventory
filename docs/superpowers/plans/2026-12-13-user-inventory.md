# P010.2 Regular User Inventory Revision Plan

> Approved scope: regular users may register assets under currently assigned eligible projects, while remaining unable to create or modify projects or update/delete/transfer assets. Do not proceed to P011.

**Goal** Extend the existing `/user/inventory` page with safe asset registration using current project grants and the shared device catalog.

**Design direction** Keep the existing inventory directory, table, filters, summaries, workspace and modal styles. Add one focused registration dialog with five labeled groups and dependent project/model/specification controls. Retain visible focus, inline server errors, old values, submit feedback and reduced-motion behavior. Do not redesign the page.

**Current-page tokens (preserved)** Ink `#0f172a`, muted text `#54657a`, divider `#dae3ee`, action blue `#2563eb`, canvas `#f6f8fc`, white surfaces; Plus Jakarta Sans for workspace UI. Keep body copy left aligned and controls in the existing two-column desktop grid, collapsing to one column at the existing mobile breakpoint.

**Layout sketch** The inventory directory remains the first page layer; the focused dialog is only entered by the explicit registration action.

```text
Desktop (existing canvas)                  Mobile
┌──────────┬─────────────────────────┐     ┌───────────────────┐
│ sidebar  │ title · permission      │     │ title             │
│          │ summary · Register Asset│     │ Register Asset    │
│          │ metrics                 │     │ summary cards     │
│          │ filters / device table  │     │ filters / table   │
└──────────┴─────────────────────────┘     └───────────────────┘

Registration dialog (one page, no route change)
┌ Project Information ───────────────────────┐
│ Contractor Company       Assigned Project  │
├ Hardware Classification ───────────────────┤
│ Device Type               Model · Brand    │
├ Technical Specifications (PC/Laptop only) ──┤
├ Asset Identification ──────────────────────┤
├ Recipient Information ─────────────────────┤
│ Cancel                           Register   │
└────────────────────────────────────────────┘
```

**Distinctive choice and critique** The memorable element is the direct, assignment-scoped registration flow inside the existing inventory context. The rest stays quiet and familiar to reduce training: no new dashboard cards, no promotional decoration, no palette or typography change. Existing rounded directory surfaces and their modal are the project-specific vocabulary, so this revision does not introduce a second visual system.

**Data and security** Use existing tables only. Recheck the current user, role, enabled status, assignment, project and active contractor in one transaction at persistence time. Derive `created_by`, `project_id` and model classification from server records. Treat the contractor selector only as a consistency check. Do not expose global serial match details or give regular users duplicate confirmation. Keep update/delete routes absent.

## Tasks

- [x] Inspect existing P010.2 plan, access scopes, device registration validation, database constraints and regression tests.
- [x] Record revision and mark P010.2 as Changes Requested.
- [x] Add failing tests for assigned creation, forged/unassigned scopes, seven device types and conditional specifications.
- [x] Add a user-specific Form Request and transaction-safe registration path.
- [x] Add only `POST /user/inventory`; keep project and device mutation methods absent.
- [x] Add the registration dialog to the existing inventory page, with assigned-project and approved catalog options only.
- [x] Integrate authorized preselected project link from P010.1 and updated permission descriptions on P008/P010.
- [x] Update permission requirements, skills and page tracker consistently; no schema or migration changes.
- [x] Run focused tests RED→GREEN, full suite, route inspection, production build, security cases, and six responsive browser widths.
- [x] Record actual evidence and set P010.2 Pending Review; stop before P011.

## Acceptance criteria

- Only active users with role `user` and an effective grant can register under that assigned project.
- Concurrent revocation and registration serialize on the same user/project records; a stale form cannot bypass a revoked grant.
- The submitted contractor must match the assigned project's real contractor; ownership comes from project/model relationships.
- All seven existing types are supported; laptop/PC require processor, RAM and storage, while printer/projector values are stored NULL.
- Existing project-scoped running-number uniqueness, serial conflict privacy and string preservation remain enforced.
- Recipients are not converted to accounts. Successful creation attributes the authenticated regular user.
- Existing dashboards, project counts and role-scoped inventory read the same centralized device row.
- No regular-user edit, delete, project mutation, transfer, model-management or access-management capability is added.
- No new route, table, migration, role, category or page is introduced beyond the single approved POST action.

## Verification ledger

| Stage | Evidence |
| --- | --- |
| RED | Focused `UserInventoryTest` confirmed current POST is HTTP 405 and no authorization errors are yet rendered. |
| GREEN | `UserInventoryTest` and `AssignedProjectsTest`: 8/8 passed, 177 assertions, after final view/CSS changes. Covers registration authorization, assignment/ownership scope, allowed hardware types/specifications, validation and P010.1 link behavior. |
| Full suite | `php artisan test` using isolated in-memory SQLite: 112/112 passed, 1,065 assertions. |
| Browser and build | Browser confirmed registration success, dialog layouts at 390px and 1440px, and inventory page at 375/390/768/1024/1440/1920px without horizontal overflow. Route inspection showed only the existing GET index/show and the approved POST store. `npm run build` passed; Vite reported only the optional `fontaine` optimization warning. The isolated Windows browser harness logged HTTP 500 for framework-served Livewire JavaScript because PHP reported its vendored JS file unreadable. |

## Implementation notes

- Existing shared form-field widget: `resources/views/super-admin/device-field.blade.php`.
- Existing dependent dropdown, dialog feedback and submit handling: `public/dashboard/inventory.js` and `public/dashboard/contractors.js`.
- Existing authorization scopes: `Project::assignedToRegularUser()` and `Project::eligibleForAssignment()`.
- Existing `devices` table already contains all required fields and constraints; no schema change is planned.
- Existing project-access mutation locks the target user before modifying grants; registration must lock the same user first.
