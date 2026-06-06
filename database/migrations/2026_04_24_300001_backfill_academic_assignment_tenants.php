<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('class_subjects') && Schema::hasColumn('class_subjects', 'tenant_id')) {
            DB::table('class_subjects')
                ->where(fn ($query) => $query->whereNull('tenant_id')->orWhere('tenant_id', ''))
                ->update([
                    'tenant_id' => DB::raw('(SELECT classes.tenant_id FROM classes WHERE classes.id = class_subjects.class_id)'),
                ]);
        }

        if (Schema::hasTable('class_subject_timetables') && Schema::hasColumn('class_subject_timetables', 'tenant_id')) {
            DB::table('class_subject_timetables')
                ->where(fn ($query) => $query->whereNull('tenant_id')->orWhere('tenant_id', ''))
                ->update([
                    'tenant_id' => DB::raw('(SELECT classes.tenant_id FROM classes WHERE classes.id = class_subject_timetables.class_id)'),
                ]);
        }
    }

    public function down(): void
    {
        //
    }
};
