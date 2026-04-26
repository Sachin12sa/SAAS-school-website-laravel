<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('books')) {
            // Add tenant_id if missing
            if (! Schema::hasColumn('books', 'tenant_id')) {
                Schema::table('books', function (Blueprint $table) {
                    $table->string('tenant_id')->nullable()->index()->after('id');
                });
            }
            return;
        }

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->string('title');
            $table->string('author');
            $table->string('isbn', 30)->nullable();
            $table->string('accession_number', 50)->nullable();
            $table->string('publisher')->nullable();
            $table->string('published_location')->nullable();
            $table->string('edition', 50)->nullable();
            $table->smallInteger('publish_year')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->integer('pages')->nullable();
            $table->string('category')->nullable();       // subject / book type
            $table->string('language', 50)->nullable();
            $table->string('series')->nullable();
            $table->string('country', 80)->nullable();
            $table->string('rack_number', 80)->nullable(); // room + rack info
            $table->string('book_condition', 30)->default('new'); // new, good, fair, poor
            $table->tinyInteger('can_issue')->default(1);  // 1 = yes, 0 = no
            $table->integer('quantity')->default(1);
            $table->integer('available')->default(1);
            $table->integer('fine_per_day')->default(0);   // default fine rate (Rs)
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->tinyInteger('status')->default(1);     // 1=active, 0=inactive
            $table->unsignedBigInteger('created_by')->nullable();
            $table->tinyInteger('is_delete')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_delete'], 'books_tenant_delete_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
