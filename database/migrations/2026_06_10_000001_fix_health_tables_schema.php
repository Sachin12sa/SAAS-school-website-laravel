<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Repairs the four Health-module tables on databases where
 * 2026_05_18_150000_create_missing_tables created them with a schema that
 * never matched the models (user_id/reason/diagnosis instead of
 * person_id/complaint/vitals…). The models and HealthService are the source
 * of truth; create_missing_tables has been corrected for fresh installs,
 * and this migration rebuilds any already-created wrong-schema table.
 *
 * Wrong-schema detection is by signature column:
 *   clinic_visits / vaccination_records  → missing person_id
 *   staff_health_records                 → missing staff_id
 *   student_health_records               → missing bmi
 *
 * Empty tables are dropped and recreated. Tables containing rows are
 * renamed to <name>_legacy so no data is ever destroyed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_health_records') && ! Schema::hasColumn('staff_health_records', 'staff_id')) {
            $this->rebuild('staff_health_records', function () {
                Schema::create('staff_health_records', function (Blueprint $table) {
                    $table->id();
                    $table->string('tenant_id')->index();
                    $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
                    $table->string('blood_group', 10)->nullable();
                    $table->decimal('height', 6, 2)->nullable();
                    $table->decimal('weight', 6, 2)->nullable();
                    $table->decimal('bmi', 5, 2)->nullable();
                    $table->string('vision_left', 20)->nullable();
                    $table->string('vision_right', 20)->nullable();
                    $table->string('allergies', 255)->nullable();
                    $table->string('chronic_conditions', 255)->nullable();
                    $table->string('physical_disability', 255)->nullable();
                    $table->string('emergency_contact_name', 120)->nullable();
                    $table->string('emergency_contact_phone', 30)->nullable();
                    $table->string('emergency_contact_relation', 50)->nullable();
                    $table->text('notes')->nullable();
                    $table->unsignedBigInteger('examined_by')->nullable();
                    $table->date('examined_date')->nullable();
                    $table->unsignedBigInteger('created_by')->nullable();
                    $table->timestamps();

                    $table->unique(['tenant_id', 'staff_id']);
                    $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
                });
            });
        }

        if (Schema::hasTable('student_health_records') && ! Schema::hasColumn('student_health_records', 'bmi')) {
            $this->rebuild('student_health_records', function () {
                Schema::create('student_health_records', function (Blueprint $table) {
                    $table->id();
                    $table->string('tenant_id')->index();
                    $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                    $table->unsignedBigInteger('academic_session_id')->nullable();
                    $table->string('blood_group', 10)->nullable();
                    $table->decimal('height', 6, 2)->nullable();
                    $table->decimal('weight', 6, 2)->nullable();
                    $table->decimal('bmi', 5, 2)->nullable();
                    $table->string('vision_left', 20)->nullable();
                    $table->string('vision_right', 20)->nullable();
                    $table->string('hearing_left', 20)->nullable();
                    $table->string('hearing_right', 20)->nullable();
                    $table->string('dental_status', 100)->nullable();
                    $table->string('allergies', 255)->nullable();
                    $table->string('chronic_conditions', 255)->nullable();
                    $table->string('physical_disability', 255)->nullable();
                    $table->string('emergency_contact_name', 120)->nullable();
                    $table->string('emergency_contact_phone', 30)->nullable();
                    $table->string('emergency_contact_relation', 50)->nullable();
                    $table->text('notes')->nullable();
                    $table->unsignedBigInteger('examined_by')->nullable();
                    $table->date('examined_date')->nullable();
                    $table->unsignedBigInteger('created_by')->nullable();
                    $table->timestamps();

                    $table->unique(['tenant_id', 'student_id']);
                    $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
                });
            });
        }

        if (Schema::hasTable('clinic_visits') && ! Schema::hasColumn('clinic_visits', 'person_id')) {
            $this->rebuild('clinic_visits', function () {
                Schema::create('clinic_visits', function (Blueprint $table) {
                    $table->id();
                    $table->string('tenant_id')->index();
                    $table->foreignId('person_id')->constrained('users')->cascadeOnDelete();
                    $table->enum('person_type', ['student', 'staff'])->default('student');
                    $table->date('visit_date');
                    $table->time('visit_time')->nullable();
                    $table->string('complaint', 255)->nullable();
                    $table->decimal('temperature', 4, 1)->nullable();
                    $table->unsignedSmallInteger('pulse')->nullable();
                    $table->string('blood_pressure', 20)->nullable();
                    // vital_alert columns normally come from 2026_05_31_700001,
                    // included here because this rebuild runs after it
                    $table->boolean('vital_alert')->default(false);
                    $table->string('vital_alert_note', 255)->nullable();
                    $table->text('treatment_given')->nullable();
                    $table->text('medicines_given')->nullable();
                    $table->boolean('rest_given')->default(false);
                    $table->boolean('referred')->default(false);
                    $table->string('referred_to', 150)->nullable();
                    $table->date('follow_up_date')->nullable();
                    $table->text('follow_up_notes')->nullable();
                    $table->string('status', 30)->default('treated');
                    $table->unsignedBigInteger('examined_by')->nullable();
                    $table->unsignedBigInteger('created_by')->nullable();
                    $table->timestamps();

                    $table->index(['tenant_id', 'person_id', 'visit_date']);
                    $table->index(['tenant_id', 'visit_date']);
                    $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
                });
            });
        }

        if (Schema::hasTable('vaccination_records') && ! Schema::hasColumn('vaccination_records', 'person_id')) {
            $this->rebuild('vaccination_records', function () {
                Schema::create('vaccination_records', function (Blueprint $table) {
                    $table->id();
                    $table->string('tenant_id')->index();
                    $table->foreignId('person_id')->constrained('users')->cascadeOnDelete();
                    $table->enum('person_type', ['student', 'staff'])->default('student');
                    $table->string('vaccine_name', 150);
                    $table->unsignedTinyInteger('dose_number')->default(1);
                    $table->string('dose_label', 50)->nullable();
                    $table->date('administered_date')->nullable();
                    $table->string('administered_by', 150)->nullable();
                    $table->string('batch_no', 80)->nullable();
                    $table->date('next_due_date')->nullable();
                    $table->text('notes')->nullable();
                    $table->string('status', 20)->default('pending');
                    $table->unsignedBigInteger('created_by')->nullable();
                    $table->timestamps();

                    $table->index(['tenant_id', 'person_id']);
                    $table->index(['tenant_id', 'status', 'next_due_date']);
                    $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
                });
            });
        }
    }

    public function down(): void
    {
        // One-way repair — the wrong schema is not worth restoring.
    }

    /**
     * Drop the wrong-schema table if it is empty, otherwise rename it to
     * <table>_legacy (FKs dropped first — constraint names are schema-global
     * and would collide with the recreated table). Then create the correct table.
     */
    private function rebuild(string $table, callable $create): void
    {
        if (DB::table($table)->count() > 0) {
            $this->dropForeignKeys($table);
            Schema::rename($table, $table.'_legacy');
        } else {
            Schema::drop($table);
        }

        $create();
    }

    private function dropForeignKeys(string $table): void
    {
        $fks = DB::select(
            'SELECT CONSTRAINT_NAME AS name
               FROM information_schema.TABLE_CONSTRAINTS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND CONSTRAINT_TYPE = "FOREIGN KEY"',
            [$table]
        );

        foreach ($fks as $fk) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk->name}`");
        }
    }
};
