<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserAuditLog;

class UserAuditLogger
{
    /**
     * @param  array<string, mixed>  $cambios
     */
    public function registrar(?User $actor, ?User $afectado, string $evento, array $cambios = [], ?string $rolAfectado = null): UserAuditLog
    {
        return UserAuditLog::create([
            'actor_user_id' => $actor?->id,
            'target_user_id' => $afectado?->id,
            'actor_name' => $actor?->name,
            'actor_email' => $actor?->email,
            'target_name' => $afectado?->name,
            'target_email' => $afectado?->email,
            'target_role' => $rolAfectado ?? $afectado?->roles->first()?->name,
            'gestion' => (int) now()->year,
            'event' => $evento,
            'changes' => $cambios ?: null,
        ]);
    }
}
