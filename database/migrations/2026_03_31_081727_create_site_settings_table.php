<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('key');           // e.g. 'school_name', 'logo', 'primary_color'
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'key']); // one value per key per tenant
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
