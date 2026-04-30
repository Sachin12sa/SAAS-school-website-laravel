<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reception_references', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('type', 40)->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'type', 'name'], 'reception_refs_tenant_type_name_unique');
        });

        Schema::create('reception_admission_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('previous_school')->nullable();
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mobile_no', 40);
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->unsignedTinyInteger('no_of_child')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reference_id')->nullable()->constrained('reception_references')->nullOnDelete();
            $table->foreignId('response_id')->nullable()->constrained('reception_references')->nullOnDelete();
            $table->text('response')->nullable();
            $table->text('note')->nullable();
            $table->date('enquiry_date');
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('status', 30)->default('open')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reception_postal_records', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('type', 30);
            $table->string('reference_no');
            $table->string('sender_title');
            $table->string('receiver_title')->nullable();
            $table->text('address')->nullable();
            $table->text('note')->nullable();
            $table->date('record_date');
            $table->string('document_path')->nullable();
            $table->boolean('is_confidential')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reception_call_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('call_type', 30);
            $table->foreignId('calling_purpose_id')->nullable()->constrained('reception_references')->nullOnDelete();
            $table->string('name');
            $table->string('mobile_no', 40);
            $table->date('call_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reception_visitor_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('visiting_purpose_id')->nullable()->constrained('reception_references')->nullOnDelete();
            $table->string('name');
            $table->string('mobile_no', 40)->nullable();
            $table->date('visit_date');
            $table->time('entry_time')->nullable();
            $table->time('exit_time')->nullable();
            $table->unsignedSmallInteger('number_of_visitors')->default(1);
            $table->string('id_number')->nullable();
            $table->string('token_pass')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reception_complaints', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('complaint_type_id')->nullable()->constrained('reception_references')->nullOnDelete();
            $table->string('complainant_name');
            $table->string('mobile_no', 40)->nullable();
            $table->date('complaint_date');
            $table->date('solution_date')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('solution')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reception_complaints');
        Schema::dropIfExists('reception_visitor_logs');
        Schema::dropIfExists('reception_call_logs');
        Schema::dropIfExists('reception_postal_records');
        Schema::dropIfExists('reception_admission_enquiries');
        Schema::dropIfExists('reception_references');
    }
};
