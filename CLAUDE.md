# VidyaSetu — Laravel Multi-Tenant SaaS School Management System
## Master Architecture Reference for Claude

This file is the single source of truth. Read it entirely before writing any code.

---

## 1. Project Identity

- **Product Name:** VidyaSetu
- **Tagline:** "Bridge of Education"
- **Slogan:** "Run Your School, The Smart Way"
- **Target Market:** Schools in Nepal (primary) + international (secondary)
- **Business Model:** Multi-tenant SaaS — schools subscribe to plans, pay monthly

---

## 2. Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13 |
| PHP | 8.3+ |
| Database | MySQL 8.0+ (MANDATORY — never target 5.7) |
| Tenancy | stancl/tenancy — Single-Database approach |
| Auth | Laravel built-in + Laravel Sanctum (API tokens) |
| Payments | Stripe (international) + Khalti (Nepal) |
| Queue | Laravel Queues (database driver → Redis in production) |
| Storage | Laravel Storage → DigitalOcean Spaces / S3 in production |
| Cache | Redis |
| Frontend | Blade + AdminLTE (no Vue/React in server-side views) |
| Mobile API | Laravel Sanctum token auth, JSON Resources, /api/v1/ prefix |

---

## 3. Database Rules

### MySQL 8.0+ is MANDATORY (production) — MariaDB 10.4 on local dev via XAMPP
- Local dev runs MariaDB 10.4.28 via XAMPP — this is acceptable for development only
- Production (DigitalOcean) MUST use MySQL 8.0 — never install MariaDB on the server
- NEVER use `$table->timestamp()->nullable()` — always use `$table->dateTime()->nullable()` for nullable time columns (affects both MariaDB and MySQL strict mode)
- Strict mode is ON (`'strict' => true` in config/database.php)
- JSON columns on `plans.features` — keep queries simple (JSON_CONTAINS, whereJsonContains) for MariaDB 10.4 compatibility during dev
- All tenant IDs are strings (ULIDs via stancl/tenancy) — index them properly
- When deploying: `sudo apt install mysql-server-8.0` — never `mariadb-server`

### Single-Database Multi-Tenancy
- Every tenant-scoped table has a `tenant_id` column
- All tenant models use `HasTenantScope` trait — queries auto-scope via global scope
- NEVER query tenant data without going through a model that has `HasTenantScope`
- Central (SaaS) tables: `tenants`, `plans`, `subscriptions`, `impersonation_logs`, `impersonation_requests`, `users` (super admins)
- Tenant tables: everything else — students, teachers, classes, fees, etc.

---

## 4. Directory & Routing Structure

```
routes/
├── web.php              → Super Admin portal (/superadmin/...)
├── tenant.php           → School Admin + SMS portal (/admin/...)
└── sms/website.php      → School public website + auth routes

app/Http/Controllers/
├── Central/SuperAdmin/  → SaaS management (schools, plans, impersonation)
└── Tenant/SMS/          → School operations (students, fees, attendance)
    └── Admin/           → School admin panel controllers
    └── Api/             → API controllers (mobile app)

resources/views/
├── central/superadmin/  → Super admin panel views
└── tenant/sms/          → School admin panel views
    └── auth/            → login, forget-password, reset-password
    └── layouts/         → app.blade.php (main layout with impersonation banner)
```

---

## 5. The Five Golden Rules

### Rule 1: No Duplicate CRUDs (The Impersonation Rule)
Super Admin NEVER gets their own Create/Edit/Delete forms for tenant data.
- Tenant Admin owns all CRUD for their school
- Super Admin uses `ImpersonationService` to enter a school's session and use the Tenant's existing forms
- The impersonation system is fully built: `ImpersonationService`, `ImpersonationLog`, `ImpersonationRequest`, audit logs, support request flow

### Rule 2: Smart Blade Components (The Reusability Rule)
- Use Blade components (`<x-ui.button>`, `<x-form.input>` etc.) for repeated UI elements
- Components accept `@props(['isSuperAdmin' => false])` to show/hide context-specific elements
- Never copy-paste raw HTML for the same UI pattern twice

### Rule 3: Thin Controllers, Fat Services
- Controllers: validate request, call service, return response. Nothing more.
- All business logic lives in `app/Services/`
- Examples: `ImpersonationService`, `FeeCalculationService`, `AttendanceService`
- Service classes are injected via constructor or `app()` helper — never `new Service()`

### Rule 4: Feature Gating (Subscription Plans)
- `plans.features` is a JSON column: `["hostel", "library", "qr_attendance", "fee_management"]`
- `CheckFeature` middleware validates access before any controller runs
- Routes: `->middleware(['auth', 'feature:hostel'])`
- Never check features inside controllers — that belongs in middleware

### Rule 5: API-First Design (Mobile Readiness Rule) ← NEW
- Every controller method that returns data MUST have a matching JSON Resource in `app/Http/Resources/`
- ALL file URLs must use `url()` not `asset()` — mobile apps need absolute URLs
- The `HasProfilePic` trait's `profileUrl()` must always return an absolute URL
- API routes live at `/api/v1/` prefix with Sanctum middleware
- Every API response uses the `ApiResponse` trait (success/error wrappers)
- Never return raw `$model->toArray()` — always go through a Resource

---

## 6. Impersonation System (Fully Built — Do Not Rebuild)

The impersonation system is complete. When asked to work on it, refer to these files:

| File | Purpose |
|---|---|
| `app/Services/ImpersonationService.php` | `start()` and `end()` — core logic |
| `app/Models/ImpersonationLog.php` | Audit trail record |
| `app/Models/ImpersonationRequest.php` | School's support ticket |
| `app/Http/Controllers/Central/SuperAdmin/TenantController.php` | `impersonate()`, `exitImpersonation()`, `supportRequests()`, `approveRequest()`, `rejectRequest()` |
| `app/Http/Controllers/Tenant/SMS/Admin/ImpersonationEntryController.php` | Token validation + `Auth::login()` on tenant subdomain |
| `app/Http/Controllers/Tenant/SMS/Admin/SupportAccessController.php` | School admin's request form |

Security: encrypted one-time token (Crypt::encrypt), 120-second expiry, IP + user agent logged, suspended schools blocked.

---

## 7. Authentication Pages (Fully Built — Design System)

All three auth pages use the same design system. Do not change fonts, colors, or backgrounds without applying to all three.

| Page | File | Design |
|---|---|---|
| Login | `resources/views/tenant/sms/auth/login.blade.php` | Dark aurora + centered glassmorphism card |
| Forgot Password | `resources/views/tenant/sms/auth/forget-password.blade.php` | Same system — envelope icon |
| Reset Password | `resources/views/tenant/sms/auth/reset-password.blade.php` | Same system — lock icon + strength bar |

Design tokens: `--bg: #060c1a`, `--accent: #38bdf8`, `--blue: #1d4ed8`, font: `Outfit` (Google Fonts).
Background: 5 CSS-animated orbs using only `transform: translate() scale()` (hardware-accelerated, no top/left animation).
Card: `backdrop-filter: blur(28px)`, glassmorphism, `animation: cardIn`.

---

## 8. User Types Reference

| user_type | Role | Notes |
|---|---|---|
| 0 | CMS User | Public website editor |
| 1 | School Admin | Full CRUD for their tenant |
| 2 | Teacher | Limited access |
| 3 | Student | Portal access only |
| 4 | Parent | View-only student data |
| 5 | Accountant | Fee management |
| 6 | Librarian | Library module |

Super Admins are in a separate `admins` table on the central domain, not the `users` table.

---

## 9. Mobile App Architecture (In Progress — Foundation Rules)

The Laravel backend serves both web (Blade) and mobile (JSON) from the same codebase.

### Sanctum is installed — use it for all API auth
```php
// User model already has HasApiTokens trait
// Token login: POST /api/v1/login → returns { token, user_type, name, school }
// All protected API routes: middleware(['auth:sanctum'])
```

### API Route Structure
```
/api/v1/auth/login          POST   — get token
/api/v1/auth/logout         POST   — revoke token
/api/v1/me                  GET    — current user profile
/api/v1/students            GET    — paginated student list
/api/v1/attendance          GET    — attendance records
/api/v1/fees/status         GET    — fee status
/api/v1/notices             GET    — school notices
/api/v1/exam-results        GET    — results
```

### API Tenant Identification
Mobile app calls go to the tenant subdomain: `https://school.yoursaas.com/api/v1/...`
The tenancy middleware automatically scopes all queries to that tenant — zero extra work.

### Mobile App Stack (When Ready)
- **Flutter** (recommended) — best performance for data-heavy school management UI
- **Apple Developer Account** — $99/year (required for App Store)
- **Google Play Developer** — $25 one-time
- **Firebase** — push notifications (free tier covers all use cases)

---

## 10. Cost Reference (For Infrastructure Decisions)

| Item | Monthly Cost |
|---|---|
| DigitalOcean Droplet (4GB, launch phase) | $24 |
| DigitalOcean Spaces (file storage) | $5 |
| Resend (email, up to 3k/mo) | $0 |
| Cloudflare (CDN + SSL) | $0 |
| Backups (20% of droplet) | $4.80 |
| **Total at launch** | **~$34/mo** |

Break-even: 2 schools on Starter plan (NPR 2,499/mo).

---

## 11. Coding Standards

### Always
- Thin controllers — one job: validate, delegate, respond
- Use `app/Services/` for any logic used in more than one place
- Use `url()` not `asset()` for file paths (mobile app compatibility)
- Use `dateTime()` not `timestamp()` for nullable time columns (MySQL 8.0 strict mode)
- Use `HasTenantScope` on every tenant-scoped model
- Add `@php` data blocks at the top of Blade views, not inside HTML
- All password reset links built via `sendPasswordResetNotification()` override on User model (already done)

### Never
- Never query the `users` table without going through the User model (scope would be bypassed)
- Never use `asset()` for uploaded file URLs
- Never put business logic in a Blade view
- Never create a Super Admin CRUD for data that belongs to a tenant (use impersonation instead)
- Never target MySQL 5.7 — this project requires MySQL 8.0+
- Never use `$table->timestamp()->nullable()` — use `$table->dateTime()->nullable()` instead

---

## 12. Key Models & Their Special Behaviors

| Model | Special Behavior |
|---|---|
| `User` | HasTenantScope, HasProfilePic, HasApiTokens, custom `sendPasswordResetNotification()` |
| `Tenant` | stancl/tenancy Tenant model — `tenant('subdomain')`, `tenant('name')` helpers |
| `SiteSetting` | `SiteSetting::get('key', 'default')` — tenant-scoped key-value store |
| `AcademicSessionModel` | `AcademicSessionModel::getCurrent()` — returns active session |
| `ClassModel` | `ClassModel::count()` — tenant-scoped class count |
| `ImpersonationLog` | Audit trail — `active()` scope, `formattedDuration()` helper |
| `ImpersonationRequest` | Support tickets — statuses: pending, approved, rejected, completed, expired |

---

## 13. Environment Notes

- Development: `*.yoursaas.test` subdomains via Valet/Herd
- Tenancy central domains: set in `config/tenancy.php` → `central_domains`
- Password reset links: built on tenant subdomain (not central domain) via User model override
- Session domain in production: `SESSION_DOMAIN=.yoursaas.com` (dot prefix = shared across subdomains)
