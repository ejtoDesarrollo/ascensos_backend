<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use App\Models\TiempoServicio;
use Database\Seeders\Reglamento2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deja listo el reglamento 2025 en una base vacía y se puede repetir sin duplicar', function () {
    expect(Reglamento::count())->toBe(0);

    $this->seed(Reglamento2025Seeder::class);
    $this->seed(Reglamento2025Seeder::class);

    $reglamento = Reglamento::where('regl_anio', 2025)->sole();

    expect($reglamento->estado_version)->toBe('vigente')
        ->and(Reglamento::count())->toBe(1)
        ->and(TiempoServicio::count())->toBe(47)
        ->and(RequisitoReglamento::count())->toBe(301);
});

it('no pisa un reglamento 2025 que ya existe', function () {
    Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Ya cargado', 'origen' => 'texto']);

    $this->seed(Reglamento2025Seeder::class);

    expect(Reglamento::count())->toBe(1)
        ->and(Reglamento::where('regl_anio', 2025)->value('regl_nombre'))->toBe('Ya cargado');
});
