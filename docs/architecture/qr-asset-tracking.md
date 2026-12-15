# Asset QR tracking

P013.1 assigns each device a stable UUIDv4. The devices table enforces a unique non-null `qr_uuid`, including archived rows. The migration backfills only missing values in batches of 500 without updating business fields or timestamps. Device creation assigns the UUID inside the existing registration transaction. The same model handles all three registration flows. Ordinary edits and soft deletion preserve identifiers. A uniqueness conflict fails the write, so an asset cannot be saved without a distinct identifier.

Apply the approved migration during a window without inventory writes. Rehearse it on an isolated copy for any database engine used in production. Laravel rebuilds the SQLite table when enforcing non-nullability. Rolling back removes UUIDs and invalidates any previously issued labels. A subsequent migration assigns fresh identifiers, so retain the pre-migration and post-migration backups appropriate to the release.

The existing BaconQrCode v3.1.1 package generates SVG locally. The renderer uses four quiet-zone modules and a black-and-white square. The image endpoint is `GET /assets/{qr_uuid}/qr`. It requires authentication, applies current account and inventory visibility checks, and sends a private, non-cacheable image. An active Super Admin uses the existing global scope, a Contractor Admin uses their eligible company scope, and a regular user uses current effective project grants. The UUID grants no permissions. Project revocation, company reassignment, disablement, and asset archival affect subsequent requests under the existing account and visibility rules.

Images encode only the configured `APP_URL` and `/assets/scan/{qr_uuid}`. P013.2 serves that URL through the named GET route `assets.scan`. A stable HTTPS production URL is required for durable labels. Herd development domains may not resolve or be reachable from phones. Set the final domain before issuing permanent labels.

The scan page uses the existing device visibility scopes and checks account eligibility again before the lookup. It renders only the fields needed for the page. Regular-user contact numbers show at most the final four digits. Unavailable assets share a 404 view with the same copy and role navigation. Returned detail and unavailable views use private, no-store caching and suppress referrers.

Guest scans use the existing Fortify login. The login response accepts an intended scan only when it matches the local path or the configured origin and exact UUIDv4 path. It reconstructs the destination from the named route. The next request applies current role, contractor and project access. Ordinary sign-ins still use their role dashboard. The scan page keeps all asset modifications in existing inventory screens.

| Phase | Delivery |
| --- | --- |
| P013.1 | Stable identifier, backfill, protected image, shared inventory dialog |
| P013.2 | Authenticated mobile details at the reserved scan URL |
| P013.3 | Built-in camera scanner |
| P013.4 | Download and individual label printing |
| P013.5 | Bulk label printing |
| P013.6 | Final QR security and integration testing |

P011 audit capture is absent in this checkout. Registration audit regression and scan audit integration are **Deferred / Not Tested** by developer approval. Future registration audit hooks can read the UUID after the successful save in the existing transaction. Backfill uses direct data updates and emits no synthetic registration events. P011 must be implemented and verified before P013.6 approval. P012 audit-dependent acceptance remains unverified.

P013.3 adds the authenticated `assets.scanner` page at `GET /assets/scanner`. Its scanner-only Vite entry uses ZXing Browser 0.2.1 and ZXing Library 0.23.0. Users can activate a camera, select an image for local decoding, or enter an asset URL or UUID. The scanner sends no media to the server. A single validator constructs the lookup destination from a trusted prefix derived from `APP_URL` and a UUIDv4. The Asset Details route still enforces current account, company, and project access.

The scanner starts media only on request, prefers the rear camera, and releases tracks on stop, switching, accepted results, hidden-page transitions and departures. Torch capability is checked on the active track. The scanner response allows camera access for its own origin and disables microphone access. Render must supply the intended canonical HTTPS origin through `APP_URL`. Production headers, deployed commit and PostgreSQL behavior for HOTFIX-PGSQL-001 remain unverified.

P013.4 adds single-asset PNG and SVG attachments at `GET /assets/{qr_uuid}/qr/download/{format}` and a label preview at `GET /assets/{qr_uuid}/label`. All requests reuse the live asset scope and stable QR payload. GD generates the 1024-pixel-square PNG. The label reads the printed identifiers and catalog display fields. It keeps customization in the browser and offers 50 × 30, 60 × 40 and 80 × 50 mm print layouts. The print controls require a loaded QR image, at least one identifier and enough space for the selected fields.
