<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('id_card_templates', function (Blueprint $table) {
            // Which fields to show on the card — stored as JSON array of field keys
            // e.g. ["admission_number","class","section","blood_group","mobile_number"]
            $table->json('display_fields')->nullable()->after('extra_content')
                ->comment('Ordered list of field keys to show on card body');

            // QR code options
            $table->boolean('qr_enabled')->default(true)->after('display_fields');
            $table->string('qr_data_field', 40)->default('admission_number')->after('qr_enabled')
                ->comment('Which field value to encode in the QR code');

            // Barcode options
            $table->boolean('barcode_enabled')->default(false)->after('qr_data_field');
            $table->string('barcode_format', 20)->default('CODE128')->after('barcode_enabled')
                ->comment('JsBarcode format: CODE128, EAN13, QR, etc.');
        });
    }

    public function down(): void
    {
        Schema::table('id_card_templates', function (Blueprint $table) {
            $table->dropColumn(['display_fields', 'qr_enabled', 'qr_data_field', 'barcode_enabled', 'barcode_format']);
        });
    }
};
