@php($initialFields = old('fields_json', json_encode($form->fields ?? [['label'=>'Full Name','key'=>'full_name','type'=>'text','required'=>true,'placeholder'=>'','options'=>[]]], JSON_UNESCAPED_SLASHES)))
<div class="row g-3">
    <div class="col-md-4"><label class="form-label">Form name</label><input name="name" class="form-control" value="{{ old('name',$form->name ?? '') }}" required></div>
    <div class="col-md-3"><label class="form-label">Slug</label><input name="slug" class="form-control" value="{{ old('slug',$form->slug ?? '') }}" placeholder="auto-generated"></div>
    <div class="col-md-3"><label class="form-label">Purpose</label><select name="purpose" class="form-select">@foreach($purposes as $value=>$label)<option value="{{ $value }}" @selected(old('purpose',$form->purpose ?? 'general')===$value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-2 d-flex align-items-end"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active',$form->is_active ?? true))> Active</label></div>
    <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2">{{ old('description',$form->description ?? '') }}</textarea></div>
</div>
<hr>
<div class="d-flex justify-content-between align-items-center mb-3"><div><h5 class="mb-1">Fields</h5><small class="text-muted">Add the questions this form should collect.</small></div><button class="btn btn-outline-primary" type="button" id="addField">Add Field</button></div>
<div id="fieldRows" class="d-grid gap-3"></div>
<input type="hidden" name="fields_json" id="fieldsJson" value='{{ $initialFields }}'>
@push('scripts')
<script>
(()=>{
const types=@json($fieldTypes); const holder=document.getElementById('fieldRows'); const hidden=document.getElementById('fieldsJson');
let fields=[]; try{fields=JSON.parse(hidden.value||'[]')}catch(e){fields=[]}
function esc(v=''){return String(v).replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;')}
function render(){holder.innerHTML=''; fields.forEach((f,i)=>{const options=(f.options||[]).join('\n'); holder.insertAdjacentHTML('beforeend',`<div class="card"><div class="card-body row g-2 align-items-end"><div class="col-md-3"><label class="form-label">Label</label><input class="form-control" data-k="label" data-i="${i}" value="${esc(f.label)}"></div><div class="col-md-2"><label class="form-label">Key</label><input class="form-control" data-k="key" data-i="${i}" value="${esc(f.key||'')}"></div><div class="col-md-2"><label class="form-label">Type</label><select class="form-select" data-k="type" data-i="${i}">${Object.entries(types).map(([v,l])=>`<option value="${v}" ${f.type===v?'selected':''}>${l}</option>`).join('')}</select></div><div class="col-md-2"><label class="form-label">Placeholder</label><input class="form-control" data-k="placeholder" data-i="${i}" value="${esc(f.placeholder||'')}"></div><div class="col-md-2"><label class="form-label">Options</label><textarea class="form-control" rows="1" data-k="options_text" data-i="${i}" placeholder="One per line">${esc(options)}</textarea></div><div class="col-md-1"><label class="form-check mb-2"><input class="form-check-input" type="checkbox" data-k="required" data-i="${i}" ${f.required?'checked':''}> Req.</label><button class="btn btn-outline-danger btn-sm" type="button" data-remove="${i}">Remove</button></div></div></div>`)}); sync()}
function sync(){hidden.value=JSON.stringify(fields.map(f=>({...f,options:(f.options_text??(f.options||[]).join('\n')).split('\n').map(v=>v.trim()).filter(Boolean)})).map(({options_text,...f})=>f))}
holder.addEventListener('input',e=>{const i=+e.target.dataset.i,k=e.target.dataset.k;if(!k)return; fields[i][k]=k==='required'?e.target.checked:e.target.value; sync()});
holder.addEventListener('change',e=>{const i=+e.target.dataset.i,k=e.target.dataset.k;if(!k)return; fields[i][k]=k==='required'?e.target.checked:e.target.value; sync()});
holder.addEventListener('click',e=>{if(e.target.dataset.remove!==undefined){fields.splice(+e.target.dataset.remove,1);render()}});
document.getElementById('addField').addEventListener('click',()=>{fields.push({label:'New field',key:'',type:'text',required:false,placeholder:'',options:[]});render()}); render();
})();
</script>
@endpush
