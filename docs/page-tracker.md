# Page tracker

Updated 2026-12-11 (Asia/Singapore). Proposal for developer review.

SA = `super_admin`, CA = `contractor_admin`, U = `user`. Guest is an authentication state.

## Proposed pages

Routes and page boundaries are recommendations. A **Planned** entry records a roadmap candidate. Move it to **Awaiting Approval** when its individual proposal is ready. F-prefixed dependencies refer to the shared foundation in [the roadmap](implementation-plan.md).

| ID | Page | Proposed route | Authorized roles | Status | Required functionality | Dependencies | Implementation notes and open decisions | Testing results | Known issues | Developer approval | Last updated |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| P01 | Sign in | `/login` | Guest | Planned | Email and password sign-in for all three account roles. Review session, logout, and redirect behavior. | F01, F02, F03, F04 | Existing Fortify view. Confirm which starter authentication flows to retain and where successful sign-in leads while Dashboard is pending. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P02 | Contractor management | `/admin/contractors` | SA | Planned | List, create, edit and delete contractors subject to dependency checks. Use the four specified companies as initial database records. | P01, F03, F04, F05 | Propose forms and confirmation on this page. Confirm duplicate and deletion rules. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P03 | User management | `/admin/users` | SA | Planned | List, create, edit, disable and delete accounts. Validate roles and contractor membership, and protect the last active Super Admin. | P01, P02, F03, F04, F05 | Confirm initial Super Admin provisioning and credential delivery. Test disabled sessions where supported. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P04 | Projects | `/projects` | SA, CA, U | Planned | List and search authorized projects. SA creates under a valid contractor. CA creates under their own contractor. U has read-only access. | P01, P02, F03, F04, F05 | Use an in-page create form. Establish assignment-aware reads here using the minimum approved schema needed for U. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P05 | Project details | `/projects/{project}` | SA, CA, U | Planned | Show authorized project details. SA may update and delete. CA may delete own records and view their own contractor identity. U may view assigned projects. | P04, F05 | Confirm project deletion behavior with related devices and assignments. Verify direct URLs. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P06 | Project access | `/admin/project-access` | SA | Planned | Grant and revoke access for regular users. Show existing grants and prevent duplicate assignments. | P03, P04, F05 | Verify immediate revocation, including on subsequent requests from an existing session. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P07 | Hardware inventory | `/devices` | SA, CA, U | Planned | List, search, filter and paginate scoped devices. SA and CA register hardware in authorized projects. | P04, P06, F05 | Use an in-page registration form. Confirm serial and running number uniqueness before adding constraints. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P08 | Device details | `/devices/{device}` | SA, CA, U | Planned | Show permitted device fields. SA may update and delete. CA may delete own devices. U may view devices under assigned projects. | P07, F05 | Reuse field definitions from registration. Confirm deletion behavior and access to recipient contact details. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P09 | Dashboard | `/dashboard` | SA, CA, U | Planned | Show server-scoped project and device counts, type breakdowns, and role-specific summaries from the inventory skill. | P03, P05, P06, P08, F05 | Existing starter view. Include system-wide contractor/user totals and recent admin activity for SA, own recent devices for CA, and assigned project summaries for U. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |
| P10 | Audit history | `/admin/audit-logs` | SA | Planned | Read audit records with actor, action, entity, time and an approved change summary. | P09, F05 | Proposed dedicated viewer. Confirm whether a standalone page is desired and approve any filters separately. | Pending implementation | Pending verification | Implementation and final review pending | 2026-12-11 |

## Existing starter screens

Source inventory from `routes/web.php`, `routes/settings.php`, and the Fortify provider and configuration. P01 and P09 track the sign-in and dashboard screens above. Baseline rows use **Planned** for disposition review until an individual proposal is ready. Access below describes the starter, pending role and runtime verification.

| ID | Page | Existing route | Current access | Status | Required functionality and implementation notes | Dependencies | Testing results | Known issues or decisions | Developer approval | Last updated |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| P001 (formerly B01) | ICT Track Landing Page | `/` | Public | Pending Review | Enterprise landing page with original illustrative device diagram, about, six planned features, four-step workflow, roles, sign-in and footer. | Existing home and Fortify login routes | Landing-only CSS and JavaScript, with locally hosted Plus Jakarta Sans. Official StockSync IT PNG used in header, footer and favicon. | PHPUnit 42/42 (120 assertions). Production build passed. Chrome passed at 375, 390, 768, 1024, 1440 and 1920 px. Menu, anchors, back to top, reduced motion and console checked. | Vite Plus warned about the current Node version and optional font fallback optimization. | Redesign approved for implementation. Final approval pending. | 2026-12-11 |
| B02 | Registration | `/register` | Guest | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Registration is enabled in Fortify. Decide how to align it with Super Admin account provisioning before release. | Pending disposition | 2026-12-11 |
| B03 | Forgot password | `/forgot-password` | Guest | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |
| B04 | Reset password | `/reset-password/{token}` | Guest with reset token | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |
| B05 | Verify email | `/email/verify` | Signed-in account pending email verification | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |
| B06 | Two-factor challenge | `/two-factor-challenge` | Account completing sign-in | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |
| B07 | Confirm password | `/user/confirm-password` | Signed-in account | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |
| B08 | Profile settings | `/settings/profile` | Signed-in account | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |
| B09 | Appearance settings | `/settings/appearance` | Authenticated + verified middleware | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |
| B10 | Security settings | `/settings/security` | Authenticated + verified + password confirmation middleware | Planned | Existing starter screen. Review retention and any work individually. | F01, F02 | Source inspection only | Retention and runtime behavior pending review. | Pending disposition | 2026-12-11 |

Route inventory for F02 also covers the existing `/settings` redirect, passkey discovery and actions, and authentication actions such as logout and email verification. Record the exact methods and paths in the relevant proposal whenever work affects them.

## Update procedure

- Read this tracker at the start of each implementation task. Keep stable IDs and preserve prior rows and history.
- Record proposals as **Awaiting Approval**. Log explicit implementation approval with the date, approved scope and proposal reference. Set **In Progress** when implementation starts.
- Record implementation and testing milestones, command outcomes, screenshots when available, known issues, and approved scope changes. Set **Pending Review** after verification and stop for developer review.
- Record **Changes Requested** and retest the same page after revisions. Use **Blocked** with the specific blocker and record when it clears.
- Record final **Approved** status only after explicit developer acceptance of the completed page. Wait for the developer to select the next page.
- Update the row and history at each milestone and at the end of each implementation task. Keep implementation authorization and completed-page approval distinct in the approval record.

## History

| Date | ID | Event | Decision or evidence |
| --- | --- | --- | --- |
| 2026-12-11 | P01–P10, B01–B10 | Tracker initialized | Candidate pages and starter screens recorded following source inspection. Workflow and roadmap submitted for developer review. |
| 2026-12-11 | B01 | Landing page proposed | Reuse the public home route and existing login destination. Awaiting developer approval of layout and scope. |
| 2026-12-11 | B01 | Implementation approved and started | Developer explicitly approved the landing-page proposal. |
| 2026-12-11 | B01 | Implementation and verification recorded | Landing page implemented in the existing view. Focused tests and browser checks passed. Full suite results and Vite limitation recorded. Awaiting developer review. |
| 2026-12-11 | P001 | Redesign implemented and verified | Developer-approved redesign retains the existing public route. Earlier B01 history retained. Pending developer review. |
| 2026-12-11 | P001 | Official logo integrated | Used the supplied public/images/logo.png for the navbar, footer and landing favicon. Chromium checks passed at six widths. Pending Review. |
