# P013.1 asset QR design

Approved 2026-12-14. One permanent UUIDv4 per device, including archived devices. Show locally generated SVG in a shared on-demand inventory dialog. Apply existing role scopes on each protected image request. Build payloads from trusted application configuration and reserve the scan destination for P013.2.

Fortify already ships BaconQrCode, so reuse its SVG renderer. Adding a second renderer would duplicate dependencies. Use one database column and constraint on devices so the identifier shares the registration transaction. The developer approved deferring P011 audit integration until P011 exists. P011 completion and verification are required before P013.6 approval.
