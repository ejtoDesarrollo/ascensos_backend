<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Código de activación enviado por correo: vence y limita los intentos.
 */
class VerificacionCuentaMilitar extends Model
{
    protected $table = 'military_account_verifications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'attempts' => 'integer'];
    }
}
