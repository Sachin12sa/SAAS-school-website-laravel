<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * payroll_tax_configs was created with enum values that never matched the
 * application (gender 'Male'/'Female'/'Other'/'Any', marital_status
 * 'single'/'married'/'any') — the controller validates male/female/other and
 * single/couple, so every insert failed under strict mode. Align the enums
 * with the code. Fresh installs get the right enums from the corrected
 * create_missing_tables migration; this repairs databases created before.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payroll_tax_configs')) {
            return;
        }

        $genderType = $this->columnType('payroll_tax_configs', 'gender');

        if ($genderType !== null && ! str_contains($genderType, "'male'")) {
            // Normalize any existing rows first (dev-era capitalized values)
            DB::statement("UPDATE payroll_tax_configs SET gender = LOWER(gender)");
            DB::statement(
                "ALTER TABLE payroll_tax_configs
                 MODIFY gender ENUM('male','female','other','any') NOT NULL DEFAULT 'any'"
            );
        }

        $maritalType = $this->columnType('payroll_tax_configs', 'marital_status');

        if ($maritalType !== null && ! str_contains($maritalType, "'couple'")) {
            // 'married' was the old enum's equivalent of 'couple'
            DB::statement("UPDATE payroll_tax_configs SET marital_status = 'any' WHERE marital_status = 'married'");
            DB::statement(
                "ALTER TABLE payroll_tax_configs
                 MODIFY marital_status ENUM('single','couple','any') NOT NULL DEFAULT 'any'"
            );
        }
    }

    public function down(): void
    {
        // One-way fix — the old enum values were unusable by the application.
    }

    private function columnType(string $table, string $column): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS type
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return $row?->type;
    }
};
