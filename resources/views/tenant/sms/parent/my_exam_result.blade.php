@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center mb-4">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:46px;height:46px;font-size:1.4rem;">
                                <i class="bi bi-award-fill"></i>
                            </div>
                            <div>
                                <h4 class="mb-0 fw-semibold text-dark">Exam Results</h4>
                                <span class="text-muted small">
                                    <i class="bi bi-person me-1"></i>
                                    <strong>{{ $getStudent->name }} {{ $getStudent->last_name }}</strong>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 text-end">
                        <a href="{{ route('sms.parent.children') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i>Back
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                {{-- Shared with the student portal: a guardian and a child
                     looking at the same exam must see the same thing. --}}
                @include('tenant.sms.partials.family_result_cards', ['records' => $getRecord])

            </div>
        </div>
    </main>
@endsection
