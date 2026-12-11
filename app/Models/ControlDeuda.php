<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dependencia o institución que certifica que una persona no tiene deudas, por gestión (`ctrl_anio`).
 * Cada ADMIN_INSTITUCION atiende solo los controles que tiene asignados (`usuario_control_deudas`).
 */
class ControlDeuda extends Model
{
    use SoftDeletes;

    protected $table = 'control_deudas';

    protected $primaryKey = 'ctrl_id';

    protected $fillable = ['ctrl_cod', 'ctrl_descripcion', 'ctrl_abreviatura', 'ctrl_concepto', 'ctrl_anio', 'ctrl_estado'];

    protected function casts(): array
    {
        return ['ctrl_cod' => 'integer', 'ctrl_anio' => 'integer'];
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'usuario_control_deudas', 'ctrl_id', 'user_id', 'ctrl_id', 'id')->withTimestamps();
    }

    public function verificaciones(): HasMany
    {
        return $this->hasMany(VerificarDeuda::class, 'ctrl_id', 'ctrl_id');
    }

    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('ctrl_estado', 'Activo');
    }

    /** Los controles que aplican a una gestión: los de ese año y los que no tienen año. */
    public function scopeDeLaGestion(Builder $consulta, int $anio): Builder
    {
        return $consulta->where(fn (Builder $q) => $q->whereNull('ctrl_anio')->orWhere('ctrl_anio', $anio));
    }

    /** Un ADMIN_INSTITUCION ve solo sus controles asignados; los demás roles, todos. */
    public function scopeVisiblesPara(Builder $consulta, User $usuario): Builder
    {
        if (! $usuario->hasRole('admin_institucion', 'api')) {
            return $consulta;
        }

        return $consulta->whereHas('usuarios', fn (Builder $q) => $q->where('users.id', $usuario->id));
    }

    /** ¿Puede este usuario trabajar con este control? (activo, no eliminado y, si es ADMIN_INSTITUCION, asignado a él). */
    public static function puedeVerificar(User $usuario, int $ctrlId): bool
    {
        return static::query()->activos()->visiblesPara($usuario)->whereKey($ctrlId)->exists();
    }
}
