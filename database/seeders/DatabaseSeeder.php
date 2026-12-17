<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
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
            CatalogoPersonalSeeder::class,
            Reglamento2025Seeder::class,
        ]);

        // La contraseña no vive en el código: se toma de SUPERADMIN_PASSWORD o se genera una y se muestra una sola vez.
        $password = env('SUPERADMIN_PASSWORD') ?: Str::password(16);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'superadmin@emi.edu.bo',
            'password' => $password,
        ])->assignRole(Role::findByName('SuperAdmin', 'api'));

        if (! env('SUPERADMIN_PASSWORD')) {
            $this->command?->warn("Superadmin superadmin@emi.edu.bo creado con la contraseña generada: {$password}");
        }
    }
}
