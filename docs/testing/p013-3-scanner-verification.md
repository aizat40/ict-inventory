# P013.3 scanner verification

Verified 2026-12-15. The page is `GET /assets/scanner` (`assets.scanner`). Scan results use the existing protected `assets.scan` route. All image and video work stays in the browser.

| Check | Observed result |
| --- | --- |
| Full isolated SQLite Laravel suite | 126 passed, 1,232 assertions, exit 0. Covers scanner role access and existing QR, inventory, revocation and asset lookup behavior. |
| Node scanner tests | 3 passed. Trusted local and Render payloads, invalid destinations and obsolete permission results. |
| `npm ci --include=dev` | Passed with existing engine warnings on local Node 25.9.0. Render Docker uses Node 22. |
| `npm run build` | Passed. Scanner-only entry 482.27 kB minified, 127.04 kB gzip. Existing optional font optimization warning. |
| `npm audit --omit=dev --json` | Exit 0. Zero reported runtime dependency vulnerabilities. |
| Chromium layout | Rendered Blade scanner and built Vite module tested at 320, 375, 390, 430, 768, 1024, 1440 and 1920 px. Square preview, no horizontal overflow, no uncaught JavaScript errors. |
| Chromium QR input | A genuine server-generated QR image was converted to PNG and selected through the file input. It decoded and opened the expected fixture destination once. External manual input was rejected. A valid manual UUID opened the matching fixture. |
| Simulated camera | Inactive on entry, handled permission denial, switched streams, and stopped both the previous and current tracks. A genuine QR frame was decoded from a simulated stream and released the track before its one navigation. |
| Existing QR dialog | The application-rendered regular-user inventory passed the Chromium regression for initial visibility, opening, asset updates, X/Escape/backdrop dismissal and focus/scroll restoration. Registration and existing detail behavior also passed in the Laravel suite. |

Chromium used loopback and isolated rendered fixtures. The fixture destination was a test response. Laravel HTTP tests separately verified access and revocation using the real controller. Physical desktop, Android and iPhone camera and torch checks are not verified. Some browsers that omit the active camera ID may select the first enumerated device repeatedly. The scanner shows the torch only when a track advertises the capability.

Render must serve the page over trusted HTTPS and configure `APP_URL=https://ict-inventory-1.onrender.com` if the current value differs. The scanner response allows same-origin camera access and disables microphone access. Live Render headers, deployed commit, Projects HTTP 200 and PostgreSQL behavior remain unverified. HOTFIX-PGSQL-001 remains separate. P011 audit logging remains deferred and requires verification before P013.6.

## Changed files

- New application files: scanner controller, Blade view, CSS, scanner entry, camera session and payload validator.
- Updated application files: routes, Vite manifest inputs, npm manifest and lockfile, three sidebar templates, inventory templates for all three roles, and Asset Details navigation.
- Added tests: `tests/Feature/AssetScannerTest.php`, `tests/Browser/asset-scanner.test.mjs`.
- Updated QR architecture, page tracker and this verification report. Added approved design and implementation plan.
- No schema change. The pre-existing ProjectController working-copy change is outside this feature.

Screenshots: `storage/app/private/p013-3-check/scanner-390.png` and `scanner-1440.png`.
