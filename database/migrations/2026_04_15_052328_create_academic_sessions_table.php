<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*──────────────────────────────────────────────────────────────────────
         | 1. academic_sessions
         |    One row per academic year per school ("2081/82").
         |    hasTable guard: long-standing databases already have this table.
         |    Unique is tenant-scoped — different schools may share a name.
         ──────────────────────────────────────────────────────────────────────*/
        if (! Schema::hasTable('academic_sessions')) {
            Schema::create('academic_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('name', 20);
                $table->string('label', 100)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->tinyInteger('is_current')->default(0);
                $table->tinyInteger('status')->default(0);
                $table->tinyInteger('is_delete')->default(0);
                $table->unsignedBigInteger('created_by');
                $table->timestamps();

                $table->unique(['tenant_id', 'name'], 'academic_sessions_tenant_name_unique');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            });
        }

        /*──────────────────────────────────────────────────────────────────────
         | 2. users.session_id FK
         |    The columns are added by 2026_04_12_095409_add_sms_fields; the FK
         |    must wait until academic_sessions exists, so it lives here.
         ──────────────────────────────────────────────────────────────────────*/
        $fkExists = DB::selectOne(
            'SELECT 1 AS found
               FROM information_schema.TABLE_CONSTRAINTS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = "users"
                AND CONSTRAINT_NAME = "users_session_id_foreign"
                AND CONSTRAINT_TYPE = "FOREIGN KEY"'
        );

        if (! $fkExists && Schema::hasColumn('users', 'session_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('session_id')->references('id')->on('academic_sessions')->onDelete('set null');
            });
        }

        /*──────────────────────────────────────────────────────────────────────
         | 3. promotion_rules
         |    Admin defines: class_id → next_class_id for a given promotion batch.
         |    "final_class" flag means students graduate instead of promoting.
         ──────────────────────────────────────────────────────────────────────*/
        Schema::create('promotion_rules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('from_session_id');
            $table->unsignedBigInteger('to_session_id');
            $table->unsignedBigInteger('from_class_id');
            $table->unsignedBigInteger('to_class_id')->nullable();   // NULL = graduate
            $table->tinyInteger('is_final_class')->default(0);       // 1 = graduating class
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->foreign('from_session_id')->references('id')->on('academic_sessions')->onDelete('cascade');
            $table->foreign('to_session_id')->references('id')->on('academic_sessions')->onDelete('cascade');
            $table->foreign('from_class_id')->references('id')->on('classes')->onDelete('cascade');
            $table->foreign('to_class_id')->references('id')->on('classes')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');

            // One rule per class per promotion batch
            $table->unique(['from_session_id', 'to_session_id', 'from_class_id'], 'unique_promotion_rule');
        });

        /*──────────────────────────────────────────────────────────────────────
         | 4. student_promotions
         |    Audit trail — one row per student per promotion run.
         |    The new user row id is stored so history is fully traceable.
         ──────────────────────────────────────────────────────────────────────*/
        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('from_session_id');
            $table->unsignedBigInteger('to_session_id');
            $table->unsignedBigInteger('student_id');              // original student user id
            $table->unsignedBigInteger('new_student_id')->nullable(); // new user row for new session
            $table->unsignedBigInteger('from_class_id');
            $table->unsignedBigInteger('to_class_id')->nullable();
            $table->unsignedBigInteger('from_section_id')->nullable();
            $table->unsignedBigInteger('to_section_id')->nullable();
            $table->enum('result', ['promoted', 'failed', 'graduated']);
            $table->text('remarks')->nullable();
            $table->tinyInteger('is_confirmed')->default(0);       // admin confirmed
            $table->unsignedBigInteger('promoted_by');
            $table->timestamps();

            $table->foreign('from_session_id')->references('id')->on('academic_sessions')->onDelete('cascade');
            $table->foreign('to_session_id')->references('id')->on('academic_sessions')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('promoted_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('promotion_rules');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['session_id']);
            $table->dropColumn(['session_id', 'promotion_status']);
        });

        Schema::dropIfExists('academic_sessions');
    }
};