<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'descripcion' => $this->descripcion,
            'activo' => $this->activo,
            // Columnas propias de cada catálogo (las declara el modelo).
            ...collect($this->resource::camposPropios())->mapWithKeys(fn (string $campo) => [$campo => $this->resource->{$campo}])->all(),
            ...collect($this->resource::relacionesPropias())->mapWithKeys(fn (string $relacion) => [$relacion => new CatalogoResource($this->whenLoaded($relacion))])->all(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
