# Contractor Management Implementation Plan

**Goal** — Deliver P004 as one management screen for active Super Admins.

**Architecture** — Use the existing admin shell and server gate. A Laravel resource controller serves the directory and writes. Native dialogs present the selected record and preserve validation state through Laravel redirects.

**Stack** — Laravel, Blade, SQLite, Flux icons, Plus Jakarta Sans, native dialog.

**Spec** — Page 04 — Contractor Management Implementation, supplied and approved by the developer.

## Implementation

1. Write directory authorization, CRUD, search, pagination, seeder and dashboard count tests in tests/Feature/ContractorManagementTest.php. Confirm the directory fails before the routes exist.
2. Add the approved contractors migration, Contractor model and dedicated seeder. Enforce canonical name and registration uniqueness across archived records. Reserve an internal seed key so reruns recognize renamed and archived seed records.
3. Add the ContractorController, StoreContractorRequest and five resource actions under the existing Super Admin gate. Render the directory and dialogs in one Blade view with endpoint authorization and CSRF. Normalize inputs and keep unique violations readable.
4. Extend the admin shell with the Contractors link and count only non-deleted contractors on the dashboard. Keep inventory widgets unavailable. Build the responsive directory with the existing navy rail, light surfaces and blue primary action.
5. Run isolated tests, route inspection, production build and six-width browser checks. Apply only the approved local migration and ContractorSeeder. Record actual outcomes and provisioning limitations in the tracker.

## Review focus

Canonical duplicates, deleted identity reservation, seed reruns after rename or deletion, mass assignment, and failed validation returning to the dialog.

