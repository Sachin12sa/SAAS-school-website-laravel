@props([
    'exportUrl' => null,
    'print'     => true,
])

@if($exportUrl)
{{--
    Selection-aware export toolbar.
    Reads checked `.people-row-check` boxes from the nearest `.people-shell`.
    • 0 selected  → buttons are disabled with tooltip "Select students first"
    • 1+ selected → POST form submitted with ids[] + format
    • Print        → window.print() (always available; CSS hides non-content)
--}}
<div class="export-actions-wrap d-flex gap-2 flex-wrap align-items-center" data-export-url="{{ $exportUrl }}">

    {{-- Selection badge --}}
    <span class="export-sel-badge badge bg-secondary-subtle text-secondary border"
        style="font-size:.72rem;padding:5px 10px;border-radius:8px;display:none">
        <i class="bi bi-check2-square me-1"></i>
        <span class="export-sel-count">0</span> selected
    </span>

    <button type="button" class="btn btn-sm btn-outline-success px-3 export-btn"
        data-format="csv" disabled title="Select students first">
        <i class="bi bi-filetype-csv me-1"></i>CSV
    </button>
    <button type="button" class="btn btn-sm btn-outline-primary px-3 export-btn"
        data-format="excel" disabled title="Select students first">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel
    </button>
    <button type="button" class="btn btn-sm btn-outline-danger px-3 export-btn"
        data-format="pdf" disabled title="Select students first">
        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
    </button>
    @if($print)
    <button type="button" class="btn btn-sm btn-outline-secondary px-3 export-print-btn"
        disabled title="Select students first">
        <i class="bi bi-printer me-1"></i>Print
    </button>
    @endif

    {{-- Hidden POST form — populated by JS before submit --}}
    <form id="exportForm_{{ md5($exportUrl) }}" method="POST"
          action="{{ $exportUrl }}" target="_blank" style="display:none">
        @csrf
        <input type="hidden" name="format" class="export-format-field" value="csv">
        {{-- ids[] appended dynamically --}}
    </form>
</div>

@push('scripts')
<script>
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        const wrap = document.querySelector('.export-actions-wrap[data-export-url="{{ $exportUrl }}"]');
        if (!wrap) return;

        const form        = document.getElementById('exportForm_{{ md5($exportUrl) }}');
        const badge       = wrap.querySelector('.export-sel-badge');
        const countSpan   = wrap.querySelector('.export-sel-count');
        const exportBtns  = wrap.querySelectorAll('.export-btn');
        const printBtn    = wrap.querySelector('.export-print-btn');

        // Find the nearest people-shell (or document-wide)
        const getChecked = () =>
            [...document.querySelectorAll('.people-row-check:checked')].map(el => el.value);

        function syncButtons() {
            const ids = getChecked();
            const hasAny = ids.length > 0;

            exportBtns.forEach(btn => {
                btn.disabled = !hasAny;
                btn.title = hasAny
                    ? `Export ${ids.length} selected record(s) as ${btn.dataset.format.toUpperCase()}`
                    : 'Select at least one student first';
            });

            if (printBtn) {
                printBtn.disabled = !hasAny;
                printBtn.title = hasAny ? `Print ${ids.length} selected record(s)` : 'Select at least one student first';
            }

            if (hasAny) {
                countSpan.textContent = ids.length;
                badge.style.display = 'inline-flex';
            } else {
                badge.style.display = 'none';
            }
        }

        // Listen for checkbox changes across the whole document (delegated)
        document.addEventListener('change', function (e) {
            if (e.target.matches('.people-row-check, .people-master-check')) {
                syncButtons();
            }
        });

        // Export buttons
        exportBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                const ids = getChecked();
                if (!ids.length) return;

                // Remove previously appended id inputs
                form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());

                form.querySelector('.export-format-field').value = btn.dataset.format;
                ids.forEach(id => {
                    const input = document.createElement('input');
                    input.type  = 'hidden';
                    input.name  = 'ids[]';
                    input.value = id;
                    form.appendChild(input);
                });
                form.submit();
            });
        });

        // Print button — print only selected rows via CSS
        if (printBtn) {
            printBtn.addEventListener('click', function () {
                const ids = getChecked();
                if (!ids.length) return;
                // Highlight selected rows as "print-selected" and trigger print
                document.querySelectorAll('.people-table tbody tr').forEach(row => {
                    const cb = row.querySelector('.people-row-check');
                    if (cb && ids.includes(cb.value)) {
                        row.classList.add('print-selected');
                    } else {
                        row.classList.add('print-hide');
                    }
                });
                window.print();
                // Clean up after print dialog closes
                setTimeout(() => {
                    document.querySelectorAll('.print-selected, .print-hide').forEach(el => {
                        el.classList.remove('print-selected', 'print-hide');
                    });
                }, 2000);
            });
        }

        // Initial state
        syncButtons();
    });
})();
</script>
@endpush
@endif
