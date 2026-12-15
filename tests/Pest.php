<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Crea un usuario con un rol del guard `api` (los roles deben estar sembrados con RoleSeeder y PermissionSeeder).
 */
function usuarioConRol(string $rol): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findByName($rol, 'api'));

    return $user;
}

/**
 * Apunta la conexión `legado` (origen de las importaciones) a la base PostgreSQL de pruebas `<base>_legado` y la deja vacía.
 * No entra en la transacción de RefreshDatabase, por eso se borran sus tablas al empezar cada prueba.
 */
function baseLegadoDePrueba(): void
{
    $base = config('database.connections.'.config('database.default'));
    config(['database.connections.legado' => [...$base, 'database' => str_replace('_testing', '_legado_testing', $base['database'])]]);
    DB::purge('legado');
    Schema::connection('legado')->dropAllTables();
}
