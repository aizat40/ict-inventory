# P013.4 individual QR label verification

Verified on 2026-12-15 in isolated SQLite and local headless Edge fixtures.

| Check | Result |
| --- | --- |
| Laravel PHPunit suite | Passed, 127 tests and 1,286 assertions. Includes Asset Details, existing QR, scanner, inventory and label tests. |
| Protected label and downloads | Passed for all three roles within scope. Scope tests covered cross-company access, revoked project access, disabled accounts, archived assets, guest redirects, and invalid inputs. |
| Label data | Passed for fixture identifiers, brand/model and exclusion of recipient name and phone. Existing UUID remained stable. |
| PNG and SVG | PNG was 1024 × 1024. ZXing independently decoded the generated PNG and a browser-rasterized SVG at 1024 × 1024 to the same configured HTTPS scan URL and UUID. Direct SVG decoding at its intrinsic raster size failed in this harness. |
| Label customization | Passed in Edge. Hiding the logo and model worked, the last identifier could not be hidden, and oversized serial text disabled printing with a fit warning. |
| Responsive preview | Passed at 320, 768 and 1366 CSS pixels with one size exercised at each viewport. No viewport overflow or JavaScript exceptions during label checks. |
| Print media and PDF | Passed. Print media excluded controls. Each preset produced one PDF page, with measured MediaBoxes of 142.08 × 84.96, 169.92 × 113.04 and 227.04 × 142.08 pt respectively, within 0.13 mm of the target dimensions. |
| Shared modal | Passed browser fixture checks for opening, loading, switching assets, dismissal by button, Escape and backdrop, focus return and populated action URLs. |
| Scanner | `node --test tests/Browser/asset-scanner.test.mjs` passed all 3 tests. |
| Production frontend build | `npm run build` passed. Existing font plugin reported optional fallback optimization is unavailable. |
| Physical devices and live deployment | Physical sticker printing, smartphone scanning, interactive native print dialog and live Render origin/revision/PostgreSQL were untested. Browser checks used local synthetic assets. |
| P011 audit integration | Deferred. P011 must be completed and verified before P013.6 approval. |
