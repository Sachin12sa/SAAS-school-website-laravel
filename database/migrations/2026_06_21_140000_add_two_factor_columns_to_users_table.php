<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two-factor authentication (TOTP) columns — P2.3.
 *
 * secret + recovery codes are stored encrypted (cast on the User model).
 * two_factor_confirmed_at is null until the user verifies a first code, so a
 * half-finished enrolment never gates login.
 */
return new class extends Migration
{
    private array $columns = [
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'two_factor_secret')) {
                $table->text('two_factor_secret')->nullable()->after('must_change_password');
            }
            if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            }
            if (! Schema::hasColumn('users', 'two_factor_confirmed_at')) {
                // dateTime (not timestamp) per project MySQL strict-mode rule.
                $table->dateTime('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $existing = array_values(array_filter(
                $this->columns,
                fn ($c) => Schema::hasColumn('users', $c)
            ));

            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
