<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            MenuItemSeeder::class,
        ]);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'superadmin@emi.edu.bo',
            'password' => 'Emi2026*',
        ])->assignRole(Role::findByName('SuperAdmin', 'api'));
    }
}
