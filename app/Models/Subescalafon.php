<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Subescalafón (hoy solo los del Escalafón Civil: Profesional, Técnico, Administrativo, Apoyo Administrativo). */
class Subescalafon extends Model
{
    protected $table = 'subescalafones';

    protected $fillable = ['selon_nombre', 'selon_abreviatura', 'selon_estado', 'escalafon_id'];

    protected function casts(): array
    {
        return ['selon_estado' => 'boolean'];
    }

    public function escalafon(): BelongsTo
    {
        return $this->belongsTo(Escalafon::class);
    }

    public function grados(): HasMany
    {
        return $this->hasMany(Grado::class);
    }
}
