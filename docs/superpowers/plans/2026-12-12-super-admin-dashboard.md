# Super Admin Dashboard Implementation Plan

**Goal** — Deliver P003 at GET /super-admin/dashboard for active Super Admin accounts.

**Architecture** — A Laravel gate checks the authenticated database account on every dashboard request. A server-rendered dashboard controller provides aggregate data to Blade. Fortify keeps ownership of authentication, two-factor challenges, sessions and logout.

**Stack** — Laravel, Fortify, Blade, Flux icons, local Plus Jakarta Sans and page-specific CSS and JavaScript.

**Specification** — Developer brief dated 2026-12-12, Page 03 — Super Admin Dashboard Implementation.

## Global constraints

The page has implementation approval. The account schema requires separate developer approval under section 18 of the brief. Use isolated SQLite for tests. Persistent credentials and account promotions require separate approval. Preserve the existing starter dashboard for other roles.

## 1. Authorization prerequisite

- [ ] After schema approval, add a migration for nullable users.role and nullable users.disabled_at. Existing and self-registered accounts receive no privileged role. Keep both attributes outside User's fillable list.
- [ ] In tests/Feature/SuperAdminDashboardTest.php cover guest redirects, access for an active super_admin, denial for contractor_admin, user, null, unknown and disabled roles, direct requests with spoofed inputs and loss of access after logout or revocation.
- [ ] Register the gate in app/Providers/AppServiceProvider.php. Apply auth and the gate to the single named route super-admin.dashboard in routes/web.php before reading any statistics.
- [ ] Test password and completed two-factor sign-in redirects. Integrate Fortify response contracts in app/Providers/FortifyServiceProvider.php. Keep existing safe destinations for other roles and reject unauthorized intended dashboard destinations.

## 2. Dashboard data and presentation

- [ ] Add app/Http/Controllers/SuperAdminDashboardController.php and test counts against committed test fixtures in the isolated database. Read total users with an aggregate query. Current schema lacks contractors, projects, devices and audit logs. Display unavailable for those metrics, category summaries, charts and recent lists. Omit audit activity. Never infer zero from an absent table.
- [ ] Add resources/views/layouts/super-admin.blade.php and resources/views/super-admin/dashboard.blade.php. Use the authenticated name and initials, logo on a light surface, navy collapsible navigation, breadcrumb, profile menu and POST logout with CSRF. Omit future links. Use the approved welcome copy, four metric cards and accessible text for data states.
- [ ] Add public/dashboard/dashboard.css and dashboard.js for responsive layout, sidebar and account interactions, focus management and reduced motion. Keep the landing and login styling isolated.

## 3. Verification and handoff

- [ ] Run php artisan route:list, php artisan test and npm run build. Verify the ready, empty and unavailable states wherever supported by the actual schema. Check protected HTML as the sole data endpoint.
- [ ] Check 375, 390, 768, 1024, 1440 and 1920 px, keyboard navigation, drawer dismissal and focus restoration, console errors and horizontal overflow. Capture desktop and mobile screenshots using an isolated test account.
- [ ] Record actual outcomes and final review in docs/page-tracker.md. Set Pending Review only when implemented and verified.

## Review focus

Check role revocation during an existing session, stale intended URLs after login, privilege fields submitted during self-registration, missing source tables and mobile keyboard focus after closing the sidebar.
