@php $adm=$sections['admission']??[]; $fld=$sections['fields_setting']??[]; $opt=$sections['options']??[]; @endphp

<div id="adm-tabs">
    <div class="tabs">
        <span class="tab-item" data-tab="adm_adm"    onclick="showTab('adm-tabs','adm_adm')">Admission</span>
        <span class="tab-item" data-tab="adm_fields" onclick="showTab('adm-tabs','adm_fields')">Fields Setting</span>
        <span class="tab-item" data-tab="adm_opts"   onclick="showTab('adm-tabs','adm_opts')">Options</span>
    </div>

    {{-- Admission --}}
    <div id="tab-adm_adm" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['admission','admission']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Title <span class="req">*</span></label><input type="text" name="title" class="form-control" value="{{ $adm['title']??'Make An Online Admission' }}" required></div>
                <div class="form-row-label"><label>Description</label><textarea name="description" class="form-control" rows="5">{{ $adm['description']??'' }}</textarea></div>
                <div class="form-row-label"><label>Terms Conditions Title</label><input type="text" name="terms_title" class="form-control" value="{{ $adm['terms_title']??'Terms And Conditions' }}"></div>
                <div class="form-row-label"><label>Terms Conditions Description</label><textarea name="terms_description" class="form-control" rows="7">{{ $adm['terms_description']??'' }}</textarea></div>
                <div class="form-row-label">
                    <label>Admission Application Form <span class="req">*</span></label>
                    <div>
                        @if(!empty($adm['admission_form']))
                            <div style="padding:8px;background:var(--bg-input);border-radius:3px;font-size:11px;color:var(--text-muted);margin-bottom:8px;">
                                <i class="fas fa-file-pdf" style="color:var(--red);"></i> {{ basename($adm['admission_form']) }}
                            </div>
                        @endif
                        <label class="img-upload-box" style="cursor:pointer;max-width:280px;" onclick="this.querySelector('input').click()">
                            <span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                            <span class="upload-text">Drag and drop a file here or click</span>
                            <input type="file" name="admission_form" accept=".pdf,.doc,.docx">
                        </label>
                    </div>
                </div>

                {{-- Online Admission Fees --}}
                <div style="margin-top:14px;">
                    <div class="widget-header" style="margin-bottom:10px;"><i class="fas fa-border-all"></i> Online Admission Fee</div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Status</th><th>Class</th><th>Amount</th><th style="width:40px;"></th></tr></thead>
                            <tbody id="fee-rows">
                                @php $fees = $adm['fees'] ?? [['status'=>'Pay','class'=>'','amount'=>'']]; @endphp
                                @foreach($fees as $fi => $fee)
                                <tr>
                                    <td>
                                        <div class="form-select-wrap" style="max-width:120px;">
                                            <select name="fees[{{ $fi }}][status]" class="form-control" style="font-size:11px;padding:4px 8px;">
                                                <option value="Pay" {{ ($fee['status']??'Pay')==='Pay'?'selected':'' }}>Pay</option>
                                                <option value="Free" {{ ($fee['status']??'')==='Free'?'selected':'' }}>Free</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td><input type="text" name="fees[{{ $fi }}][class]" class="form-control" style="font-size:11px;padding:4px 8px;" value="{{ $fee['class']??'' }}" placeholder="Class name"></td>
                                    <td><input type="number" name="fees[{{ $fi }}][amount]" class="form-control" style="font-size:11px;padding:4px 8px;max-width:100px;" value="{{ $fee['amount']??'' }}" placeholder="Amount"></td>
                                    <td><button type="button" class="action-btn danger" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div style="padding:8px 12px;">
                            <button type="button" class="btn btn-outline" onclick="addFeeRow()" style="font-size:11px;padding:4px 12px;"><i class="fas fa-plus" style="margin-right:4px;"></i>Add Row</button>
                        </div>
                    </div>
                </div>

                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    {{-- Fields Setting --}}
    <div id="tab-adm_fields" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['admission','fields_setting']) }}">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body" style="padding:0;">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Fields Name</th>
                                <th style="width:100px;text-align:center;">
                                    <label style="display:flex;align-items:center;gap:5px;justify-content:center;cursor:pointer;">
                                        <input type="checkbox" id="active-all" onchange="toggleAll('active')"> Active
                                    </label>
                                </th>
                                <th style="width:100px;text-align:center;">
                                    <label style="display:flex;align-items:center;gap:5px;justify-content:center;cursor:pointer;">
                                        <input type="checkbox" id="req-all" onchange="toggleAll('required')"> Required
                                    </label>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                            $admFields = ['Last Name','Gender','Birthday','Admission Date','Category','Section','Religion','Caste','Blood Group','Mother Tongue','Present Address','Permanent Address','City','State','Student Email','Student Mobile No','Student Photo','Previous School Details','Guardian Name','Guardian Relation','Father Name','Mother Name','Guardian Occupation','Guardian Income','Guardian Education','Guardian Email','Guardian Mobile No','Guardian Address','Guardian Photo','Upload Documents','Guardian City','Guardian State'];
                            $activeFields   = $fld['active']   ?? [];
                            $requiredFields = $fld['required'] ?? [];
                            @endphp
                            @foreach($admFields as $fi => $fname)
                            <tr>
                                <td>
                                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                                        <i class="fas fa-circle-dot" style="font-size:9px;color:var(--red);"></i>
                                        {{ $fname }}
                                    </label>
                                </td>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="active[]" value="{{ $fname }}"
                                           class="active-cb" style="accent-color:var(--red);"
                                           {{ in_array($fname, $activeFields) || empty($activeFields) ? 'checked' : '' }}>
                                </td>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="required[]" value="{{ $fname }}"
                                           class="req-cb" style="accent-color:var(--red);"
                                           {{ in_array($fname, $requiredFields) ? 'checked' : '' }}>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="save-row" style="padding:14px;"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>

    {{-- Options --}}
    <div id="tab-adm_opts" class="tab-content">
        <form method="POST" action="{{ route('admin.frontend.page-section.save',['admission','options']) }}" enctype="multipart/form-data">
            @csrf
            <div class="card" style="margin-top:14px;"><div class="card-body">
                <div class="form-row-label"><label>Page Title <span class="req">*</span></label><input type="text" name="page_title" class="form-control" value="{{ $opt['page_title']??'Admission' }}"></div>
                <div class="form-row-label"><label>Banner Photo <span class="req">*</span></label>
                    <div>
                        @if(!empty($opt['banner_photo']))<img src="{{ asset('storage/'.$opt['banner_photo']) }}" style="max-height:70px;margin-bottom:8px;width:100%;max-width:380px;object-fit:cover;">@endif
                        <label class="img-upload-box" style="cursor:pointer;max-width:380px;height:90px;" onclick="this.querySelector('input').click()"><span class="upload-icon"><i class="fas fa-cloud-arrow-up"></i></span><span class="upload-text">Upload banner</span><input type="file" name="banner_photo" accept="image/*" onchange="previewInBox(this)"></label>
                    </div>
                </div>
                <div class="form-row-label"><label>Meta Keyword</label><input type="text" name="meta_keyword" class="form-control" value="{{ $opt['meta_keyword']??'' }}"></div>
                <div class="form-row-label"><label>Meta Description</label><textarea name="meta_description" class="form-control" rows="3">{{ $opt['meta_description']??'' }}</textarea></div>
                <div class="save-row"><button type="submit" class="btn btn-save"><i class="fas fa-circle-plus btn-icon"></i> Save</button></div>
            </div></div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded',()=>showTab('adm-tabs','adm_adm'));

function toggleAll(type) {
    const cbs = document.querySelectorAll('.' + type + '-cb');
    const master = document.getElementById(type === 'active' ? 'active-all' : 'req-all');
    cbs.forEach(cb => cb.checked = master.checked);
}

let feeIdx = {{ count($adm['fees'] ?? [['x']]) }};
function addFeeRow() {
    const tbody = document.getElementById('fee-rows');
    const i = feeIdx++;
    const tr = document.createElement('tr');
    tr.innerHTML = `<td><div class="form-select-wrap" style="max-width:120px;"><select name="fees[${i}][status]" class="form-control" style="font-size:11px;padding:4px 8px;"><option>Pay</option><option>Free</option></select></div></td><td><input type="text" name="fees[${i}][class]" class="form-control" style="font-size:11px;padding:4px 8px;" placeholder="Class name"></td><td><input type="number" name="fees[${i}][amount]" class="form-control" style="font-size:11px;padding:4px 8px;max-width:100px;" placeholder="Amount"></td><td><button type="button" class="action-btn danger" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button></td>`;
    tbody.appendChild(tr);
}
</script>
@include('tenant.admin.frontend.page-section.pages._preview_script')
