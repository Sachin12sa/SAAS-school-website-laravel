# Timetable — Developer Reference

Technical documentation for the timetable subsystem (Class Timetable + Smart
Timetable). Read alongside the root `CLAUDE.md`.

---

## 1. Two related areas

| Area | Purpose | Entry route name |
|---|---|---|
| **Class Timetable** | Place subjects/teachers into periods per class+section+day. The day-to-day grid editor. | `admin.class-timetables.index` |
| **Smart Timetable** | Setup (rooms, operating days, period templates), substitutions, exchanges, workload. Feature-gated. | `admin.smart-timetable.*` |

All timetable rows — regular periods *and* breaks — live in one table:
`class_subject_timetables` (model `ClassSubjectTimetableModel`).

---

## 2. Key files

| File | Role |
|---|---|
| `app/Http/Controllers/Tenant/SMS/Admin/ClassTimeTableController.php` | The grid editor: `list`, `insert_update` (save), AJAX `getSections`/`getSlot`, plus student/teacher/parent read views. |
| `app/Http/Controllers/Tenant/SMS/Admin/SmartTimetableController.php` | Setup + substitutions + exchanges + workload. |
| `app/Services/TimetableConflictService.php` | All conflict detection (`validateRows`, `freeTeachers`). |
| `app/Services/StaffContractService.php` | `availabilityConflict()` — teacher availability rule. |
| `app/Models/ClassSubjectTimetableModel.php` | The slot row. Relations: `teacher`, `subject`, `classRoom`, `section`, `physicalRoom`. |
| `app/Models/StaffAvailability.php` | Per-teacher per-weekday availability + `max_periods_per_day`. |
| `app/Models/TimeSlot.php`, `Classroom`, `SchoolOperatingDay`, `WeekModel` | Setup reference data. |
| `resources/views/tenant/sms/admin/class_timetable/list.blade.php` | Grid page (thin; composes components). |
| `resources/views/components/timetable/*` | UI components. **`scripts.blade.php` holds the client-side JS** (row builder, client validation, AJAX save). |
| `resources/views/tenant/sms/admin/smart_timetable/*` | Setup/substitutions/exchanges/workload pages. |

Routes: see `routes/tenant.php` — Class Timetable around line 1259, Smart
Timetable group at line 727 (`check_feature:smart_timetable`).

---

## 3. Save flow (`insert_update`)

`POST admin.class-timetables.store` →

1. Validate `class_id`, `week_id`, `timetable[]` (rows), and optional
   `copy_to_days[]` (`exists:weeks,id`).
2. Resolve the single target **section** (`sectionId()`), and the set of target
   **days** = `[week_id] + copy_to_days[]` (deduped). Saving copies the same rows
   to each chosen day for that one section.
3. **If** the tenant has the `timetable_conflicts` feature → run
   `TimetableConflictService::validateRows()` per target day. Any conflicts → return
   `422` JSON `{ message, errors.timetable[] }` (or flash `error` for non-AJAX).
4. Inside a DB transaction, `replaceScheduleRows()` per target day:
   - **Deletes** all existing rows for that class+section+week, then re-inserts.
     (Save = full overwrite for that day, not append.)
   - Skips a row if it's a teaching row without `subject_id`, or if start/end is empty.
5. On unexpected exception → caught, `report()`ed, returned as `422` with the real
   reason (so the UI shows *why*, not a blank 500).
6. `saved === 0` → `422` with a clear "nothing saved" explanation.
7. Success → JSON `{ message, redirect }` (AJAX) or redirect with flash `success`.

The client (`scripts.blade.php`) submits via `fetch`, expects JSON, and renders
messages into `#schedule-alert`. It also runs **`validateRowsBeforeSave()`**
client-side first (required fields, time order, teacher availability) so obvious
mistakes never hit the server.

**Copy-to-other-days UI:** the `#copy_other_days_toggle` switch (off by default)
opens a confirmation popup (`#copy-days-modal`, rendered in `schedule-card.blade.php`
when more than one weekday exists). The popup holds `copy_to_days[]` checkboxes —
they live *inside* the `<form>`, so `FormData` posts them automatically. JS tracks a
`confirmedCopyDays` snapshot: only **Confirm** commits a selection; Cancel / outside
-click / toggling off reverts. The current day is excluded from the popup.

---

## 4. Conflict rules (`TimetableConflictService::validateRows`)

Only candidate rows (non-break, with subject + both times) are checked. Each is
tagged with a `_label` = `"Period N (HH:MM–HH:MM)"` so **every message points at
the offending row**. Checks, in order:

1. **Time order** — end must be after start.
2. **Internal overlaps** (`internalConflicts`) — within the submitted grid: same
   teacher / same classroom / same room number / same class overlapping in time.
3. **Daily load** (`dailyLoadConflicts`) — only if the teacher has a
   `max_periods_per_day` set; counts existing periods in *other* classes + the new
   ones.
4. **Database clashes** (`databaseConflicts`) — against already-saved rows in
   *other* classes/sections: teacher double-booked, classroom/room double-booked,
   plus `StaffContractService::availabilityConflict()`.

`freeTeachers()` powers the substitution picker — returns teachers not busy and
not availability-blocked, sorted by light load / subject match.

---

## 5. Teacher availability semantics (IMPORTANT)

`StaffContractService::availabilityConflict()`:

- **No active contract** → `null` (no restriction).
- **Active contract but no `StaffAvailability` row for that day** → `null`
  (**assumed free** — we do NOT block). This is deliberate: most schools never
  fill availability, and blocking made timetables impossible to create.
- **Availability row exists, `is_available = false`** → blocked, message names the day.
- **Availability row with a time window** → blocked only if the period falls
  outside `start_time`/`end_time`.

The client mirror is `teacherAvailabilityStatus()` in `scripts.blade.php`:
- no contract → available
- contract, availability **not set** → `available: true`, label
  "Availability not set (assumed free)"
- explicitly unavailable / outside window → blocked with a specific reason.

> Keep the server and client rules in sync. If you change one, change the other.

---

## 6. Feature gating

- `smart_timetable` — gates the whole Smart Timetable route group.
- `timetable_conflicts` — gates the *server-side* conflict checks in
  `insert_update`. Without it, only basic per-row validation (controller +
  client) applies; clashes against other classes are NOT checked.

Feature names are seeded in `database/migrations/2026_05_12_142000_update_plan_features_for_smart_timetable.php`
and `database/seeders/PlanSeeder.php`.

---

## 7. Data model notes

`class_subject_timetables` columns of interest:
`class_id`, `section_id` (nullable — null = "no section"), `subject_id` (null for
breaks), `teacher_id` (null for breaks), `week_id`, `time_slot_id`, `classroom_id`,
`room_number` (free text), `start_time`, `end_time`, `is_break`, `title`.

- A section value of `0`/empty from the form means "no section" → stored as `NULL`.
  `sectionId()` and the `when($sectionId, …, …)` pattern handle this everywhere —
  follow it (never query `section_id = NULL`).
- Times are `time` columns; compare as `'HH:MM'` strings. When reading from the DB
  they may be `HH:MM:SS` — `substr(..., 0, 5)` before string-comparing against form
  values (see the availability window check).
- Multi-tenant: all these models use `HasTenantScope`; never bypass the model.

---

## 8. Gotchas

- **Save overwrites the day.** `replaceScheduleRows` deletes then re-inserts. A
  partial submit wipes previously-saved periods for that class+section+day.
- **Row numbering** in messages counts *all* submitted rows (breaks included), to
  match the visual grid; conflict labels additionally show the time range.
- **`_no` / `_label`** keys are injected onto candidate rows for messaging only —
  they are never persisted (`replaceScheduleRows` reads `$request->timetable`).
- **Worktree vendor**: this repo uses git worktrees; `vendor/` may be symlinked —
  run `php -l` to sanity-check edits rather than full boot if autoload looks off.
- Student/teacher/parent timetable reads join `subjects` on `status = 0`
  (0 = Active in this codebase) — don't "fix" that to `= 1`.

---

## 9. Recent changes (2026-06)

- Availability "not set" is now **assumed free** (server + client) instead of a
  hard block — the main reason admins couldn't create timetables.
- All conflict + availability messages now name the **period and time range**.
- `insert_update` wraps the save in a transaction with try/catch and returns the
  **real failure reason** (422) instead of a generic 500; empty saves return a
  clear "nothing saved" message.
- Client submit handler now reports network/parse failures instead of failing
  silently.
- **Replaced "apply to all sections" with "copy to other days".** Save now targets
  one section across one-or-more chosen days (popup picker, opt-in, off by default)
  instead of all sections of one day. `targetSectionIds()` removed; controller now
  builds `$weekIds` from `week_id` + `copy_to_days[]`.
