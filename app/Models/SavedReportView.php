<?php
namespace App\Models;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
class SavedReportView extends Model
{
    use HasTenantScope;
    protected $fillable=['tenant_id','user_id','report_key','name','filters','visible_columns','chart_type'];
    protected function casts(): array { return ['filters'=>'array','visible_columns'=>'array']; }
    public function user(){ return $this->belongsTo(User::class); }
}
