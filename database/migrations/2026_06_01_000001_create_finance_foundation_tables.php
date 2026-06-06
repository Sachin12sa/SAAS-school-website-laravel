<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('code', 20);
            $table->string('name');
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense']);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('chart_of_accounts')->nullOnDelete();
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('bs_label', 20)->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'is_current']);
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('entry_no', 30);
            $table->date('entry_date');
            $table->string('description');
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('fiscal_year_id')->nullable()->constrained('fiscal_years')->nullOnDelete();
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->boolean('is_reversed')->default(false);
            $table->unsignedBigInteger('reversed_by_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('reversed_by_id')->references('id')->on('journal_entries')->nullOnDelete();
            $table->unique(['tenant_id', 'entry_no']);
            $table->index(['tenant_id', 'entry_date']);
            $table->index(['tenant_id', 'source_type', 'source_id']);
        });

        Schema::create('journal_entry_lines', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('chart_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'chart_account_id']);
        });

        Schema::create('payment_periods', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->unsignedBigInteger('academic_session_id');
            $table->string('name');
            $table->enum('period_type', ['monthly', 'term', 'custom']);
            $table->unsignedTinyInteger('month_number')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'academic_session_id']);
            $table->index(['tenant_id', 'period_type']);
        });

        Schema::create('payment_method_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('method_key', 30);
            $table->string('display_name');
            $table->foreignId('chart_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'method_key']);
        });

        Schema::create('bank_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('bank_name');
            $table->string('account_name');
            $table->string('account_number');
            $table->string('branch')->nullable();
            $table->string('swift_code', 20)->nullable();
            $table->foreignId('chart_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->string('qr_code_path')->nullable();
            $table->enum('qr_type', ['static', 'dynamic'])->default('static');
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('fee_configs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('key', 50);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_configs');
        Schema::dropIfExists('bank_profiles');
        Schema::dropIfExists('payment_method_mappings');
        Schema::dropIfExists('payment_periods');
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('fiscal_years');
        Schema::dropIfExists('chart_of_accounts');
    }
};
