# P013-UI01 Scanner and Label Refinement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Integrate the authenticated QR scanner with the existing role workspaces and provide a responsive label settings modal while retaining the protected label route as the print document.

**Architecture:** The scanner Blade view will extend the authenticated role layout selected by the existing controller, using the current role-specific navigation and shell. A shared label dialog will be added to existing inventory QR controls, with browser-side settings and preview, while the existing authorized label route remains responsible for data and print dimensions. Existing QR, authorization and ZXing services remain authoritative.

**Tech Stack:** Laravel Blade, PHP, vanilla JavaScript, existing CSS, Flux icons, ZXing Browser, existing PHPUnit and browser harnesses, Vite.

**Spec:** `docs/superpowers/specs/2026-12-15-p013-ui01-scanner-label-refinement-design.md`

## Global Constraints

- P013.5 Bulk QR Printing remains on hold.
- No migrations, dependencies, production environment edits, commits, pushes or deployments.
- Preserve role scopes, QR UUIDs, QR downloads, Asset Details, asset registration, current PostgreSQL fix and scanner payload validation.
- Camera permission remains user initiated. QR images remain local to the browser.
- The label route remains protected and renders only the selected label when printing at 50 × 30, 60 × 40 and 80 × 50 mm.
- P013-UI01 is Pending Review only after implementation and verification. It is never marked Approved without developer review.

## Review Focus

- Scanner mounted with the correct role layout and all role menus retained. Test scanner route under each role and assert active navigation and role-specific links.
- Camera stream cleanup on navigation and teardown. Test stream track stopping on success, explicit stop, and page departure.
- QR dialog to label dialog handoff under rapid repeated activation. Test selected UUID preservation, single open dialog, focus restoration, scroll reset and state clearing.
- Preview scaling accidentally affecting print dimensions. Test PDF page boxes for each preset.
- Long identifier/model text or hidden identifiers causing clipping or an unprintable label. Test last-identifier guard and overflow feedback.

---

## File Map

- Modify `resources/views/assets/scanner.blade.php` to extend the role workspace and present camera and alternative scan methods.
- Modify `app/Http/Controllers/AssetScannerController.php` only if the existing role-specific layout view data requires an adjustment. Keep authorization and route behavior unchanged.
- Modify `public/dashboard/asset-scanner.css` for compact workspace content and accessible upload dropzone styling.
- Modify scanner entry JavaScript under `resources/js/asset-scanner.js` or its current imported module only as necessary to preserve teardown under workspace navigation.
- Modify `resources/views/components/asset-qr-dialog.blade.php` and `asset-qr-trigger.blade.php` to add the shared label settings dialog and explicit transition target.
- Modify `public/dashboard/asset-qr.js` to transition dialogs without stacking, preserve asset selection, restore focus and clear state.
- Modify `resources/views/assets/label.blade.php`, `public/dashboard/asset-label.css` and `public/dashboard/asset-label.js` to support modal embedding or a reusable label preview while keeping the protected route as the print document.
- Add shared modal styling to `public/dashboard/asset-qr.css` or a focused stylesheet if separation materially improves maintainability.
- Extend `tests/Feature/AssetScannerTest.php`, `tests/Feature/AssetLabelTest.php`, existing browser scanner checks, and QR modal browser checks with coverage for the changed interactions.
- Update `docs/page-tracker.md` and add `docs/testing/p013-ui01-verification.md` with actual results.

## Task 1: Integrate scanner with role workspaces

**Files:** scanner Blade view, scanner CSS, controller only if required, scanner feature/browser tests.

- [ ] Add/adjust feature assertions for the scanner route rendering the correct role shell, profile/logout, breadcrumb and active Scan QR Code navigation for all three roles.
- [ ] Run focused scanner tests and confirm failures against the standalone view.
- [ ] Convert scanner view to the existing role-specific layout selected from trusted authenticated role data. Preserve image upload, manual lookup, camera controls and data attributes.
- [ ] Build compact desktop two-column and mobile single-column scanner layout using the workspace styles. Replace native file presentation with an accessible dropzone retaining PNG/JPEG/WebP and 10 MB restrictions.
- [ ] Verify no camera stream starts on page load, route remains protected, and feature tests pass.

## Task 2: Preserve camera cleanup through workspace navigation

**Files:** scanner JS/module, scanner browser tests.

- [ ] Add browser assertions for Start, Stop, successful decode, and navigation-away cleanup using stub media tracks.
- [ ] Run browser scanner checks to establish the expected failure if cleanup is missing.
- [ ] Add lifecycle cleanup only at the existing scanner owner boundary. Ensure listeners are not duplicated and repeated navigation does not leave active tracks.
- [ ] Run the scanner browser test module and focused PHP tests.

## Task 3: Build shared label configuration and preview

**Files:** shared QR dialog/trigger components, QR JavaScript/CSS, label view/CSS/JS, modal browser tests.

- [ ] Add browser tests that open label settings from the inventory action and from the View QR dialog, verifying the selected UUID remains the same and only one modal is open.
- [ ] Confirm tests fail before implementation.
- [ ] Add explicit label settings modal with accessible heading, close/cancel/print controls, existing size presets, display options, dimension text, loading/error status and live preview.
- [ ] Reuse current authorized label data/QR endpoints. Preserve overflow checks and minimum-one-identifier guard. Implement a print-only view/target that retains existing physical mm dimensions and never prints application chrome.
- [ ] Implement dialog transition by closing QR before opening label, with stable focus restoration, body scroll restoration, stale data clearing and cancellation recovery.
- [ ] Verify repeated open/close, Escape and backdrop dismissal where supported, live option updates, and all three label sizes.

## Task 4: Full regression, screenshots and tracker

**Files:** tests, verification report, page tracker.

- [ ] Run complete Laravel tests using isolated SQLite.
- [ ] Run all browser scanner and modal checks, including all roles, navigation, upload and manual lookup.
- [ ] Verify widths 320, 375, 390, 430, 768, 1024, 1440 and 1920 px with no horizontal overflow.
- [ ] Verify print-to-PDF outputs only the label with requested dimensions for all sizes and screen preview enlargement has no print effect.
- [ ] Run `npm run build` and `git diff --check`.
- [ ] Capture desktop/mobile scanner, desktop/mobile label modal, each label size, print output and inventory after dismissal where browser tooling supports them.
- [ ] Record actual test results, screenshots and physical-device limitations in the verification report. Update P013-UI01 to Pending Review and retain P013.5 on hold.

## Execution Notes

Reuse existing browser automation patterns and isolated fixture data. Do not edit live or production data. If required UI changes imply controller or authorization changes beyond layout data, stop and record the scope issue before expanding it.
