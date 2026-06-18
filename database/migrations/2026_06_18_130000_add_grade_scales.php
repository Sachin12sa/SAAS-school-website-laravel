<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Grade scale "sets" — a named scale owns its own grade bands, so a school can
 * run different scales per exam (e.g. NEB school vs college vs primary).
 *
 * - grade_scales: the named sets.
 * - marks_grades.grade_scale_id: which set a band belongs to.
 * - exams.grade_scale_id: which set an exam grades against (null = tenant default).
 *
 * Existing flat bands are migrated into a per-tenant "Default Scale".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('grade_scales')) {
            Schema::create('grade_scales', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable()->index();
                $table->string('name', 100);
                $table->boolean('is_default')->default(false);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('marks_grades') && ! Schema::hasColumn('marks_grades', 'grade_scale_id')) {
            Schema::table('marks_grades', function (Blueprint $table) {
                $table->unsignedBigInteger('grade_scale_id')->nullable()->after('id')->index();
            });
        }

        if (Schema::hasTable('exams') && ! Schema::hasColumn('exams', 'grade_scale_id')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->unsignedBigInteger('grade_scale_id')->nullable()->after('grading_system')->index();
            });
        }

        // Migrate existing flat bands into a per-tenant "Default Scale".
        if (Schema::hasTable('marks_grades') && Schema::hasColumn('marks_grades', 'grade_scale_id')) {
            $tenantIds = DB::table('marks_grades')
                ->whereNull('grade_scale_id')
                ->select('tenant_id')
                ->distinct()
                ->pluck('tenant_id');

            foreach ($tenantIds as $tid) {
                // Reuse an existing default scale for this tenant if one exists.
                $scaleId = DB::table('grade_scales')
                    ->where('tenant_id', $tid)
                    ->where('is_default', true)
                    ->value('id');

                if (! $scaleId) {
                    $scaleId = DB::table('grade_scales')->insertGetId([
                        'tenant_id'  => $tid,
                        'name'       => 'Default Scale',
                        'is_default' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('marks_grades')
                    ->where('tenant_id', $tid)
                    ->whereNull('grade_scale_id')
                    ->update(['grade_scale_id' => $scaleId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'grade_scale_id')) {
            Schema::table('exams', fn (Blueprint $t) => $t->dropColumn('grade_scale_id'));
        }
        if (Schema::hasTable('marks_grades') && Schema::hasColumn('marks_grades', 'grade_scale_id')) {
            Schema::table('marks_grades', fn (Blueprint $t) => $t->dropColumn('grade_scale_id'));
        }
        Schema::dropIfExists('grade_scales');
    }
};
