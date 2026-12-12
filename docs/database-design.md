# ICT inventory data design

## P007 catalog and devices

- `device_types` contains the seven approved classifications. A stable catalog key groups them into Laptops, PCs, Printers, and Projectors and lets the seeder find a renamed record.
- `device_models` belongs to a device type. A composite unique index enforces one normalized brand and model-name pair per type. A nullable seed key identifies the original Dell models after manual edits.
- `devices` belongs to a model, project and registering user. The project supplies contractor ownership. The model supplies brand and type. Device records store identifiers, recipient information, timestamps, and a nullable archive timestamp.
- Foreign keys restrict deletion of referenced parents. Project changes check archived device dependencies, while project and dashboard counts exclude archived devices.
- Running numbers stay reserved per project. Serial matches use trimmed, case-insensitive comparison across active and archived inventory and require confirmation on registration or changes. Stored identifiers retain leading zeros and punctuation.

## Initial catalog

| Type | Computer specifications | Initial model |
| --- | --- | --- |
| Laptop Low End | Required | Dell Latitude 5430 |
| PC Low End | Required | Dell OptiPlex 3000 |
| Laptop High End | Required | Dell Precision 3470 |
| PC High End | Required | Dell OptiPlex 5000 |
| Printer Mono | Null | Pending model registration |
| Printer Colour | Null | Pending model registration |
| Projector | Null | Pending model registration |

Processor, RAM and storage are recorded per physical device. No technical specifications are assumed for the seeded models.


## P008 project assignments

The user_project_access table links a regular user to a project and records the assigning Super Admin and timestamps. A unique user/project pair prevents duplicates. Foreign keys restrict deletion of referenced users, projects and assigning accounts. New grants require an enabled regular user and a non-archived project under an active, non-archived contractor.

Use Project::visibleTo($user) and Device::visibleTo($user) as the base queries for details, lists, counts, searches and options. These scopes evaluate current account and assignment state. Regular users see only assigned, eligible projects. Contractor Admins see projects for their active contractor. Super Admins can query across contractors.

Disabled accounts and inactive contractors suppress effective access while preserving stored grants. Reactivation can make retained grants effective again. Revocation deletes only the pivot row. Changing a regular user to an administrative role removes that user's regular-user assignments inside the role change transaction. Project deletion and ownership transfer are blocked while assignments exist.

The editor submits explicit grant and revoke deltas. A revision derived from the full saved assignment set rejects stale writes. Unchanged rows keep their original assigning account and timestamps. The directory reports effective access separately from stored assignments. Production regular-user project and inventory pages are outside P008.

## P009 Contractor Admin dashboard

The contractor dashboard uses the existing schema. The dashboard gate requires an enabled contractor_admin assigned to an active, non-archived contractor. The controller derives the company from the authenticated account and uses Project::visibleTo with an explicit contractor match. Devices are selected only through those project IDs. Aggregates and recent records exclude archived projects and devices.

Computer and printer subtypes use the P007 catalog mapping. Laptops combine the two laptop types, PCs combine the two PC types, printers combine the two printer types, and projectors use the projector type. Project chart rows and the recent-project device counts use the same eligible projects. The recent-device table omits recipient names and phone numbers.

Successful Contractor Admin sign-ins, eligible return visits to Login, and eligible visits to the generic dashboard converge on /contractor/dashboard. The workspace is read-only. Future contractor project and inventory pages require their own approved authorization and UI.
