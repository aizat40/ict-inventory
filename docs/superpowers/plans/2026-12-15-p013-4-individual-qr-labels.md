# P013.4 Individual QR Labels Implementation Plan

> Execute inline with the executing-plans skill after approval. Keep changes uncommitted.

**Goal:** Let an authorized user download the existing asset QR and print one private, correctly sized label.

**Architecture:** Reuse the existing asset scope and QR service for authenticated downloads and a dedicated label preview. Controls act on the current preview in the browser. Print CSS renders only the single label.

**Tech Stack:** Laravel, Blade, BaconQrCode 3.1.1, PHP GD and XMLWriter, existing browser JavaScript and CSS.

**Spec:** Developer-provided P013.4 brief, proposal awaiting approval.

## Global Constraints

- Supported roles are Super Admin, eligible Contractor Admin and regular user with effective project access.
- Existing UUID, payload contract, scanner, record privacy and authorization remain authoritative.
- No migration, dependency, bulk printing, production configuration change or deploy.
- P011 stays deferred. Record PostgreSQL, Render and physical verification separately.

## Review Focus

- Same-company unassigned projects and revoked grants cannot download or preview.
- Stored identifiers with path separators or controls yield safe attachment names.
- Both image formats decode to the same configured-origin URL.
- The smallest label retains a square QR and at least one human-readable identifier. Long data does not silently clip.
- Print cancellation and existing inventory modal dismissal leave the user able to continue.

### Task 1: Image formats and protected endpoints

Files: `app/Services/AssetQrCodeService.php`, `app/Http/Controllers/AssetQrController.php`, new `app/Http/Controllers/AssetLabelController.php`, `routes/web.php`, new `tests/Feature/AssetLabelTest.php`.

- [ ] Add feature tests for the two GET endpoints, active-role scope, revocation, deleted or malformed UUIDs, allowlisted formats, safe filenames, MIME types, no-store, and original identifier preservation. Run the tests and confirm the new routes fail first.
- [ ] Share the existing live asset lookup between image, download and label actions. Return the same resource-denial policy for all three paths.
- [ ] Add `AssetQrCodeService::png(string $uuid): string` with the installed GD renderer, 1024 × 1024 pixels and a four-module quiet zone. Reuse `svg()` and `payload()`. Serve both as in-memory attachments with sanitized identifiers and an asset UUID fallback.
- [ ] Run focused tests. Decode both formats independently using the installed ZXing decoder in the browser with an isolated asset on the production HTTPS test configuration.

### Task 2: Preview, print and navigation

Files: new `resources/views/assets/label.blade.php`, `public/dashboard/asset-label.css`, `public/dashboard/asset-label.js`; shared QR dialog and trigger Blade components, `public/dashboard/asset-qr.js`, and `resources/views/assets/scan.blade.php`.

- [ ] Add coverage for approved fields and the absence of recipient and account details. Check modal action state using the existing browser regression fixture.
- [ ] Add Download PNG, Download SVG and Print Label to the shared modal, and a label link on authorized Asset Details. Keep existing View QR initialization and dismissal behavior.
- [ ] Build one label preview with 50 × 30, 60 × 40 and 80 × 50 mm presets, default 60 × 40. Preserve a square black-on-white QR and its quiet zone. Provide client-only options for logo, model, serial and running number. Keep at least one identifier selected and show a larger-size or field-selection prompt if text will not fit.
- [ ] Use print-only CSS and the browser print action. Show a loading or error state before the image is ready and advise actual size or 100% printer scaling.

### Task 3: Verification and tracker

- [ ] Recheck the full automated suite, Vite build, route list, browser downloads, preview controls, existing scanner and modal, and layout at 320, 375, 390, 430, 768, 1024, 1440 and 1920 px. Produce print-to-PDF evidence where available.
- [ ] Record browser print dimensions separately from physical printer and smartphone results. Report live Render APP_URL, deployment and PostgreSQL limits without changing production.
- [ ] Update the architecture, verification report and page tracker. Set Pending Review after implementation verification.
