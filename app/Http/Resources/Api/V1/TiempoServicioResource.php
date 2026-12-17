<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TiempoServicioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'escalafon' => $this->escalafon,
            'escalafon_id' => $this->escalafon_id,
            'categoria' => $this->categoria,
            'grado' => $this->grado,
            'grado_id' => $this->grado_id,
            'grado_abreviatura' => $this->grado_abreviatura,
            'anios' => $this->anios,
            'condicion' => $this->condicion,
            'tabla' => $this->tabla,
        ];
    }
}
