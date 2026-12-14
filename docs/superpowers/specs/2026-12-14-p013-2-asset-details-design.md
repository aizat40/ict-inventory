# P013.2 Mobile Asset Details design

Approved 2026-12-14. Use one standalone Blade page at the existing QR payload destination `GET /assets/scan/{qr_uuid}`. The shared layout follows the existing inventory identity and changes from one column to two when space allows. A dedicated read-only page gives field staff a consistent scan result across roles and keeps inventory management actions inside the normal workspaces.

Fortify accepts a validated intended scan destination and the lookup reapplies current device authorization. Present the same unavailable page for malformed, missing, archived, and restricted assets. Mask regular-user recipient phone numbers before rendering. Return private, no-store responses. Keep the existing QR identifiers and schema. P011 integration remains deferred and must be verified before P013.6 approval.
