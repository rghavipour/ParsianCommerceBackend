<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('name', 150)->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();

            $table->string('mobile', 15)->nullable()->after('id');
            $table->string('role', 20)->default(UserRole::Customer->value)->after('name');
            $table->boolean('is_active')->default(true)->after('role');

            $table->unique('mobile', 'idx_users_mobile');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('idx_users_mobile');
            $table->dropColumn(['mobile', 'role', 'is_active']);
        });
    }
};
