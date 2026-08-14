<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A record of every time results were computed.
 *
 * Calculation was fire-and-forget: it either worked or threw, and afterwards
 * nothing said when it last ran, how long it took, how many students it
 * covered, or whether the figures on screen came from the marks as they stand
 * now. On a school-sized exam it is the most expensive thing this module does,
 * and it was the only thing with no trace.
 *
 * It also had no guard against being started twice. Calculation is idempotent
 * in its effect — results are upserted — but two overlapping runs on 1,200
 * students interleave their writes and waste the database's time for no
 * benefit, and a double-clicked button is the ordinary way that happens.
 *
 * `duration_ms` is the observability this module needs first: "results took
 * four minutes last term and forty seconds this term" is the question a school
 * actually asks, and it needs no metrics infrastructure to answer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calculation_runs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('assessment_id');

            // running → completed | failed. A row is written BEFORE the work so
            // a crashed run leaves evidence rather than vanishing.
            $table->string('status', 20)->default('running');
            // What prompted it: calculate, recalculate, correction.
            $table->string('trigger', 30)->default('calculate');

            $table->unsignedInteger('students')->default(0);
            $table->unsignedInteger('subjects')->default(0);
            $table->unsignedInteger('ranked')->default(0);
            $table->unsignedInteger('duration_ms')->nullable();

            $table->text('error')->nullable();
            $table->unsignedBigInteger('triggered_by')->nullable();

            // dateTime, never timestamp: nullable timestamps break under MySQL
            // strict mode and on MariaDB.
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();

            $table->timestamps();

            // "Is one already running for this assessment?" — the guard's query.
            $table->index(['tenant_id', 'assessment_id', 'status'], 'cr_running_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculation_runs');
    }
};
