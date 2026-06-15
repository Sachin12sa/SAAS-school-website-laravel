# Timetable — School Admin User Guide

This guide is for school administrators. It explains how to build class timetables,
what the rules are, and **what every error message means and how to fix it**.

---

## 1. Before you build a timetable

The timetable screen places **subjects into time periods** for one class on one day.
For it to work, these things must already exist:

| You need | Where to set it up |
|---|---|
| Classes & sections | Academic → Classes / Sections |
| Subjects assigned to the class | Academic → Class Subjects |
| Teachers (active staff) | Human Resource → Staff |
| (Optional) Period template & rooms | **Smart Timetable → Setup** |
| (Optional) Teacher availability | **Smart Timetable → Setup / Staff Availability** |

> **You do NOT need to fill in teacher availability.** If a teacher has no
> availability set for a day, the system assumes they are free. Availability is
> only a restriction *when you choose to set one*.

---

## 2. Building a day's timetable (step by step)

1. Go to **Class Timetable**.
2. Pick the **Class**, **Section**, and **Week day** at the top, then the rows appear.
3. Add periods one of two ways:
   - **Load Period Template** — pulls the periods you defined in Smart Timetable
     Setup (Period 1, Break, Period 2, …). Fastest.
   - **Add More / Add Break** — add rows by hand.
   - **Set Parameters** (Starting time + Duration + Interval) then **Apply** —
     auto-fills the times down all current rows.
4. In each teaching row choose a **Subject**, a **Teacher**, and the **Start/End time**.
   Room is optional.
5. For a recess row, tick **Break** and give it a title (e.g. "Tiffin"). Breaks
   need no subject or teacher.
6. (Optional) **Also copy this day's schedule to other days** — see section 3.
7. Click **Save**.

> Saving **replaces** all existing periods for that class + section + day. It is
> a clean overwrite, not an append — so the screen always reflects exactly what
> is saved.

---

## 3. Making *many* timetables quickly — "copy to other days"

Most days of the week run the same schedule, so you don't have to rebuild each day.

1. Build the schedule for one day (e.g. Sunday) for the selected class + section.
2. Turn on the switch **"Also copy this day's schedule to other days"**.
   - It is **off by default** — you opt in each time.
3. A **popup appears** asking *"Copy this schedule to other days?"* with a tick
   box for every other day. All days start ticked — **untick any day that is
   different** (e.g. Friday), then click **Confirm**. Use **Select all / Clear**
   to toggle quickly.
4. The switch then shows a summary, e.g. *"→ also: Monday, Tuesday, Wednesday"*.
5. Click **Save**. The schedule is saved to the current day **and** every day you
   picked. The confirmation message says how many other days were copied.

> Copying **replaces** whatever was on those other days for this class + section.
> It copies to the **same section** only — switch the Section filter to do another.
> Press **Cancel** (or click outside the popup) to back out without copying.

Other speed-ups:
- Use **Load Period Template** so the period times stay identical across days;
  you only re-pick subjects/teachers.
- Use the **Duplicate row** button (copy icon) to repeat a period quickly.

---

## 4. Error messages — what they mean and how to fix them

When something is wrong, a **red box appears at the top of the Add Schedule
card** and the affected rows are outlined in red. Each message names the period
by its **time range** so you can find it. Here is every message you may see.

### Form / row errors (caught before saving)

| Message | Meaning | Fix |
|---|---|---|
| `Add at least one period before saving.` | The grid is empty. | Add a row or load a template. |
| `Row N: start time and end time are required.` | A row has a missing time. | Fill both time fields. |
| `Row N: end time must be after start time.` | End ≤ Start. | Correct the times. |
| `Row N: subject is required.` | A teaching row has no subject. | Pick a subject, or tick Break. |
| `Row N: teacher is required.` | A teaching row has no teacher. | Pick a teacher. |
| `Row N: break title is required.` | A Break row has no title. | Type a title (e.g. "Lunch"). |
| `Nothing was saved...` | Every row was empty/skipped. | Each teaching row needs subject + start + end; breaks need a title. |

### Teacher availability (only when you have configured it)

| Message | Meaning | Fix |
|---|---|---|
| `... is marked unavailable on <day> in Staff Availability.` | You set this teacher as off on this day. | Pick another teacher, or edit their availability in Smart Timetable → Setup. |
| `... is only available from HH:MM on <day>, but this period starts at HH:MM.` | Period begins before their window. | Move the period later, or widen their availability. |
| `... is only available until HH:MM on <day>, but this period ends at HH:MM.` | Period ends after their window. | Move it earlier, or widen their availability. |
| `... would have X periods on <day>, over their daily limit of Y ...` | Teacher exceeds the per-day cap you set. | Raise the limit in Staff Availability, or give a period to another teacher. |

### Clashes (the same teacher/room used twice)

| Message | Meaning | Fix |
|---|---|---|
| `Period A and Period B overlap and are given to the same teacher ...` | One teacher in two overlapping periods of this same grid. | Change the teacher in one of them, or fix the times so they don't overlap. |
| `Period A and Period B overlap and use the same classroom/room ...` | One room double-booked within this grid. | Use a different room or fix the times. |
| `Period A and Period B overlap in time ...` | The class itself has two periods at once. | Fix the overlapping times. |
| `<Period>: <Teacher> is already teaching <class> on <day> from HH:MM to HH:MM.` | Teacher is busy in **another** class at that time. | Pick a free teacher, or change the time. |
| `<Period>: <Room> is already used by <class> on <day> from HH:MM to HH:MM.` | Room is booked by **another** class at that time. | Use another room or change the time. |

### System errors

| Message | Meaning | Fix |
|---|---|---|
| `Could not save the timetable: <reason>` | Something failed while saving (DB, etc.). The exact reason is shown. | Read the reason; if unclear, share it with support. |
| `Could not reach the server (...)` | Network/connection problem. | Check your internet and click Save again. |

> **Tip:** clash checks against *other* classes/rooms only run when your plan has
> the **Timetable Conflicts** feature. Without it, only the basic row checks above
> apply.

---

## 5. Quick checklist if "I can't create a timetable"

1. Did you select **Class + Week day** at the top? Rows only show after both.
2. Does the class have **subjects assigned**? If the yellow "No subjects
   assigned" banner shows, assign subjects first.
3. Does each teaching row have **subject + teacher + start + end**?
4. Read the **red box** at the top — it now names the exact period and reason.
5. A teacher showing "Off day" is one **you** marked unavailable — pick another
   or edit their availability.
