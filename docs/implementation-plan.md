# ICT Hardware Inventory System development roadmap

Status: Proposed for developer approval  
Date: 2026-12-11 (Asia/Singapore)

The recommended sequence establishes the smallest shared foundation, then delivers one application page per approval cycle. Reuse the starter sign-in where approved, build contractor and user management before project access assignment, and implement the dashboard after its real data sources exist. [Page tracker](page-tracker.md)

## Starting point and decisions

The workspace contains a Laravel starter with Livewire, Fortify and Flux. It includes a starter dashboard, settings and authentication screens, and account-related migrations. The project instructions still require explicit stack approval. No separate approved requirements document, inventory schema or implementation plan was located in the workspace.

- Confirm retention of the installed stack, the relational database engine, and the UI toolkit. Approve the design system and permanent palette before adopting them.
- Review currently enabled registration, recovery, verification, two-factor authentication, passkeys and settings. Decide the sign-in landing destination and initial Super Admin provisioning. Public self-registration requires explicit approval.
- Confirm the uniqueness scopes for contract, serial and running numbers. The inventory skill recommends contract numbers unique within a contractor and running numbers unique within a project. Confirm deletion/deactivation behavior and the 403/404 policy before affected work.
- Confirm which recipient fields each authorized role may see and whether audit history needs a standalone page.

## Proposed approval workflow

1. **Select and propose one page.** Review the tracker, sources and prior approvals. Record and present the page ID, objective, URL and supporting action routes with methods, roles and record scopes, layout sketch, components and states, available actions, backend behavior and validation, database changes, authorization, files to create or modify, and measurable acceptance criteria. List any changes to shared components or existing pages.
2. **Wait for explicit implementation approval.** Update the tracker with the decision and approved scope. Roadmap approval confirms the workflow and sequence. Each foundation task and each page still requires its own explicit implementation approval.
3. **Implement the approved scope.** Set the page to In Progress. Add only the approved page and the backend, database operations, and navigation it needs. Navigation targets must already exist and be permitted for the viewer. If work depends on a future page, document it and propose just the minimum shared capability. Get approval before expanding scope or changing a previously approved page.
4. **Verify the current page.** Test rendering and all approved actions, allowed and denied roles, contractor and project scope, direct URLs and applicable action endpoints, validation, empty and error states, and desktop, tablet and mobile behavior. Run relevant regression checks for approved pages affected by shared changes. Record actual commands, outcomes and skipped checks.
5. **Submit for review and stop.** Set Pending Review and report the page name, URL, roles, functionality, skills, created/modified/deleted files, database changes, security verification, results, screenshots when available, and known limitations. Apply requested changes to the current page and repeat verification.
6. **Record final approval and stop again.** Record the developer’s explicit acceptance and mark Approved. The developer selects the next page.

## Shared foundation proposals

Each task has a bounded scope and requires its own approval. Record any touched starter routes and scope decisions in the proposal.

| ID | Task | Deliverable and verification |
| --- | --- | --- |
| F01 | Stack and baseline | Document the approved stack and baseline dependency, route and migration inventory. Confirm the test environment and which starter features need a disposition decision. |
| F02 | Authentication and account provisioning | Agree on enabled authentication flows and starter routes, then approve the minimal session, login/logout, disabled-account and first-admin setup. Verify rejected sign-in, throttling, session handling and access by guests. P01 owns screen work. |
| F03 | Authorization and data infrastructure | Define exactly three roles, account and project relationships, and deny-by-default authorization. Approve migration strategy and the permission matrix. Add only constraints, tables and query scopes required by the approved task or page. Test unrecognized roles, tenant boundaries, assignment boundaries and relational integrity. |
| F04 | Design system and shared layout | Agree on responsive shell, approved navigation, accessible controls and form/table states. Verify keyboard navigation and responsive behavior using the current approved screen. |
| F05 | Audit capture | Approve a minimal audit schema and event rules. Integrate capture with each approved mutation as it is delivered. Verify actor and target, success and failure behavior, and exclusion of credentials and unnecessary contact details. P10 is the separate viewer proposal. |

## Recommended page order

| Order | Page | Review checkpoint |
| --- | --- | --- |
| P01 | Sign in | Valid and invalid credentials, throttling, protected-route redirects and documented treatment of starter flows. |
| P02 | Contractor management | Super Admin-only actions, dynamic contractor records, duplicate handling and related-record deletion checks. |
| P03 | User management | Super Admin-only account changes, valid contractor membership, disabled accounts and last-active-admin protection. |
| P04 | Projects | Contractor ownership on create, assigned-only records for regular users, and scoped counts, search and pagination. |
| P05 | Project details | Scoped direct URLs, prohibited contractor edits, and dependency-aware deletion. |
| P008 | Project access | Regular-user-only grants. Each effective grant allows project/device viewing and asset registration while preserving no project mutation and no asset update/delete/transfer; revocation blocks both reads and new registration on subsequent requests. |
| P007 | Hardware inventory | Authorized project on registration, required fields, the seven database-driven device classifications and conditional computer specifications, preservation of leading zeros, and scoped filters and pagination. Include contractor filters only for Super Admin. |
| P08 | Device details | Scoped record lookup and allowed mutations. Verify a device inherits contractor ownership from its project. |
| P009 | Contractor Admin Dashboard | Read-only contractor workspace for project counts, device counts by hardware group, and recent projects and devices. The authenticated account supplies the contractor scope. |
| P009.1 | Contractor Admin My Projects | One company-scoped directory at `/contractor/projects` with add, view and guarded soft-delete dialogs. Existing backend routes enforce view, create and delete permissions. Project updates remain Super Admin-only. |
| P010.2 | Regular User ICT Hardware Inventory | Existing `/user/inventory` directory with view and register actions under effective project assignments. Project records and existing assets remain immutable to regular users; no transfer or delete permission. |
| P10 | Audit history | Super Admin-only access and approved change summaries, if a dedicated page is approved. |

Projects and inventory use in-page forms in this proposal. Each future decision to introduce a separate form page requires its own tracker entry and proposal. Search and filtering belong to the relevant approved list. Agree on the fields and filter behavior in that page’s proposal.

## Component reuse and authorization

| Reusable UI | Server-side boundary |
| --- | --- |
| Shell and navigation | Supply navigation from implemented routes and server-derived permissions. Authorize direct route and action requests independently. |
| Project and inventory tables, details and filter controls | Scope base queries by role, contractor ownership or project assignment before lookup, search, pagination and counts. Scope options and suggestions too. Serialize only permitted fields. |
| Forms, validation feedback and deletion dialogs | Reuse field widgets across creation/edit flows. Authorize every submitted action and record. Derive contractor ownership from the signed-in Contractor Admin and validate any target project or user ID. Keep project/device update actions Super Admin-only. |
| Dashboard cards and empty states | Reuse visual components with scoped aggregates calculated on the server. Check assignment revocation on subsequent requests. |

## Approval requested

Approve or revise this workflow and candidate sequence. The recommended first decision is the F01 stack and baseline scope, including how to handle the existing Laravel starter. A page selected for work receives its own layout and implementation proposal before coding.
