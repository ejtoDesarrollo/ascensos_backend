<?php

namespace App\Http\Resources\Api\V1\Concerns;

/**
 * Para los recursos de modelos con `RegistraAuditoria`: quién creó el registro y quién lo editó por última vez.
 * Solo aparece cuando el controlador cargó esas relaciones (al ver un registro, no en los listados).
 */
trait ConAuditoria
{
    /**
     * @return array<string, mixed>
     */
    protected function auditoria(): array
    {
        return [
            'creado_por' => $this->whenLoaded('creador', fn () => $this->creador ? ['id' => $this->creador->id, 'name' => $this->creador->name] : null),
            'creado_en' => $this->created_at,
            'actualizado_por' => $this->whenLoaded('editor', fn () => $this->editor ? ['id' => $this->editor->id, 'name' => $this->editor->name] : null),
            'actualizado_en' => $this->updated_at,
        ];
    }
}
