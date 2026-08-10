<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assessment Engine V2 — result versioning and audit (V2 spec §18, §19).
 *
 * result_versions
 *   A frozen snapshot of what was published, together with the configuration
 *   that produced it. This is what makes the determinism requirement real: to
 *   reprint a marksheet issued last year you read the snapshot, not today's
 *   rules. A correction creates a new version and marks the old one superseded,
 *   so the record of what a family was originally told is never overwritten.
 *
 * assessment_audits
 *   Who did what, when, and why. V2 requires auditing configuration changes,
 *   entry changes, locks, calculation runs, verification, approval, publication,
 *   corrections and report issue/reissue — with before/after and a reason where
 *   one is required. A governance action that is not audited did not happen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_versions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('assessment_id');

            $table->unsignedSmallInteger('version')->default(1);
            // current | superseded
            $table->string('status', 20)->default('current');

            // The results exactly as published: one entry per student with the
            // figures that were shown. Deliberately a snapshot, not a join.
            $table->json('payload')->nullable();

            // Which rules produced it — grading system (and its version),
            // calculation profile, pass/GPA/ranking rules. Without this a
            // reprint could silently use today's configuration.
            $table->json('rule_snapshot')->nullable();

            $table->unsignedInteger('student_count')->default(0);

            // Why this version exists (required for a correction).
            $table->string('reason')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->unsignedBigInteger('superseded_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'assessment_id', 'status'], 'rvs_assessment_status_idx');
            $table->unique(['tenant_id', 'assessment_id', 'version'], 'rvs_unique_version');
        });

        Schema::create('assessment_audits', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('assessment_id')->nullable();

            // calculate | verify | return | approve | publish | withhold |
            // correct | cancel | config_change | entry_change | lock | unlock |
            // report_issue | report_reissue
            $table->string('action', 40);

            // What was acted on, when it is not the assessment itself.
            $table->string('entity_type', 60)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();

            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('reason')->nullable();

            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name')->nullable();   // kept even if the user is later removed
            $table->string('ip', 45)->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'assessment_id', 'action'], 'aud_assessment_action_idx');
            $table->index(['tenant_id', 'created_at'], 'aud_tenant_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_audits');
        Schema::dropIfExists('result_versions');
    }
};
