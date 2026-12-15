# P013.3 production scanner design

Approved 2026-12-15. All eligible roles use the shared `/assets/scanner` page. The preview starts only after explicit action. Camera capabilities govern device switching and flashlight visibility. Image and manual lookup remain available when camera activation fails.

The approved ZXing Browser 0.2.1 and ZXing Library 0.23.0 provide camera frame and image decoding on the device. A dedicated Vite entry leaves decoder code out of other pages. A native-only detector would leave some target browsers without decoding. The existing QR image and Asset Details routes remain the stable contract.

The server derives a trusted prefix from the same configuration as printed codes. The browser accepts an exact prefix and UUIDv4 or a bare UUIDv4, then constructs the destination. Asset Details continues to enforce account eligibility and current contractor or project scope. P011 stays deferred and the existing PostgreSQL hotfix stays separate.
