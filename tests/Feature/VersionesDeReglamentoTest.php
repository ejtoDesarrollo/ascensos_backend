<?php

use App\Models\GestionReglamento;
use App\Models\Reglamento;
use App\Services\CargadorDeReglas;
use App\Services\VersionesDeReglamento;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

function reglamentoDe(int $anio, string $estado = 'vigente'): Reglamento
{
    return Reglamento::create(['regl_anio' => $anio, 'regl_codigoreglto' => "R-{$anio}", 'regl_nombre' => "Reglamento {$anio}", 'origen' => 'texto', 'estado_version' => $estado]);
}

function carpetaConTexto(): string
{
    $carpeta = sys_get_temp_dir().'/versiones_'.uniqid();
    mkdir($carpeta);
    file_put_contents($carpeta.'/01-cuerpo.md', "# Cuerpo\n\n---\n**[Página 1 del PDF]**\n\nARTÍCULO 1.- (OBJETO)\nTexto.\n");

    return $carpeta;
}

beforeEach(function () {
    $this->versiones = app(VersionesDeReglamento::class);
});

it('publica un borrador: pasa a vigente y cierra la versión vigente anterior con su fecha final', function () {
    $anterior = reglamentoDe(2025, 'vigente');
    $nuevo = reglamentoDe(2027, 'borrador');

    $publicado = $this->versiones->publicar($nuevo, Carbon::parse('2027-03-01'));

    expect($publicado->estado_version)->toBe('vigente')
        ->and($publicado->vigente_desde->toDateString())->toBe('2027-03-01')
        ->and($anterior->fresh()->estado_version)->toBe('cerrada')
        ->and($anterior->fresh()->vigente_hasta->toDateString())->toBe('2027-02-28');

    expect(fn () => $this->versiones->publicar($publicado, Carbon::today()))->toThrow(InvalidArgumentException::class, 'Solo se puede publicar un reglamento en borrador');
});

it('cierra una versión vigente y no deja cerrar otra cosa', function () {
    $vigente = reglamentoDe(2025, 'vigente');
    $borrador = reglamentoDe(2027, 'borrador');

    $cerrado = $this->versiones->cerrar($vigente, Carbon::parse('2026-12-31'));
    expect($cerrado->estado_version)->toBe('cerrada')->and($cerrado->vigente_hasta->toDateString())->toBe('2026-12-31');

    expect(fn () => $this->versiones->cerrar($cerrado, Carbon::today()))->toThrow(InvalidArgumentException::class, 'Solo se puede cerrar un reglamento vigente')
        ->and(fn () => $this->versiones->cerrar($borrador, Carbon::today()))->toThrow(InvalidArgumentException::class);
});

it('una versión cerrada no admite cargar reglas ni texto, y la vigente o en borrador sí', function () {
    $cerrado = reglamentoDe(2019, 'cerrada');
    $documento = ['esquema_version' => 1, 'reglamento' => ['anio' => 2019, 'codigo' => 'R-2019'], 'tiempos_servicio' => [], 'requisitos' => []];

    expect(fn () => app(CargadorDeReglas::class)->cargar($documento))->toThrow(InvalidArgumentException::class, 'está cerrado');

    $this->artisan('reglamentos:cargar-texto', ['carpeta' => carpetaConTexto(), '--anio' => 2019, '--codigo' => 'R-2019', '--nombre' => 'X'])
        ->expectsOutputToContain('está cerrado')->assertFailed();

    expect($cerrado->fresh()->paginas)->toHaveCount(0);

    reglamentoDe(2025, 'vigente');
    $this->artisan('reglamentos:cargar-texto', ['carpeta' => carpetaConTexto(), '--anio' => 2025, '--codigo' => 'R-2025', '--nombre' => 'X'])->assertSuccessful();
    reglamentoDe(2027, 'borrador');
    $this->artisan('reglamentos:cargar-texto', ['carpeta' => carpetaConTexto(), '--anio' => 2027, '--codigo' => 'R-2027', '--nombre' => 'X'])->assertSuccessful();
});

it('asigna un reglamento a un rango de gestiones y dice cuál rige en cada una', function () {
    $r2025 = reglamentoDe(2025);

    $resultado = $this->versiones->asignarGestiones($r2025, 2025, 2027);

    expect($resultado)->toBe(['asignadas' => 3, 'reasignadas' => 0])
        ->and($this->versiones->deLaGestion(2026)->regl_anio)->toBe(2025)
        ->and($this->versiones->deLaGestion(2024))->toBeNull()
        ->and($this->versiones->asignarGestiones($r2025, 2025, 2027)['asignadas'])->toBe(0);
});

it('no cambia la versión de una gestión ya asignada salvo que se pida', function () {
    $r2025 = reglamentoDe(2025, 'cerrada');
    $r2027 = reglamentoDe(2027, 'vigente');
    $this->versiones->asignarGestiones($r2025, 2025, 2026);

    expect(fn () => $this->versiones->asignarGestiones($r2027, 2026, 2028))->toThrow(InvalidArgumentException::class, '2026 (reglamento 2025)');
    expect(GestionReglamento::where('gestion', 2027)->exists())->toBeFalse();

    $resultado = $this->versiones->asignarGestiones($r2027, 2026, 2028, reasignar: true);
    expect($resultado)->toBe(['asignadas' => 3, 'reasignadas' => 1])
        ->and($this->versiones->deLaGestion(2026)->regl_anio)->toBe(2027)
        ->and($this->versiones->deLaGestion(2025)->regl_anio)->toBe(2025);

    expect(fn () => $this->versiones->asignarGestiones($r2027, 2030, 2029))->toThrow(InvalidArgumentException::class, 'no puede ser anterior');
});

it('el comando lista las versiones, publica, cierra y asigna gestiones', function () {
    reglamentoDe(2019, 'cerrada');
    reglamentoDe(2025, 'vigente');
    reglamentoDe(2027, 'borrador');

    $this->artisan('reglamentos:version', ['accion' => 'gestiones', 'anio' => 2025, '--desde' => 2025, '--hasta' => 2026])->expectsOutputToContain('2 gestiones asignadas')->assertSuccessful();
    $this->artisan('reglamentos:version', ['accion' => 'gestiones', 'anio' => 2027, '--desde' => 2026, '--hasta' => 2027])->expectsOutputToContain('ya tienen otra versión')->assertFailed();
    $this->artisan('reglamentos:version', ['accion' => 'gestiones'])->expectsOutputToContain('2026')->assertSuccessful();
    $this->artisan('reglamentos:version', ['accion' => 'listar'])->expectsOutputToContain('2025-2026')->assertSuccessful();

    $this->artisan('reglamentos:version', ['accion' => 'publicar', 'anio' => 2027, '--desde' => '2027-01-01'])->expectsOutputToContain('vigente desde 2027-01-01')->assertSuccessful();
    expect(Reglamento::firstWhere('regl_anio', 2025)->estado_version)->toBe('cerrada');

    $this->artisan('reglamentos:version', ['accion' => 'cerrar', 'anio' => 2027, '--hasta' => '2028-12-31'])->expectsOutputToContain('Ya no se puede modificar')->assertSuccessful();
    $this->artisan('reglamentos:version', ['accion' => 'cerrar', 'anio' => 2027])->expectsOutputToContain('Solo se puede cerrar un reglamento vigente')->assertFailed();
    $this->artisan('reglamentos:version', ['accion' => 'publicar', 'anio' => 2031])->expectsOutputToContain('Indique el año')->assertFailed();
    $this->artisan('reglamentos:version', ['accion' => 'volar', 'anio' => 2025])->expectsOutputToContain('desconocida')->assertFailed();
    $this->artisan('reglamentos:version', ['accion' => 'publicar', 'anio' => 2025, '--desde' => 'mañana-no'])->expectsOutputToContain('no es válida')->assertFailed();
});

it('la API informa el estado de cada versión', function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    reglamentoDe(2019, 'cerrada');
    reglamentoDe(2025, 'vigente');
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $respuesta = $this->getJson('/api-v1/reglamentos')->assertOk();

    expect(collect($respuesta->json('data'))->pluck('estado', 'anio')->all())->toBe([2025 => 'vigente', 2019 => 'cerrada']);
});
