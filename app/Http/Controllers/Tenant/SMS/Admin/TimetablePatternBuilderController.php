<?php
namespace App\Http\Controllers\Tenant\SMS\Admin;
use App\Http\Controllers\Controller;
use App\Models\TimetablePattern;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class TimetablePatternBuilderController extends Controller
{
 public function index(){return view('tenant.sms.admin.builders.timetable_patterns',['patterns'=>TimetablePattern::latest()->get()]);}
 public function store(Request $request){TimetablePattern::create($this->validated($request)+['created_by'=>auth()->id()]); return back()->with('success','Timetable pattern created.');}
 public function update(Request $request, TimetablePattern $pattern){$pattern->update($this->validated($request)); return back()->with('success','Timetable pattern updated.');}
 public function destroy(TimetablePattern $pattern){$pattern->delete(); return back()->with('success','Timetable pattern deleted.');}
 private function validated(Request $request): array {
  $data=$request->validate(['name'=>'required|string|max:120','day_type'=>['required',Rule::in(['normal','friday','half_day','exam'])],'description'=>'nullable|string','slots_json'=>'required|string','is_active'=>'nullable|boolean']);
  $slots=json_decode($data['slots_json'],true); abort_unless(is_array($slots)&&count($slots)>0,422,'Add at least one slot.');
  $data['slots']=collect($slots)->map(fn($slot)=>['name'=>trim((string)($slot['name']??'')),'start_time'=>$slot['start_time']??'','end_time'=>$slot['end_time']??'','is_break'=>(bool)($slot['is_break']??false)])->filter(fn($slot)=>$slot['name']&&$slot['start_time']&&$slot['end_time'])->values()->all();
  abort_unless(count($data['slots'])>0,422,'Add at least one complete slot.'); unset($data['slots_json']); $data['is_active']=$request->boolean('is_active'); return $data;
 }
}
