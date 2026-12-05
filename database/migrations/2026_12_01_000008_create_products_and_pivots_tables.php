<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->nullable()->unique('idx_products_code_unique');
            $table->string('name', 200);
            $table->string('slug', 200)->unique('idx_products_slug');
            $table->jsonb('specs')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('image_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('is_active', 'idx_products_is_active');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            DB::statement('CREATE INDEX idx_products_specs_gin ON products USING GIN (specs jsonb_path_ops)');
            DB::statement('CREATE INDEX idx_products_name_trgm ON products USING GIN (name gin_trgm_ops)');
            DB::statement('CREATE INDEX idx_products_code_trgm ON products USING GIN (code gin_trgm_ops)');
        }

        Schema::create('category_product', function (Blueprint $table): void {
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);

            $table->primary(['category_id', 'product_id']);
            $table->index(['product_id', 'is_primary'], 'idx_category_product_primary');
        });

        Schema::create('product_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            $table->string('collection', 30);
            $table->integer('display_order')->default(0);
            $table->timestampsTz();

            $table->index(['product_id', 'collection', 'display_order'], 'idx_product_files_lookup');
        });

        Schema::create('product_unit', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->boolean('is_default')->default(false);
            $table->decimal('conversion_rate', 10, 4)->default(1.0000);

            $table->primary(['product_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_unit');
        Schema::dropIfExists('product_files');
        Schema::dropIfExists('category_product');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_products_code_trgm');
            DB::statement('DROP INDEX IF EXISTS idx_products_name_trgm');
            DB::statement('DROP INDEX IF EXISTS idx_products_specs_gin');
        }

        Schema::dropIfExists('products');
    }
};
