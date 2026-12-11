<?php

namespace App\Services;

use App\Models\GestionReglamento;
use App\Models\Reglamento;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Ciclo de vida de las versiones del reglamento y su asignación a las gestiones.
 * Una versión nace como `borrador`, pasa a `vigente` al publicarla (y la vigente anterior se cierra) y queda `cerrada` como histórico:
 * una versión cerrada no se modifica nunca. Cada gestión se evalúa con la versión que tiene asignada.
 */
class VersionesDeReglamento
{
    /** Falla si la versión está cerrada: es histórico y no se toca. */
    public function asegurarEditable(Reglamento $reglamento): void
    {
        if ($reglamento->estaCerrado()) {
            throw new InvalidArgumentException("El reglamento {$reglamento->regl_anio} está cerrado (es histórico) y no se puede modificar.");
        }
    }

    /** Publica un borrador: pasa a vigente y cierra la versión vigente anterior. */
    public function publicar(Reglamento $reglamento, CarbonInterface $desde): Reglamento
    {
        if ($reglamento->estado_version !== 'borrador') {
            throw new InvalidArgumentException("Solo se puede publicar un reglamento en borrador (el {$reglamento->regl_anio} está {$reglamento->estado_version}).");
        }

        return DB::transaction(function () use ($reglamento, $desde) {
            Reglamento::where('estado_version', 'vigente')->whereKeyNot($reglamento->id)
                ->update(['estado_version' => 'cerrada', 'vigente_hasta' => $desde->copy()->subDay()->toDateString()]);

            $reglamento->update(['estado_version' => 'vigente', 'vigente_desde' => $desde->toDateString(), 'vigente_hasta' => null]);

            return $reglamento->fresh();
        });
    }

    /** Cierra la versión vigente: pasa a histórico. */
    public function cerrar(Reglamento $reglamento, CarbonInterface $hasta): Reglamento
    {
        if ($reglamento->estado_version !== 'vigente') {
            throw new InvalidArgumentException("Solo se puede cerrar un reglamento vigente (el {$reglamento->regl_anio} está {$reglamento->estado_version}).");
        }

        $reglamento->update(['estado_version' => 'cerrada', 'vigente_hasta' => $hasta->toDateString()]);

        return $reglamento->fresh();
    }

    /**
     * Asigna el reglamento a un rango de gestiones. No reasigna una gestión que ya tiene otra versión salvo que se pida, porque cambiaría con qué
     * reglas se evaluó ese año.
     *
     * @return array{asignadas: int, reasignadas: int}
     */
    public function asignarGestiones(Reglamento $reglamento, int $desde, int $hasta, bool $reasignar = false): array
    {
        if ($hasta < $desde) {
            throw new InvalidArgumentException('La gestión final no puede ser anterior a la inicial.');
        }

        $existentes = GestionReglamento::whereBetween('gestion', [$desde, $hasta])->where('reglamento_id', '!=', $reglamento->id)->get();

        if ($existentes->isNotEmpty() && ! $reasignar) {
            $detalle = $existentes->map(fn (GestionReglamento $g) => "{$g->gestion} (reglamento {$g->reglamento->regl_anio})")->implode(', ');

            throw new InvalidArgumentException("Estas gestiones ya tienen otra versión asignada: {$detalle}. Use la opción de reasignar si es lo que quiere.");
        }

        $asignadas = 0;

        foreach (range($desde, $hasta) as $gestion) {
            $fila = GestionReglamento::firstOrNew(['gestion' => $gestion]);
            $cambia = ! $fila->exists || $fila->reglamento_id !== $reglamento->id;
            $asignadas += $cambia ? 1 : 0;

            if ($cambia) {
                $fila->reglamento_id = $reglamento->id;
                $fila->save();
            }
        }

        return ['asignadas' => $asignadas, 'reasignadas' => $existentes->count()];
    }

    /** La versión del reglamento asignada a la gestión, o `null` si no tiene (no se supone ninguna). */
    public function deLaGestion(int $gestion): ?Reglamento
    {
        return GestionReglamento::with('reglamento')->where('gestion', $gestion)->first()?->reglamento;
    }
}
