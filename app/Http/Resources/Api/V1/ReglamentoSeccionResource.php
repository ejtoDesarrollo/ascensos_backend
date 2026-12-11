<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReglamentoSeccionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'tipo' => $this->tipo,
            'numero' => $this->numero,
            'titulo' => $this->titulo,
            'pagina_inicio' => $this->pagina_inicio,
            'pagina_fin' => $this->pagina_fin,
            'texto' => $this->when(array_key_exists('texto', $this->resource->getAttributes()), fn () => $this->texto),
            'fragmento' => $this->when(array_key_exists('fragmento', $this->resource->getAttributes()), fn () => $this->fragmento),
            'padre' => $this->whenLoaded('padre', fn () => $this->padre ? [
                'id' => $this->padre->id, 'tipo' => $this->padre->tipo, 'numero' => $this->padre->numero, 'titulo' => $this->padre->titulo,
            ] : null),
        ];
    }
}
