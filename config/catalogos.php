<?php

/*
| Catálogos del sistema: tablas simples (nombre, código, descripción, activo) que comparten un solo CRUD.
|
| Cada sistema registra los suyos así: 'segmento-de-la-url' => App\Models\Modelo::class
|
|     'estados-civiles' => App\Models\EstadoCivil::class,
|
| Cada modelo extiende App\Models\Catalogo y declara su tabla (ver ese archivo). Las rutas, los permisos
| (`<tabla>.index|show|create|edit|delete`) y la documentación salen de este listado; el PermissionSeeder
| crea los permisos solo, y a los roles de trabajo se los asigna cada sistema.
*/

return [];
