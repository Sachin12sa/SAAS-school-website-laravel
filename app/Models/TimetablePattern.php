<?php
namespace App\Models;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
class TimetablePattern extends Model
{
 use HasTenantScope;
 protected $fillable=['tenant_id','name','day_type','description','slots','is_active','created_by'];
 protected function casts(): array { return ['slots'=>'array','is_active'=>'boolean']; }
}
