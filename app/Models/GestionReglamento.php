<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Qué versión del reglamento se aplica a una gestión. */
class GestionReglamento extends Model
{
    protected $table = 'gestion_reglamento';

    protected $fillable = ['gestion', 'reglamento_id'];

    protected function casts(): array
    {
        return ['gestion' => 'integer'];
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class);
    }
}
