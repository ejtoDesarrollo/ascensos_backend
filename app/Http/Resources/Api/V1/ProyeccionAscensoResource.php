<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProyeccionAscensoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'persona_id' => $this->persona_id,
            'gestion' => $this->gestion,
            'estado' => $this->estado,
            'persona' => $this->whenLoaded('persona', fn () => $this->persona ? [
                'nombre_completo' => $this->persona->nombre_completo,
                'ci' => $this->persona->ci,
                'grado_descripcion' => $this->persona->grado_descripcion,
                'arma_descripcion' => $this->persona->arma_descripcion,
                'especialidad_descripcion' => $this->persona->especialidad_descripcion,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
