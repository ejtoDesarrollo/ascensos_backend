<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La cuenta que un militar crea al activarse y la persona a la que pertenece.
 */
class CuentaMilitar extends Model
{
    protected $table = 'cuentas_militares';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'password_changed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(PersonaAscenso::class, 'persona_id', 'persona_id');
    }
}
