<script>
if(typeof previewInBox === 'undefined'){
function previewInBox(input) {
    const file = input.files[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const box = input.closest('label');
        const nm = input.name;
        box.innerHTML = '<img src="'+e.target.result+'" style="max-height:80px;width:100%;object-fit:cover;border-radius:2px;">' +
            '<input type="file" name="'+nm+'" accept="image/*" onchange="previewInBox(this)" style="display:none">';
    };
    reader.readAsDataURL(file);
}
}
</script>
