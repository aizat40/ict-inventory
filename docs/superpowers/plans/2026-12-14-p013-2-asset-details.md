# P013.2 Asset Details Implementation Plan

> Execute inline with `superpowers:executing-plans`, TDD, and verification. Keep changes uncommitted.

**Goal:** Open a protected, read-only asset page from the existing QR URL.

**Architecture:** Use a scoped Laravel controller, one Blade view and a page stylesheet. Fortify keeps approved dashboards as the default and accepts a strictly matched internal scan route for eligible users.

**Tech stack:** Laravel, Fortify, Blade, SQLite, existing QR renderer.

**Spec:** [Approved design](../specs/2026-12-14-p013-2-asset-details-design.md) and developer approval.

## Global Constraints

Stable UUIDs and payloads, no migration or dependency, no public details, no mutations, no P011 implementation, no deploy or commit.

## Review Focus

- Same-contractor users with different project grants remain isolated.
- Login resumes only a canonical, trusted scan destination.
- Denials and caches disclose no asset existence or private contacts.
- Current asset values use the same identifier after editing.
- Long identifiers fit at 320 px.

### Task 1: Authorized lookup and intended login

- [ ] Add `tests/Feature/AssetScanTest.php` for guest login return, ordinary login, foreign destinations, live role scopes, revocation, UUID lifecycle and recipient privacy.
- [ ] Run focused test and observe failure before adding the route.
- [ ] Add `assets.scan`, `AssetScanController::__invoke` and strict intended URL validation in `DashboardLoginResponse`.

### Task 2: Shared scan page

- [ ] Create `resources/views/assets/scan.blade.php` and `public/dashboard/asset-scan.css`. Render only the controller's presentation fields. Show applicable specifications, role routes and a shared unavailable state.
- [ ] Verify focused suite, private cache headers, viewport behavior and login workflow. Update the shared QR dialog after lookup verification.

### Task 3: Regression and handoff

- [ ] Run full isolated tests, route inspection and frontend build. Capture browser screenshots and distinguish physical scanning from local URL verification.
- [ ] Record P011 deferral, verify the feature with a fresh reviewer and update the architecture and page tracker.
