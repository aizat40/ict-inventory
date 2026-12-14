# P009.2 My ICT Hardware Inventory Implementation Plan

**Goal** Give active Contractor Admins a scoped inventory with registration, detail and soft-delete dialogs.

**Architecture** Reuse the P007 Blade directory, form, dependent selects and transactional write path. Bind four dedicated contractor routes to scoped actions. Reuse the P009 workspace and existing schema.

**Spec** P009.2 attached implementation brief.

1. Add isolated tests for eligible roles, company isolation, catalog and specification validation, identifier privacy, soft deletion and cross-workspace totals. Run them before adding routes.
2. Scope the directory and every record read to the authenticated company. Register devices using the locked account, project and contractor. Use the existing serial lock and reject cross-company duplicate confirmations with a generic message. Keep the original global Super Admin workflow.
3. Reuse and adapt the directory and dialogs for read-only company identity, scoped project selection, dependent catalog options and contractor-only actions.
4. Verify routes, full Laravel suite, build and browser workflows. Record Pending Review after verification.

The existing workspace contains P009.1 changes required for integration, so execution retains that workspace and isolates the test database. The brief prohibits commits.

