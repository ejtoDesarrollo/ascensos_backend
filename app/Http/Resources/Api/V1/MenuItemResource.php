<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'url' => $this->url,
            'icon' => $this->icon,
            'order' => $this->order,
            'active' => $this->active,
            'parent_id' => $this->parent_id,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($rol) => ['id' => $rol->id, 'name' => $rol->name])->values()),
            'children' => MenuItemResource::collection(
                $this->relationLoaded('allActiveChildren') ? $this->allActiveChildren : $this->whenLoaded('allChildren')
            ),
        ];
    }
}
