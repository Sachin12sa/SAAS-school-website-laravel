<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('designation_id')->nullable();
            $table->string('total_experience')->nullable();

            // Only add username if it doesn't already exist
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->unique();
            }

            $table->string('facebook')->nullable();
            $table->string('twitter')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('holder_name')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('bank_address')->nullable();
            $table->string('ifsc_code')->nullable();
            $table->string('account_no')->nullable();
            $table->boolean('skip_bank_details')->default(false);
            $table->unsignedBigInteger('category_id')->nullable();
            $table->dateTime('joining_date')->nullable();

            // Nepal cascaded address columns
            $table->string('perm_province')->nullable();
            $table->string('perm_district')->nullable();
            $table->string('perm_municipality')->nullable();
            $table->string('perm_address')->nullable();
            $table->string('temp_province')->nullable();
            $table->string('temp_district')->nullable();
            $table->string('temp_municipality')->nullable();
            $table->string('temp_address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'department_id', 'designation_id', 'total_experience',
                'facebook', 'twitter', 'linkedin',
                'bank_name', 'holder_name', 'bank_branch', 'bank_address',
                'ifsc_code', 'account_no', 'skip_bank_details',
                'category_id', 'joining_date',
            ];

            if (Schema::hasColumn('users', 'username')) {
                $columns[] = 'username';
            }

            $table->dropColumn($columns);
        });
    }
};
