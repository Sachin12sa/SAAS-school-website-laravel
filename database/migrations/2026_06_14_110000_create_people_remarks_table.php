<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Timestamped remarks log about a person (student / parent / staff).
     * Unlike the single `users.remarks` note column, this keeps a history —
     * many dated remarks per person, each with an author and a category.
     * Written in bulk from the people-directory "Remarks" action.
     */
    public function up(): void
    {
        Schema::create('people_remarks', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('user_id');           // person the remark is about
            $table->string('category', 40)->nullable();      // behaviour / academic / attendance / general
            $table->text('remark');
            $table->unsignedBigInteger('created_by')->nullable(); // author (admin/staff)
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['tenant_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people_remarks');
    }
};
