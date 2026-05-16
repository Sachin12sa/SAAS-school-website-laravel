@php
    $tenant = tenant();
    $user = auth()->user();
    $workspaces = collect(config('workspaces', []))->map(function ($workspace, $key) use ($tenant, $user) {
        $featureKey  = $workspace['feature'] ?? null;
        $featureKeys = $workspace['features'] ?? ($featureKey ? [$featureKey] : []);
        $permission  = $workspace['permission'] ?? null;
        $permissions = $workspace['permissions'] ?? ($permission ? [$permission] : []);
        $hasFeature  = empty($featureKeys) || ! $tenant
            || collect($featureKeys)->contains(fn ($f) => $tenant->hasFeature($f));
        $hasPermission = $key === 'school'
            || empty($permissions)
            || ! $user
            || $user->user_type == 1
            || collect($permissions)->contains(fn ($permissionKey) => $user->canAccess($permissionKey));
        $routeName = $workspace['route'] ?? null;
        if ($key === 'school' && $user?->user_type == 2 && \Illuminate\Support\Facades\Route::has('sms.employee.dashboard')) {
            $routeName = 'sms.employee.dashboard';
        }
        $routeExists = $routeName && \Illuminate\Support\Facades\Route::has($routeName);

        return [
            'key' => $key,
            'label' => $workspace['label'] ?? $key,
            'short_label' => $workspace['short_label'] ?? ($workspace['label'] ?? $key),
            'feature' => $featureKeys,
            'permission' => $permissions,
            'icon' => $workspace['icon'] ?? 'bi-grid',
            'accent' => $workspace['accent'] ?? '#0d9488',
            'url' => $routeExists ? route($routeName) : '#',
            'available' => $hasFeature && $hasPermission && $routeExists,
            'locked_reason' => ! $hasFeature ? 'Locked by plan' : (! $hasPermission ? 'No permission' : 'Unavailable'),
            'active' => collect($workspace['match'] ?? [])->contains(fn ($pattern) => request()->is($pattern)),
        ];
    });

    $activeWorkspace = $workspaces->firstWhere('active', true) ?? $workspaces->firstWhere('key', 'school') ?? $workspaces->first();
@endphp

@once
    <style>
        .workspace-launcher-btn {
            min-width: 126px;
            height: 38px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 12px;
            border: 1px solid rgba(55, 48, 163, .15);
            background: rgba(255, 255, 255, .72);
            color: #172033;
            font-size: .78rem;
            font-weight: 700;
            white-space: nowrap;
            box-shadow: 0 1px 0 rgba(255, 255, 255, .55), 0 8px 22px rgba(15, 23, 42, .06);
            transition: background .15s, border-color .15s, transform .1s;
        }

        .workspace-launcher-btn:hover {
            background: rgba(255, 255, 255, .92);
            border-color: rgba(13, 148, 136, .28);
            transform: translateY(-1px);
        }

        .workspace-launcher-btn .bi-grid-3x3-gap-fill {
            color: var(--brand-teal);
        }

        html.dark .workspace-launcher-btn {
            background: rgba(255, 255, 255, .06);
            border-color: rgba(255, 255, 255, .12);
            color: rgba(255, 255, 255, .86);
            box-shadow: none;
        }

        html.dark .workspace-launcher-btn:hover {
            background: rgba(255, 255, 255, .10);
            border-color: rgba(6, 182, 212, .24);
        }

        .workspace-menu {
            width: 360px;
            padding: 10px !important;
        }

        .workspace-menu-title {
            padding: 8px 8px 10px;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .07em;
            text-transform: uppercase;
            color: #64748b;
        }

        html.dark .workspace-menu-title {
            color: rgba(255, 255, 255, .55);
        }

        .workspace-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .workspace-item {
            min-height: 74px;
            border-radius: 12px;
            border: 1px solid rgba(15, 23, 42, .08);
            background: rgba(255, 255, 255, .64);
            color: #111827;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px;
            text-decoration: none;
            transition: transform .12s, border-color .12s, background .12s;
        }

        .workspace-item:hover {
            transform: translateY(-1px);
            background: rgba(255, 255, 255, .92);
            border-color: rgba(13, 148, 136, .22);
            color: #0f172a;
        }

        html.dark .workspace-item {
            background: rgba(255, 255, 255, .055);
            border-color: rgba(255, 255, 255, .09);
            color: rgba(255, 255, 255, .86);
        }

        html.dark .workspace-item:hover {
            background: rgba(255, 255, 255, .095);
            color: #fff;
        }

        .workspace-item.is-active {
            border-color: color-mix(in srgb, var(--ws-accent) 42%, transparent);
            background: color-mix(in srgb, var(--ws-accent) 12%, rgba(255,255,255,.72));
        }

        html.dark .workspace-item.is-active {
            background: color-mix(in srgb, var(--ws-accent) 18%, rgba(255,255,255,.04));
        }

        .workspace-item.is-locked {
            opacity: .52;
            cursor: not-allowed;
        }

        .workspace-item-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--ws-accent);
            background: color-mix(in srgb, var(--ws-accent) 13%, transparent);
            flex-shrink: 0;
        }

        .workspace-item-text {
            min-width: 0;
        }

        .workspace-item-label {
            display: block;
            font-size: .84rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .workspace-item-state {
            display: block;
            margin-top: 3px;
            font-size: .68rem;
            font-weight: 700;
            color: #64748b;
        }

        html.dark .workspace-item-state {
            color: rgba(255, 255, 255, .48);
        }

        @media (max-width: 767.98px) {
            .workspace-launcher-btn {
                width: 38px;
                min-width: 38px;
                padding: 0;
            }

            .workspace-launcher-btn span,
            .workspace-launcher-btn .bi-chevron-down {
                display: none;
            }

            .workspace-menu {
                width: min(330px, calc(100vw - 20px));
            }
        }
    </style>
@endonce

<li class="nav-item dropdown">
    <button class="workspace-launcher-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Switch workspace">
        <i class="bi bi-grid-3x3-gap-fill"></i>
        <span>{{ $activeWorkspace['short_label'] ?? 'Workspace' }}</span>
        <i class="bi bi-chevron-down" style="font-size:.65rem;opacity:.65;"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end nav-dropdown-panel workspace-menu">
        <div class="workspace-menu-title">Workspaces</div>
        <div class="workspace-grid">
            @foreach ($workspaces as $workspace)
                @if ($workspace['available'])
                    <a href="{{ $workspace['url'] }}"
                        class="workspace-item {{ $workspace['active'] ? 'is-active' : '' }}"
                        style="--ws-accent: {{ $workspace['accent'] }};">
                        <span class="workspace-item-icon"><i class="bi {{ $workspace['icon'] }}"></i></span>
                        <span class="workspace-item-text">
                            <span class="workspace-item-label">{{ $workspace['label'] }}</span>
                            <span class="workspace-item-state">{{ $workspace['active'] ? 'Current' : 'Open' }}</span>
                        </span>
                    </a>
                @else
                    <span class="workspace-item is-locked" style="--ws-accent: {{ $workspace['accent'] }};"
                        title="{{ $workspace['locked_reason'] }}">
                        <span class="workspace-item-icon"><i class="bi {{ $workspace['icon'] }}"></i></span>
                        <span class="workspace-item-text">
                            <span class="workspace-item-label">{{ $workspace['label'] }}</span>
                            <span class="workspace-item-state">{{ $workspace['locked_reason'] }}</span>
                        </span>
                    </span>
                @endif
            @endforeach
        </div>
    </div>
</li>
