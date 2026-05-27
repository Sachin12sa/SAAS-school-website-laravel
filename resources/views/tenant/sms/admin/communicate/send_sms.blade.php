@extends('tenant.sms.layouts.app')

@section('style')
    <x-communication.styles />
    <style>
        [x-cloak] { display: none !important; }

        /* ── Target selection cards ─────────────────────── */
        .target-card {
            cursor: pointer;
            border: 2px solid rgba(148, 163, 184, .28);
            border-radius: 12px;
            background: var(--comm-card);
            transition: border-color .15s, box-shadow .15s, background .15s;
            width: 100%;
        }
        .target-card:hover {
            border-color: rgba(15, 159, 143, .42);
            background: rgba(224, 242, 241, .55);
        }
        .target-card:has(input:checked) {
            border-color: #0f9f8f;
            background: rgba(15, 159, 143, .08);
            box-shadow: 0 0 0 3px rgba(15, 159, 143, .14);
        }
        .target-card input[type="radio"] {
            accent-color: #0f9f8f;
        }

        /* ── SMS character meter ────────────────────────── */
        .sms-meter {
            height: 6px;
            border-radius: 3px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .sms-meter-fill {
            height: 100%;
            transition: width .2s ease, background .2s ease;
        }

        /* ── Driver badge ───────────────────────────────── */
        .driver-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: .3rem .85rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .03em;
        }
        .driver-badge.log {
            background: #fef9c3;
            color: #854d0e;
            border: 1px solid #fde68a;
        }
        .driver-badge.live {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        /* ── AI pre-fill banner ─────────────────────────── */
        .ai-prefill-banner {
            background: linear-gradient(135deg, #f5f3ff, #eef2ff);
            border: 1.5px solid #c7d2fe;
            border-radius: 10px;
            padding: .75rem 1rem;
        }

        /* ── Panel body padding ─────────────────────────── */
        .ops-panel__body .panel-inner {
            padding: 1.25rem 1.5rem;
        }

        html.dark .target-card {
            background: rgba(17, 24, 39, .7);
            border-color: rgba(148, 163, 184, .18);
        }
        html.dark .target-card:has(input:checked) {
            background: rgba(15, 159, 143, .12);
        }
        html.dark .sms-meter {
            background: rgba(148, 163, 184, .22);
        }
        html.dark .ai-prefill-banner {
            background: rgba(99, 102, 241, .12);
            border-color: rgba(165, 180, 252, .3);
        }
    </style>
@endsection

@section('content')
<x-operations.page
    title="Send Bulk SMS"
    subtitle="Send a text message to employees, students, and parents — delivered in the background."
    icon="bi-chat-dots-fill">

    <x-slot name="actions">
        <a href="{{ url('admin/communicate/notice_board') }}" class="btn btn-outline-info btn-sm">
            <i class="bi bi-megaphone me-1"></i>Notice Board
        </a>
        <a href="{{ url('admin/communicate/send_email') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-envelope me-1"></i>Send Email
        </a>
        @canFeature('ai_sms')
        <a href="{{ route('admin.communicate.sms.ai.create') }}"
           class="btn btn-sm fw-semibold"
           style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;">
            <i class="bi bi-stars me-1"></i>Generate with AI
        </a>
        @endcanFeature
    </x-slot>

    <div class="comm-page">

        {{-- SMS driver badge --}}
        <div class="mb-4">
            @if($smsDriver === 'log')
                <span class="driver-badge log">
                    <i class="bi bi-bug-fill"></i>LOG Mode — SMS will only be written to the log file
                </span>
            @elseif($smsDriver === 'sparrow')
                <span class="driver-badge live">
                    <i class="bi bi-wifi"></i>Sparrow SMS — Live
                </span>
            @elseif($smsDriver === 'aakash')
                <span class="driver-badge live">
                    <i class="bi bi-wifi"></i>Aakash SMS — Live
                </span>
            @else
                <span class="driver-badge live">
                    <i class="bi bi-wifi"></i>{{ strtoupper($smsDriver) }} — Live
                </span>
            @endif
        </div>

        <x-alert />

        {{-- AI pre-fill banner --}}
        @if(session('ai_sms_draft'))
        <div class="ai-prefill-banner d-flex align-items-start gap-3 mb-4">
            <div style="background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:50%;width:32px;height:32px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi bi-stars text-white small"></i>
            </div>
            <div>
                <div class="fw-semibold" style="color:#4338ca;">AI-Generated SMS Ready</div>
                <div class="small text-muted">Your AI draft has been loaded into the message box. Select recipients and send.</div>
            </div>
        </div>
        @endif

        {{-- ── Compose Form ─────────────────────────────────────────────── --}}
        <form method="POST" action="{{ route('admin.communicate.bulk_sms') }}"
              x-data="smsComposer()" x-init="init()">
            @csrf

            <div class="row g-4">

                {{-- PANEL 1: Who receives this SMS? --}}
                <div class="col-12">
                    <x-operations.panel title="Who receives this SMS?" icon="bi-people-fill">
                        <div class="panel-inner">
                            <div class="row g-3 mb-3">
                                {{-- Everyone --}}
                                <div class="col-sm-6 col-lg-3">
                                    <label class="target-card d-flex align-items-center gap-3 p-3">
                                        <input type="radio" name="target" value="all" x-model="target"
                                               @checked(old('target', 'all') === 'all')>
                                        <div>
                                            <div class="fw-semibold">Everyone</div>
                                            <div class="small text-muted">All active users</div>
                                        </div>
                                    </label>
                                </div>

                                {{-- By Role --}}
                                <div class="col-sm-6 col-lg-3">
                                    <label class="target-card d-flex align-items-center gap-3 p-3">
                                        <input type="radio" name="target" value="user_type" x-model="target"
                                               @checked(old('target') === 'user_type')>
                                        <div>
                                            <div class="fw-semibold">By Role</div>
                                            <div class="small text-muted">Teachers / Students / Parents</div>
                                        </div>
                                    </label>
                                </div>

                                {{-- By Class --}}
                                <div class="col-sm-6 col-lg-3">
                                    <label class="target-card d-flex align-items-center gap-3 p-3">
                                        <input type="radio" name="target" value="class" x-model="target"
                                               @checked(old('target') === 'class')>
                                        <div>
                                            <div class="fw-semibold">By Class</div>
                                            <div class="small text-muted">All students in a class</div>
                                        </div>
                                    </label>
                                </div>

                                {{-- Specific People --}}
                                <div class="col-sm-6 col-lg-3">
                                    <label class="target-card d-flex align-items-center gap-3 p-3">
                                        <input type="radio" name="target" value="selected" x-model="target"
                                               @checked(old('target') === 'selected')>
                                        <div>
                                            <div class="fw-semibold">Specific People</div>
                                            <div class="small text-muted">Search and pick individuals</div>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Sub-filters --}}
                            <div x-show="target === 'user_type'" x-cloak class="mt-2">
                                <label class="form-label fw-semibold">Select Role</label>
                                <select name="user_type" class="form-select" style="max-width:260px;">
                                    @foreach($userTypes as $type => $label)
                                        <option value="{{ $type }}" @selected(old('user_type') == $type)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="target === 'class'" x-cloak class="mt-2">
                                <label class="form-label fw-semibold">Select Class</label>
                                <select name="class_id" class="form-select" style="max-width:280px;">
                                    <option value="">— Select Class —</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="target === 'selected'" x-cloak class="mt-2">
                                <label class="form-label fw-semibold">Search Users</label>
                                <select name="user_ids[]" class="form-select js-user-search" multiple style="width:100%;"></select>
                                <div class="form-text">Search by name — students, parents, teachers, employees.</div>
                            </div>
                        </div>
                    </x-operations.panel>
                </div>

                {{-- PANEL 2: Message --}}
                <div class="col-12">
                    <x-operations.panel title="Message" icon="bi-chat-text-fill">
                        <div class="panel-inner">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold mb-0">
                                    SMS Text <span class="text-danger">*</span>
                                    @if(session('ai_sms_draft'))
                                        <span class="badge ms-2" style="background:#e0e7ff;color:#4338ca;font-size:.7rem;">
                                            <i class="bi bi-stars me-1"></i>AI Generated
                                        </span>
                                    @endif
                                </label>
                                <span class="small fw-semibold"
                                      :class="charCount > 612 ? 'text-danger' : charCount > 160 ? 'text-warning' : 'text-success'">
                                    <span x-text="charCount"></span> / 612 chars
                                    &nbsp;·&nbsp; <span x-text="smsUnits"></span> SMS unit(s)
                                </span>
                            </div>

                            <textarea name="message" id="sms-text" rows="5"
                                class="form-control @error('message') is-invalid @enderror"
                                maxlength="612"
                                placeholder="Type your SMS message here…"
                                x-model="message"
                                >{{ old('message', session('ai_sms_draft', '')) }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="sms-meter mt-2">
                                <div class="sms-meter-fill"
                                     :style="'width:' + Math.min((charCount / 612) * 100, 100) + '%;background:' + (charCount > 612 ? '#dc2626' : charCount > 160 ? '#f59e0b' : '#10b981')">
                                </div>
                            </div>
                            <div class="form-text mt-1">
                                1 SMS = 160 chars (plain) · 2 SMS = 161–306 · 3 SMS = 307–459 · 4 SMS = 460–612
                            </div>
                        </div>
                    </x-operations.panel>
                </div>

                {{-- Send button --}}
                <div class="col-12">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <p class="text-muted small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Messages are dispatched in the background. Large batches may take a few minutes.
                        </p>
                        <button type="submit" class="btn btn-success px-5 py-2 fw-semibold"
                                x-bind:disabled="sending"
                                @click="sending = true">
                            <span x-show="!sending" class="d-flex align-items-center gap-2">
                                <i class="bi bi-send-fill"></i> Send SMS
                            </span>
                            <span x-show="sending" x-cloak class="d-flex align-items-center gap-2">
                                <span class="spinner-border spinner-border-sm"></span> Sending…
                            </span>
                        </button>
                    </div>
                </div>

            </div>
        </form>

        {{-- ── Recent SMS Sends ──────────────────────────────────────────── --}}
        @if($recentLogs->isNotEmpty())
        <div class="mt-5">
            <h6 class="fw-semibold mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-muted"></i> Recent Sends
            </h6>
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 comm-page">
                        <thead class="table-light">
                            <tr>
                                <th>Message</th>
                                <th>Sent To</th>
                                <th>Recipients</th>
                                <th>Driver</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentLogs as $log)
                            <tr>
                                <td style="max-width:260px;">
                                    <div class="text-truncate small fw-semibold" title="{{ $log->message }}">
                                        {{ $log->message }}
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">
                                        {{ $log->target_label }}
                                    </span>
                                </td>
                                <td class="fw-semibold">{{ number_format($log->recipient_count) }}</td>
                                <td>
                                    <span class="badge {{ $log->driver === 'log' ? 'bg-warning text-dark' : 'bg-success' }}">
                                        {{ strtoupper($log->driver) }}
                                    </span>
                                </td>
                                <td class="text-muted small">{{ $log->created_at->diffForHumans() }}</td>
                                <td>
                                    @php
                                        $statusClass = match($log->status) {
                                            'queued'    => 'bg-info text-dark',
                                            'failed'    => 'bg-danger',
                                            'completed' => 'bg-success',
                                            default     => 'bg-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $statusClass }}">
                                        {{ ucfirst($log->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

    </div>
</x-operations.page>
@endsection

@section('script')
<script>
function smsComposer() {
    return {
        target: '{{ old('target', 'all') }}',
        message: '',
        charCount: 0,
        smsUnits: 0,
        sending: false,

        init() {
            const ta = document.getElementById('sms-text');
            if (ta) {
                this.message = ta.value;
                this.updateCounter(ta.value);
            }

            this.$watch('message', val => {
                const ta = document.getElementById('sms-text');
                if (ta) ta.value = val;
                this.updateCounter(val);
            });

            // Reset sending state on validation error (page reload)
            this.sending = false;

            // Select2 for individual user search
            if (window.$ && $.fn.select2) {
                $('.js-user-search').select2({
                    ajax: {
                        url: "{{ route('admin.communicate.search_user') }}",
                        dataType: 'json',
                        delay: 250,
                        data: params => ({ search: params.term }),
                        processResults: r => ({ results: r }),
                        cache: true,
                    },
                    placeholder: 'Search users by name',
                    minimumInputLength: 2,
                    width: '100%',
                });
            }
        },

        updateCounter(text) {
            const len = text.length;
            this.charCount = len;
            // GSM-7 = 160 chars/SMS; if non-ASCII (UCS-2), 70 per SMS
            const hasSpecial = /[^\x00-\x7E]/.test(text);
            const single     = hasSpecial ? 70  : 160;
            const multi      = hasSpecial ? 67  : 153;
            this.smsUnits = len === 0 ? 0 : len <= single ? 1 : Math.ceil(len / multi);
        },
    };
}
</script>
@endsection
