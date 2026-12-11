# ICT Track Landing Page Implementation Plan

> For implementation use the existing Laravel workspace and verify each step before handoff.

**Goal** — Replace the public welcome screen with the approved P001 ICT Track landing page.

**Architecture** — The existing named home route renders a static Blade view. Landing-only CSS and browser JavaScript are served as static assets so the public page can render independently of Vite. The sign-in controls consume the existing named login route when available.

**Stack** — Laravel Blade, CSS, SVG and browser JavaScript.

**Spec** — Developer-approved Page 01 attachment and the P001 entry in [the page tracker](../../page-tracker.md).

## Scope and review

- Existing GET / and login route only. Keep public content illustrative and describe future capabilities as planned.
- Navy and blue hero with an original equipment diagram, editorial system overview, asymmetric features grid, four-step workflow, role summaries, closing CTA and footer.
- Check direct hash links, keyboard dismissal, narrow layout, reduced motion, and unavailable sign-in behavior.

## Implementation and verification

- [x] Update the existing feature tests for the six planned capabilities, illustrative label, in-page destinations, and named login link. Preserve anonymous access, signed-in privacy, and protected dashboard tests.
- [x] Replace the welcome view. Add landing-only styles and progressive enhancement for sticky navigation, mobile menu, section tracking, reveal effects and pointer motion. Use native hash navigation as the baseline.
- [x] Run the existing Laravel tests and configured frontend build. Verify all six requested viewport widths, console errors, CTA destinations, mobile navigation and reduced motion in Chromium.
- [x] Record screenshots, results and Pending Review in the tracker.
