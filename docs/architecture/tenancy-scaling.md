# Tenancy Scaling — Single-DB now, dedicated DB per tenant later

**Status:** Single-database is the active architecture. This document is the
playbook for the day a customer requires a **dedicated database**, plus the
cheap prep already done so that day is easy — not a rewrite.

---

## 1. Current architecture (as of 2026-07)

- **stancl/tenancy in single-database mode.** `DatabaseTenancyBootstrapper` is
  intentionally **excluded** in `config/tenancy.php`; the enabled bootstrappers
  are Cache, Filesystem, Queue.
- **226 models use `HasTenantScope`** — every tenant table carries `tenant_id`
  and is auto-scoped by a global scope + auto-filled on create.
- **Central tables:** `tenants`, `plans`, `subscriptions`, `admins`,
  impersonation logs/requests, platform settings. Everything else is tenant data.
- **Migrations:** all ~274 live in `database/migrations/`. The
  `database/migrations/tenant/` folder exists but is **empty** today.
- The `Tenant` model has **no per-tenant database concept** — pure single-DB.

## 2. Why moving a tenant to its own DB will NOT break the app code

Models query the **default connection** + `WHERE tenant_id = X`. They never
hardcode a database. So when a "dedicated" tenant is active, a bootstrapper
switches the default connection to *their* DB and every model just works. The
leftover `tenant_id = X` filter matches all rows in that DB → **harmless, not
broken.** No change to the 226 models, controllers, or views.

## 3. Prep already done (the cheap insurance)

- **`tenants.db_mode`** (`'shared'` default) + **`tenants.tenant_database`**
  (nullable) columns — migration `2026_07_27_120000_add_db_mode_to_tenants`.
  Pre-staged so the future switch needs **no** central-table schema change under
  load. Every existing tenant is `'shared'`; behaviour unchanged.

## 4. Migration playbook — when a customer actually needs a dedicated DB

Do this **per requesting tenant**, not globally. Steps are **additive**:

1. **Custom bootstrapper.** Add a bootstrapper that, on `tenancy()->initialize`,
   checks `$tenant->db_mode`. If `'dedicated'`, point the default connection at
   `$tenant->tenant_database`; if `'shared'`, do nothing (leave the central
   connection). Register it in `config/tenancy.php`. Single-DB tenants are
   untouched.
2. **Provision the DB.** `CREATE DATABASE`, then run the tenant-scoped table
   migrations into it. (Organise the tenant-table CREATE migrations into
   `database/migrations/tenant/` at this point — it's already scaffolded empty.)
3. **Copy the data.** One-time script: copy that tenant's rows from the shared
   tables into the new DB, then delete them from the shared tables. Flip
   `db_mode = 'dedicated'`, set `tenant_database`.
4. **Patch cross-tenant reporting** (see §5) so super-admin aggregates still
   count the dedicated tenant.

**Keep it same-server.** If the dedicated DB is on the **same MySQL server**,
cross-database JOINs still work (`school_db.table JOIN central.table`), so most
reporting keeps functioning. Only a **separate server** fully severs those JOINs.
Default to same-server dedicated DBs; reserve separate servers for true
enterprise isolation demands.

## 5. Cross-tenant reporting — the ONE thing to patch (12 files)

These super-admin controllers aggregate across all tenants via the shared
tables. A dedicated-DB tenant drops out of *these SaaS analytics* (never their
own app) until updated. On migration day, patch reads here to also pull from
dedicated tenant DBs (or from a rollup written back to central):

- `app/Http/Controllers/Central/UnifiedLoginController.php`
- `app/Http/Controllers/Central/WhatsAppWebhookController.php`
- `app/Http/Controllers/Central/SuperAdmin/AiUsageDashboardController.php`
- `app/Http/Controllers/Central/SuperAdmin/SystemHealthController.php`
- `app/Http/Controllers/Central/SuperAdmin/SchoolRegistrationController.php`
- `app/Http/Controllers/Central/SuperAdmin/Quiz/AntiCheatController.php`
- `app/Http/Controllers/Central/SuperAdmin/Quiz/CurriculumController.php`
- `app/Http/Controllers/Central/SuperAdmin/Quiz/ReadinessController.php`
- `app/Http/Controllers/Central/SuperAdmin/Quiz/LeaderboardController.php`
- `app/Http/Controllers/Central/SuperAdmin/Quiz/CompetitionController.php`
- `app/Http/Controllers/Central/SuperAdmin/Quiz/AnalyticsController.php`
- `app/Http/Controllers/Central/SuperAdmin/Quiz/QuestionBankController.php`

Regenerate this list any time with:

```bash
grep -rlE "DB::table|withoutGlobalScope|withoutTenancy" app/Http/Controllers/Central
```

## 6. Conventions to keep the door open (cost nothing, ongoing)

- Every new tenant table: `HasTenantScope` + `tenant_id`. (Already the rule in
  CLAUDE.md §3.)
- Tenant-facing queries go **through models**, never raw cross-tenant SQL.
- New **cross-tenant super-admin reporting**: route through a small service, not
  scattered `DB::table` calls, so the future patch surface in §5 stays small.
- Do **not** move existing migrations into `tenant/` speculatively — they'd stop
  running in single-DB mode. That reorganisation is step-2 migration-day work.

## 7. When to actually pull the trigger

Only when: (1) a school/district **contractually requires** physical isolation
(sell it as an Enterprise tier), or (2) one tenant's volume degrades shared-table
performance despite indexing, or (3) per-tenant backup/restore/export becomes a
frequent operational need. Until then, single-DB is correct — don't build ahead
of a real customer requirement.
