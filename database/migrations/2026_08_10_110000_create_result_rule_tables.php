<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment Engine V2 — the result configuration objects.
 *
 * V2 spec §4 is explicit: "Do not overload one Result Type field with all these
 * responsibilities." Seven independent objects answer seven different questions,
 * so a school can combine any grading system with any calculation method and
 * any (or no) pass rule:
 *
 *   Assessment Type      what is being conducted   (already built)
 *   Calculation Profile  how inputs are combined
 *   Grading System       how a value maps to a grade   (extends grade_scales)
 *   Pass Rule            is there a threshold, and what is it
 *   GPA Rule             how GPA/CGPA is computed
 *   Ranking Rule         who is ranked and how
 *   Remark Rule          how remarks are produced
 *
 * Pass/Fail, GPA and Ranking are each INDEPENDENTLY optional — a school may
 * record marks only, or grades without GPA, or GPA without ranking.
 *
 * Security notes:
 *  - every table is tenant-scoped (tenant_id + HasTenantScope on the model)
 *  - grade_scales gains a version chain and a lock, so a grading system that has
 *    produced a finalized result can never be silently edited; edits must create
 *    a new version and historical results stay reproducible (V2 §7 determinism)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Grading system versioning (extends the existing grade_scales) ────
        // Build on what works: GradingService already reads grade_scales +
        // marks_grades, so we version in place rather than forking a new table.
        Schema::table('grade_scales', function (Blueprint $table) {
            if (! Schema::hasColumn('grade_scales', 'version')) {
                $table->unsignedSmallInteger('version')->default(1)->after('description');
            }
            if (! Schema::hasColumn('grade_scales', 'status')) {
                // draft | active | archived
                $table->string('status', 20)->default('active')->after('version')->index();
            }
            if (! Schema::hasColumn('grade_scales', 'parent_scale_id')) {
                // Links a new version back to the scale it superseded.
                $table->unsignedBigInteger('parent_scale_id')->nullable()->after('status');
            }
            if (! Schema::hasColumn('grade_scales', 'locked_at')) {
                // Set the moment this scale is used by a finalized result.
                // Once set, bands are immutable — enforced in the model.
                $table->dateTime('locked_at')->nullable()->after('parent_scale_id');
            }
        });

        // ── Calculation Profile — how inputs are combined ────────────────────
        Schema::create('calculation_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('description')->nullable();

            // simple | weighted | credit_weighted | gpa | cgpa | aggregate
            // | combined | framework | evaluation | custom
            $table->string('method', 30)->default('simple');

            // none | half_up | half_down | ceil | floor
            $table->string('rounding', 20)->default('half_up');
            $table->unsignedTinyInteger('decimals')->default(2);

            // Method-specific parameters only (e.g. weighted component splits).
            // Core academic facts stay in columns — this is not a settings bag.
            $table->json('config')->nullable();

            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'method'], 'cpr_tenant_method_idx');
        });

        // ── Pass Rule — optional by design ──────────────────────────────────
        Schema::create('pass_rules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('description')->nullable();

            // false = the school records marks/grades with no pass concept at
            // all. This is a hard requirement, not a convenience.
            $table->boolean('is_enabled')->default(true);

            // How the conditions combine: all | any
            $table->string('logic', 10)->default('all');

            // NG (not graded) is a status value, NOT automatically a fail —
            // this decides what it means for this rule.
            $table->string('ng_treatment', 20)->default('ignore'); // ignore | fail | incomplete

            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // One condition in a pass rule's tree.
        Schema::create('pass_conditions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('pass_rule_id');

            // total | theory | practical | internal | component | subject
            $table->string('target', 20)->default('total');
            // When target = component, which component type it applies to.
            $table->string('component_type', 30)->nullable();

            $table->string('comparator', 5)->default('gte');      // gte | gt
            $table->string('value_type', 10)->default('marks');   // marks | percent
            $table->decimal('value', 6, 2)->default(0);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'pass_rule_id'], 'pcd_tenant_rule_idx');
        });

        // ── GPA Rule — optional ─────────────────────────────────────────────
        Schema::create('gpa_rules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');

            $table->boolean('is_enabled')->default(true);
            // simple | credit_weighted | cgpa
            $table->string('methodology', 30)->default('simple');
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->boolean('include_optional_subjects')->default(true);

            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // ── Ranking Rule — optional, and four independent dimensions ────────
        Schema::create('ranking_rules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');

            // Universities commonly do not rank at all.
            $table->boolean('is_enabled')->default(true);

            // Population: who is ranked against whom.
            $table->string('population', 20)->default('class'); // section|class|program|institution
            // Metric: what is ranked on.
            $table->string('metric', 20)->default('percentage'); // percentage|total|gpa
            // Tie policy: standard = 1,1,3 (what V1 actually produces, kept
            // as the default); dense = 1,1,2; ordinal = 1,2,3.
            $table->string('tie_policy', 20)->default('standard'); // standard|dense|ordinal

            // Eligibility — who takes part at all.
            $table->boolean('include_failed')->default(true);
            $table->boolean('include_absent')->default(false);
            $table->boolean('include_withheld')->default(false);

            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // ── Remark Rule ─────────────────────────────────────────────────────
        Schema::create('remark_rules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');

            // none | automatic | manual | both
            $table->string('mode', 20)->default('none');
            // What an automatic remark is derived from.
            $table->string('source', 30)->default('grade_band'); // grade_band|percentage|achievement_level|attendance|trend

            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remark_rules');
        Schema::dropIfExists('ranking_rules');
        Schema::dropIfExists('gpa_rules');
        Schema::dropIfExists('pass_conditions');
        Schema::dropIfExists('pass_rules');
        Schema::dropIfExists('calculation_profiles');

        Schema::table('grade_scales', function (Blueprint $table) {
            foreach (['locked_at', 'parent_scale_id', 'status', 'version'] as $col) {
                if (Schema::hasColumn('grade_scales', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
