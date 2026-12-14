# P010.1 Assigned Projects Implementation Plan

**Goal** Give an active regular user a browsable directory and read-only details of eligible assigned projects.

**Architecture** Reuse P008 assignment scope, P010 layout, existing directory styles and native modal behavior. Expose two GET routes and keep the schema unchanged.

- [ ] Confirm missing routes with a feature test for authorized access, no-access behavior and revocation.
- [ ] Add scoped list, shared metrics, scoped options, allowlisted sorting and a detail query for catalog counts.
- [ ] Integrate the read-only directory, keyboard-operable details, sidebar link and dashboard link.
- [ ] Run suite, build, route verification and independent review and update the tracker.

## Execution notes

- Used the existing workspace to preserve prior uncommitted pages and test their integration. The brief permits only P010.1 implementation and prohibits commits.
- Wrote the feature test before the routes. Its initial asynchronous run loaded the route changes before executing, so no failing baseline was recorded.
- Independent review confirmed the shared authorization scope. Follow-up coverage checks same-contractor isolation, all seven catalog types, archived hardware, sorting and pagination. The modal restores focus to the title or icon used to open it.


## Permission revision (2026-12-13)

Project details remain read-only. An effective project assignment also permits asset registration under that project. The existing detail dialog links to `/user/inventory?mode=add` with that project and its contractor preselected; the inventory page and POST handler revalidate current assignment and ownership.
