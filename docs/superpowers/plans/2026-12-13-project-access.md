# P008 Project Access Management Implementation Plan

**Goal** — Let active Super Admins manage a regular user's project assignments from one page.

**Architecture** — Use the existing admin gate and a restrictive user-project pivot. Apply explicit grant and revoke deltas inside a transaction with a locked user row and a revision check. Project and asset read access plus asset registration are derived from live assignments on each request. Project changes and asset update/delete remain denied to regular users.

**Stack** — Laravel, Blade, SQLite and the existing admin shell.

- [x] Prove missing routes, then implement the schema, relationships, effective read scopes and protected action endpoints.
- [x] Verify assignment metadata, invalid-batch rollback, revision conflicts, role-transition cleanup and immediate revocation.
- [x] Build the user directory and project panel. Preserve pending changes on project filtering and pagination. Use a confirmation for all-access revocation and unsaved user switching.
- [x] Integrate assigned counts and safeguards in the existing User and Project pages. Preserve historical attribution.
- [x] Run the suite, production build, route and migration checks, and isolated Chrome smoke tests.

## Review focus

Stale revisions, hidden assignments, inactive contractors and disabled users, role changes under a pending save, and restrictive foreign-key deletion behavior.

Stored assignments include restricted projects. Effective statistics require an active regular account and a non-archived project under an active, non-archived contractor. Contractor reactivation can make retained assignments effective again.

## Verification ledger

- Red authorization test returned 404 before implementation.
- Independent review identified the need to recheck the acting administrator under a write lock and let pending selections be removed after a restriction change. The final implementation does both.
- Final results were 84 Laravel tests, 567 assertions, a passing production build, and Chrome checks at six widths. The live migration ran in batch 7 with no unrelated pending migrations or local assignment records.


## Permission revision (2026-12-13)

An effective assignment permits viewing that project and its devices and registering devices under that project. It grants no project creation/change/deletion, asset update/deletion/transfer, model management or assignment management. Account, project and contractor eligibility remain required; disabling accounts or contractors preserves the stored grant.
