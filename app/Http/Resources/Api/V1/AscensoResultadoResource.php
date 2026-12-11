<?php

namespace App\Http\Resources\Api\V1;

use App\Models\PersonaAscenso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AscensoResultadoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $grados = PersonaAscenso::gradosConocidos();

        return [
            'id' => $this->id,
            'persona_id' => $this->persona_id,
            'gestion' => $this->gestion,
            'estado_ascenso' => $this->estado_ascenso,
            'estado_proceso' => $this->estado_proceso,
            'grado_anterior_id' => $this->grado_anterior_id,
            'grado_anterior_descripcion' => $this->grado_anterior_id ? $grados->get($this->grado_anterior_id) : null,
            'grado_nuevo_id' => $this->grado_nuevo_id,
            'grado_nuevo_descripcion' => $this->grado_nuevo_id ? $grados->get($this->grado_nuevo_id) : null,
            'fecha_ascenso' => $this->fecha_ascenso?->toDateString(),
            'motivo' => $this->motivo,
            'observacion' => $this->observacion,
            'persona' => $this->whenLoaded('persona', fn () => $this->persona ? [
                'nombre_completo' => $this->persona->nombre_completo,
                'ci' => $this->persona->ci,
                'grado_id' => $this->persona->grado_id,
                'grado_descripcion' => $this->persona->grado_descripcion,
                'arma_descripcion' => $this->persona->arma_descripcion,
                'especialidad_descripcion' => $this->persona->especialidad_descripcion,
            ] : null),
        ];
    }
}
