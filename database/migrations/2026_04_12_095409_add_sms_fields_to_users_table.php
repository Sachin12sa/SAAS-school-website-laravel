<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('user_type')->default(0)->after('id');
            // 0=cms-only, 1=school admin, 2=staff (designation permissions), 3=student, 4=parent
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('admission_number')->nullable();
            $table->integer('roll_number')->nullable();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->unsignedBigInteger('section_id')->nullable();
            $table->unsignedBigInteger('session_id')->nullable();
            $table->string('promotion_status')->default('pending')->nullable();
            $table->string('gender')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('date_of_joining')->nullable();
            $table->date('admission_date')->nullable();
            $table->string('mobile_number')->nullable();
            $table->string('blood_group')->nullable();
            $table->string('height')->nullable();
            $table->string('weight')->nullable();
            $table->string('religion')->nullable();
            $table->string('occupation')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('current_address')->nullable();
            $table->string('permanent_address')->nullable();
            $table->string('qualification')->nullable();
            $table->string('work_experience')->nullable();
            $table->string('profile_pic')->nullable();
            $table->tinyInteger('status')->default(1)->nullable();
            $table->tinyInteger('is_delete')->default(0);
            $table->unsignedBigInteger('parent_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'user_type', 'middle_name', 'last_name', 'admission_number',
                'roll_number', 'class_id', 'section_id', 'session_id',
                'promotion_status', 'gender', 'date_of_birth', 'date_of_joining',
                'admission_date', 'mobile_number', 'blood_group', 'height',
                'weight', 'religion', 'occupation', 'marital_status',
                'current_address', 'permanent_address', 'qualification',
                'work_experience', 'profile_pic', 'status', 'is_delete', 'parent_id',
            ]);
        });
    }
};
