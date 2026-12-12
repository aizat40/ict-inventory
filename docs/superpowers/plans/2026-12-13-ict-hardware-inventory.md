# P007 ICT Hardware Inventory Implementation Plan

**Goal** — Register and manage ICT hardware from one Super Admin page.

**Architecture** — Normalize device types and models. Derive brand, specification rules, and contractor through relations. Reuse Laravel authorization, Blade dialogs, and the enterprise admin layout.

**Spec** — P007 Updated ICT Hardware Inventory Requirements, 2026-12-13.

- [x] Confirm schema and write isolated tests for authorization, dependent selections, registration, edits, duplicate handling, soft deletion, and dashboard counts.
- [x] Add the three approved tables and dedicated type/model seeders. Apply scoped migrations and seeders only after isolated checks.
- [x] Build the directory, item dialogs, model-creation dialog, and dependent fields. Keep the seven types fixed and reuse the admin shell.
- [x] Wire non-archived inventory metrics and recent devices to the dashboard. Keep project dependency safeguards, including archived devices.
- [x] Verify feature, build and browser behavior, and record evidence in the tracker.

## Review focus

Project scope, race-safe running-number uniqueness, server validation when a model changes, empty model options, and duplicate serial confirmation. The brief requires confirmation without specifying a comparison scope. Surface any match across projects, including archived devices, with a trimmed case-insensitive comparison that preserves stored punctuation and case. Running numbers are reserved within each project even after archival.

## Verification ledger

- Red authorization test returned 404 before the inventory routes existed.
- The focused inventory suite passed. Independent review identified the existing account deletion path needed to handle the new restrictive creator reference. A regression test confirmed the foreign-key failure, and the deletion handler now returns a validation message for active or archived device history.
- Final Laravel suite passed 78 tests with 513 assertions. Production build passed with an optional font-fallback warning. Chrome passed six viewport widths, model switching, model creation, device registration and dashboard integration.
- Local migration batch 6 preserved existing rows. Run DeviceTypeSeeder before DeviceModelSeeder when setting up another database.
