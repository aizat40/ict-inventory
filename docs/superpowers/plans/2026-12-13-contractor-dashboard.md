# P009 Contractor Admin Dashboard Implementation Plan

**Goal** — Give Contractor Admins a read-only dashboard for their own company's projects and ICT hardware.

**Architecture** — Gate the single contractor route with live account eligibility and scope all data to the authenticated contractor. Share the existing admin chrome, keep role navigation in layout sections, and route successful Fortify sign-ins by role.

**Stack** — Laravel, Fortify, Blade, SQLite, existing workspace CSS and JavaScript.

**Spec** — Page 09 — Contractor Admin Dashboard Implementation, approved developer brief.

## Tasks

- [x] Verify the missing route with a failing test. Add the contractor gate and route, and redirect completed sign-ins by stored role.
- [x] Build scoped queries for project counts, category totals, chart rows and recent records. Verify two contractors, empty and archived records, and live account changes.
- [x] Reuse the navy sidebar and pale admin canvas. Prioritize the company identity, six totals, chart summaries and read-only tables. Keep charts and tables independently readable on mobile.
- [x] Run the Laravel suite, route and migration checks, production build, and isolated Chrome verification. Record results without modifying development data.

## Review focus

Role and contractor changes during a session, manipulated contractor IDs, invalid intended sign-in redirects, archived project and device counts, and chart data with long project titles.

## Verification ledger

- Missing-route authorization test failed with 404 before the route was implemented.
- Independent review identified returning sessions entering the generic dashboard. A failing sign-in regression was reproduced and now passes after redirecting eligible contractor sessions.
- Final Laravel suite passed 90 tests and 631 assertions. Chrome verified six widths, scoped navigation, login, profile and logout. Production build passed. The configured database had no pending migrations and one eligible Contractor Admin account.
