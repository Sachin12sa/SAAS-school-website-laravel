<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CmsProgram;
use App\Models\Event;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Http\Response;

/**
 * sitemap.xml + robots.txt for a school's public website.
 *
 * Registered OUTSIDE the `website.published` group on purpose. That middleware
 * answers HTTP 200 with a branded placeholder when a school hasn't published
 * yet, so routing these through it would hand crawlers an HTML page in place of
 * XML. Serving them here lets an unpublished school return `Disallow: /`
 * instead — the placeholder should never be indexed.
 *
 * Only URLs that are genuinely reachable are emitted; the publish scopes below
 * mirror the ones the public controllers use, so the sitemap can't advertise a
 * page that would 404.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        abort_unless($this->websiteIsLive(), 404);

        $urls = collect();

        // ── Static pages ────────────────────────────────────────────────────
        $urls->push($this->url(route('tenant.home'), '1.0', 'weekly'));

        foreach ([
            'news.index'        => 'daily',
            'events.index'      => 'daily',
            'teachers.index'    => 'monthly',
            'testimonials.index'=> 'monthly',
            'gallery.index'     => 'weekly',
            'academics.landing' => 'monthly',
            'calendar.index'    => 'weekly',
            'admissions'        => 'weekly',
            'contact'           => 'monthly',
        ] as $name => $freq) {
            $urls->push($this->url(route($name), '0.8', $freq));
        }

        // CMS shortcut pages — emitted via their canonical short URL (/about),
        // never also via the /{slug} catch-all, which would duplicate them.
        $shortcuts = ['about', 'faq', 'campus'];

        foreach ($shortcuts as $slug) {
            if (Page::visible()->where('slug', $slug)->exists()) {
                $urls->push($this->url(route($slug), '0.7', 'monthly'));
            }
        }

        // ── Dynamic content ─────────────────────────────────────────────────
        Page::visible()
            ->whereNotIn('slug', $shortcuts)
            ->get(['slug', 'updated_at'])
            ->each(fn ($page) => $urls->push(
                $this->url(route('page.show', $page->slug), '0.6', 'monthly', $page->updated_at)
            ));

        NewsPost::published()
            ->get(['slug', 'updated_at'])
            ->each(fn ($post) => $urls->push(
                $this->url(route('news.show', $post->slug), '0.7', 'monthly', $post->updated_at)
            ));

        // Every event is reachable by slug publicly (EventController@show applies
        // no status filter), so all of them belong in the sitemap.
        Event::query()
            ->whereNotNull('slug')
            ->get(['slug', 'updated_at'])
            ->each(fn ($event) => $urls->push(
                $this->url(route('events.show', $event->slug), '0.6', 'monthly', $event->updated_at)
            ));

        CmsProgram::published()
            ->get(['slug', 'updated_at'])
            ->each(fn ($program) => $urls->push(
                $this->url(route('academics.program', $program->slug), '0.7', 'monthly', $program->updated_at)
            ));

        return response()
            ->view('tenant.sitemap', ['urls' => $urls->unique('loc')->values()])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $body = $this->websiteIsLive()
            ? "User-agent: *\nAllow: /\nDisallow: /login\nDisallow: /admin\nDisallow: /admit-card\nDisallow: /exam-results\nDisallow: /certificates\n\nSitemap: " . url('/sitemap.xml') . "\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }

    /**
     * Mirrors EnsureWebsitePublished: the plan must include `website` and the
     * admin must have switched the front end on.
     */
    private function websiteIsLive(): bool
    {
        $tenant = tenant();

        return $tenant
            && $tenant->hasFeature('website')
            && SiteSetting::get('cms_frontend', 'disabled') === 'enabled';
    }

    private function url(string $loc, string $priority, string $changefreq, $lastmod = null): array
    {
        return [
            'loc'        => $loc,
            'priority'   => $priority,
            'changefreq' => $changefreq,
            'lastmod'    => $lastmod?->toAtomString(),
        ];
    }
}
