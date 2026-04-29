@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page
        title="Health"
        subtitle="Health records, medical notes, and student wellness tools will live here."
        icon="bi-heart-pulse"
    >
        <x-operations.panel title="Health Workspace" icon="bi-heart-pulse">
            <div class="p-4">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="ops-icon" style="width:52px;height:52px;">
                        <i class="bi bi-heart-pulse"></i>
                    </div>
                    <div>
                        <h5 class="mb-1">Ready for setup</h5>
                        <p class="mb-0 text-muted">
                            The workspace route and subscription gate are active. You can add health modules here later without changing the launcher.
                        </p>
                    </div>
                </div>
            </div>
        </x-operations.panel>
    </x-operations.page>
@endsection
