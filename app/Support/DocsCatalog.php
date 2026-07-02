<?php

namespace App\Support;

/**
 * Public documentation catalogue — the guides shown on /docs.
 *
 * Guide content lives in resources/docs/{slug}.php (one file per guide,
 * returning ['intro' => …, 'sections' => […]]). This class holds the
 * metadata: which guides exist, how they group, and their order.
 *
 * Source of truth for the prose is the external documentation project
 * (Desktop/Shikshara/Documantation) — content here is transcribed from the
 * user-facing guides only; developer/deployment references stay internal.
 */
class DocsCatalog
{
    public static function categories(): array
    {
        return [
            'start' => ['label' => 'Start Here', 'icon' => 'bi-rocket-takeoff-fill', 'description' => 'From a fresh account to a running school — setup, the admin manual and quick answers.'],
            'roles' => ['label' => 'Roles & Access', 'icon' => 'bi-people-fill', 'description' => 'What teachers, students, parents, accountants and librarians each see and do.'],
            'academics' => ['label' => 'Academics', 'icon' => 'bi-mortarboard-fill', 'description' => 'Timetables, higher education programs and the quiz competition system.'],
            'finance' => ['label' => 'Finance', 'icon' => 'bi-cash-coin', 'description' => 'Student fees, office accounting and staff payroll — the money side, end to end.'],
            'ai' => ['label' => 'Communication & AI', 'icon' => 'bi-stars', 'description' => 'The AI Suite, and how notices, SMS, email and push notifications reach people.'],
            'modules' => ['label' => 'Modules', 'icon' => 'bi-puzzle-fill', 'description' => 'Library, transport, hostel, health and inventory — one guide per module.'],
        ];
    }

    /** Ordered guide metadata: slug => [title, icon, blurb, category, minutes]. */
    public static function guides(): array
    {
        return [
            'quick-start' => ['title' => 'Quick-Start & Onboarding', 'icon' => 'bi-rocket-takeoff', 'category' => 'start', 'minutes' => 8,
                'blurb' => 'A fresh account to a running school in a single sitting — setup checklist, add people, go live.'],
            'admin-manual' => ['title' => 'Administrator Manual', 'icon' => 'bi-person-gear', 'category' => 'start', 'minutes' => 15,
                'blurb' => 'The school admin\'s day-to-day reference: every core module and where to find it.'],
            'faq' => ['title' => 'FAQ & Troubleshooting', 'icon' => 'bi-question-circle-fill', 'category' => 'start', 'minutes' => 10,
                'blurb' => 'Quick answers to the questions schools actually ask, plus fixes for common hiccups.'],

            'role-guides' => ['title' => 'Role Guides', 'icon' => 'bi-people-fill', 'category' => 'roles', 'minutes' => 12,
                'blurb' => 'One short guide per role — teacher, student, parent, accountant and librarian.'],

            'timetable' => ['title' => 'Timetable Guide', 'icon' => 'bi-calendar2-week-fill', 'category' => 'academics', 'minutes' => 12,
                'blurb' => 'Period templates, clash-free building, substitutions, exchanges and workload.'],
            'higher-education' => ['title' => 'Higher Education Guide', 'icon' => 'bi-mortarboard-fill', 'category' => 'academics', 'minutes' => 10,
                'blurb' => 'Programs, semesters, batches, GPA and promotion for +2 and college level.'],
            'quiz' => ['title' => 'Quiz Competition System', 'icon' => 'bi-trophy-fill', 'category' => 'academics', 'minutes' => 10,
                'blurb' => 'The curated question bank, practice mode, competitions and leaderboards.'],

            'fee-management' => ['title' => 'Fee Management', 'icon' => 'bi-cash-coin', 'category' => 'finance', 'minutes' => 15,
                'blurb' => 'Fee structures, invoicing, receipts, discounts, online payments and reports.'],
            'office-accounting' => ['title' => 'Office Accounting', 'icon' => 'bi-bank', 'category' => 'finance', 'minutes' => 10,
                'blurb' => 'Vouchers, the general ledger, day book and the school\'s cash position.'],
            'payroll' => ['title' => 'Staff Payroll', 'icon' => 'bi-cash-stack', 'category' => 'finance', 'minutes' => 12,
                'blurb' => 'Salary templates, tax, leave and advances — run payroll and post to the ledger.'],

            'ai-suite' => ['title' => 'AI Suite User Guide', 'icon' => 'bi-stars', 'category' => 'ai', 'minutes' => 15,
                'blurb' => 'The Copilot, AI drafting tools, insights, Smart Triggers and the AI Inbox.'],
            'notifications' => ['title' => 'Notifications Guide', 'icon' => 'bi-bell-fill', 'category' => 'ai', 'minutes' => 12,
                'blurb' => 'How app, push, email and SMS notifications work, and who receives what.'],

            'library' => ['title' => 'Library Module', 'icon' => 'bi-book-fill', 'category' => 'modules', 'minutes' => 6,
                'blurb' => 'Catalogue, issue and return, renewals and fines.'],
            'transport' => ['title' => 'Transport Module', 'icon' => 'bi-bus-front-fill', 'category' => 'modules', 'minutes' => 6,
                'blurb' => 'Buses, routes, stops, student allotment and bus fees.'],
            'hostel' => ['title' => 'Hostel Module', 'icon' => 'bi-house-fill', 'category' => 'modules', 'minutes' => 6,
                'blurb' => 'Rooms, allotment, gate passes and violations.'],
            'health' => ['title' => 'Health Module', 'icon' => 'bi-heart-pulse-fill', 'category' => 'modules', 'minutes' => 5,
                'blurb' => 'Clinic visits, student health records and vaccinations.'],
            'inventory' => ['title' => 'Inventory Module', 'icon' => 'bi-box-seam', 'category' => 'modules', 'minutes' => 6,
                'blurb' => 'Stores, purchases, issues, sales and stock tracking.'],
        ];
    }

    /** Guides grouped by category, preserving order. */
    public static function grouped(): array
    {
        $grouped = [];
        foreach (self::guides() as $slug => $meta) {
            $grouped[$meta['category']][$slug] = $meta;
        }

        return $grouped;
    }

    /**
     * Full guide (metadata + content) or null if unknown / content missing.
     *
     * @return array{slug: string, title: string, icon: string, blurb: string, category: string, minutes: int, intro: string, sections: array}|null
     */
    public static function load(string $slug): ?array
    {
        $meta = self::guides()[$slug] ?? null;
        $path = resource_path("docs/{$slug}.php");
        if (! $meta || ! is_file($path)) {
            return null;
        }

        return array_merge($meta, require $path, ['slug' => $slug]);
    }

    /** [prevSlug|null, nextSlug|null] in catalogue order. */
    public static function neighbours(string $slug): array
    {
        $slugs = array_keys(self::guides());
        $i = array_search($slug, $slugs, true);
        if ($i === false) {
            return [null, null];
        }

        return [$slugs[$i - 1] ?? null, $slugs[$i + 1] ?? null];
    }
}
