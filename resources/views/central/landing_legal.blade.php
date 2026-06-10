@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);

    $isPrivacy = $page === 'privacy';
    $pageTitle = $isPrivacy ? 'Privacy Policy' : 'Terms of Service';
    $lastUpdated = 'June 10, 2026';
    $contactEmail = $landingSettings['landing_contact_email'] ?? 'support@yoursaas.test';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('central.partials.landing-seo', [
        'seoTitle' => $pageTitle.' | '.$brandName,
        'seoDescription' => $isPrivacy
            ? $brandName.' privacy policy — how school, student and guardian data is collected, used, protected and deleted.'
            : $brandName.' terms of service — the agreement between schools and the platform.',
        'seoUrl' => $isPrivacy ? route('landing.privacy') : route('landing.terms'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!}}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:Inter,system-ui,sans-serif;background:var(--warm);color:var(--text);line-height:1.7}
        .container{max-width:860px;margin:0 auto;padding:0 24px}
        .legal-hero{background:#fff;border-bottom:1px solid var(--border);padding:72px 0 48px}
        .eyebrow{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.12em;color:var(--orange);margin-bottom:12px}
        .legal-hero h1{font-size:clamp(36px,5vw,54px);line-height:1.05;color:var(--navy);letter-spacing:-.03em;margin-bottom:14px}
        .legal-hero p{font-size:17px;color:var(--muted)}
        .legal-body{padding:56px 0 88px}
        .legal-card{background:#fff;border:1px solid var(--border);border-radius:14px;padding:42px;box-shadow:0 16px 46px rgba(31,111,91,.06)}
        .legal-card h2{font-size:24px;color:var(--navy);margin:34px 0 12px;letter-spacing:-.02em}
        .legal-card h2:first-child{margin-top:0}
        .legal-card p{margin-bottom:14px;color:var(--text)}
        .legal-card ul{margin:0 0 16px 22px}
        .legal-card li{margin-bottom:8px}
        .legal-card strong{color:var(--navy)}
        .legal-note{background:var(--orange-lt);border:1px solid var(--border);border-radius:10px;padding:14px 18px;font-size:14px;margin-bottom:30px}
        .legal-switch{margin-top:26px;font-size:15px}
        .legal-switch a{color:var(--navy);font-weight:700}
        @media(max-width:640px){.legal-card{padding:26px 20px}.legal-hero{padding:52px 0 36px}}
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => null])

    <header class="legal-hero">
        <div class="container">
            <div class="eyebrow">LEGAL</div>
            <h1>{{ $pageTitle }}</h1>
            <p>Last updated: {{ $lastUpdated }}</p>
        </div>
    </header>

    <main class="legal-body">
        <div class="container">
            <div class="legal-card">

            @if ($isPrivacy)
                <div class="legal-note">
                    <strong>Plain-language summary:</strong> schools own their data. We store it only to run
                    the school's portal, we never sell it, and a school can ask for a full export or deletion
                    at any time. Student records are entered and controlled by each school.
                </div>

                <h2>1. Who we are</h2>
                <p>{{ $brandName }} ("the Platform", "we") is a school management platform operated in Nepal.
                Each school that subscribes ("the School") gets its own portal on a dedicated subdomain where
                the School manages students, staff, attendance, examinations, fees and related school records.</p>

                <h2>2. Roles: the School controls its data</h2>
                <p>For all student, guardian and staff records, <strong>the School is the data controller</strong> —
                it decides what is entered and who may see it. {{ $brandName }} acts as the
                <strong>data processor</strong>: we store and process this data only to provide the service to the
                School, under the School's instructions. Parents and students should direct questions about their
                records to their school first; we support every such request the School passes to us.</p>

                <h2>3. Data we process</h2>
                <ul>
                    <li><strong>School account data</strong> — school name, subdomain, contact details, plan and billing history.</li>
                    <li><strong>Student and guardian records</strong> — names, contact details, class/section, admission details,
                        attendance, examination results, fee records, and optional records the School enables (health,
                        library, transport, hostel).</li>
                    <li><strong>Staff records</strong> — employment, payroll and attendance data the School maintains.</li>
                    <li><strong>Technical data</strong> — login timestamps, IP addresses and device information kept in security
                        and audit logs.</li>
                </ul>

                <h2>4. Children's data</h2>
                <p>Student records include data about children. The School is responsible for obtaining any consent
                required from parents or guardians before entering a child's data. We apply the same protections to
                children's data as to all records — encryption in transit, tenant isolation (one school can never read
                another school's records), role-based access inside the school portal, and audit logging — and we never
                use children's data for advertising or sell it to anyone.</p>

                <h2>5. How data is used</h2>
                <ul>
                    <li>To operate the School's portal and mobile app (the core service).</li>
                    <li>To process subscription payments and send service emails (approvals, receipts, reminders).</li>
                    <li>For AI-assisted features the School explicitly enables (e.g. report drafting) — content is sent to
                        our AI provider only when the School has opted in, and is not used to train third-party models.</li>
                    <li>For security: detecting cross-school access attempts, abuse and fraud.</li>
                </ul>
                <p>We do <strong>not</strong> sell personal data, and we do not use it for third-party advertising.</p>

                <h2>6. Who we share data with</h2>
                <ul>
                    <li><strong>Payment processors</strong> — Stripe (international cards) and Khalti (Nepal) receive only
                        what is needed to process a payment. We never store full card numbers.</li>
                    <li><strong>Infrastructure</strong> — our hosting and backup providers store data on our behalf.</li>
                    <li><strong>Email/SMS providers</strong> — to deliver the notifications a School configures.</li>
                    <li><strong>Authorities</strong> — only when legally required, and we will inform the School unless
                        prohibited by law.</li>
                </ul>

                <h2>7. Retention and deletion</h2>
                <p>A School's data is retained while its subscription is active. After cancellation, the School may request
                a full export. We retain the data for a grace period of 90 days (so an accidental cancellation loses
                nothing), then delete it from production systems; backups expire on their own schedule within a further
                90 days. A School may request earlier deletion at any time by emailing
                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>.</p>

                <h2>8. Security</h2>
                <p>All traffic is encrypted (HTTPS). Every database query is scoped to the requesting school (verified by
                automated tests on every release). Passwords are stored hashed, payments are signature-verified, access by
                our own support staff is role-restricted and logged, and nightly off-server backups protect against data
                loss. If a breach affecting personal data ever occurs, we will notify affected Schools without undue delay.</p>

                <h2>9. Your rights</h2>
                <p>Schools can export, correct or delete their data at any time. Parents, guardians, students and staff can
                exercise access, correction or deletion rights through their School; if a School is unresponsive, contact us
                directly and we will assist.</p>

                <h2>10. Changes & contact</h2>
                <p>If this policy changes materially we will notify Schools by email and update the date above.
                Questions: <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>.</p>

                <p class="legal-switch">See also: <a href="{{ route('landing.terms') }}">Terms of Service</a></p>

            @else
                <div class="legal-note">
                    <strong>Plain-language summary:</strong> you subscribe per month, your school's data is yours,
                    don't misuse the platform, and you can leave any time and take your data with you.
                </div>

                <h2>1. The agreement</h2>
                <p>These terms are an agreement between {{ $brandName }} ("the Platform", "we") and the school or
                institution that registers an account ("the School", "you"). By registering, you confirm you are
                authorised to act for the School and that you accept these terms and the
                <a href="{{ route('landing.privacy') }}">Privacy Policy</a>.</p>

                <h2>2. The service</h2>
                <p>We provide a cloud school-management platform: a school portal on your own subdomain, with the
                modules included in your subscription plan. Features vary by plan and are described on the
                <a href="{{ route('landing.plans') }}">pricing page</a>. We may improve or modify features over time;
                we will not materially reduce what your active plan includes without notice.</p>

                <h2>3. Accounts and responsibilities</h2>
                <ul>
                    <li>You are responsible for the accuracy of data your staff enter, and for keeping account credentials safe.</li>
                    <li>You are responsible for obtaining any consents required (including from parents/guardians) before
                        entering personal data about students or staff.</li>
                    <li>You must not attempt to access another school's data, probe or overload the service, upload malicious
                        content, or use the platform for anything unlawful.</li>
                    <li>We may suspend accounts that breach these terms or present a security risk, and will tell you why.</li>
                </ul>

                <h2>4. Subscription, billing and refunds</h2>
                <ul>
                    <li>Plans are billed in advance (monthly or as stated on the pricing page) via Stripe or Khalti.</li>
                    <li>If payment fails or lapses, access may be restricted until payment is settled — your data is not
                        deleted because of a missed payment.</li>
                    <li>You can upgrade, downgrade or cancel at any time. Fees already paid for the current period are
                        non-refundable except where required by law or where we failed to provide the service.</li>
                    <li>Prices may change with at least 30 days' notice before your next billing cycle.</li>
                </ul>

                <h2>5. Your data</h2>
                <p><strong>The School owns its data.</strong> We claim no rights over student, staff or school records
                beyond what is needed to operate the service. You may request a full export at any time. On cancellation,
                data is retained for a 90-day grace period and then deleted, as described in the Privacy Policy.</p>

                <h2>6. Availability and support</h2>
                <p>We aim for the service to be available continuously, but it is provided "as is" without a guaranteed
                uptime level on standard plans. Scheduled maintenance will be announced in advance where practical.
                Support is provided by email and through the in-app support request system.</p>

                <h2>7. Liability</h2>
                <p>To the extent permitted by law, our total liability for any claim arising from the service is limited
                to the subscription fees paid by the School in the 12 months before the claim. We are not liable for
                indirect losses, or for decisions a School makes based on data its own staff entered.</p>

                <h2>8. Termination</h2>
                <p>You may cancel at any time from your billing settings or by written notice. We may terminate with
                30 days' notice, or immediately for serious breach. In every case you retain the right to export your
                data during the grace period.</p>

                <h2>9. Governing law</h2>
                <p>These terms are governed by the laws of Nepal. Disputes will first be attempted to be resolved
                amicably; failing that, they fall under the jurisdiction of the courts of Nepal.</p>

                <h2>10. Changes & contact</h2>
                <p>If these terms change materially we will notify Schools by email at least 30 days before the change
                takes effect. Questions: <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>.</p>

                <p class="legal-switch">See also: <a href="{{ route('landing.privacy') }}">Privacy Policy</a></p>
            @endif

            </div>
        </div>
    </main>

    @include('central.partials.landing-footer')
</body>
</html>
