<?php
namespace App\Models;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
class ApprovalWorkflow extends Model
{
 use HasTenantScope;
 protected $fillable=['tenant_id','name','workflow_key','description','steps','is_active','created_by'];
 protected function casts(): array { return ['steps'=>'array','is_active'=>'boolean']; }
}
