@if(session('success'))
    <div class="alert mb-3 d-flex align-items-center gap-2 rounded-3"
         style="background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#15803d;">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert mb-3 d-flex align-items-center gap-2 rounded-3"
         style="background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#b91c1c;">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
    </div>
@endif
@if($errors->any())
    <div class="alert mb-3 rounded-3"
         style="background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#b91c1c;">
        <div class="d-flex align-items-center gap-2 fw-semibold mb-1">
            <i class="bi bi-exclamation-triangle-fill"></i> Please fix the following:
        </div>
        <ul class="mb-0 ps-4 small">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
