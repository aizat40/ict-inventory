# P013-UI01 — QR scanner and individual label refinement

## Intent

Refine the authenticated Scan QR Code experience and individual label configuration so both feel part of the StockSync IT workspaces. Keep the scanner easy to operate while preserving camera lifecycle controls, and make label settings and preview understandable before printing.

## Goals

- Render the scanner within the existing role-aware application shell for Super Admin, Contractor Admin and User.
- Replace the standalone single-label configuration view with an accessible shared modal while retaining the protected label route as the authorized print document and fallback.
- Preserve role-specific navigation, current authorization checks, existing QR payloads and UUIDs, scanner validation, local image decoding, and exact print dimensions.
- Verify at the eight requested viewport widths, through browser interactions, existing automated tests, and production frontend build.

## Non-goals and anti-goals

- No P013.5 bulk printing, ZIP downloads, audit recovery, new asset features, migrations, dependencies, or production environment changes.
- No redesign of unrelated pages or standalone Asset Details layout.
- Do not embed the camera scanner in a modal, upload QR images, weaken access checks, or let screen preview scaling affect print dimensions.

## Approaches considered

1. Keep both tools as standalone pages and restyle them. This is the smallest change, but leaves the scanner disconnected from the role-aware workspace and does not provide the requested in-context label workflow.
2. Put both the scanner and label settings in modals. This is compact for labels, but the scanner lifecycle and camera preview make a modal an unsuitable primary workspace.
3. Use the requested hybrid. Place the scanner inside the existing authenticated role layout and open label configuration in a shared modal. Keep the authorized label route as the isolated print document. This matches the workflow and allows print output to stay independent of application chrome. **Recommended and proposed.**

## Proposed design

Reuse layouts.admin-workspace and each existing role layout. The scanner page uses its inherited sidebar, collapse behavior, topbar, breadcrumb, profile and logout. Its content is a compact two-column workspace on desktop: a camera panel with an inactive state and bounded live preview, plus an alternatives panel for image upload and manual UUID/URL lookup. At mobile widths the panels stack and use the existing responsive sidebar.

The shared label modal presents settings on the left and a larger on-screen preview on the right on desktop, stacking on mobile. Keep the existing size presets and options, live overflow validation and minimum-one-identifier rule. Use the existing label route for a print-only document so print CSS retains millimetre dimensions and excludes all application controls. From the QR dialog, transition to label settings for the same selected asset without stacking dialogs. Retain focus and clear the selected asset when the label modal closes.

Use the current navy, blue, pale workspace surfaces, Jakarta typography, existing card and button treatments, and Flux icon set. Keep the QR quiet zone clear, reduce camera preview height, preserve visible focus and reduced-motion behavior, and avoid decoration that does not aid scanning or printing.

## Existing behavior and constraints

- /assets/scanner currently renders a standalone view and already has the role-specific inventory destination, ZXing client, image upload, manual lookup, authorization middleware and centralized payload validator.
- The Super Admin, Contractor Admin and User layouts already contain role-specific scanner navigation.
- /assets/{qr_uuid}/label currently provides the protected print document and browser controls. /assets/{qr_uuid}/qr supplies the authorized QR image.
- Scanner JavaScript already owns camera start/stop and track disposal. UI integration must preserve and verify that lifecycle when navigating away.
- Existing inventory pages share the QR dialog. Modal handoff must not regress its earlier visibility and dismissal fixes.
- No approved design-system master document was found during inspection. The existing workspace CSS and layouts are the visual source of truth for this refinement.

## Files expected to change

- resources/views/assets/scanner.blade.php
- resources/views/assets/label.blade.php
- Existing role layout integration only if needed for scanner context, while preserving current role menus
- Shared QR dialog and trigger components
- public/dashboard/asset-scanner.css, public/dashboard/asset-label.css, and public/dashboard/asset-qr.css
- Existing scanner and label JavaScript, and relevant browser and feature tests
- docs/page-tracker.md and a P013-UI01 verification report

No controller, route, database, environment, dependency or authorization changes are expected unless inspection during implementation establishes a required UI integration change. Any such scope change will be documented before proceeding.

## Acceptance criteria

- All roles see the shared authenticated workspace, correct active navigation, breadcrumb, profile and logout on the scanner.
- Scanner supports camera start/stop/switch, file decoding and manual lookup. It never requests camera access on page load and releases active tracks on successful scan, stop, navigation, logout and teardown.
- Label settings open only after an explicit action. QR dialog handoff preserves the chosen asset without stacking open dialogs. Close, cancel, Escape and supported backdrop dismissal restore page scrolling and focus, and repeated use clears stale asset data.
- Label preview responds immediately to size and visibility settings. At least one identifier remains. Overflow blocks printing with recovery guidance.
- The existing protected print document emits only the selected label at its requested physical dimensions.
- Existing role authorization, privacy, QR downloads, QR details and scanner validation remain unchanged.
- Browser verification covers 320, 375, 390, 430, 768, 1024, 1440 and 1920 px. Full automated suite and production build pass.
- P013.5 remains on hold, and P013-UI01 remains Pending Review until developer review.

## Builder choices

- Implement the label modal as a client-side dialog in existing shared Blade components, with the existing authorized print route retained as the rendering surface. This preserves current server authorization and print CSS while avoiding a second backend print implementation.
- Reuse existing layout and style files instead of adding another design system.
- Keep scanner and label UI work grouped as P013-UI01 because these are the two explicitly scoped surfaces in the request.
