<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ControlDeudaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ctrl_id' => $this->ctrl_id,
            'ctrl_cod' => $this->ctrl_cod,
            'ctrl_descripcion' => $this->ctrl_descripcion,
            'ctrl_abreviatura' => $this->ctrl_abreviatura,
            'ctrl_concepto' => $this->ctrl_concepto,
            'ctrl_anio' => $this->ctrl_anio,
            'ctrl_estado' => $this->ctrl_estado,
            'usuarios' => $this->whenLoaded('usuarios', fn () => $this->usuarios->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->values()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
