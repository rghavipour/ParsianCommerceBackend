<?php

use App\Enums\CategorySegment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('segment', 30)->default(CategorySegment::Industrial->value);
            $table->string('title', 150);
            $table->string('slug', 150)->unique('idx_categories_slug');
            $table->string('icon_path', 255)->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['segment', 'is_active'], 'idx_categories_segment_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
