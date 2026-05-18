<?php
namespace App\Http\Controllers\Tenant\SMS\Admin;
use App\Http\Controllers\Controller;
use App\Models\ApprovalWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class WorkflowBuilderController extends Controller
{
 public const TYPES=['admission_review'=>'Admission review','leave_approval'=>'Leave approval','purchase_approval'=>'Purchase approval','hostel_gate_pass'=>'Hostel gate pass','maintenance_request'=>'Maintenance request'];
 public function index(){return view('tenant.sms.admin.builders.workflows',['workflows'=>ApprovalWorkflow::latest()->get(),'types'=>self::TYPES]);}
 public function store(Request $request){ApprovalWorkflow::create($this->validated($request)+['created_by'=>auth()->id()]); return back()->with('success','Workflow created.');}
 public function update(Request $request, ApprovalWorkflow $workflow){$workflow->update($this->validated($request,$workflow)); return back()->with('success','Workflow updated.');}
 public function destroy(ApprovalWorkflow $workflow){$workflow->delete(); return back()->with('success','Workflow deleted.');}
 private function validated(Request $request, ?ApprovalWorkflow $workflow=null): array {
  $data=$request->validate(['name'=>'required|string|max:120','workflow_key'=>['required',Rule::in(array_keys(self::TYPES)),Rule::unique('approval_workflows','workflow_key')->ignore($workflow?->id)->where(fn($q)=>$q->where('tenant_id',tenant('id')))],'description'=>'nullable|string','steps_json'=>'required|string','is_active'=>'nullable|boolean']);
  $steps=json_decode($data['steps_json'],true); abort_unless(is_array($steps)&&count($steps)>0,422,'Add at least one workflow step.');
  $data['steps']=collect($steps)->map(fn($step,$i)=>['order'=>$i+1,'label'=>trim((string)($step['label']??'')),'role'=>Str::slug((string)($step['role']??''),'_'),'required'=>(bool)($step['required']??true)])->filter(fn($step)=>$step['label']&&$step['role'])->values()->all();
  abort_unless(count($data['steps'])>0,422,'Add at least one complete step.'); unset($data['steps_json']); $data['is_active']=$request->boolean('is_active'); return $data;
 }
}
