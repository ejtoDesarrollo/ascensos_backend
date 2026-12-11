<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RequisitoReglamentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'escalafon' => $this->escalafon,
            'categoria' => $this->categoria,
            'grado_origen' => $this->grado_origen,
            'grado_destino' => $this->grado_destino,
            'area' => $this->area,
            'codigo' => $this->codigo,
            'clave' => $this->clave,
            'descripcion' => $this->descripcion,
            'documento' => $this->documento,
            'emisor' => $this->emisor,
            'validacion' => $this->validacion,
            'vigencia_dias' => $this->vigencia_dias,
            'aplica_a' => $this->aplica_a,
            'parametros' => $this->parametros,
            'nota' => $this->nota,
            'orden' => $this->orden,
            'articulo' => $this->whenLoaded('seccion', fn () => $this->seccion ? [
                'id' => $this->seccion->id, 'numero' => $this->seccion->numero, 'pagina' => $this->seccion->pagina_inicio,
            ] : null),
        ];
    }
}
