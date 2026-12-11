<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait RegistraAuditoria
 *
 * Completa `created_by`, `updated_by` y `deleted_by` con el usuario autenticado.
 * La tabla debe tener las columnas creadas con `$table->auditoria()` en la migración.
 *
 * Si no hay usuario autenticado (importación, seeders, consola) los valores
 * asignados explícitamente se respetan.
 */
trait RegistraAuditoria
{
    public static function bootRegistraAuditoria(): void
    {
        static::creating(function (Model $model): void {
            $model->created_by ??= auth()->id();
        });

        static::updating(function (Model $model): void {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });

        static::deleting(function (Model $model): void {
            if (auth()->check() && method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                $model->deleted_by = auth()->id();
                $model->saveQuietly();
            }
        });
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function eliminador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
