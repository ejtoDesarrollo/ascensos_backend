<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Historial de cambios en las cuentas: quién, a quién, qué evento y qué cambió.
 */
class UserAuditLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }
}
