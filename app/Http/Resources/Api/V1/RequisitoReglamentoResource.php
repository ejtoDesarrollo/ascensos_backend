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
            'escalafon_id' => $this->escalafon_id,
            'categoria' => $this->categoria,
            'subescalafon_id' => $this->subescalafon_id,
            'grado_origen' => $this->grado_origen,
            'grado_origen_id' => $this->grado_origen_id,
            'grado_destino' => $this->grado_destino,
            'grado_destino_id' => $this->grado_destino_id,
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
