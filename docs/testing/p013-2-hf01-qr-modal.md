# P013.2-HF01 QR modal verification

Verified 2026-12-14 against a local Laravel server with isolated SQLite fixtures and Chromium. Super Admin, Contractor Admin, and regular-user test accounts used their real inventory routes.

## Reproduction and root cause

On initial navigation Chromium showed one QR dialog in the modal top layer, locked body scrolling, seven empty data fields, and an image without a source. There was no QR image request. `contractors.js` used the shared `.contractor-dialog` styling class to select the first dialog and open it. With no server-rendered inventory dialog present, this selected the QR dialog. The QR code script intentionally populates the fields and image only after a View QR click.

The same initializer intercepted the QR close form and disabled its submit button. The first X click could dismiss the browser dialog, but after reopening the disabled X could no longer close it. The initializer also attached its navigation-based Escape handler. The native modal stayed in the top layer and blocked the inventory while open. There was no QR backdrop dismissal handler. An explicit QR action after closing the initial modal returned HTTP 200 with `image/svg+xml`. The endpoint was functioning.

## Correction

- `public/dashboard/contractors.js` now initializes only a dialog that the server rendered with both `open` and a return destination.
- `public/dashboard/asset-qr.js` handles backdrop dismissal only when both the pointer start and the click are outside the dialog. The QR dialog keeps native X and Escape handling. Closing removes the image source, clears the status and asset fields, and restores focus. Events from replaced or canceled images cannot update the new dialog.
- `tests/Browser/asset-qr-modal.mjs` contains real browser assertions used against the authenticated fixture. The initial-state assertion failed before the fix and passed after it.

## Results

| Check | Observed outcome |
| --- | --- |
| All three roles | Initial dialog hidden and body unlocked. Explicit action loads authorized asset fields and a genuine SVG. X, Escape and backdrop dismiss. Inside click keeps it open. Body scroll and trigger focus return. Repeat opens and rapid repeated clicks work. |
| Payload request | HTTP 200 with `image/svg+xml` under all three authorized roles. The existing suite also passed its unauthorized-response and asset lookup checks. |
| Failure and loading | Closing a paused image request canceled it. A deliberately missing UUID returned HTTP 404, displayed the error message, and remained dismissible. The expected 404 produced the browser resource error. |
| Existing inventory behavior | Search, type filter, pagination, Register Asset dialog and View Device dialog checked in the regular-user browser. QR opened on top of View Device and returned focus to that dialog after dismissal. |
| Responsive | 375, 390, 768, 1024, 1440, 1920 px. Modal within viewport, visible close button, square QR, no horizontal page overflow. |
| Full Laravel suite | 123 passed, 1,204 assertions, exit 0. Isolated in-memory SQLite and the temporary readable PHPUnit bootstrap were used. |
| Frontend build | Passed with the existing optional font fallback optimization warning. JavaScript syntax and Git whitespace checks passed. |

Screenshots are under `storage/app/private/p013-2-hf01/`: `before-auto-open.png`, `after-inventory.png`, `after-open.png`, `after-closed.png`, and `mobile-390.png`. Browser records use synthetic fixtures. P011 remains deferred.

The isolated browser session also reported framework-served Flux and Livewire JavaScript HTTP 500 responses in its network history. These were outside the QR request path and did not prevent the inventory interaction checks. No uncaught JavaScript exceptions were recorded by Chromium. QR, login and inventory requests of interest were checked separately.

A hard reload was verified for the regular-user inventory. Both administrative inventories were revisited after dismissal and started closed. Separate administrative hard-reload attempts hit a browser automation timeout. Existing scan lookup passed in the Laravel regression suite.
