<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArchivoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre_original' => $this->nombre_original,
            'mime' => $this->mime,
            'tamano' => $this->tamano,
            'url' => route('archivos.show', $this->id),
            'created_at' => $this->created_at,
        ];
    }
}
