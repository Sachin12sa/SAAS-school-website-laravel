<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('staff_leave_categories')
            ->whereNull('designation_id')
            ->orderBy('id')
            ->chunkById(100, function ($categories) {
                foreach ($categories as $category) {
                    $designation = DB::table('designations')
                        ->where('tenant_id', $category->tenant_id)
                        ->where('name', $category->role)
                        ->first();

                    if ($designation) {
                        DB::table('staff_leave_categories')
                            ->where('id', $category->id)
                            ->update(['designation_id' => $designation->id]);
                    }
                }
            });
    }

    public function down(): void
    {
        DB::table('staff_leave_categories')->update(['designation_id' => null]);
    }
};
