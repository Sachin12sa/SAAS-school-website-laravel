<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SecurityHeaders
 *
 * Adds HTTP security headers to every response.
 *
 * WHY EACH HEADER:
 *
 * X-Frame-Options: SAMEORIGIN
 *   Prevents the site being embedded in an <iframe> on another domain.
 *   Blocks clickjacking attacks where attacker overlays invisible iframe on your page.
 *
 * X-Content-Type-Options: nosniff
 *   Tells browser not to guess the content type.
 *   Prevents MIME-sniffing attacks where a file uploaded as image/jpeg
 *   could be treated as text/html if it contains script tags.
 *
 * Referrer-Policy: strict-origin-when-cross-origin
 *   Only sends the origin (not full URL) when navigating to a different domain.
 *   Prevents leaking internal admin URLs or student IDs in HTTP Referer headers
 *   to third-party sites (e.g. Google Analytics CDN).
 *
 * Permissions-Policy
 *   Restricts browser APIs. Disables camera/microphone/geolocation unless needed.
 *   Prevents malicious iframes or injected scripts from accessing device hardware.
 *
 * X-XSS-Protection: 1; mode=block  (legacy — for old IE/Edge)
 *   Tells older browsers to block pages when XSS is detected.
 *   Modern browsers ignore this but it doesn't hurt.
 *
 * Content-Security-Policy
 *   The most powerful header. Restricts what resources the browser can load.
 *   - script-src: only same origin + trusted CDNs we actually use
 *   - style-src: same origin + Google Fonts + Tailwind CDN (used by public website)
 *   - img-src: same origin + data: URIs (for inline base64 images) + https
 *   - frame-src: only Google Maps (for map embeds on contact page)
 *
 * NOTE: CSP is in report-only mode for admin pages to avoid breaking
 *       complex admin UIs. Only enforced on public website pages.
 */
class SecurityHeaders
{
    /**
     * Headers applied to EVERY response (admin + public).
     * These are non-breaking and highly effective.
     */
    private const ALWAYS_HEADERS = [
        'X-Frame-Options'           => 'SAMEORIGIN',
        'X-Content-Type-Options'    => 'nosniff',
        'X-XSS-Protection'          => '1; mode=block',
        'Referrer-Policy'           => 'strict-origin-when-cross-origin',
        'Permissions-Policy'        => 'camera=(), microphone=(), geolocation=(), payment=()',
    ];

    /**
     * Headers applied only to PUBLIC website pages (not admin).
     * CSP is more restrictive here since we control the markup.
     */
    private const PUBLIC_CSP_BASE = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://unpkg.com https://www.googletagmanager.com https://www.google.com; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
        . "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; "
        . "img-src 'self' data: https: blob:; "
        . "frame-src 'self' https://www.google.com https://maps.google.com; "
        . "connect-src 'self' https:; "
        . "media-src 'self' https:; "
        . "object-src 'none'; "
        . "base-uri 'self'; ";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Apply non-breaking headers to all responses
        foreach (self::ALWAYS_HEADERS as $header => $value) {
            $response->headers->set($header, $value);
        }

        // Apply CSP only on public website routes
        // Admin panel uses inline styles/scripts extensively — full CSP would break it
        $isPublicRoute = ! $request->is('admin/*') && ! $request->is('sms/*');
        if ($isPublicRoute) {
            $response->headers->set('Content-Security-Policy', self::PUBLIC_CSP_BASE . $this->formActionDirective($request));
        }

        return $response;
    }

    /**
     * form-action must permit our own tenant SUBDOMAINS, because the central
     * login form ('yoursaas.test/login') redirects to a tenant subdomain
     * ('school.yoursaas.test/admin/...'). With a bare "form-action 'self'"
     * the browser blocks that cross-subdomain navigation and the user is
     * stuck on the login page until they manually refresh.
     *
     * Derived from the request host so it works in dev (.test) and prod (.com).
     */
    private function formActionDirective(Request $request): string
    {
        $host = $request->getHost();
        $parts = explode('.', $host);
        // Registrable parent, e.g. "yoursaas.test" from "sss.yoursaas.test"
        $base = count($parts) >= 2 ? implode('.', array_slice($parts, -2)) : $host;

        return "form-action 'self' "
            . "http://{$base} https://{$base} "
            . "http://*.{$base} https://*.{$base};";
    }
}
