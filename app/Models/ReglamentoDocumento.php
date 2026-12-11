<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Documento JSON de un reglamento (sus reglas) con la versión de esquema con que se escribió. */
class ReglamentoDocumento extends Model
{
    protected $table = 'reglamento_documentos';

    protected $fillable = ['reglamento_id', 'tipo', 'esquema_version', 'contenido', 'hash'];

    protected function casts(): array
    {
        return ['esquema_version' => 'integer', 'contenido' => 'array'];
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class);
    }
}
