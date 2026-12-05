<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 100)->default('نشانی پیش‌فرض');
            $table->foreignId('province_id')->constrained('provinces')->restrictOnDelete();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('postal_code', 10)->nullable();
            $table->text('address_line');
            $table->string('receiver_name', 150);
            $table->string('receiver_mobile', 15);
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();

            $table->index('user_id', 'idx_addresses_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
