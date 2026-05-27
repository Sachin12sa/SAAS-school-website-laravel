<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusAllotment;
use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransportApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/transport/my-bus
     * Student  → their own bus allotment.
     * Parent   → bus allotment for each child.
     * Employee → their own allotment (if any).
     */
    public function myBus(Request $request): JsonResponse
    {
        $user = $request->user();
        $type = (int) $user->user_type;

        if ($type === 3) {
            // Student
            return $this->success(['bus' => $this->allotmentForStudent($user->id)]);
        }

        if ($type === 4) {
            // Parent — all children
            $children = User::getMyStudent($user->id);
            $data = $children->map(fn ($child) => [
                'student_id'   => $child->id,
                'student_name' => trim($child->name . ' ' . ($child->last_name ?? '')),
                'bus'          => $this->allotmentForStudent($child->id),
            ]);
            return $this->success(['children' => $data]);
        }

        // Employee — check if they have an allotment
        return $this->success(['bus' => $this->allotmentForStudent($user->id)]);
    }

    /**
     * GET /api/v1/transport/routes
     * Admin / principal: all routes with stops + student counts.
     * Teacher: just the route list (read-only).
     */
    public function routes(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        try {
            $routes = BusRoute::with(['stops' => fn ($q) => $q->orderBy('stop_order')])
                ->where('status', 1)
                ->orderBy('route_name')
                ->get();

            $data = $routes->map(function ($route) {
                $studentCount = BusAllotment::where('bus_route_id', $route->id)
                    ->where('status', 1)
                    ->count();

                // Try to find the bus assigned to this route
                $bus = BusAllotment::where('bus_route_id', $route->id)
                    ->where('status', 1)
                    ->with('bus')
                    ->first()?->bus;

                return [
                    'id'            => $route->id,
                    'route_name'    => $route->route_name,
                    'start_point'   => $route->start_point,
                    'end_point'     => $route->end_point,
                    'monthly_fee'   => (float) ($route->monthly_fee ?? 0),
                    'student_count' => $studentCount,
                    'bus_number'    => $bus?->bus_number,
                    'driver_name'   => $bus?->driver_name,
                    'driver_phone'  => $bus?->driver_phone,
                    'stops'         => $route->stops->map(fn ($s) => [
                        'id'          => $s->id,
                        'stop_name'   => $s->stop_name,
                        'stop_order'  => $s->stop_order,
                        'pickup_time' => $s->pickup_time,
                        'drop_time'   => $s->drop_time,
                    ]),
                ];
            });

            return $this->success([
                'routes'        => $data,
                'total_routes'  => $routes->count(),
                'total_students'=> BusAllotment::where('status', 1)->count(),
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to load routes: ' . $e->getMessage(), 500);
        }
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function allotmentForStudent(int $studentId): ?array
    {
        $allotment = BusAllotment::with(['bus', 'route.stops', 'stop'])
            ->where('student_id', $studentId)
            ->where('status', 1)
            ->latest()
            ->first();

        if (! $allotment) {
            return null;
        }

        $bus   = $allotment->bus;
        $route = $allotment->route;
        $stop  = $allotment->stop;

        // Student's specific stop pickup/drop time
        $pickupTime = $stop?->pickup_time;
        $dropTime   = $stop?->drop_time;

        return [
            'allotment_id'    => $allotment->id,
            'bus_number'      => $bus?->bus_number,
            'bus_model'       => $bus?->model,
            'bus_capacity'    => $bus?->capacity,
            'driver_name'     => $bus?->driver_name,
            'driver_phone'    => $bus?->driver_phone,
            'conductor_name'  => $bus?->conductor_name,
            'conductor_phone' => $bus?->conductor_phone,
            'route_id'        => $route?->id,
            'route_name'      => $route?->route_name,
            'start_point'     => $route?->start_point,
            'end_point'       => $route?->end_point,
            'monthly_fee'     => (float) ($route?->monthly_fee ?? 0),
            'my_stop'         => $stop?->stop_name,
            'pickup_time'     => $pickupTime,
            'drop_time'       => $dropTime,
            'all_stops'       => $route?->stops->map(fn ($s) => [
                'stop_name'   => $s->stop_name,
                'stop_order'  => $s->stop_order,
                'pickup_time' => $s->pickup_time,
                'drop_time'   => $s->drop_time,
            ]) ?? [],
        ];
    }
}
