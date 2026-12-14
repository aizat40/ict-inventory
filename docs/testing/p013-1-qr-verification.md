# P013.1 verification

Verified 2026-12-14 in Laravel 13.46.0, PHP 8.5.12 and SQLite. Review status is **Pending Review**.

## Database

The approved QR migration ran in batch 8 after the isolated SQLite migration tests passed. The local database contained one eligible device and no archived devices. One UUIDv4 was assigned. There were zero null, duplicate or invalid values afterward. The column is non-null and has a unique index.

Before and after hashes matched for existing device fields, projects, contractors, users and project assignments. Existing device indexes were preserved. SQLite listed the foreign keys in a different order after the table rebuild. A separate check confirmed all three original references and restrictive delete rules, foreign key enforcement enabled, and zero device foreign key violations.

Isolated tests exercised archived rows, rollback and reapplication, duplicate and null constraint enforcement, and a forced backfill failure that left the pre-migration schema and both devices intact.

## Application and authorization

All three existing registration routes issued distinct UUIDv4 values for assets with the same model and ignored a submitted UUID. Edits and soft deletion preserved the identifier. The regular user still cannot update or delete their own registered asset. The shared QR action rendered in each role's directory and device details.

An enabled Super Admin received the SVG. A Contractor Admin could fetch their own company's images and was denied another company's images. A regular user could fetch an assigned project's QR and was denied images for an unassigned project under the same contractor. Revoked grants, disabled accounts and archived devices prevented subsequent access. Guests were redirected to sign in. The image endpoint is the sole new route. The mobile scan destination is reserved for P013.2.

The server generated a genuine SVG locally through the already installed BaconQrCode v3.1.1. The payload test verified the configured base URL and UUID-only asset path. Independent decoding is **Not Tested**. Chromium had no BarcodeDetector and the environment had no suitable independent QR decoder. Full smartphone lookup is pending P013.2.

## Commands and browser results

| Check | Result |
| --- | --- |
| Full PHPUnit regression using the isolated SQLite temporary bootstrap | Exit 0, 116 passed, 1,092 assertions, no failures or skips. Includes initial QR tests. |
| Final focused authorization, backfill and interrupted-migration checks | Exit 0, 3 passed, 26 assertions. |
| Three-role registration and inventory rendering check | Exit 0, 1 passed, 33 assertions. |
| `npm run build` | Exit 0. Existing optional font fallback optimization warning. |
| `php artisan route:list --path=assets` | One GET/HEAD route, `assets.qr`. |
| Scoped development migration | Batch 8. Before and after row hashes, indexes and foreign key semantics verified. |
| Browser fixture using the rendered Blade component, project CSS/JS and locally generated SVG | Chromium at 375, 390, 768, 1024, 1440 and 1920 px. Dialog fit, square image, no page overflow, focus entry, Escape, focus restoration and reduced motion passed at every width. No JavaScript exceptions. The fixture used synthetic metadata. Authenticated inventory markup and endpoint behavior were verified separately by feature tests. |

The default PHPUnit bootstrap had previously failed its Windows readability check. A temporary readable bootstrap loaded the same Composer autoloader. The first QR command finished after the implementation was present, so it did not furnish a recorded RED result. The final source review identified the SQLite transaction and same-company test gaps, which were addressed and covered by the focused run. The browser check initially found insufficient dialog viewport padding due to content-box sizing, fixed with explicit border-box sizing and verified again at all widths.

## Deferred prerequisite

P011 audit logging is unimplemented and the registration audit regression is **Deferred / Not Tested** by developer approval. The checkout contains no basis for a successful audit integration claim. P012 audit-dependent acceptance remains unverified. P011 must be completed and verified before P013.6 approval. See the [architecture and rollout notes](../architecture/qr-asset-tracking.md).

## Changed files

- Model, scoped endpoint and renderer: `app/Models/Device.php`, `app/Http/Controllers/AssetQrController.php`, `app/Services/AssetQrCodeService.php`, `routes/web.php`.
- Schema and verification: `database/migrations/2026_12_14_000001_add_qr_uuid_to_devices.php`, `tests/Feature/AssetQrTest.php`. The local SQLite file contains the applied migration and one new UUID.
- Inventory UI: `app/Http/Controllers/UserInventoryController.php`, `resources/views/super-admin/devices.blade.php`, `resources/views/super-admin/device-dialog.blade.php`, `resources/views/user/inventory.blade.php`, the `asset-qr-trigger` and `asset-qr-dialog` Blade components, and `public/dashboard/asset-qr.css` and `asset-qr.js`.
- Documentation: approved design and implementation plan under `docs/superpowers/`, QR architecture under `docs/architecture/`, this report, the database design, page tracker, and P012 phase tracker.

For P013.2, the mobile detail route needs current account, role and asset visibility checks before returning any details. It must honor the same UUID, project revocation and soft deletion rules and use the existing role-specific privacy policy for recipient details.
