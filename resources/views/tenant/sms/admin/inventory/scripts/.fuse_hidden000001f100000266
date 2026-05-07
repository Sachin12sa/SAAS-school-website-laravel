<script>
document.addEventListener('DOMContentLoaded', function () {
    const designation = document.getElementById('designationSelect');
    const person = document.getElementById('personSelect');
    const endpoint = @json(route('admin.inventory.users-by-designation'));

    designation?.addEventListener('change', async function () {
        person.innerHTML = '<option value="">Loading...</option>';
        if (!this.value) {
            person.innerHTML = '<option value="">First select designation</option>';
            return;
        }
        const response = await fetch(`${endpoint}?designation_id=${this.value}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const rows = await response.json();
        person.innerHTML = '<option value="">Select user</option>';
        rows.forEach(row => {
            const option = document.createElement('option');
            option.value = row.id;
            option.textContent = row.email ? `${row.name} (${row.email})` : row.name;
            person.appendChild(option);
        });
        if (!rows.length) {
            person.innerHTML = '<option value="">No user found for this designation</option>';
        }
    });
});
</script>
