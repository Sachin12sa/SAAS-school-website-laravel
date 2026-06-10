<?php

use App\Models\CustomDomain;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_domains', function (Blueprint $table) {
            $table->string('verification_token', 64)->nullable()->after('custom_domain');
            $table->dateTime('verified_at')->nullable()->after('status');
        });

        // Backfill ownership-verification tokens for existing requests.
        CustomDomain::whereNull('verification_token')->get()->each(function ($domain) {
            $domain->verification_token = Str::random(40);
            $domain->saveQuietly();
        });
    }

    public function down(): void
    {
        Schema::table('custom_domains', function (Blueprint $table) {
            $table->dropColumn(['verification_token', 'verified_at']);
        });
    }
};
