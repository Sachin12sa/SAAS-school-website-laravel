<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('inventory_supplier_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();
            $table->foreignId('inventory_store_id')->nullable()->constrained('inventory_stores')->nullOnDelete();
            $table->date('needed_by');
            $table->enum('urgency', ['normal', 'urgent'])->default('normal');
            $table->text('reason');
            $table->decimal('estimated_amount', 12, 2)->default(0);
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'purchased'])->default('pending');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_purchase_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_purchase_request_id');
            $table->foreign('inventory_purchase_request_id', 'inv_pr_item_request_fk')
                ->references('id')
                ->on('inventory_purchase_requests')
                ->cascadeOnDelete();
            $table->foreignId('inventory_product_id')->constrained('inventory_products')->restrictOnDelete();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('estimated_unit_price', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('inventory_purchases', function (Blueprint $table) {
            $table->foreignId('inventory_purchase_request_id')->nullable()->after('id');
            $table->foreign('inventory_purchase_request_id', 'inv_purchase_request_fk')
                ->references('id')
                ->on('inventory_purchase_requests')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_purchases', function (Blueprint $table) {
            $table->dropForeign('inv_purchase_request_fk');
            $table->dropColumn('inventory_purchase_request_id');
        });
        Schema::dropIfExists('inventory_purchase_request_items');
        Schema::dropIfExists('inventory_purchase_requests');
    }
};
