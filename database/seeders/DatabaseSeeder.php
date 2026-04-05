<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Keep seeding idempotent so deploy-time seeds can run safely.
        User::updateOrCreate(
            ['email' => 'ifazmohomed@gmail.com'],
            [
                'name' => 'Ifaz Mohamed',
                'role' => 'super_admin',
            ]
        );
    }
}
