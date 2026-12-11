<?php

namespace App\Console\Commands;

use App\Models\GestionReglamento;
use App\Models\Reglamento;
use App\Services\VersionesDeReglamento;
use Carbon\Carbon;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

class VersionesReglamento extends Command
{
    protected $signature = 'reglamentos:version
        {accion : "listar", "publicar" (borrador a vigente, cierra la vigente anterior), "cerrar" (vigente a histórico) o "gestiones" (asignar o ver qué versión rige en cada gestión)}
        {anio? : Año del reglamento}
        {--desde= : publicar: fecha desde la que rige (por defecto hoy). gestiones: primera gestión}
        {--hasta= : cerrar: fecha hasta la que rigió (por defecto hoy). gestiones: última gestión (por defecto la misma que --desde)}
        {--reasignar : gestiones: permite cambiar la versión de gestiones que ya tienen otra}';

    protected $description = 'Estado de las versiones del reglamento (borrador, vigente, cerrada) y qué versión se aplica a cada gestión.';

    public function handle(VersionesDeReglamento $versiones): int
    {
        $accion = $this->argument('accion');

        if ($accion === 'listar') {
            return $this->listar();
        }

        $reglamento = Reglamento::where('regl_anio', (int) $this->argument('anio'))->first();

        if (! $reglamento && ! ($accion === 'gestiones' && ! $this->argument('anio'))) {
            $this->error('Indique el año de un reglamento existente.');

            return self::FAILURE;
        }

        try {
            return match ($accion) {
                'publicar' => $this->publicar($versiones, $reglamento),
                'cerrar' => $this->cerrar($versiones, $reglamento),
                'gestiones' => $this->gestiones($versiones, $reglamento),
                default => $this->fallar("Acción «{$accion}» desconocida."),
            };
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function listar(): int
    {
        $this->table(['Año', 'Código', 'Estado', 'Rige desde', 'Rige hasta', 'Gestiones asignadas'], Reglamento::orderByDesc('regl_anio')->get()->map(fn (Reglamento $r) => [
            $r->regl_anio, $r->regl_codigoreglto, $r->estado_version, $r->vigente_desde?->toDateString() ?? '—', $r->vigente_hasta?->toDateString() ?? '—',
            $this->rangos(GestionReglamento::where('reglamento_id', $r->id)->orderBy('gestion')->pluck('gestion')->all()) ?: '—',
        ])->all());

        return self::SUCCESS;
    }

    private function publicar(VersionesDeReglamento $versiones, Reglamento $reglamento): int
    {
        $publicado = $versiones->publicar($reglamento, $this->fecha('desde'));
        $this->info("Reglamento {$publicado->regl_anio} vigente desde {$publicado->vigente_desde->toDateString()}. Las versiones vigentes anteriores quedaron cerradas.");

        return self::SUCCESS;
    }

    private function cerrar(VersionesDeReglamento $versiones, Reglamento $reglamento): int
    {
        $cerrado = $versiones->cerrar($reglamento, $this->fecha('hasta'));
        $this->info("Reglamento {$cerrado->regl_anio} cerrado (histórico) hasta {$cerrado->vigente_hasta->toDateString()}. Ya no se puede modificar.");

        return self::SUCCESS;
    }

    private function gestiones(VersionesDeReglamento $versiones, ?Reglamento $reglamento): int
    {
        if (! $reglamento || ! $this->option('desde')) {
            $this->table(['Gestión', 'Reglamento', 'Estado'], GestionReglamento::with('reglamento')->orderBy('gestion')->get()->map(fn (GestionReglamento $g) => [
                $g->gestion, $g->reglamento->regl_anio, $g->reglamento->estado_version,
            ])->all());

            return self::SUCCESS;
        }

        $desde = (int) $this->option('desde');
        $resultado = $versiones->asignarGestiones($reglamento, $desde, (int) ($this->option('hasta') ?: $desde), (bool) $this->option('reasignar'));
        $this->info("Reglamento {$reglamento->regl_anio} asignado a las gestiones {$desde} a ".($this->option('hasta') ?: $desde).": {$resultado['asignadas']} gestiones asignadas ({$resultado['reasignadas']} reasignadas).");

        return self::SUCCESS;
    }

    private function fecha(string $opcion): Carbon
    {
        try {
            return $this->option($opcion) ? Carbon::parse($this->option($opcion))->startOfDay() : Carbon::today();
        } catch (Throwable) {
            throw new InvalidArgumentException("La fecha de --{$opcion} no es válida (use AAAA-MM-DD).");
        }
    }

    private function fallar(string $mensaje): int
    {
        $this->error($mensaje);

        return self::FAILURE;
    }

    /** [2023, 2024, 2025, 2027] → «2023-2025, 2027». */
    private function rangos(array $gestiones): string
    {
        $partes = [];

        foreach ($gestiones as $g) {
            $ultimo = array_key_last($partes);

            if ($ultimo !== null && $partes[$ultimo][1] === $g - 1) {
                $partes[$ultimo][1] = $g;
            } else {
                $partes[] = [$g, $g];
            }
        }

        return implode(', ', array_map(fn (array $p) => $p[0] === $p[1] ? (string) $p[0] : "{$p[0]}-{$p[1]}", $partes));
    }
}
