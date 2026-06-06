<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * canteen_charge_settings — configurable fixed monthly canteen charges.
 *
 * Admin sets a fixed monthly amount per class (or global for all classes).
 * When "Generate Charges" is clicked, the system creates StudentFee records
 * for all canteen-enrolled students in the selected class(es).
 *
 * Class-specific rates override the global rate when both exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('canteen_charge_settings')) {
            Schema::create('canteen_charge_settings', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();

                // NULL class_id = global rate for all classes
                $table->unsignedBigInteger('class_id')->nullable()
                    ->comment('NULL = applies to all classes; specific class_id overrides global');

                $table->decimal('amount', 10, 2)
                    ->comment('Fixed monthly canteen charge in NPR');

                $table->string('label', 100)->default('Monthly Canteen Fee')
                    ->comment('Label shown on the fee record e.g. "Canteen – Grade 10"');

                $table->unsignedTinyInteger('billing_day')->default(1)
                    ->comment('Day of month to generate the charge (1–28)');

                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                // One row per class per tenant (or one global row if class_id is NULL)
                $table->unique(['tenant_id', 'class_id'], 'ccs_tenant_class_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('canteen_charge_settings');
    }
};
