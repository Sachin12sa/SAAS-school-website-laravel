<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The assessment types a school actually uses, in its own words.
 *
 * The type list was a PHP enum: twelve entries, the same twelve for every
 * school, unrenameable and unhideable. A school that calls a unit test a
 * "Class Test" had to live with our word for it, one that never runs a Viva
 * still had Viva in the dropdown, and one that wanted "Monthly Test" as a
 * distinct thing could not have it without a code change.
 *
 * **What this table does and does not decide.** It owns the label, whether a
 * type is offered, and the order it appears in — everything a school should be
 * able to change without a developer. It does NOT own behaviour. Whether a type
 * captures ratings instead of marks, folds other assessments, or carries credit
 * hours is decided by real code paths, so every row names the ENGINE it runs on
 * (`handler`), and a school inventing "Monthly Test" picks an existing engine
 * rather than inventing one.
 *
 * That division is the whole point. A table that owned behaviour would need a
 * rules engine nobody asked for; a table that owned nothing would be
 * decoration. This one owns exactly the part a school is qualified to change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_types', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // The engine. Always one of AssessmentType's cases — validated in
            // the model, because a row naming an engine that does not exist
            // would be an assessment nothing could calculate.
            $table->string('handler', 40);

            // The school's own word for it.
            $table->string('label', 80);
            $table->string('description', 255)->nullable();

            // Hidden rather than deleted: a type that has been used by a past
            // assessment must keep its label, or three years of history start
            // reading "Subject #4".
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            // Built-ins may be renamed and hidden but not deleted — deleting
            // the row an old assessment points at is how a label goes missing.
            $table->boolean('is_system')->default(false);

            $table->timestamps();

            $table->unique(['tenant_id', 'label'], 'atp_unique_label');
            $table->index(['tenant_id', 'is_active', 'sort_order'], 'atp_list_idx');
        });

        Schema::table('assessments', function (Blueprint $table) {
            if (! Schema::hasColumn('assessments', 'assessment_type_id')) {
                // Nullable: `type` remains the engine and the source of truth
                // for behaviour. This only says which configured row was
                // chosen, so the screen can show the school's own word.
                $table->unsignedBigInteger('assessment_type_id')->nullable()->after('type');
            }
        });

        $this->seedFromEnum();
    }

    /**
     * Give every existing school the built-in list, so nothing changes for
     * anyone until they choose to change it.
     */
    private function seedFromEnum(): void
    {
        $tenants = DB::table('tenants')->pluck('id');
        $now     = now();
        $order   = 0;
        $rows    = [];

        foreach (\App\Enums\AssessmentType::cases() as $case) {
            $order += 10;

            foreach ($tenants as $tenantId) {
                $rows[] = [
                    'tenant_id'   => $tenantId,
                    'handler'     => $case->value,
                    'label'       => $case->label(),
                    'is_active'   => true,
                    'is_system'   => true,
                    'sort_order'  => $order,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('assessment_types')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            if (Schema::hasColumn('assessments', 'assessment_type_id')) {
                $table->dropColumn('assessment_type_id');
            }
        });

        Schema::dropIfExists('assessment_types');
    }
};
