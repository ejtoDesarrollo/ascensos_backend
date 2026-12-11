<?php

use Database\Seeders\PermissionSeeder;

$validActions = ['index', 'show', 'create', 'edit', 'delete'];

it('defines permissions only with valid actions', function () use ($validActions) {
    $seeder = new PermissionSeeder;
    $permissions = (fn () => $this->permissions)->call($seeder);

    foreach ($permissions as $module => $actions) {
        foreach ($actions as $action) {
            expect($action)
                ->toBeIn($validActions, "El permiso '{$module}.{$action}' usa una acción inválida.");
        }
    }
});

it('defines permissions following the module.action format', function () use ($validActions) {
    $seeder = new PermissionSeeder;
    $permissions = (fn () => $this->permissions)->call($seeder);

    foreach ($permissions as $module => $actions) {
        expect($module)
            ->toMatch('/^[a-z_]+$/', "El módulo '{$module}' debe usar snake_case.");

        expect($actions)->toEqual($validActions, "El módulo '{$module}' debe tener exactamente las acciones: ".implode(', ', $validActions));
    }
});
