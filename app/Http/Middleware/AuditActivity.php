<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * AuditActivity Middleware
 *
 * Records download/export/print activity AFTER the response is sent.
 * Attach via route middleware: Route::middleware('audit:export,students')
 *
 * Parameters (comma-separated after 'audit:'):
 *   $action      — ActivityLog::ACTION_* constant value
 *   $subjectType — the data subject (students, employees, etc.)
 *
 * Usage examples:
 *   ->middleware('audit:export,students')
 *   ->middleware('audit:print,id_card')
 *   ->middleware('audit:view_sensitive,students')
 */
class AuditActivity
{
    public function handle(Request $request, Closure $next, string $action = 'export', string $subjectType = 'unknown'): Response
    {
        $response = $next($request);

        // Only audit successful responses (2xx or 3xx redirects)
        if ($response->getStatusCode() < 400) {
            $format = $request->get('format', $request->get('type', ''));
            $count  = null;

            // Try to extract a useful count from query params
            if ($request->has('class_id') || $request->has('exam_id')) {
                // Can't easily count here — log route context instead
            }

            $description = $this->buildDescription($action, $subjectType, $format, $request);

            ActivityLog::record(
                action:      $action,
                subjectType: $subjectType,
                description: $description,
                extra: array_filter([
                    'format'    => $format ?: null,
                    'filters'   => $request->only(['class_id', 'section_id', 'session_id', 'status', 'date_from', 'date_to', 'exam_id']),
                    'url'       => $request->url(),
                ])
            );
        }

        return $response;
    }

    private function buildDescription(string $action, string $subjectType, string $format, Request $request): string
    {
        $user  = auth()->user();
        $name  = $user ? trim(($user->name ?? '') . ' ' . ($user->last_name ?? '')) : 'Unknown';
        $fmt   = strtoupper($format ?: 'file');
        $subj  = ucwords(str_replace('_', ' ', $subjectType));

        return match ($action) {
            'export'         => "{$name} exported {$subj} data as {$fmt}",
            'download'       => "{$name} downloaded {$subj}",
            'print'          => "{$name} printed {$subj}",
            'view_sensitive' => "{$name} viewed sensitive {$subj} data",
            'import'         => "{$name} imported {$subj} data",
            default          => "{$name} performed {$action} on {$subj}",
        };
    }
}
