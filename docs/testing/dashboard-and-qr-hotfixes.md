# Dashboard statistics and individual QR printing hotfixes

## HOTFIX-DASH-001

The existing query joined devices to models and types but selected only the catalog key. Keys outside the application catalog contributed to the project count and were discarded by the category counter. A regression fixture with the two PC catalog names under alternate keys reproduced total devices 2 and PCs 0. The deployed database keys were unavailable for inspection.

The scoped query now groups by both selected type fields. It uses the stable catalog key first and falls back to the exact catalog name after trimming and case normalization. Other types appear as Uncategorized. The assigned project details use the same type classification. Inventory totals include uncategorized records, and the donut draws only nonzero segments using named category colors.

| Group | Catalog entries |
| --- | --- |
| Laptops | Laptop Low End, Laptop High End |
| PCs | PC Low End, PC High End |
| Printers | Printer Mono, Printer Colour |
| Projectors | Projector |
| Uncategorized | Types outside the four recognized groups |

## HOTFIX-QR-002

The change in d42de58 replaced the Print Label anchor with a button carrying `data-open-label`. The initializer still read `data-qr-link` to bind the selected row's URL, so the button stayed hidden. An Edge test reproduced that failure with the shared Blade component before the fix.

Print Label now declares its action key and opens the existing protected label document in the modal. The dialog closes View QR before opening, locks and restores body scrolling, clears the embedded document on dismissal and returns focus to View QR's trigger. Cancel and Escape inside the embedded document signal only the same-origin parent. A screen-only reduction fits the large preview at the smallest widths.

Edge fixture checks exercised QR image rendering, the QR-to-label transition, repeated selection, close, Escape, Cancel, focus return, print handler invocation and the eight requested widths. Direct print documents generated one-page PDFs at approximately 50 × 30, 60 × 40 and 80 × 50 mm. The native print dialog and physical equipment were outside those checks.

## Verification results

| Check | Result |
| --- | --- |
| PHPUnit with temporary Windows bootstrap and SQLite `:memory:` | Exit 0. 128 passed, 1,305 assertions. Includes the seven catalog types, alternate PC keys, uncategorized stock, empty inventory, archives, role isolation, QR registrations, downloads and protected routes. |
| `node --test tests/Browser/asset-scanner.test.mjs` | Exit 0. Three scanner tests passed, including pending stream disposal. |
| `npm run build` | Exit 0. Vite emitted the scanner bundle. The optional font optimization warning remains. |
| `php artisan route:list --path=assets` | Five existing routes, including protected label and image downloads. |
| `git diff --check` | Exit 0. |
| Edge dashboards | All three role dashboards rendered from SQLite fixtures. Contractor and regular-user charts showed only the PC color, with two devices in the legend and project meter. Layouts passed 320, 375, 390, 430, 768, 1024, 1440 and 1920 px after viewport transitions settled. |
| Edge inventory and labels | All three authorized inventory responses were rendered from Laravel and exercised in Edge. The shared dialog showed the selected asset's QR and serial, changed dialogs without stacking, and returned focus on dismissal. Modal fit passed at all eight requested widths. The browser harness verified the Print handler and Cancel action separately from the PDF export. |
| PostgreSQL and Render | No isolated PostgreSQL service or verified production session was available. The aggregate groups both selected type fields. |

Physical cameras and printers, native print-dialog cancellation, and the scanner camera lifecycle in a real browser were outside these hotfix checks. The full automated suite exercised scanner access, registration, project pages and QR authorization. P011 remains deferred.

## Deployment

The local checkout and the remote-tracking main revision were at d42de58 at the start of investigation. The revision actually running on Render remains unverified. After approval, commit and push the reviewed changes to Render's configured branch, deploy that commit, and check the two-PC scenario and label workflow on the deployed service. These hotfixes require no schema change or environment edit.
