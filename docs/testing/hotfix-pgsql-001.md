# HOTFIX-PGSQL-001 Projects agency dropdown

Render reported SQLSTATE 42803 when the dropdown query selected the raw `agency` column while grouping by `LOWER(TRIM(agency))`. The selected column is neither the grouped expression nor an aggregate. SQLite permits that query and can return the raw label associated with the minimum timestamp, including its whitespace.

The former query selected `agency, MIN(created_at) AS first_seen` and grouped by `LOWER(TRIM(agency))`. The replacement selects `TRIM(agency) AS agency` and ranks each normalized agency group by creation time with null timestamps last and ID as the tie-breaker. The outer query selects rank one and sorts labels. The subquery starts from the scoped Project model query, so archived projects remain excluded. The dropdown continues passing a label compatible with the existing normalized filter.

The source review found no second instance of this grouping defect. Contractor Projects groups a normalized name and selects an aggregate label. Other project, user, contractor, dashboard and device aggregates examined either select their grouping columns or use aggregate expressions.

The new feature test failed against the old query in isolated SQLite. After the change it passed with 5 assertions. The full isolated SQLite suite passed **124 tests with 1,209 assertions**, including the Super Admin, Contractor Admin and regular-user project pages, inventory and QR tests. The runs used the same Composer autoloader through a temporary readable bootstrap. PostgreSQL verification remains outstanding. The PHP driver is available, but no local PostgreSQL listener, server binaries, or container runtime were available for an isolated test. No production database connection was used.

Stage the controller, test and documentation only. Commit with a message such as `Fix PostgreSQL agency dropdown grouping`. After push approval and isolated PostgreSQL verification, push the commit to the Render-linked branch. If automatic deploys are off, choose **Manual Deploy → Deploy latest commit**. Confirm the deployed SHA and verify the three project pages with their authorized roles. This hotfix requires no migration.
