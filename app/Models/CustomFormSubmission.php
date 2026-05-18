<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CustomFormSubmission extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id','custom_form_id','submitted_by','payload','submitted_at'];

    protected function casts(): array
    {
        return ['payload'=>'array','submitted_at'=>'datetime'];
    }

    public function form()
    {
        return $this->belongsTo(CustomForm::class, 'custom_form_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
