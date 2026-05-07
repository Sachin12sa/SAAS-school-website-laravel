<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = document.getElementById('{{ $prefix }}Rows');
    const addBtn = document.getElementById('add{{ ucfirst($prefix) }}Row');
    const netInput = document.getElementById('{{ $prefix }}Net');
    let index = rows ? rows.querySelectorAll('.inventory-item-row').length : 0;

    function recalc() {
        let net = 0;
        rows.querySelectorAll('.inventory-item-row').forEach(row => {
            const price = parseFloat(row.querySelector('.inv-price')?.value || 0);
            const qty = parseFloat(row.querySelector('.inv-qty')?.value || 0);
            const discount = parseFloat(row.querySelector('.inv-discount')?.value || 0);
            const total = Math.max((price * qty) - discount, 0);
            row.querySelector('.inv-total').value = total.toFixed(2);
            net += total;
        });
        if (netInput) netInput.value = net.toFixed(2);
    }

    rows?.addEventListener('input', recalc);
    rows?.addEventListener('change', function (event) {
        if (event.target.classList.contains('inv-product')) {
            const opt = event.target.selectedOptions[0];
            const price = opt?.dataset?.{{ $priceKey }} || 0;
            event.target.closest('.inventory-item-row').querySelector('.inv-price').value = price;
        }
        recalc();
    });
    rows?.addEventListener('click', function (event) {
        const btn = event.target.closest('.inv-remove');
        if (!btn) return;
        if (rows.querySelectorAll('.inventory-item-row').length > 1) {
            btn.closest('.inventory-item-row').remove();
            recalc();
        }
    });
    addBtn?.addEventListener('click', function () {
        const clone = rows.querySelector('.inventory-item-row').cloneNode(true);
        clone.querySelectorAll('input, select').forEach(el => {
            el.name = el.name.replace(/items\[\d+\]/, `items[${index}]`);
            if (el.tagName === 'SELECT') el.selectedIndex = 0;
            else el.value = el.classList.contains('inv-qty') ? '1' : (el.classList.contains('inv-total') ? '0.00' : '0');
        });
        rows.appendChild(clone);
        index++;
        recalc();
    });
    recalc();
});
</script>
