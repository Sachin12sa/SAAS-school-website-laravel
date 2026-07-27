<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Consistent JSON response wrapper for all API controllers.
 * Usage: return $this->success($data); | return $this->error('msg', 422);
 */
trait ApiResponse
{
    protected function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    protected function error(string $message, int $status = 400, mixed $errors = null): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /**
     * 500 handler that NEVER leaks internals to the client.
     * Logs the real exception (with file/line) for debugging, and returns the
     * raw detail only when app.debug is on (local/dev) — generic in production.
     */
    protected function serverError(\Throwable $e, string $message = 'Something went wrong. Please try again.'): JsonResponse
    {
        \Illuminate\Support\Facades\Log::error($message, [
            'exception' => $e->getMessage(),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
        ]);

        return $this->error(
            config('app.debug') ? $message . ': ' . $e->getMessage() : $message,
            500
        );
    }

    protected function paginated(mixed $resource, string $message = 'OK'): JsonResponse
    {
        return response()->json([
            'success'    => true,
            'message'    => $message,
            'data'       => $resource->items(),
            'pagination' => [
                'current_page' => $resource->currentPage(),
                'last_page'    => $resource->lastPage(),
                'per_page'     => $resource->perPage(),
                'total'        => $resource->total(),
                'has_more'     => $resource->hasMorePages(),
            ],
        ]);
    }
}
