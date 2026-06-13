# Demo CSV files for the Central Import Hub

Ready-to-import demo data for testing `/admin/import-hub` (and the dedicated
student import at `/admin/admission/import`). Upload any file with
**Auto-detect with AI** — or pick the type manually.

| File | Imports into | Rows | Notes |
|---|---|---|---|
| `students.csv` | Students (admission flow) | 100 | **No admission number column** — the system auto-generates `ADM-{year}-NNN`. Classes Nursery → Class 10, sections A/B |
| `staff.csv` | Staff & Teachers | 12 | Departments/designations are created on the fly if missing |
| `parents.csv` | Parents / Guardians | 12 | `child_admission_number` links a parent to a student — only matches if those students were imported with explicit admission numbers; otherwise the parent is created unlinked |
| `books.csv` | Library Books | 20 | ISBNs don't collide with seeder books, so both can coexist |
| `classes.csv` | Classes & Sections | 15 | Existing classes are kept; only *new* sections are added (e.g. Class 9/10 section C) |

Suggested order on a seeded school: `classes.csv` → `students.csv` →
`parents.csv` → `staff.csv` → `books.csv`.

On a **fresh empty school**, import `classes.csv` first so students have
classes/sections to map to.

Imported logins get the default password `password123` (students/staff/parents).
Every hub import can be rolled back from the Import Hub batch list.
