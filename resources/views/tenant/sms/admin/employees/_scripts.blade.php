<script>
    // ── Password show/hide toggle ────────────────────────────────────────
    function togglePwd(id, btn) {
        const input = document.getElementById(id);
        const icon  = btn.querySelector('i');
        input.type  = input.type === 'password' ? 'text' : 'password';
        icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    }

    // ── Profile picture preview ──────────────────────────────────────────
    function previewAvatar(input, previewId) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = e => document.getElementById(previewId).src = e.target.result;
            reader.readAsDataURL(input.files[0]);
        }
    }

    // ── Bank fields toggle ───────────────────────────────────────────────
    function toggleBankFields(checkbox) {
        const bankSection = document.getElementById('bankFields');
        if (checkbox.checked) {
            bankSection.style.display = 'none';
            // Remove required from all inputs inside bank section
            bankSection.querySelectorAll('input, select, textarea').forEach(el => {
                el.removeAttribute('required');
            });
        } else {
            bankSection.style.display = '';
        }
    }

    // Run on load in case skip_bank_details is already checked (edit mode)
    document.addEventListener('DOMContentLoaded', function () {
        const cb = document.getElementById('skip_bank_details');
        if (cb && cb.checked) {
            toggleBankFields(cb);
        }
    });

    // ── Employee address copy (same as permanent) ────────────────────────
    function empCopyAddress() {
        const isChecked = document.getElementById('emp_same_as_permanent').checked;
        if (isChecked) {
            const tempProv = document.getElementById('temp_province');
            tempProv.value = document.getElementById('perm_province').value;
            tempProv.dispatchEvent(new Event('change'));
            setTimeout(() => {
                const tempDist = document.getElementById('temp_district');
                tempDist.value = document.getElementById('perm_district').value;
                tempDist.dispatchEvent(new Event('change'));
                setTimeout(() => {
                    document.getElementById('temp_municipality').value =
                        document.getElementById('perm_municipality').value;
                    document.getElementById('temp_address').value =
                        document.getElementById('perm_address').value;
                    ['temp_province','temp_district','temp_municipality','temp_address'].forEach(id => {
                        const el = document.getElementById(id);
                        if (el) { el.tagName==='SELECT' ? el.setAttribute('disabled',true) : el.setAttribute('readonly',true); }
                    });
                }, 50);
            }, 50);
        } else {
            ['temp_province','temp_district','temp_municipality'].forEach(id => {
                const el = document.getElementById(id);
                if (el) { el.innerHTML='<option value="">Select '+id.replace('temp_','')+'</option>'; el.removeAttribute('disabled'); }
            });
            const a = document.getElementById('temp_address');
            if (a) { a.value=''; a.removeAttribute('readonly'); }
        }
    }

    // Re-enable disabled selects before form submit
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function () {
                ['temp_province','temp_district','temp_municipality'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.removeAttribute('disabled');
                });
            });
        }
    });
