<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_addons', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('addon_slug');
            $table->unsignedInteger('price_paid');
            $table->string('currency')->default('NPR');
            $table->dateTime('starts_at');
            $table->dateTime('expires_at')->nullable();  // null = lifetime / until cancelled
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->string('payment_method')->nullable(); // 'khalti', 'stripe', 'manual'
            $table->string('payment_reference')->nullable();
            $table->unsignedBigInteger('granted_by')->nullable(); // user_id if manually granted by super admin
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'addon_slug']);
            $table->index(['tenant_id', 'status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_addons');
    }
};
