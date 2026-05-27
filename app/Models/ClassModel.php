<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class ClassModel extends Model
{
    use HasTenantScope;

    protected $table = 'classes';

    protected $fillable = ['tenant_id', 'home_classroom_id', 'name', 'status', 'is_delete', 'created_by'];

    /*──────────────────────────────────────────────────────────────────────────
     | RELATIONSHIPS
     ──────────────────────────────────────────────────────────────────────────*/

    /** Class → All Sections */
    public function sections()
    {
        return $this->hasMany(ClassSectionModel::class, 'class_id')
                    ->where('is_delete', 0)
                    ->orderBy('name', 'asc');
    }

    /** Class → Active Sections only */
    public function activeSections()
    {
        return $this->hasMany(ClassSectionModel::class, 'class_id')
                    ->where('status', 0)
                    ->where('is_delete', 0)
                    ->orderBy('name', 'asc');
    }

    public function homeClassroom()
    {
        return $this->belongsTo(Classroom::class, 'home_classroom_id');
    }

    /*──────────────────────────────────────────────────────────────────────────
     | STATIC QUERY METHODS
     ──────────────────────────────────────────────────────────────────────────*/

    public static function getNameSingle(string $name): ?self
    {
        return static::where('name', $name)->first();
    }

    public static function getSingle(int $id): ?self
    {
        return static::find($id);
    }

    /**
     * Paginated list with filters — for the admin list view.
     */
    public static function getRecord()
    {
        return static::select('classes.*', 'users.name as created_by_name')
            ->leftJoin('users', 'users.id', '=', 'classes.created_by')
            ->where('classes.is_delete', 0)
            ->when(request('name'), fn ($q) => $q->where('classes.name', 'like', '%' . request('name') . '%'))
            ->when(request('date'), fn ($q) => $q->whereDate('classes.created_at', request('date')))
            ->orderByDesc('classes.id')
            ->paginate(10);
    }

    /**
     * All active classes for dropdowns.
     * Eager-loads activeSections so forms can show a nested section picker.
     */
    public static function getClass()
    {
        return static::where('is_delete', 0)
            ->where('status', 0)
            ->orderBy('id', 'asc')
            ->with('activeSections')
            ->get();
    }

    /**
     * All non-deleted classes for section/subject management dropdowns.
     * Includes inactive classes so admins can still add sections to them.
     * This prevents the form dropdown from being empty when classes are
     * marked inactive (status=1) but not yet deleted.
     */
    public static function allForDropdown()
    {
        return static::where('is_delete', 0)
            ->orderBy('id', 'asc')
            ->get(['id', 'name', 'status']);
    }

    /**
     * Total active classes count — for dashboard.
     */
    public static function getTotalClass(): int
    {
        return static::where('is_delete', 0)->where('status', 0)->count();
    }
}
