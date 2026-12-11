<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Nodo del árbol del reglamento: parte, libro, título, capítulo, artículo, anexo o apéndice. */
class ReglamentoSeccion extends Model
{
    public const TIPOS = ['parte', 'libro', 'titulo', 'capitulo', 'articulo', 'anexo', 'apendice'];

    protected $table = 'reglamento_secciones';

    protected $fillable = ['reglamento_id', 'parent_id', 'tipo', 'numero', 'titulo', 'texto', 'pagina_inicio', 'pagina_fin', 'orden'];

    protected function casts(): array
    {
        return ['pagina_inicio' => 'integer', 'pagina_fin' => 'integer', 'orden' => 'integer'];
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class);
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('orden');
    }
}
