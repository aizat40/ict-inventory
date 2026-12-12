# P005 User Management Implementation Plan

**Goal** — Give active Super Admins a single directory for managing accounts and credentials.

**Architecture** — Reuse the admin gate and directory components. Validate identity fields in a Form Request and apply role, contractor and status transitions in one transaction. Extend Fortify and web session checks for disabled accounts and unavailable contractors.

**Stack** — Laravel, Fortify, Blade, existing dashboard CSS, native dialogs and SQLite.

**Spec** — Developer-approved Page 05 brief.

## Acceptance steps

1. Add isolated feature tests for roles, scoped contractor assignment, credential changes, session revocation, malformed filters, and contractor deletion safeguards. Demonstrate missing-route failure before production changes.
2. Add only the nullable restrictive contractor foreign key. Leave account deletion pending approval. Keep legacy NULL roles unassigned and distinguish them in the directory.
3. Add authenticated resource and credential/status endpoints. Require current administrator password for resets. Guard own Super Admin access and serialize critical writes. Preserve existing passwords on ordinary updates.
4. Render the directory and dialogs using the existing admin shell, table styles and form patterns. Link Users in the sidebar. Keep the Dashboard total sourced from the users table.
5. Verify against isolated accounts, apply only the approved local migration, and record outcomes in the page tracker.

## Review focus

Disabled and contractor-restricted sessions, stale remember tokens, last-admin writes, password flash handling, and foreign-key behavior under soft deletion.

## Implementation decisions

- SQLite uses a native nullable foreign-key column and index so the approved migration preserves the existing users table and its dependent rows. The rollback was verified on an isolated SQLite database.
- Account state changes revoke the configured database sessions and remember token. Request-time checks block ineligible accounts, and session fingerprints cover credentials, role and contractor changes. Immediate revocation across other session drivers is outside the verified configuration.
- The starter settings self-deletion action now rejects Super Admin accounts on the server to preserve the same last-admin guarantee outside the directory.
- The independent review found that reset links survived an administrative password change and that bcrypt truncates long passwords. The reset transaction revokes outstanding links, and password validation rejects inputs longer than 72 bytes before hashing.
- P005 defers user deletion pending approval of a deletion policy and any supporting migration. The directory offers account disabling.
