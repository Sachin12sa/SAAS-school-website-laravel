<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('book_issues')) {
            if (! Schema::hasColumn('book_issues', 'tenant_id')) {
                Schema::table('book_issues', function (Blueprint $table) {
                    $table->string('tenant_id')->nullable()->index()->after('id');
                });
            }
            return;
        }

        Schema::create('book_issues', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('book_id');
            $table->unsignedBigInteger('member_id');
            $table->date('issue_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->integer('fine_per_day')->default(0);
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->string('fine_status', 20)->default('none'); // none, unpaid, paid, waived
            $table->string('fine_payment_method', 20)->nullable(); // cash, bank, online
            $table->dateTime('fine_paid_at')->nullable();
            $table->unsignedBigInteger('fine_collected_by')->nullable();
            $table->text('fine_note')->nullable();
            $table->string('book_condition', 20)->default('good'); // good, damaged, torn, lost
            $table->decimal('damage_charge', 10, 2)->default(0);
            $table->text('damage_note')->nullable();
            $table->string('return_type', 20)->nullable(); // on_time, late
            $table->string('status', 20)->default('issued'); // issued, overdue, returned
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('returned_by')->nullable();
            $table->tinyInteger('is_delete')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_delete'],          'bi_tenant_delete_idx');
            $table->index(['tenant_id', 'member_id'],          'bi_tenant_member_idx');
            $table->index(['tenant_id', 'status'],             'bi_tenant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_issues');
    }
};
