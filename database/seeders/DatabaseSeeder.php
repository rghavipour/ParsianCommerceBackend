<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@parsian.local'],
            [
                'name' => 'مدیر سامانه پارسیان',
                'mobile' => '09120000001',
                'role' => UserRole::Admin,
                'is_active' => true,
                'password' => Hash::make('password'),
            ],
        );

        $this->call([
            GeographySeeder::class,
            CatalogSeeder::class,
        ]);
    }
}
