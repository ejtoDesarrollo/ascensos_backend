<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReglamentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'anio' => $this->regl_anio,
            'codigo' => $this->regl_codigoreglto,
            'nombre' => $this->regl_nombre,
            'origen' => $this->origen,
            'clasificacion' => $this->clasificacion,
            'estado' => $this->estado_version,
            'vigente_desde' => $this->vigente_desde?->toDateString(),
            'vigente_hasta' => $this->vigente_hasta?->toDateString(),
            'paginas' => $this->paginas_count,
            'articulos' => $this->articulos_count,
        ];
    }
}
