<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VerificarDeudaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ver_id' => $this->ver_id,
            'persona_id' => $this->persona_id,
            'ctrl_id' => $this->ctrl_id,
            'ver_anio' => $this->ver_anio,
            'ver_estado' => $this->ver_estado,
            'ver_observacion' => $this->ver_observacion,
            'tiene_documento' => $this->ver_documento !== null,
            'ver_fecha' => $this->ver_fecha,
            'ver_usuario' => $this->ver_usuario,
            'control' => $this->whenLoaded('control', fn () => new ControlDeudaResource($this->control)),
            'persona' => $this->whenLoaded('persona', fn () => $this->persona ? [
                'persona_id' => $this->persona->persona_id,
                'nombre_completo' => $this->persona->nombre_completo,
                'grado_descripcion' => $this->persona->grado_descripcion,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
