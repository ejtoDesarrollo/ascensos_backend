<?php

use App\Models\Reglamento;
use App\Models\TiempoServicio;
use Database\Seeders\TiemposServicio2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los tiempos de servicio del reglamento 2025 y se puede repetir sin duplicar', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);

    $this->seed(TiemposServicio2025Seeder::class);
    $this->seed(TiemposServicio2025Seeder::class);

    $tiempos = $reglamento->tiempos;
    expect($tiempos)->toHaveCount(47)
        ->and($tiempos->where('escalafon', 'armas')->where('categoria', 'Oficiales Subalternos')->pluck('anios')->unique()->all())->toBe([5])
        ->and($tiempos->firstWhere('grado', 'Sargento Primero')->anios)->toBe(4)
        ->and($tiempos->where('escalafon', 'servicios')->pluck('anios')->unique()->all())->toBe([7])
        ->and($tiempos->where('escalafon', 'civil')->pluck('anios')->unique()->all())->toBe([6]);

    $brigada = $tiempos->firstWhere('grado', 'General de Brigada');
    expect($brigada->anios)->toBeNull()->and($brigada->condicion)->toBe('Conforme a necesidades institucionales');
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(TiemposServicio2025Seeder::class);

    expect(TiempoServicio::count())->toBe(0);
});
