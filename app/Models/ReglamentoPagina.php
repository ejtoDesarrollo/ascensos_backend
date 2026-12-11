<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Texto de una página del PDF del reglamento, tal como se extrajo (o leyó por OCR). */
class ReglamentoPagina extends Model
{
    protected $table = 'reglamento_paginas';

    protected $fillable = ['reglamento_id', 'pagina', 'texto'];

    protected function casts(): array
    {
        return ['pagina' => 'integer'];
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class);
    }
}
