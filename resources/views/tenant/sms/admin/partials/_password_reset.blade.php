{{--
    Reset-only password handler. Include once per page.

    Trigger any element with:
        data-reset-pw-url="{{ route('admin.students.reset-password', $id) }}"
        data-reset-pw-name="Student Name"

    It POSTs (CSRF) to the URL, then shows the freshly generated password ONCE in
    the modal. Nothing recoverable is stored — the original password can never be
    shown back, so there is no "reveal", only "reset".
--}}
<div class="modal fade" id="pwResetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-key-fill me-2 text-warning"></i>New Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2 text-muted small" id="pwResetWho"></p>
                <div class="input-group">
                    <input type="text" id="pwResetValue" class="form-control form-control-lg font-monospace fw-bold text-center" readonly>
                    <button class="btn btn-outline-primary" type="button" id="pwResetCopy" title="Copy"><i class="bi bi-clipboard"></i></button>
                </div>
                <div class="alert alert-warning mt-3 mb-0 small d-flex gap-2 align-items-start">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <span>This password is shown <strong>once</strong>. Copy and share it now — it cannot be retrieved later. Ask the user to change it after signing in.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Done</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const token = '{{ csrf_token() }}';
    let modal = null;

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-reset-pw-url]');
        if (!btn) return;
        e.preventDefault();

        const name = btn.dataset.resetPwName || 'this user';
        if (!window.confirm('Generate a new password for ' + name + '?\nThe current password will immediately stop working.')) return;

        const original = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        btn.style.pointerEvents = 'none';

        try {
            const res = await fetch(btn.dataset.resetPwUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            let data = {};
            try { data = await res.json(); } catch (_) {}
            if (!res.ok || !data.success) {
                throw new Error(data.message || (res.status === 403 ? 'You do not have permission to reset this password.' : 'Reset failed. Please try again.'));
            }
            document.getElementById('pwResetWho').textContent =
                (data.name || '') + (data.username ? '  ·  ' + data.username : '');
            document.getElementById('pwResetValue').value = data.password;
            modal = modal || new bootstrap.Modal(document.getElementById('pwResetModal'));
            modal.show();
        } catch (err) {
            window.alert(err.message || 'Could not reset the password.');
        } finally {
            btn.innerHTML = original;
            btn.style.pointerEvents = '';
        }
    });

    document.getElementById('pwResetCopy')?.addEventListener('click', () => {
        const input = document.getElementById('pwResetValue');
        input.select();
        if (navigator.clipboard) { navigator.clipboard.writeText(input.value); }
        else { document.execCommand('copy'); }
        const b = document.getElementById('pwResetCopy');
        b.innerHTML = '<i class="bi bi-check2"></i>';
        setTimeout(() => { b.innerHTML = '<i class="bi bi-clipboard"></i>'; }, 1500);
    });
})();
</script>
