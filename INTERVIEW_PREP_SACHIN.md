# Interview Preparation Pack - Sachin Adhikari

## How To Use This Tonight

- Read the `Strong answer` parts aloud. They are written to sound natural in an interview.
- For every claim, stay inside one of these three levels:
  - `CV-backed`: directly written in your CV.
  - `Code-backed`: visible in your current VidyaSetu codebase.
  - `Frame carefully`: useful to discuss, but do not present as a finished production feature unless asked and you can explain it.
- Best overall story: you are a Laravel-focused full-stack developer who has already worked on real production modules and built a serious multi-tenant SaaS project from scratch.

---

# 1. Multi-Tenancy And SaaS Architecture

### 1. Why did you choose a single-database multi-tenant design for VidyaSetu?

- **What they are testing:** Whether you understand tradeoffs, not just library setup.
- **Where you used it:** `VidyaSetu` project. `CV-backed`.
- **How you used it:** Multiple schools share one database while tenant identity is enforced in application logic and tenant-aware flows.
- **Strong answer:**  
  "I chose a single-database multi-tenant approach because it is simpler and cheaper to operate for many schools. It makes deployments, schema migrations, backups, and reporting easier than maintaining a separate database for every tenant. The tradeoff is that isolation has to be enforced very carefully in the application layer, so tenant scoping, middleware, and tenant-aware queries become critical. If the product later needed strict physical isolation for a few enterprise tenants, I would consider a hybrid model."
- **Likely follow-ups:**  
  "How do you prevent cross-tenant leaks?"  
  "When would multi-database be better?"  
  "What changes during backup and restore?"
- **Mistakes to avoid:**  
  Do not say single-database is "more secure." It is cheaper and simpler, but isolation mistakes are more dangerous.

### 2. How does tenant isolation work in your application?

- **What they are testing:** Whether you understand the moving parts behind `stancl/tenancy`.
- **Where you used it:** `VidyaSetu`; tenant routes, tenant initialization, tenant-aware commands. `CV-backed` + `Code-backed`.
- **How you used it:** Tenant context is initialized per tenant/domain, tenant routes are separated, and many commands explicitly initialize tenancy before operating per school.
- **Strong answer:**  
  "At a high level, the request enters through a tenant domain, the tenant is resolved, and the application runs inside that tenant context. In background work or console commands, I explicitly initialize tenancy for each tenant before processing its data. The important part is that tenant context is not only a routing concern; it also affects how models, services, and scheduled jobs read and write data."
- **Likely follow-ups:**  
  "What happens in console commands?"  
  "What if a job forgets tenant context?"  
  "How do you test isolation?"
- **Mistakes to avoid:**  
  Do not reduce tenancy to "just subdomains."

### 3. Why use ULIDs for tenant IDs?

- **What they are testing:** Security awareness and database reasoning.
- **Where you used it:** `VidyaSetu` CV claim. `CV-backed`.
- **How you used it:** Tenant identities use ULID-based isolation identifiers rather than easy-to-guess incremental IDs.
- **Strong answer:**  
  "ULIDs give me globally unique identifiers without exposing business growth through predictable IDs like `1, 2, 3`. They are also lexicographically sortable, which is useful compared with random UUIDs because recently created records remain naturally ordered. I would not claim ULIDs replace authorization, but they reduce predictability and fit distributed systems better than auto-increment IDs."
- **Likely follow-ups:**  
  "ULID vs UUID?"  
  "Do ULIDs improve security by themselves?"  
  "What is the storage tradeoff?"
- **Mistakes to avoid:**  
  Never say ULIDs are an authorization mechanism.

### 4. Explain your impersonation system.

- **What they are testing:** Security design, auditability, and support workflows.
- **Where you used it:** `VidyaSetu`; `ImpersonationService`, `ImpersonationEntryController`, audit logs. `CV-backed` + `Code-backed`.
- **How you used it:** Super admin starts impersonation, encrypted payload is generated, tenant entry validates it, a nonce enforces one-time use, audit logs track who entered which tenant and when.
- **Strong answer:**  
  "I built impersonation for support cases where a super admin needs to enter a school's admin session. The flow uses an encrypted token, a short-lived validity window, and a one-time nonce so the link cannot be reused. Every session creates an audit log containing the original super admin, the tenant, the impersonated admin, start time, and exit state. That gives support convenience without hiding accountability."
- **Likely follow-ups:**  
  "Why not just log in as the tenant admin?"  
  "What happens if the token is copied?"  
  "How do you exit impersonation safely?"
- **Mistakes to avoid:**  
  Do not say "encrypted means fully safe." Mention expiry, nonce, and audit logging together.

### 5. How does feature gating work for plans?

- **What they are testing:** Subscription architecture and middleware thinking.
- **Where you used it:** `CheckPlanFeature` middleware, `Tenant::hasFeature`, route groups like library, transport, chat, health. `CV-backed` + `Code-backed`.
- **How you used it:** Plan features are stored as arrays/JSON and routes are guarded with `check_feature:*`.
- **Strong answer:**  
  "I store plan capabilities as feature keys and gate modules at the route level with middleware. When a request hits a protected module, the middleware checks whether the tenant's active plan contains that feature key. If not, access is blocked before the controller runs. This keeps billing rules centralized and prevents UI-only security, because hiding a menu item is not enough."
- **Likely follow-ups:**  
  "What happens when a plan changes?"  
  "Why middleware instead of only Blade checks?"  
  "How would you cache features?"
- **Mistakes to avoid:**  
  Do not say frontend hiding is sufficient access control.

---

# 2. Laravel And PHP Depth

### 6. What Laravel features helped you structure VidyaSetu?

- **What they are testing:** Framework maturity.
- **Where you used it:** Service classes, middleware, grouped routes, Blade components, Eloquent, notifications. `CV-backed` + `Code-backed`.
- **How you used it:** Controllers delegate to services, route middleware protects modules, Blade components reduce duplication.
- **Strong answer:**  
  "The most useful Laravel features for me were route middleware, service classes, Eloquent relationships, notifications, and Blade components. In a modular SaaS app, middleware helps enforce cross-cutting rules like tenant access and feature gates, while service classes keep business logic out of controllers. Blade components helped me avoid duplicating the same UI patterns across admin areas."
- **Likely follow-ups:**  
  "Why use services?"  
  "What belongs in a controller?"  
  "Where would you use events or jobs?"
- **Mistakes to avoid:**  
  Avoid vague answers like "Laravel is easy."

### 7. How do you avoid N+1 queries?

- **What they are testing:** Practical database performance.
- **Where you used it:** Common Laravel pattern; codebase uses `with(...)` in multiple services. `Code-backed`.
- **How you used it:** Eager loading related models when listing nested data.
- **Strong answer:**  
  "I first inspect the query pattern, usually by checking the number of queries on a page or endpoint. If each row triggers more relation queries, I eager load with `with()` or use `load()` when the parent collection is already available. If I only need aggregates or filtering, I may use joins, `withCount()`, or subqueries instead of loading entire models."
- **Likely follow-ups:**  
  "When would eager loading be wasteful?"  
  "What is `withCount()`?"  
  "Join vs eager loading?"
- **Mistakes to avoid:**  
  Do not answer only with "`with()` fixes it." Explain diagnosis and selection.

### 8. Why use service classes?

- **What they are testing:** Code organization.
- **Where you used it:** Your CV mentions service-oriented design; codebase has `FeeService`, `PayrollService`, `TransportService`, `ImpersonationService`. `CV-backed` + `Code-backed`.
- **How you used it:** Business workflows live outside controllers.
- **Strong answer:**  
  "I use service classes when the logic represents a business workflow rather than one HTTP action. For example, a fee allocation or impersonation flow touches multiple steps and should be reusable and testable outside a controller. Controllers should validate input, call the service, and return a response; they should not become the place where all business rules live."
- **Likely follow-ups:**  
  "Service vs action class?"  
  "When is a service unnecessary?"  
  "How do you test one?"
- **Mistakes to avoid:**  
  Do not create services just to move one line of code around.

### 9. What PHP 8.3+ or modern PHP habits do you use?

- **What they are testing:** Whether the `PHP 8.3+` CV claim is real.
- **Where you used it:** CV skill claim. `CV-backed`; answer generally.
- **How you used it:** Type hints, constructor promotion where suitable, enums/readable match expressions if relevant, nullsafe operator, strict validation.
- **Strong answer:**  
  "The modern PHP habits I use most are stronger type hints, nullable types, named arguments when they improve readability, the nullsafe operator, and match-style control flow where it is clearer than long conditionals. The biggest value is not syntax by itself; it is making contracts more explicit so code becomes easier to reason about."
- **Likely follow-ups:**  
  "What changed from older PHP?"  
  "Give a use case for nullsafe operator."  
  "When do types not protect you enough?"
- **Mistakes to avoid:**  
  Do not list features you cannot explain with an example.

---

# 3. REST APIs, Sanctum, And Mobile Backend Design

### 10. Why did you choose Sanctum instead of Passport?

- **What they are testing:** API auth judgment.
- **Where you used it:** VidyaSetu dual-mode backend and `/api/v1/` plan for Flutter. `CV-backed` + `Code-backed`.
- **How you used it:** Bearer-token authenticated API routes for a first-party mobile app use case.
- **Strong answer:**  
  "For a first-party app talking to its own backend, Sanctum is simpler and lighter than Passport. Passport is excellent when I need a full OAuth2 authorization server for third-party clients, but for a planned Flutter app using personal access tokens or first-party token auth, Sanctum is the cleaner fit."
- **Likely follow-ups:**  
  "Cookie auth vs bearer token?"  
  "How do you revoke tokens?"  
  "When would Passport be better?"
- **Mistakes to avoid:**  
  Do not say Passport is insecure or outdated.

### 11. What does a dual-mode backend mean in your project?

- **What they are testing:** Architecture explanation.
- **Where you used it:** VidyaSetu serves Blade views and REST API. `CV-backed`.
- **How you used it:** Same domain models/business rules support web UI and mobile/API consumers.
- **Strong answer:**  
  "By dual-mode backend, I mean the same Laravel application supports traditional Blade-rendered web screens and a versioned REST API for mobile clients. I try to keep business rules in shared services so the controller layer can differ while the core logic stays consistent."
- **Likely follow-ups:**  
  "What should not be shared?"  
  "How do you version APIs?"  
  "How do you keep validation consistent?"
- **Mistakes to avoid:**  
  Do not say web and API should always return the same shape.

### 12. How would you design an API endpoint for students?

- **What they are testing:** Practical endpoint design.
- **Where you used it:** REST API work at Miraai and VidyaSetu API layer. `CV-backed`.
- **How you used it:** Resource routes, auth middleware, tenant context, JSON responses.
- **Strong answer:**  
  "I would design it around the consumer's need, not expose database tables directly. For example, `GET /api/v1/students/{id}` should be authenticated, tenant-scoped, validated for authorization, and return a stable resource shape. I would include only useful fields, paginate collection endpoints, and eager load relations needed by the screen."
- **Likely follow-ups:**  
  "How do you version breaking changes?"  
  "How do you handle validation errors?"  
  "How do you protect another tenant's student?"
- **Mistakes to avoid:**  
  Do not confuse authentication with authorization.

---

# 4. Payments, Webhooks, And Reliability

### 13. Tell me about your Stripe and Khalti integration.

- **What they are testing:** Payment flow understanding.
- **Where you used it:** VidyaSetu CV claim. Current code shows billing controller support. `CV-backed` + partly `Code-backed`.
- **How you used it:** Payment initiation for Stripe and Khalti and handling of payment-related server flows.
- **Strong answer:**  
  "I integrated Stripe for international payments and Khalti for Nepal-focused payments. The key lesson is that payment success must be confirmed by the server, not trusted from a redirect alone. For any payment provider flow, I think in terms of provider verification, idempotency, and only then updating subscription or ledger state."
- **Likely follow-ups:**  
  "How do webhooks work?"  
  "How do you prevent duplicate processing?"  
  "What if the user closes the browser?"
- **Mistakes to avoid:**  
  Since the current repo evidence I checked is stronger for payment flows than for full Stripe/Khalti webhook implementation details, if asked very deeply, say what you implemented and then explain how you would harden it rather than bluffing.

### 14. Why use database transactions in financial workflows?

- **What they are testing:** Reliability under failure.
- **Where you used it:** `FeeService`, payroll, accounting, transport, multiple code paths. `Code-backed`.
- **How you used it:** Multi-step updates wrapped with `DB::transaction()`.
- **Strong answer:**  
  "Financial workflows often update more than one table, such as a charge, a payment, and ledger state. If one write succeeds and another fails, the data becomes inconsistent. A database transaction makes the operation atomic: either all required changes commit, or all roll back together."
- **Likely follow-ups:**  
  "What if an external API call is inside a transaction?"  
  "How do you handle retries?"  
  "What is idempotency?"
- **Mistakes to avoid:**  
  Do not hold long transactions open around slow network calls.

### 15. How would you handle a payment webhook safely?

- **What they are testing:** Security and distributed-system thinking.
- **Where you used it:** CV mentions webhook handling. `CV-backed`; answer carefully.
- **How you used it / would use it:** Verify provider signature, persist event ID, process idempotently, use transactions for internal writes.
- **Strong answer:**  
  "I would verify the provider signature using the raw request payload, reject invalid requests, store the provider event ID, and process the event idempotently so retries do not double-charge or double-update records. Internal ledger changes should be wrapped in a transaction, and failed processing should be logged and retried safely."
- **Likely follow-ups:**  
  "Why raw payload?"  
  "What if the provider sends the same event twice?"  
  "What if webhook order changes?"
- **Mistakes to avoid:**  
  Do not trust redirect query parameters as proof of payment.

---

# 5. Database Design And Performance

### 16. A fee report page becomes slow. How do you debug it?

- **What they are testing:** Step-by-step performance thinking.
- **Where you used it:** Relevant to VidyaSetu fee management. `CV-backed` + general practice.
- **How you used it:** Query review, indexes, eager loading, caching opportunities.
- **Strong answer:**  
  "I would first reproduce the slowdown and measure it. Then I would inspect query count, slow queries, and payload size. I would check for N+1 relations, missing indexes on common filters such as tenant, student, status, or date, and any expensive loops. After fixing the real bottleneck, I would consider caching only stable reference data, not dynamic balances."
- **Likely follow-ups:**  
  "What indexes would you add?"  
  "When is Redis useful?"  
  "How do you know a query is slow?"
- **Mistakes to avoid:**  
  Do not jump straight to Redis before measuring.

### 17. What indexes matter in a multi-tenant app?

- **What they are testing:** Schema reasoning.
- **Where you used it:** Tenant-heavy schema and migrations. `Code-backed`.
- **How you used it:** Composite indexes where tenant plus filter columns are common.
- **Strong answer:**  
  "In a multi-tenant app, many queries filter by tenant first and then by date, status, user, or module-specific keys. So indexes often need to match those access patterns, for example `(tenant_id, status)` or `(tenant_id, created_at)`, rather than indexing every column independently without thinking about the query shape."
- **Likely follow-ups:**  
  "Composite index order?"  
  "Can too many indexes hurt?"  
  "How do you choose?"
- **Mistakes to avoid:**  
  Do not say every foreign key automatically solves performance.

### 18. How would you handle 500 quiz submissions at the same time?

- **What they are testing:** Concurrency and practical scaling.
- **Where you used it:** Online Quiz System CV project. `CV-backed`.
- **How you used it:** Timed engine with instant scoring and result analytics.
- **Strong answer:**  
  "I would keep submission writes small and deterministic: store the attempt, selected answers, and score calculation efficiently, with proper indexes. Static quiz content can be cached because many students read the same questions, while writes should avoid unnecessary joins. If heavy post-processing is needed, I would move non-critical work like analytics updates into jobs so the submit request remains fast."
- **Likely follow-ups:**  
  "How do you prevent double submission?"  
  "What if time expires?"  
  "Where would locking be needed?"
- **Mistakes to avoid:**  
  Do not promise a queue solves all database pressure by itself.

---

# 6. Blade Components And Frontend Structure

### 19. What is your Smart Blade Component library?

- **What they are testing:** Reusability and design-system thinking.
- **Where you used it:** VidyaSetu CV claim: `50+ components` with `isSuperAdmin` props. `CV-backed`.
- **How you used it:** Shared UI components for different panels and states.
- **Strong answer:**  
  "I built reusable Blade components so repeated UI patterns like panels, tables, badges, and forms did not have to be duplicated across admin areas. Some components accept state such as whether the current user is a super admin, allowing one component to render the right variant instead of maintaining two separate copies."
- **Likely follow-ups:**  
  "When does a component become too generic?"  
  "Props vs slots?"  
  "How do you keep components maintainable?"
- **Mistakes to avoid:**  
  Do not say every repeated HTML block must become a component immediately.

### 20. How do you keep Blade UIs maintainable in a large app?

- **What they are testing:** Full-stack discipline.
- **Where you used it:** Miraai modules and VidyaSetu. `CV-backed`.
- **How you used it:** Layouts, partials, components, role-aware rendering.
- **Strong answer:**  
  "I separate page layout, reusable components, and page-specific content. Repeated patterns become components, but page-specific business decisions remain close to the page. I also prefer backend-provided data over complex Blade logic so the view layer stays readable."
- **Likely follow-ups:**  
  "What belongs in Blade vs controller?"  
  "How do you avoid duplicated styles?"  
  "How do you support roles?"
- **Mistakes to avoid:**  
  Avoid turning Blade into a second controller.

---

# 7. Project-Specific Questions

## VidyaSetu

### 21. What was the hardest part of VidyaSetu?

- **What they are testing:** Ownership and depth.
- **Where you used it:** Main project. `CV-backed`.
- **Strong answer:**  
  "The hardest part was not building one module; it was keeping many modules consistent in a multi-tenant SaaS architecture. Every feature needed to respect tenant isolation, plan gating, and role-specific behavior while still remaining maintainable. That forced me to think beyond CRUD and design reusable patterns for middleware, services, and shared UI."
- **Follow-ups:**  
  "What would you redesign?"  
  "Which bug taught you the most?"

### 22. What feature best represents your backend skills?

- **Strong answer:**  
  "The impersonation system is a good example because it combines security, tenant routing, audit logging, and user support workflow. It is more than CRUD and shows how I think about real operations."

## Blood Bank Management System

### 23. How did you model roles in the Blood Bank system?

- **What they are testing:** RBAC fundamentals.
- **Where you used it:** Blood Bank project. `CV-backed`.
- **Strong answer:**  
  "I used role-based access control so donors, hospital staff, and administrators saw different workflows and permissions. That project helped me learn that authorization should be explicit in the backend, not only hidden in the UI."

### 24. What did you learn from the Blood Bank project?

- **Strong answer:**  
  "It taught me to design workflows around real users: donors, hospitals, and admins need different views of the same data. It also gave me practice with search, filtering, and inventory-style records."

## Online Quiz System

### 25. How did your quiz engine work?

- **What they are testing:** Time-based workflows.
- **Where you used it:** Online Quiz System. `CV-backed`.
- **Strong answer:**  
  "The system supported dynamic question banks, timed attempts, instant scoring, and result analytics. I focused on keeping the submit path simple and making sure the admin side could manage quizzes and review participant performance."

## School Website CMS

### 26. What makes a CMS different from a normal website?

- **What they are testing:** Product understanding.
- **Where you used it:** School Website CMS. `CV-backed`.
- **Strong answer:**  
  "A normal static site is edited by developers, while a CMS lets non-technical school staff manage content such as notices, news, galleries, and staff profiles themselves. The main challenge is making dynamic content easy to manage without breaking the public site."

## Event Booking System

### 27. What did you build outside Laravel?

- **What they are testing:** Breadth.
- **Where you used it:** Event Booking final-year project. `CV-backed`.
- **Strong answer:**  
  "For my final-year project I built an event booking app with Flutter, Express.js, MongoDB, Cloudinary, and Google Auth. It gave me experience with mobile UI, document databases, image storage, and OAuth-based login beyond my Laravel work."

---

# 8. Professional Experience And Behavioral Questions

### 28. Tell me about yourself.

- **What they are testing:** Clarity, confidence, fit.
- **Where you used it:** Entire CV. `CV-backed`.
- **Strong answer:**  
  "I am a full-stack developer focused mainly on Laravel backend and SaaS systems. I currently work at Miraai Technology, where I moved from a three-month internship into a retained developer role and contribute to production Laravel modules, REST APIs, and database design. Outside work, my strongest project is VidyaSetu, a multi-tenant school-management SaaS where I built tenancy, impersonation, feature gating, payment integrations, reusable Blade components, and a dual-mode backend for web and API use."
- **Mistakes to avoid:**  
  Do not begin with childhood or repeat the CV line by line.

### 29. How did you convert your internship into a retained role?

- **What they are testing:** Professional maturity.
- **Where you used it:** Miraai experience. `CV-backed`.
- **Strong answer:**  
  "I focused on becoming useful quickly: understanding the existing codebase, asking good questions, shipping reliable tasks, and improving through code reviews. Over time I was trusted with more production work because I could learn independently while still collaborating well with senior engineers."
- **Follow-ups:**  
  "What changed after internship?"  
  "What feedback helped you improve?"

### 30. Tell me about a code review where you received difficult feedback.

- **What they are testing:** Coachability.
- **Where you used it:** Miraai collaboration and code reviews. `CV-backed`; use a real example if you have one.
- **Strong answer template:**  
  "A senior engineer once challenged the structure of my solution because too much business logic was sitting in the controller. I first tried to understand the concern, then refactored the workflow into a service so the controller became thinner and the code was easier to test. The main lesson for me was that a working solution is not always a maintainable solution."
- **Mistakes to avoid:**  
  If they ask for a real example, do not pretend this exact one happened if it did not. Use your closest real story.

### 31. Tell me about a difficult bug.

- **What they are testing:** Debugging process.
- **Strong answer framework:**  
  "First I reproduced it consistently, then narrowed the failing layer, inspected logs and data, made one hypothesis at a time, fixed the root cause, and added a check or test so it would not return."

### 32. What is your biggest weakness?

- **What they are testing:** Self-awareness.
- **Strong answer:**  
  "Earlier, I sometimes spent too long polishing a solution before showing progress. I have improved by communicating earlier, sharing partial findings, and using review feedback sooner."

---

# Claims You Can Use Confidently

## Directly Supported By Your CV

- Laravel SaaS specialization
- Multi-tenant SaaS architecture
- `stancl/tenancy`
- ULID-based tenant isolation
- Impersonation system with one-time encrypted tokens and audit logging
- Feature gating with `CheckFeature` middleware and JSON plan features
- Smart Blade component library with `50+` components and `isSuperAdmin` props
- Stripe and Khalti integrations
- Blade web views plus Sanctum-authenticated REST API for a planned Flutter app
- Miraai production Laravel work, REST API design, database architecture, code reviews
- Blood Bank, Online Quiz, School CMS, Event Booking projects

## Supported By The Current Codebase

- Tenant-aware route groups and scheduled commands
- `check_feature:*` route middleware and `Tenant::hasFeature()`
- Impersonation service with encrypted payloads, one-time nonce, expiry checks, and logs
- Sanctum API route setup
- Multiple transaction-wrapped workflows in fee, payroll, accounting, transport, and promotion services
- Reusable Blade component patterns

## Useful, But Frame Carefully

- Stripe/Khalti webhook internals: your CV says webhook handling, but in deep follow-up questions, be precise about what you personally implemented.
- Redis: listed in the VidyaSetu stack, but do not claim major cache architecture unless you can explain an exact use case.
- Laravel 12-specific features: discuss the framework confidently, but do not invent version-specific features you have not used.

---

# Rapid Revision

## 20 Most Likely Questions

1. Tell me about yourself.
2. Explain VidyaSetu in two minutes.
3. Why single-database tenancy?
4. How do you enforce tenant isolation?
5. Why ULID instead of integer IDs?
6. Explain your impersonation system.
7. How does feature gating work?
8. Why Sanctum over Passport?
9. How do you avoid N+1 queries?
10. Why use service classes?
11. How do transactions help in fee workflows?
12. How would you handle a payment webhook safely?
13. Tell me about your Smart Blade components.
14. How would you debug a slow fee page?
15. How would your quiz system handle many submissions?
16. Tell me about a time you received code-review feedback.
17. How did you convert internship into a retained role?
18. What is the difference between authentication and authorization?
19. What would you improve in VidyaSetu next?
20. Why should we hire you?

## 10 Strongest Project Stories

1. Built a full multi-tenant school SaaS from scratch.
2. Designed secure impersonation with auditability.
3. Implemented feature gating by subscription plan.
4. Built reusable Blade components to reduce duplication.
5. Supported both web and mobile-oriented API consumers.
6. Integrated local and international payments.
7. Built role-based access in the Blood Bank system.
8. Built timed quizzes with instant scoring.
9. Delivered a dynamic school CMS for non-technical users.
10. Built outside Laravel with Flutter, Express, MongoDB, and Cloudinary.

## 10 One-Line Answers To Memorize

1. "Authentication proves who you are; authorization decides what you may do."
2. "Middleware is where I enforce cross-cutting access rules before controllers run."
3. "Single-database tenancy lowers operational cost, but it demands strict tenant scoping."
4. "ULIDs reduce predictability and remain sortable; they do not replace authorization."
5. "I use service classes for workflows, not for every tiny piece of code."
6. "Sanctum fits first-party APIs; Passport fits full OAuth2 use cases."
7. "I measure before optimizing, then fix the actual bottleneck."
8. "Transactions protect consistency when one business action needs multiple writes."
9. "A webhook should be verified, idempotent, and safe to retry."
10. "A working solution is good; a maintainable solution is what survives production."

## 5 Good Questions To Ask The Interviewer

1. "What kind of Laravel problems would I be expected to solve in the first three months?"
2. "How does your team usually structure business logic between controllers, services, and models?"
3. "How do code reviews work here?"
4. "What are the biggest technical challenges in the current product?"
5. "What would make someone successful in this role after six months?"

---

# Final Advice For Tomorrow

- Speak from projects, not definitions.
- If you do not know something, say how you would reason about it.
- Do not overclaim. Honest depth beats flashy guessing.
- For VidyaSetu, your best themes are: tenancy, security, reusable architecture, and practical school workflows.
- Keep most answers between 45 and 90 seconds unless they ask for detail.
