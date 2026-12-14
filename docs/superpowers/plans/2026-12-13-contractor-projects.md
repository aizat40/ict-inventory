# P009.1 My Projects implementation plan

**Goal** Give eligible Contractor Admins a company-scoped project directory with view, create and delete actions.

Use the P009 workspace and P006 form and dialog conventions. Keep the existing schema and publish a single page at `/contractor/projects`. A scoped GET detail endpoint opens a dialog on the same directory. POST creates and DELETE soft-deletes. The existing contractor eligibility gate protects all four routes.

1. Add failing isolated feature tests for role eligibility, tenant isolation, filters, pagination, creation validation, protected deletion, forbidden updates and integration.
2. Add the controller, routes and contractor-specific form request. Reuse project validation and dependency checks. Recheck current account and company eligibility under locks for mutations. Use only server-derived ownership and creator fields.
3. Add the directory view, reuse the existing dialog script and activate My Projects navigation. Verify long titles, keyboard focus, reduced motion and small screens.
4. Run the full Laravel suite on isolated SQLite, inspect routes and run the frontend build. Verify desktop and mobile in Chromium with isolated fixtures. Update the tracker and request developer review.

